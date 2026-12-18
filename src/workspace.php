<?php
require_once __DIR__.'/session.php';

function workspace(string $title, ?array $user = null): void {
    $notice = $_SESSION['notice'] ?? '';
    unset($_SESSION['notice']);
    $catalogUrl = is_file(__DIR__.'/../public/catalog.php') ? 'catalog.php' : 'index.php#course-results';
    $links = ['index.php'=>'Home',$catalogUrl=>'Explore courses'];
    if ($user) {
        if (is_file(__DIR__.'/../public/library.php')) $links['library.php']='My library';
        if (is_file(__DIR__.'/../public/saved.php')) $links['saved.php']='Saved courses';
        $links['seller.php']='Seller dashboard';
        $links['cart.php']='Shopping cart';
        $links['orders.php']='Purchase history';
        if (!empty($user['admin'])) $links['admin.php']='Admin';
        $cartCount = (int)query('SELECT COUNT(*) FROM cart_items WHERE buyer_id=?', [$user['id']])->fetchColumn();
        $savedCount = (int)query('SELECT COUNT(*) FROM saved_courses WHERE user_id=?', [$user['id']])->fetchColumn();
    }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= esc($title) ?> · Course Commons</title>
<script src="js/theme.js"></script>
<link rel="stylesheet" href="css/workspace.css">
<link rel="stylesheet" href="css/app.css">
<?php $style = basename($_SERVER['SCRIPT_NAME'],'.php');
if (is_file(__DIR__.'/../public/css/'.$style.'.css')): ?>
<link rel="stylesheet" href="css/<?= esc($style) ?>.css">
<?php endif ?>
</head><body>
<header class="site-header"><nav class="site-nav" aria-label="Main navigation">
<a class="brand" href="index.php"><span aria-hidden="true">✦</span> Course Commons</a>
<button class="menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="primary-links">☰</button>
<div class="nav-links" id="primary-links">
<?php foreach ($links as $url=>$label):
    $target = basename((string)parse_url($url, PHP_URL_PATH));
    $current = basename($_SERVER['SCRIPT_NAME']) === $target;
    if ($url === 'index.php#course-results' && $current) $current = isset($_GET['q']) || isset($_GET['category']);
    $count = $url === 'cart.php' ? ($cartCount ?? 0) : ($url === 'saved.php' ? ($savedCount ?? 0) : 0);
?>
<a href="<?= $url ?>" <?= $current?'aria-current="page"':'' ?>><?= esc($label) ?><?php if ($count): ?> <span class="nav-count"><?= $count ?></span><?php endif ?></a>
<?php endforeach ?>
<?php if ($user): ?><a class="account-label" href="seller.php" aria-label="Signed in as <?= esc($user['name']) ?>">Hi, <?= esc(explode(' ', $user['name'])[0]) ?></a>
<form action="account.php" method="post"><?= csrf() ?><button class="quiet" name="action" value="logout">Sign out</button></form>
<?php else: ?><a href="account.php" <?= basename($_SERVER['SCRIPT_NAME'])==='account.php'?'aria-current="page"':'' ?>>Login</a><a class="button nav-register" href="account.php?mode=register">Register</a><?php endif ?>
</div>
<button class="theme-toggle" type="button" aria-label="Switch to dark mode" title="Toggle light and dark mode"><span class="theme-icon" aria-hidden="true">☾</span><span class="theme-label">Dark mode</span></button>
</nav></header><main id="main-content">
<?php if ($notice): ?><p role="status"><?= esc($notice) ?></p><?php endif ?>
<?php }
function endWorkspace(): void { echo '</main><footer class="site-footer"><div><a class="brand" href="index.php"><span aria-hidden="true">✦</span> Course Commons</a><p>Learn together. Grow together.</p></div><p>Built by students, for students.</p></footer><script src="js/navigation.js" defer></script></body></html>'; }
function money(int $cents): string { return '$'.number_format($cents/100,2); }
