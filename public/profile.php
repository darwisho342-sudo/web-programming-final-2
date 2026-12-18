<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
$user = requireUser();
$error = '';
if (submitted()) {
    $password = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
    $hash = query('SELECT password_hash FROM users WHERE id=?',[$user['id']])->fetchColumn();
    if (post('action')==='password') {
        $new = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (!password_verify($password,$hash)) $error='Incorrect current password.';
        elseif (strlen($new)<8 || strlen($new)>72 || str_contains($new,"\0") || $new!==($_POST['confirm'] ?? null)) {
            $error='Enter matching passwords of 8 to 72 bytes.';
        } else {
            query('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?',
                [password_hash($new,PASSWORD_DEFAULT),$user['id']]);
            $_SESSION['version']=($_SESSION['version'] ?? 0)+1;
            session_regenerate_id(true);
            $_SESSION['csrf']=bin2hex(random_bytes(32));
            go('profile.php','Password updated. Other sessions have been signed out.');
        }
    } elseif (post('action')==='profile') {
        $name=post('name');
        $email=strtolower(post('email'));
        if (!$name || mb_strlen($name)>100 || strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
            $error='Enter a valid name and email.';
        } elseif ($email!==$user['email'] && !password_verify($password,$hash)) {
            $error='Enter your current password to change your email.';
        }
        $values=[$name,$email];
        $photo=post('remove') ? ',avatar=NULL' : '';
        $file=$_FILES['photo'] ?? null;
        if ($file && $file['error']!==UPLOAD_ERR_NO_FILE) {
            $info=$file['error']===UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
            if (!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG],true) ||
                $file['size']>1048576 || max($info[0],$info[1])>3000) {
                $error='Choose a PNG or JPEG up to 1 MB and 3000 pixels per side.';
            } else {
                $values[]=file_get_contents($file['tmp_name']);
                $photo=',avatar=?';
            }
        }
        if (!$error) {
            try {
                query("UPDATE users SET name=?,email=?$photo WHERE id=?",[...$values,$user['id']]);
                go('profile.php','Profile saved.');
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0)!==1062) throw $e;
                $error='That email is already registered.';
            }
        }
    } else fail(400,'Unknown action.');
}
workspace('My profile',$user);
?>
<div class="row">
<?php if ($user['has_avatar']): ?><img class="avatar" src="avatar.php" alt="Your profile photo">
<?php else: ?><span class="avatar"><?= esc(mb_strtoupper(mb_substr($user['name'],0,1))) ?></span><?php endif ?>
<div><h1><?= esc($user['name']) ?></h1><small>Member since <?= date('F j, Y',strtotime($user['created_at'])) ?></small></div></div>
<?php if ($error): ?><p role="alert"><?= esc($error) ?></p><?php endif ?>
<div class="settings">
<form class="panel stack" method="post" enctype="multipart/form-data"><?= csrf() ?>
<h2>Personal details</h2>
<label>Display name<input required name="name" maxlength="100" value="<?= esc($user['name']) ?>"></label>
<label>Email<input required type="email" name="email" value="<?= esc($user['email']) ?>"></label>
<label>Current password for email changes<input type="password" autocomplete="current-password" name="current"></label>
<label>Profile photo <small>PNG or JPEG · Up to 1 MB</small><input type="file" name="photo" accept="image/png,image/jpeg"></label>
<?php if ($user['has_avatar']): ?><label class="row"><input type="checkbox" name="remove" value="1"> Remove photo</label><?php endif ?>
<button name="action" value="profile">Save details</button></form>
<form class="panel stack" method="post"><?= csrf() ?><h2>Change password</h2>
<label>Current password<input type="password" required name="current" autocomplete="current-password"></label>
<label>New password<input required type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password"></label>
<meter min="0" max="4" value="0" aria-label="Password strength"></meter>
<label>Confirm password<input type="password" required name="confirm" autocomplete="new-password"></label>
<button name="action" value="password">Update password</button></form></div>
<script src="js/profile.js"></script>
<?php endWorkspace(); ?>
