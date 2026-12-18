<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
$user = requireUser();
$id = $user['id'];
$filter = $_GET['status'] ?? '';
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$states = [''=>'Active','published'=>'Published','draft'=>'Drafts','archived'=>'Archived'];
if (!is_string($filter) || !isset($states[$filter])) fail(400,'Invalid status.');
if (submitted()) {
    $course=(int)post('course');
    if (post('action')==='restore') {
        $change=query("UPDATE courses SET status='draft' WHERE id=? AND seller_id=? AND status='archived' AND moderated=0",[$course,$id]);
    } elseif (post('action')==='copy') {
        $change=query("INSERT INTO courses (seller_id,category_id,title,description,price)
            SELECT seller_id,category_id,LEFT(CONCAT('Copy of ',title),150),description,price FROM courses
            WHERE id=? AND seller_id=? AND status!='archived'",[$course,$id]);
    } else fail(400,'Unknown action.');
    if (!$change->rowCount()) fail(403,'Cannot change this listing.');
    go('seller.php?status=draft',post('action')==='copy'?'Listing details copied to a new draft.':'Restored as a draft.');
}
$totals = query('SELECT COUNT(DISTINCT p.buyer_id) students, COUNT(*) sales, COUNT(DISTINCT p.course_id) sold,
    COALESCE(SUM(p.price_paid)*100,0) revenue FROM purchases p
    JOIN courses c ON c.id=p.course_id WHERE c.seller_id=?',[$id])->fetch();
$rows = query("SELECT c.*,k.name subject,COUNT(p.buyer_id) sales,COALESCE(SUM(p.price_paid)*100,0) revenue
    FROM courses c JOIN categories k ON k.id=c.category_id LEFT JOIN purchases p ON p.course_id=c.id
    WHERE c.seller_id=? AND IF(?='',c.status!='archived',c.status=?) AND LOCATE(?,c.title)>0
    GROUP BY c.id ORDER BY c.id DESC",[$id,$filter,$filter,$search])->fetchAll();
workspace('Dashboard',$user);
if (isset($_SESSION['saved_listing'])) {
    echo '<script src="js/drafts.js" data-clear="'.$id.'-'.(int)$_SESSION['saved_listing'].'"></script>';
    unset($_SESSION['saved_listing']);
}
?>
<section class="hero"><div class="eyebrow">Seller dashboard</div>
<h1>Hi, <?= esc(explode(' ', $user['name'])[0]) ?>!</h1>
<p><?= $totals['students'] ?> unique students across your courses</p>
<a class="button" href="listing.php">＋ New course</a> <a class="button" href="sales.php">Sales reports</a></section>
<section class="stats" aria-label="All-time sales including archived courses">
<?php foreach (['Simulated revenue'=>money((int)$totals['revenue']),'Total sales'=>$totals['sales'],'Courses sold'=>$totals['sold']] as $label=>$value): ?>
<div class="panel"><small><?= $label ?></small><strong><?= $value ?></strong></div>
<?php endforeach ?></section>
<div class="heading"><h2>Your courses</h2><span><?= count($rows) ?> listings</span></div>
<section class="panel">
<form class="row filters" method="get">
<input type="search" aria-label="Search listings" placeholder="Search titles" name="q" value="<?= esc($search) ?>">
<select name="status" aria-label="Listing status"><?php foreach ($states as $key=>$label): ?>
<option value="<?= $key ?>" <?= $key===$filter?'selected':'' ?>><?= $label ?></option><?php endforeach ?></select><button>Filter</button></form>
<?php if (!$rows): ?><p>No matching listings.</p><?php endif ?>
<?php foreach ($rows as $c): ?>
<article class="row">
<div class="grow"><small><?= esc($c['subject']) ?> · $<?= esc($c['price']) ?></small>
<h3><?= esc($c['title']) ?></h3></div>
<span class="badge <?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span>
<div><?= $c['sales'] ?> sold · <?= money((int)$c['revenue']) ?></div>
<form method="post"><?= csrf() ?><input type="hidden" name="course" value="<?= $c['id'] ?>">
<?php if ($filter==='archived'): ?>
<?php if ($c['moderated']): ?>Admin review required<?php else: ?><button name="action" value="restore">Restore draft</button><?php endif ?>
<?php else: ?>
<a class="button quiet" href="materials.php?course=<?= $c['id'] ?>">Lessons</a>
<button class="quiet" name="action" value="copy">Copy details</button>
<a class="button quiet" href="listing.php?id=<?= $c['id'] ?>">Edit</a><?php endif ?></form>
</article>
<?php endforeach ?></section>
<?php endWorkspace(); ?>
