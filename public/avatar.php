<?php
require_once __DIR__.'/../src/session.php';
$user=requireUser();
$image=query('SELECT avatar FROM users WHERE id=?',[$user['id']])->fetchColumn();
if (!$image) fail(404,'No profile picture.');
header('Content-Type: '.getimagesizefromstring($image)['mime']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $image;
