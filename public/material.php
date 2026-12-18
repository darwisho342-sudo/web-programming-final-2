<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
require_once __DIR__.'/../src/materials.php';
$item=accessibleMaterial((int)($_GET['id'] ?? 0));
$user=currentUser();
$course=$item['course_id'];
$owner=$user && query('SELECT 1 FROM courses WHERE id=? AND seller_id=?',[$course,$user['id']])->fetchColumn();
$buyer=$user && query('SELECT 1 FROM purchases WHERE course_id=? AND buyer_id=?',[$course,$user['id']])->fetchColumn();
workspace($item['title'],$user);
?>
<article class="panel viewer"><div class="eyebrow"><?= $item['is_preview']?'Preview':'Lesson' ?> · <?= TYPES[$item['kind']] ?></div>
<h1><?= esc($item['title']) ?></h1><p><?= esc($item['course']) ?></p>
<?php renderLesson($item); ?>
<div class="row">
<?php if ($owner): ?><a href="materials.php?course=<?= $course ?>">← Manage lessons</a>
<?php elseif ($buyer): ?><a class="button" href="learning.php?course=<?= $course ?>&amp;lesson=<?= $item['id'] ?>">Continue learning</a>
<?php elseif ($user): ?><form method="post" action="cart.php"><?= csrf() ?><input type="hidden" name="course" value="<?= $course ?>"><button name="action" value="add">Add to cart</button></form>
<?php else: ?><a class="button" href="account.php">Sign in to enroll</a><?php endif ?>
<?php if (is_file(__DIR__.'/course.php')): ?><a href="course.php?id=<?= $course ?>">Course details</a><?php endif ?>
</div></article>
<?php endWorkspace(); ?>
