<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
$user=requireUser();
$periods=['day'=>['Daily','%Y-%m-%d',14],'week'=>['Weekly','%x-W%v',12],'month'=>['Monthly','%Y-%m',12]];
$period=isset($periods[(string)($_GET['period'] ?? '')]) ? $_GET['period'] : 'day';
[$label,$format,$count]=$periods[$period];
$today=new DateTimeImmutable(query('SELECT CURDATE()')->fetchColumn());
$anchor=match($period){
    'month'=>$today->modify('first day of this month'),
    'week'=>$today->modify('monday this week'),
    default=>$today
};
$first=$anchor->modify('-'.($count-1).' '.$period);
$series=[];
for ($date=$first;$date<=$anchor;$date=$date->modify("+1 $period")) {
    $series[$date->format(match($period){'day'=>'Y-m-d','week'=>'o-\WW',default=>'Y-m'})]=0;
}
$rows=query("SELECT p.course_id, c.title, u.name, p.purchased_at, p.price_paid, p.price_paid*100 cents,
    DATE_FORMAT(p.purchased_at,'$format') bucket FROM purchases p JOIN users u ON p.buyer_id=u.id
    JOIN courses c ON c.id=p.course_id WHERE c.seller_id=? AND p.purchased_at>=? ORDER BY p.purchased_at DESC",
    [$user['id'],$first->format('Y-m-d')]);
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=sales-$period.csv");
    $out=fopen('php://output','w');
    fputcsv($out,['Purchased','Course','Paid USD'],',','"','');
    foreach ($rows as $r) {
        $title=preg_match('/^[\s=+@-]/u',$r['title']) ? "'".$r['title'] : $r['title'];
        fputcsv($out,[$r['purchased_at'],$title,$r['price_paid']],',','"','');
    }
    exit;
}
$top=$recent=[];
foreach ($rows as $row) {
    $series[$row['bucket']]+=(int)$row['cents'];
    $key=$row['course_id'];
    $top[$key] ??= ['title'=>$row['title'],'sold'=>0];
    $top[$key]['sold']++;
    if (count($recent)<10) $recent[]=$row;
}
usort($top,fn($a,$b)=>$b['sold']<=>$a['sold']);
$max=max(1,max($series));
workspace('Sales reports',$user);
?>
<a href="seller.php">← Dashboard</a>
<div class="heading"><h1>Sales reports</h1><a class="button quiet" href="?period=<?= $period ?>&amp;csv=1">Download CSV</a></div>
<section class="panel">
<div class="row"><div class="grow"><small>Simulated revenue since <?= $first->format('M j, Y') ?></small><h2><?= money(array_sum($series)) ?></h2></div>
<?php foreach ($periods as $key=>$p): ?><a class="button <?= $key===$period?'':'quiet' ?>" href="?period=<?= $key ?>"><?= $p[0] ?></a><?php endforeach ?></div>
<div class="chart">
<?php foreach ($series as $bucket=>$amount): ?>
<div class="bar" tabindex="0" aria-label="<?= $bucket ?> <?= money($amount) ?>">
<span><?= $bucket ?> · <?= money($amount) ?></span><i style="height:<?= 2+96*$amount/$max ?>%"></i>
<small><?= substr($bucket,-2) ?></small></div>
<?php endforeach ?></div>
<small><?= $label ?> totals · Select a bar to see its date and revenue.</small>
</section>
<div class="reports">
<section class="panel"><h2>Best sellers</h2>
<?php if (!$top): ?><p>No sales in this period.</p><?php endif ?>
<?php foreach (array_slice($top,0,5) as $c): ?><div class="row"><strong class="grow"><?= esc($c['title']) ?></strong><?= $c['sold'] ?> sold</div><?php endforeach ?>
</section>
<section class="panel"><h2>Recent sales</h2>
<?php if (!$recent): ?><p>New purchases will appear here.</p><?php endif ?>
<?php foreach ($recent as $r): ?><div class="row"><div class="grow"><?= esc($r['title']) ?><br><small><?= esc($r['name']) ?> · <?= esc($r['purchased_at']) ?></small></div>$<?= $r['price_paid'] ?></div><?php endforeach ?>
</section></div>
<?php endWorkspace(); ?>
