<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
$user=requireUser();
$order=$_GET['order'] ?? '';
$course=filter_input(INPUT_GET,'course',FILTER_VALIDATE_INT);
if (!is_string($order) || (!preg_match('/^[A-F0-9]{16}$/D',$order) && !($course && !$order))) fail(404,'Invalid order.');
$items=query('SELECT p.*,c.title FROM purchases p JOIN courses c ON p.course_id=c.id WHERE p.buyer_id=? AND '.
    ($order?'p.receipt=?':'p.receipt IS NULL AND p.course_id=?'),[$user['id'],$order ?: $course])->fetchAll();
if (!$items) fail(404,'Receipt not found.');
$first=$items[0];
workspace('Order receipt',$user);
?>
<section class="panel receipt"><div class="eyebrow">Course Commons · Simulated checkout</div>
<h1>Order receipt</h1>
<p>#<?= esc($order ?: 'L-'.$user['id'].'-'.$course) ?> · <?= $first['purchased_at'] ?></p>
<p><?= esc($user['name']) ?> · <?= esc($user['email']) ?></p>
<?php $total=0; foreach ($items as $item):
$total+=(int)round(100*(float)$item['price_paid']); ?>
<div class="row"><strong class="grow"><?= esc($item['title_at_purchase'] ?? $item['title']) ?></strong>
<?php if ($item['discount_code']): ?><s>$<?= $item['original_price'] ?></s> <?= esc($item['discount_code']) ?><?php endif ?>
$<?= $item['price_paid'] ?></div>
<?php endforeach ?>
<div class="heading"><h2>Total (USD)</h2><strong><?= money($total) ?></strong></div>
<p>For demonstration only. No money was collected.</p>
<div class="row actions"><button onclick="window.print()">Print receipt</button><a href="orders.php">View purchases</a></div>
</section>
<?php endWorkspace(); ?>
