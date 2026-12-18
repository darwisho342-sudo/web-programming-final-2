<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
$user = requireUser();
$id = isset($_GET['id']) ? filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) : 0;
if ($id === false || $id === null || (isset($_GET['id']) && $id<1)) fail(404,'Invalid course.');
$course = ['title'=>'','description'=>'','price'=>'','category_id'=>0,'status'=>'draft'];
if ($id) {
    $course = query("SELECT * FROM courses WHERE id=? AND seller_id=? AND status!='archived'",
        [$id,$user['id']])->fetch() ?: fail(403,'You cannot edit this course.');
}
$categories = query('SELECT id,name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
$error = '';
if (submitted()) {
    $action = post('action');
    if ($action === 'archive' && $id) {
        query("UPDATE courses SET status='archived' WHERE id=? AND seller_id=?",[$id,$user['id']]);
        go('seller.php','Course removed. Existing buyers keep access.');
    }
    if (!in_array($action,['draft','published'],true)) fail(400,'Choose a listing action.');
    foreach (['title','description','price','category_id'] as $field) $course[$field]=post($field);
    if ($course['title']==='' || mb_strlen($course['title'])>150 || $course['description']==='' ||
        mb_strlen($course['description'])>5000 || !isset($categories[$course['category_id']]) ||
        !preg_match('/^\d{1,6}(\.\d{1,2})?$/D',$course['price'])) {
        $error = 'Enter a title, subject, description and a price from 0 to 999999.99.';
    } else {
        $args = [$course['title'],$course['category_id'],$course['description'],$course['price'],$action,$user['id']];
        if ($id) {
            query("UPDATE courses SET title=?,category_id=?,description=?,price=?,status=?
                WHERE seller_id=? AND id=? AND status!='archived'",[...$args,$id]);
        } else {
            query('INSERT INTO courses (title,category_id,description,price,status,seller_id) VALUES (?,?,?,?,?,?)',$args);
        }
        $_SESSION['saved_listing']=$id;
        go('seller.php',$action==='draft'?'Draft saved.':'Course published.');
    }
}
$title = $id ? 'Edit course' : 'New course';
workspace($title,$user);
?>
<section class="panel editor"><a href="seller.php">← Dashboard</a><h1><?= $title ?></h1>
<?php if ($error): ?><p role="alert"><?= esc($error) ?></p><?php endif ?>
<form method="post" class="stack" id="listing" data-draft="<?= $user['id'].'-'.$id ?>"><?= csrf() ?>
<label>Course title<input name="title" maxlength="150" required value="<?= esc($course['title']) ?>"></label>
<label>Subject<select name="category_id" required><option value="">Select a subject</option>
<?php foreach ($categories as $key=>$name): ?>
<option value="<?= $key ?>" <?= $key==(int)$course['category_id']?'selected':'' ?>><?= esc($name) ?></option>
<?php endforeach ?></select></label>
<label>Description<textarea name="description" rows="5" required maxlength="5000"><?= esc($course['description']) ?></textarea></label>
<label>Price (USD)<input type="number" name="price" required min="0" max="999999.99" step="0.01" value="<?= esc($course['price']) ?>"></label>
<details open><summary>Publishing checklist</summary>
<ul id="checklist"><li>Title, subject, description and price</li></ul>
<small><?php if ($id): ?><a href="materials.php?course=<?= $id ?>">Manage lessons and previews</a><?php else: ?>Save a draft first to add lessons and previews.<?php endif ?></small></details>
<small id="backup" aria-live="polite"></small>
<div id="recover" hidden><button type="button" id="restore">Restore unsaved changes</button>
<button type="button" class="quiet" id="discard">Discard backup</button></div>
<div class="row"><button name="action" value="draft" class="quiet"><?= $course['status']==='published'?'Move to draft':'Save draft' ?></button>
<button name="action" value="published"><?= $course['status']==='published'?'Save changes':'Publish' ?></button></div>
</form>
<?php if ($id): ?><details><summary>Remove listing</summary><p>This hides it from the marketplace. Buyers keep their materials.</p>
<form method="post"><?= csrf() ?><button class="danger" name="action" value="archive">Confirm removal</button></form></details><?php endif ?>
</section>
<script src="js/drafts.js"></script>
<?php endWorkspace(); ?>
