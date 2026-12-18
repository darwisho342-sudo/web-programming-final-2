<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
$user = requireUser();
if (!$user['admin']) fail(403,'Administrator access required.');
if (submitted()) {
    if (post('action') !== 'archive') fail(400,'Unknown action.');
    query("UPDATE courses SET status='archived' WHERE id=? AND status='published'",[(int)post('course')]);
    go('admin.php','Listing removed from the catalog.');
}
workspace('Administration',$user);
?>
<h1>Administration</h1>
<p><?= query('SELECT COUNT(*) FROM users')->fetchColumn() ?> accounts ·
<?= query('SELECT COUNT(*) FROM purchases')->fetchColumn() ?> purchases</p>
<h2>Published courses</h2>
<section class="panel">
<?php foreach (query("SELECT c.title,c.id,u.name FROM courses c JOIN users u ON u.id=c.seller_id
    WHERE c.status='published' ORDER BY c.id DESC") as $course): ?>
<article class="row"><div class="grow"><h3><?= esc($course['title']) ?></h3><?= esc($course['name']) ?></div>
<details><summary>Moderate</summary><form method="post"><?= csrf() ?><input type="hidden" name="course" value="<?= $course['id'] ?>">
<button class="danger" name="action" value="archive">Archive listing</button></form></details></article>
<?php endforeach ?></section>
<?php endWorkspace(); ?>
