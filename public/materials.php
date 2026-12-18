<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
require_once __DIR__.'/../src/materials.php';
$user=requireUser();
$id=(int)($_GET['course'] ?? 0);
$course=query("SELECT title,status FROM courses WHERE id=? AND seller_id=? AND status!='archived'",[$id,$user['id']])->fetch()
    ?: fail(403,'You cannot manage this course.');
$error='';
if (submitted()) {
    try {
        manageLesson($id,$user['id']);
        go('materials.php?course='.$id,'Course outline updated.');
    } catch (DomainException $e) { $error=$e->getMessage(); }
}
$lessons=query('SELECT * FROM materials WHERE course_id=? ORDER BY position,id',[$id])->fetchAll();
$edit=(int)($_GET['edit'] ?? 0);
$form=['kind'=>'notes','title'=>'','content'=>'','is_preview'=>0];
if ($edit) {
    $index=array_search($edit,array_column($lessons,'id'),true);
    if ($index===false) fail(404,'Unknown lesson.');
    $form=$lessons[$index];
}
if ($error && post('action')==='save') {
    foreach (['kind','title','content'] as $key) $form[$key]=post($key);
    $form['is_preview']=post('preview');
}
workspace('Manage lessons',$user);
?>
<a href="seller.php">← Dashboard</a>
<div class="heading"><h1><?= esc($course['title']) ?></h1><a href="listing.php?id=<?= $id ?>">Edit listing</a></div>
<div class="builder">
<section class="panel">
<div class="eyebrow"><?= esc($course['status']) ?> · <?= count($lessons) ?> lessons</div>
<h2>Course outline</h2>
<?php if (!$lessons): ?><p>Add your first lesson to get started.</p><?php endif ?>
<?php foreach ($lessons as $n=>$lesson): ?>
<article class="lesson">
<small><?= $n+1 ?> · <?= TYPES[$lesson['kind']] ?> · <?= $lesson['is_preview']?'Free preview':'Enrolled only' ?></small>
<h3><a href="material.php?id=<?= $lesson['id'] ?>"><?= esc($lesson['title']) ?></a></h3>
<form class="row" method="post" action="?course=<?= $id ?>"><?= csrf() ?>
<input type="hidden" name="lesson" value="<?= $lesson['id'] ?>">
<button class="quiet" name="action" value="up" aria-label="Move up" <?= $n===0?'disabled':'' ?>>↑</button>
<button class="quiet" name="action" value="down" aria-label="Move down" <?= $n===count($lessons)-1?'disabled':'' ?>>↓</button>
<a href="?course=<?= $id ?>&amp;edit=<?= $lesson['id'] ?>#editor">Edit</a>
<details><summary>Delete</summary><button class="danger" name="action" value="delete">Confirm deletion</button></details>
</form></article>
<?php endforeach ?>
</section>
<section id="editor" class="panel"><h2><?= $edit?'Edit lesson':'Add a lesson' ?></h2>
<?php if ($error): ?><p role="alert"><?= esc($error) ?></p><?php endif ?>
<form method="post" class="stack" enctype="multipart/form-data"><?= csrf() ?>
<input type="hidden" name="lesson" value="<?= $edit ?>">
<label>Title<input name="title" value="<?= esc($form['title']) ?>" required maxlength="150"></label>
<label>Format<select name="kind"><?php foreach (TYPES as $type=>$label): ?>
<option value="<?= $type ?>" <?= $form['kind']===$type?'selected':'' ?>><?= $label ?></option>
<?php endforeach ?></select></label>
<label id="text"><span>Lesson text or YouTube link</span><textarea name="content" rows="6" maxlength="15000"><?= esc($form['content']) ?></textarea></label>
<label id="file">PDF · Max 10 MB<input type="file" name="file" accept=".pdf,application/pdf">
<?php if ($edit && $lessons[$index]['kind']==='pdf'): ?><small>Leave empty to keep the current PDF.</small><?php endif ?></label>
<label class="preview"><input type="checkbox" name="preview" value="1" <?= $form['is_preview']?'checked':'' ?>>Free preview when published</label>
<button name="action" value="save"><?= $edit?'Save changes':'Add lesson' ?></button>
<?php if ($edit): ?><a href="?course=<?= $id ?>">Cancel edit</a><?php endif ?>
</form></section></div>
<script src="js/materials.js"></script>
<?php endWorkspace(); ?>
