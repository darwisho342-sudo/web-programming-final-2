<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
$user = requireUser();
$orders = query('SELECT p.*,c.title FROM purchases p JOIN courses c ON c.id=p.course_id
    WHERE buyer_id=? ORDER BY purchased_at DESC',[$user['id']])->fetchAll();
workspace('Purchases',$user);
?>
<h1>Purchase history</h1>
<section class="panel">
<?php if (!$orders): ?><p>No purchases yet. <a href="cart.php">Open cart</a></p><?php endif ?>
<?php foreach ($orders as $order): ?>
<article class="row"><div class="grow"><h3><?= esc($order['title_at_purchase'] ?? $order['title']) ?></h3><small><?= esc($order['purchased_at']) ?></small></div>
<strong>$<?= esc($order['price_paid']) ?></strong>
<a class="button quiet" href="receipt.php?<?= $order['receipt']?'order='.esc($order['receipt']):'course='.$order['course_id'] ?>">Receipt</a>
<details><summary>Materials</summary>
<?php foreach (query('SELECT id,title FROM materials WHERE course_id=? ORDER BY position,id',[$order['course_id']]) as $item): ?>
<p><a href="material.php?id=<?= $item['id'] ?>"><?= esc($item['title']) ?></a></p>
<?php endforeach ?></details></article>
<?php endforeach ?></section>
<?php endWorkspace(); ?>
