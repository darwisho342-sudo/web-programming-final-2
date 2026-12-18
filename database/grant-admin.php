<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../src/database.php';
$email = $argv[1] ?? '';
$stmt = db()->prepare('SELECT id,name FROM users WHERE email=?');
$stmt->execute([$email]);
$user = $stmt->fetch();
if (!$user) exit("Register the account first, then supply its email.\n");
db()->prepare('INSERT IGNORE INTO admins(user_id) VALUES (?)')->execute([$user['id']]);
echo "Admin access enabled for ".$user['name'].".\n";
