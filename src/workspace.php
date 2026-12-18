<?php
require_once __DIR__.'/session.php';

function workspace(string $title, ?array $user = null): void {
    $notice = $_SESSION['notice'] ?? '';
    unset($_SESSION['notice']);
    $links = [];
    if (is_file(__DIR__.'/../public/index.php')) $links['index.php']='Catalog';
    if ($user) {
        $links['seller.php']='Dashboard';
        $links['cart.php']='Cart';
        $links['orders.php']='Purchases';
        if (is_file(__DIR__.'/../public/library.php')) $links['library.php']='Library';
        $links['profile.php']='Profile';
        if ($user['admin']) $links['admin.php']='Admin';
    }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= esc($title) ?> · Course Commons</title>
<link rel="stylesheet" href="css/workspace.css">
<?php $style = basename($_SERVER['SCRIPT_NAME'],'.php');
if (is_file(__DIR__.'/../public/css/'.$style.'.css')): ?>
<link rel="stylesheet" href="css/<?= esc($style) ?>.css">
<?php endif ?>
</head><body>
<header><nav><a class="brand" href="<?= $user?'seller':'account' ?>.php"><span>✦</span> Course Commons</a>
<?php foreach ($links as $url=>$label): ?>
<a href="<?= $url ?>" <?= basename($_SERVER['SCRIPT_NAME'])===$url?'aria-current="page"':'' ?>><?= $label ?></a>
<?php endforeach ?>
<?php if ($user): ?><form action="account.php" method="post"><?= csrf() ?><button class="quiet" name="action" value="logout">Sign out</button></form><?php endif ?>
</nav></header><main>
<?php if ($notice): ?><p role="status"><?= esc($notice) ?></p><?php endif ?>
<?php }
function endWorkspace(): void { echo '</main></body></html>'; }
function money(int $cents): string { return '$'.number_format($cents/100,2); }
