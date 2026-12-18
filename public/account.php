<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
if (submitted() && post('action') === 'logout') {
    $_SESSION = [];
    session_destroy();
    go('account.php');
}
if (currentUser()) go('seller.php');
$register = ($_GET['mode'] ?? '') === 'register';
$error = '';
if (submitted()) {
    $email = strtolower(post('email'));
    $name = post('name');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email)>254) {
        $error = 'Enter a valid email address.';
    } elseif ($register) {
        if ($name === '' || mb_strlen($name)>100 || strlen($password)<8 || strlen($password)>72 || str_contains($password, "\0")) {
            $error = 'Enter your name and a password of 8 to 72 bytes.';
        } else {
            try {
                query('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)',
                    [$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
                $id = (int)db()->lastInsertId();
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062) throw $e;
                $error = 'This email is already registered. Try signing in.';
            }
        }
    } else {
        $key=hash('sha256',$email.'|'.$_SERVER['REMOTE_ADDR']);
        query('DELETE FROM login_limits WHERE started < NOW() - INTERVAL 15 MINUTE');
        if (query('SELECT attempts FROM login_limits WHERE fingerprint=?',[$key])->fetchColumn()>=5) {
            fail(429,'Too many failed sign-ins. Try again in 15 minutes.');
        }
        $row = query('SELECT id,password_hash,session_version FROM users WHERE email=? AND suspended=0',[$email])->fetch();
        if (!$row || !password_verify($password,$row['password_hash'])) {
            query('INSERT INTO login_limits VALUES (?,1,NOW()) ON DUPLICATE KEY UPDATE attempts=attempts+1',[$key]);
            $error = 'Incorrect email or password.';
        } else {
            query('DELETE FROM login_limits WHERE fingerprint=?',[$key]);
            $id=$row['id'];
        }
    }
    if (isset($id)) {
        session_regenerate_id(true);
        $_SESSION = ['user_id'=>$id,'version'=>$row['session_version'] ?? 0,'csrf'=>bin2hex(random_bytes(32))];
        go('seller.php');
    }
}
$title = $register ? 'Create account' : 'Sign in';
workspace($title);
?>
<section class="panel auth">
<div class="eyebrow">Student marketplace</div>
<h1><?= $register ? 'Join Course Commons' : 'Welcome back' ?></h1>
<p>Share your courses and learn from other students with one account.</p>
<?php if ($error): ?><p role="alert"><?= esc($error) ?></p><?php endif ?>
<form method="post" class="stack">
<?= csrf() ?>
<?php if ($register): ?><label>Full name<input name="name" autocomplete="name" maxlength="100" required value="<?= esc(post('name')) ?>"></label><?php endif ?>
<label>Email<input name="email" type="email" autocomplete="email" required value="<?= esc(post('email')) ?>"></label>
<label>Password<input name="password" type="password" autocomplete="<?= $register?'new':'current' ?>-password" <?= $register?'minlength="8"':'' ?> required></label>
<button><?= $title ?></button>
<a href="account.php<?= $register?'':'?mode=register' ?>"><?= $register?'Already registered? Sign in':'Create an account' ?></a>
</form></section>
<?php endWorkspace(); ?>
