<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
require_once __DIR__.'/../src/access.php';
$item = accessibleMaterial((int)($_GET['id'] ?? 0));
workspace($item['title'],currentUser());
?>
<article class="panel"><div class="eyebrow"><?= esc($item['course']) ?></div>
<h1><?= esc($item['title']) ?></h1><p><?= nl2br(esc($item['content'])) ?></p></article>
<?php endWorkspace(); ?>
