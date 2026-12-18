<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
$user = requireUser();
$id = $user['id'];
$totals = query('SELECT COUNT(*) sales, COUNT(DISTINCT p.course_id) sold,
    COALESCE(SUM(p.price_paid)*100,0) revenue FROM purchases p
    JOIN courses c ON c.id=p.course_id WHERE c.seller_id=?',[$id])->fetch();
$rows = query("SELECT c.*,k.name subject,COUNT(p.buyer_id) sales,COALESCE(SUM(p.price_paid)*100,0) revenue
    FROM courses c JOIN categories k ON k.id=c.category_id LEFT JOIN purchases p ON p.course_id=c.id
    WHERE c.seller_id=? AND c.status!='archived' GROUP BY c.id ORDER BY c.id DESC",[$id])->fetchAll();
workspace('Dashboard',$user);
?>
<section class="hero"><div class="eyebrow">Seller dashboard</div>
<h1>Hi, <?= esc(explode(' ', $user['name'])[0]) ?>!</h1>
<p>Manage your courses and track your sales.</p>
<a class="button" href="listing.php">＋ New course</a></section>
<section class="stats" aria-label="All-time sales including archived courses">
<?php foreach (['Simulated revenue'=>money((int)$totals['revenue']),'Total sales'=>$totals['sales'],'Courses sold'=>$totals['sold']] as $label=>$value): ?>
<div class="panel"><small><?= $label ?></small><strong><?= $value ?></strong></div>
<?php endforeach ?></section>
<div class="heading"><h2>Your courses</h2><span><?= count($rows) ?> listings</span></div>
<section class="panel">
<?php if (!$rows): ?><p>Start with a draft. You can publish it when it’s ready.</p><?php endif ?>
<?php foreach ($rows as $c): ?>
<article class="row">
<div class="grow"><small><?= esc($c['subject']) ?> · $<?= esc($c['price']) ?></small>
<h3><?= esc($c['title']) ?></h3></div>
<span class="badge <?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span>
<div><?= $c['sales'] ?> sold · <?= money((int)$c['revenue']) ?></div>
<a class="button quiet" href="listing.php?id=<?= $c['id'] ?>">Edit</a>
</article>
<?php endforeach ?></section>
<?php endWorkspace(); ?>
