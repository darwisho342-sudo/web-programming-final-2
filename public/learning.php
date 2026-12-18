<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
require_once __DIR__.'/../src/materials.php';
require_once __DIR__.'/../src/progress.php';
$user=requireUser();
$id=(int)($_GET['course'] ?? 0);
$title=query('SELECT c.title FROM courses c JOIN purchases p ON p.course_id=c.id
    WHERE c.id=? AND p.buyer_id=?',[$id,$user['id']])->fetchColumn();
if ($title===false) fail(403,'Enroll in this course to access its lessons.');
$url='learning.php?course='.$id;
if (submitted()) {
    $action=post('action');
    if (!in_array($action,['complete','undo'],true)) fail(400,'Choose a progress action.');
    $lesson=(int)post('lesson');
    markLesson($user['id'],$id,$lesson,$action==='complete');
    go($url.'&lesson='.$lesson,'Progress saved.');
}
$outline=courseOutline($id,$user['id']);
$total=count($outline);
if (!$total) go('library.php','No lessons are available yet.');
$done=array_sum(array_column($outline,'done'));
$nextOpen=array_search(0,array_column($outline,'done'));
$index=isset($_GET['lesson']) ? array_search((int)$_GET['lesson'],array_column($outline,'id'),true) : ($nextOpen ?: 0);
if ($index===false) fail(404,'Lesson not found in this course.');
$lesson=$outline[$index];
$item=accessibleMaterial($lesson['id']);
workspace($lesson['title'],$user);
?>
<a href="library.php">← My library</a>
<div class="heading"><h1><?= esc($title) ?></h1><strong><?= $done===$total?'Course complete ✓':intdiv($done*100,$total).'% complete' ?></strong></div>
<div class="classroom">
<aside class="panel outline">
<h2>Course outline</h2><small><?= $done ?> of <?= $total ?> lessons complete</small>
<progress aria-label="Course progress" value="<?= $done ?>" max="<?= $total ?>"></progress>
<div id="lessons">
<?php foreach ($outline as $n=>$entry): ?>
<a href="<?= $url ?>&amp;lesson=<?= $entry['id'] ?>" <?= $n===$index?'aria-current="step"':'' ?>>
<span aria-label="<?= $entry['done']?'Completed':'Lesson '.($n+1) ?>"><?= $entry['done']?'✓':$n+1 ?></span>
<?= esc($entry['title']) ?></a>
<?php endforeach ?></div></aside>
<article class="panel lesson-body">
<div class="eyebrow">Lesson <?= $index+1 ?> · <?= TYPES[$lesson['kind']] ?></div>
<h2><?= esc($lesson['title']) ?></h2>
<?php renderLesson($item); ?>
<form method="post"><?= csrf() ?><input type="hidden" name="lesson" value="<?= $lesson['id'] ?>">
<button class="<?= $lesson['done']?'quiet':'' ?>" name="action" value="<?= $lesson['done']?'undo':'complete' ?>"><?= $lesson['done']?'✓ Mark incomplete':'Mark complete' ?></button></form>
<div class="lesson-nav">
<?php if ($index): ?><a href="<?= $url ?>&amp;lesson=<?= $outline[$index-1]['id'] ?>">← Previous lesson</a><?php endif ?>
<?php if ($index+1<$total): ?><a href="<?= $url ?>&amp;lesson=<?= $outline[$index+1]['id'] ?>">Next lesson →</a>
<?php elseif ($nextOpen!==false && $nextOpen!==$index): ?><a href="<?= $url ?>&amp;lesson=<?= $outline[$nextOpen]['id'] ?>">First unfinished lesson →</a>
<?php else: ?><a href="library.php">My library →</a><?php endif ?>
</div></article></div>
<script src="js/learning.js"></script>
<?php endWorkspace(); ?>
