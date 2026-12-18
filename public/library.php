<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
require_once __DIR__.'/../src/progress.php';
$user=requireUser();
$courses=libraryCourses($user['id']);
$states=['all'=>'All courses','new'=>'Not started','active'=>'In progress','complete'=>'Completed'];
$status=$_GET['status'] ?? 'all';
if (!is_string($status) || !isset($states[$status])) $status='all';
$q=is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$counts=array_count_values(array_column($courses,'state'));
$counts['all']=count($courses);
$matches=array_filter($courses,fn($c)=>($status==='all' || $c['state']===$status) &&
    mb_stripos($c['title'].' '.$c['instructor'].' '.$c['subject'],$q)!==false);
workspace('My library',$user);
?>
<section class="library-top">
<div><div class="eyebrow">Student space</div><h1>My library</h1>
<p><?= count($courses) ?> enrolled · <?= $counts['complete'] ?? 0 ?> completed</p></div>
<form class="library-search" method="get">
<input type="hidden" name="status" value="<?= $status ?>">
<input aria-label="Search library" type="search" name="q" placeholder="Title, subject or instructor" value="<?= esc($q) ?>">
<button>Search</button></form>
</section>
<div class="row tabs">
<?php foreach ($states as $key=>$label): ?>
<a href="?<?= esc(http_build_query(['status'=>$key,'q'=>$q])) ?>" class="button <?= $status===$key?'':'quiet' ?>" <?= $status===$key?'aria-current="page"':'' ?>><?= $label ?> · <?= $counts[$key] ?? 0 ?></a>
<?php endforeach ?></div>
<?php if (!$courses): ?>
<section class="panel"><h2>Your library is ready</h2><p>After checkout, your courses will appear here.</p>
<a class="button" href="<?= is_file(__DIR__.'/catalog.php')?'catalog.php':'cart.php' ?>">Browse courses</a></section>
<?php elseif (!$matches): ?>
<section class="panel"><h2>No matching courses</h2><a href="library.php">Clear filters</a></section>
<?php else: ?>
<div class="shelf">
<?php foreach ($matches as $c):
$cover=ltrim($c['cover_image'] ?? '','/');
$hasCover=preg_match('~^(?:images/)?[a-zA-Z0-9_/-]+\.(?:jpe?g|png|webp|avif|svg)$~iD',$cover) && is_file(__DIR__.'/'.$cover);
?>
<article class="panel book">
<div class="cover tint-<?= $c['id']%3 ?>">
<?php if ($hasCover): ?><img src="<?= esc($cover) ?>" alt=""><?php else: ?><b aria-hidden="true"><?= esc(mb_substr($c['subject'],0,1)) ?></b><?php endif ?>
<span><?= esc($c['subject']) ?></span></div>
<div class="book-info">
<h2><?= esc($c['title']) ?></h2><p>By <?= esc($c['instructor']) ?></p>
<div class="meter-label"><small><?= $c['done'] ?> of <?= $c['total'] ?> lessons</small><strong><?= $c['percent'] ?>%</strong></div>
<progress value="<?= $c['percent'] ?>" max="100" aria-label="Course progress"></progress>
<?php if ($c['total']): ?>
<a class="button <?= $c['state']==='complete'?'quiet':'' ?>" href="learning.php?course=<?= $c['id'] ?>"><?= match($c['state']){'complete'=>'Review course','active'=>'Continue learning',default=>'Start learning'} ?> →</a>
<?php else: ?><small>Waiting for the first lesson</small><?php endif ?>
</div></article>
<?php endforeach ?></div>
<?php endif ?>
<?php endWorkspace(); ?>
