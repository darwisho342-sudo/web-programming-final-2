<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
$user = requireUser();
if (!$user['admin']) fail(403,'Administrator access required.');
$tabs=['courses'=>'Listings','people'=>'Accounts','categories'=>'Subjects','transactions'=>'Transactions','coupons'=>'Coupons'];
$tab=$_GET['tab'] ?? 'courses';
if (!is_string($tab) || !isset($tabs[$tab])) fail(404,'Unknown section.');
$url='admin.php?tab='.$tab;
if (submitted()) {
    $action=post('action');
    $id=(int)post('id');
    $name=post('name');
    try {
        switch ($action) {
            case 'archive':
                $changed=query("UPDATE courses SET status='archived',moderated=1 WHERE id=? AND status='published'",[(int)post('course')]);
                break;
            case 'restore':
                $changed=query("UPDATE courses SET status='draft',moderated=0 WHERE id=? AND status='archived'",[$id]);
                break;
            case 'suspend':
            case 'reactivate':
                $changed=query('UPDATE users SET suspended=?,session_version=session_version+1
                    WHERE id=? AND id NOT IN (SELECT user_id FROM admins)',[(int)($action==='suspend'),$id]);
                break;
            case 'add':
            case 'rename':
                if (!$name || mb_strlen($name)>80) fail(400,'Enter a subject of up to 80 characters.');
                $changed=$action==='add' ? query('INSERT INTO categories(name) VALUES (?)',[$name])
                    : query('UPDATE categories SET name=? WHERE id=?',[$name,$id]);
                break;
            case 'delete':
                $changed=query('DELETE FROM categories WHERE id=? AND NOT EXISTS (SELECT 1 FROM courses WHERE category_id=?)',[$id,$id]);
                break;
            case 'coupon':
                $code=strtoupper(post('code'));
                $percent=filter_var(post('percent'),FILTER_VALIDATE_INT);
                if (!preg_match('/^[A-Z0-9_-]{3,24}$/D',$code) || $percent<1 || $percent>100) fail(400,'Invalid discount.');
                $changed=query('INSERT INTO coupons(code,percent_off) VALUES(?,?)',[$code,$percent]);
                break;
            case 'toggle':
                $changed=query('UPDATE coupons SET active=1-active WHERE code=?',[post('code')]);
                break;
            default: fail(400,'Unknown action.');
        }
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0)!==1062) throw $e;
        go($url,'This name or code already exists.');
    }
    go($url,$changed->rowCount()?'Changes saved.':'No changes made.');
}
workspace('Administration',$user);
?>
<h1>Administration</h1>
<p><?= query('SELECT COUNT(*) FROM users')->fetchColumn() ?> accounts ·
<?= query("SELECT COUNT(*) FROM courses WHERE status='published'")->fetchColumn() ?> published listings ·
<?= query('SELECT COUNT(*) FROM purchases')->fetchColumn() ?> enrollments ·
<?= money((int)query('SELECT SUM(price_paid)*100 FROM purchases')->fetchColumn()) ?> simulated sales</p>
<div class="row"><?php foreach ($tabs as $slug=>$label): ?>
<a class="button <?= $slug===$tab?'':'quiet' ?>" href="?tab=<?= $slug ?>"><?= $label ?></a>
<?php endforeach ?></div>
<section class="panel"><h2><?= $tabs[$tab] ?></h2>
<?php if ($tab==='people'):
$q=is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$filter=$_GET['state'] ?? '';
if (!in_array($filter,['','0','1'],true)) fail(400,'Invalid status.'); ?>
<form class="row"><input type="hidden" name="tab" value="people">
<input class="grow" type="search" aria-label="Search accounts" placeholder="Name or email" name="q" value="<?= esc($q) ?>">
<select class="grow" name="state" aria-label="Account status"><option value="">All accounts</option>
<option value="0" <?= $filter==='0'?'selected':'' ?>>Active</option>
<option value="1" <?= $filter==='1'?'selected':'' ?>>Suspended</option></select><button>Search</button></form>
<?php foreach (query("SELECT u.id,u.name,u.email,u.suspended,a.user_id admin FROM users u LEFT JOIN admins a ON a.user_id=u.id
    WHERE LOCATE(?,CONCAT(u.name,' ',u.email))>0 AND (?='' OR u.suspended=?) ORDER BY u.id DESC",[$q,$filter,$filter]) as $u): ?>
<form class="row" method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $u['id'] ?>">
<div class="grow"><?= esc($u['name']) ?><br><small><?= esc($u['email']) ?></small></div>
<?php if ($u['admin']): ?>Admin<?php elseif ($u['suspended']): ?>Suspended <button name="action" value="reactivate">Reactivate</button>
<?php else: ?><button name="action" class="danger" value="suspend">Suspend</button><?php endif ?></form>
<?php endforeach ?>
<?php elseif ($tab==='categories'): ?>
<form class="row" method="post"><?= csrf() ?><input class="grow" required maxlength="80" name="name" aria-label="New subject"><button name="action" value="add">Add subject</button></form>
<?php foreach (query('SELECT k.*,COUNT(c.id) uses_count FROM categories k LEFT JOIN courses c ON c.category_id=k.id GROUP BY k.id ORDER BY k.name') as $k): ?>
<form class="row" method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>">
<input class="grow" aria-label="Subject name" name="name" value="<?= esc($k['name']) ?>" required maxlength="80">
<button name="action" class="quiet" value="rename">Rename</button>
<?php if (!$k['uses_count']): ?><button name="action" class="danger" value="delete">Delete unused</button><?php endif ?></form>
<?php endforeach ?>
<?php elseif ($tab==='transactions'): ?>
<?php foreach (query('SELECT p.*,u.name,c.title FROM purchases p JOIN users u ON p.buyer_id=u.id JOIN courses c ON c.id=p.course_id ORDER BY purchased_at DESC') as $p): ?>
<article class="row"><div class="grow"><?= esc($p['title_at_purchase'] ?? $p['title']) ?><br>
<small><?= esc($p['name']) ?> · <?= $p['purchased_at'] ?> · <?= esc($p['receipt'] ?? 'Legacy purchase') ?></small></div>$<?= $p['price_paid'] ?></article>
<?php endforeach ?>
<?php elseif ($tab==='coupons'): ?>
<p>Discounts apply to every course until disabled. A 100% discount makes enrollment free.</p>
<form method="post" class="row"><?= csrf() ?><label class="grow">Code<input name="code" required pattern="[A-Za-z0-9_\-]{3,24}"></label>
<label>Percent off<input name="percent" type="number" min="1" max="100" required></label><button name="action" value="coupon">Create coupon</button></form>
<?php foreach (query('SELECT * FROM coupons ORDER BY code') as $coupon): ?>
<form class="row" method="post"><?= csrf() ?><input type="hidden" name="code" value="<?= esc($coupon['code']) ?>">
<strong class="grow"><?= esc($coupon['code']) ?> · <?= $coupon['percent_off'] ?>% off</strong>
<button class="quiet" name="action" value="toggle"><?= $coupon['active']?'Disable':'Enable' ?></button></form>
<?php endforeach ?>
<?php else: ?>
<?php foreach (query("SELECT c.title,c.id,c.status,u.name FROM courses c JOIN users u ON u.id=c.seller_id
    WHERE c.status!='draft' ORDER BY c.id DESC") as $course): ?>
<article class="row"><div class="grow"><h3><?= esc($course['title']) ?></h3><?= esc($course['name']) ?> · <?= $course['status'] ?></div>
<details><summary>Moderate</summary><form method="post"><?= csrf() ?>
<?php if ($course['status']==='published'): ?><input type="hidden" name="course" value="<?= $course['id'] ?>">
<button class="danger" name="action" value="archive">Archive listing</button>
<?php else: ?><input type="hidden" name="id" value="<?= $course['id'] ?>"><button name="action" value="restore">Restore as draft</button><?php endif ?></form></details></article>
<?php endforeach ?>
<?php endif ?></section>
<?php endWorkspace(); ?>
