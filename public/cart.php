<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';
require_once __DIR__.'/../src/checkout.php';
$user = requireUser();
$buyer = $user['id'];
if (submitted()) {
    $course = (int)post('course');
    switch (post('action')) {
        case 'add':
            $added = query("INSERT IGNORE INTO cart_items(buyer_id,course_id)
                SELECT ?,id FROM courses WHERE id=? AND status='published' AND seller_id<>?
                AND NOT EXISTS(SELECT 1 FROM purchases WHERE buyer_id=? AND course_id=?)",
                [$buyer,$course,$buyer,$buyer,$course]);
            go('cart.php',$added->rowCount()?'Added to cart.':'This course cannot be added.');
        case 'remove':
            query('DELETE FROM cart_items WHERE buyer_id=? AND course_id=?',[$buyer,$course]);
            go('cart.php','Course removed.');
        case 'apply':
            $code=strtoupper(post('code'));
            if (!query('SELECT 1 FROM coupons WHERE code=? AND active=1',[$code])->fetchColumn()) {
                go('cart.php','That coupon is invalid or inactive.');
            }
            $_SESSION['coupon']=$code;
            go('cart.php','Coupon applied.');
        case 'clear':
            unset($_SESSION['coupon']);
            go('cart.php','Coupon removed.');
        case 'checkout':
            checkout($buyer,post('version'));
        default: fail(400,'Invalid cart action.');
    }
}
$rows = cartRows($buyer);
$coupon=activeCoupon();
$total=array_sum(array_map(fn($row)=>amountDue($row,$coupon),$rows));
$choices = query("SELECT id,title,price FROM courses c WHERE status='published' AND seller_id<>?
    AND NOT EXISTS(SELECT 1 FROM purchases WHERE buyer_id=? AND course_id=c.id)
    AND NOT EXISTS(SELECT 1 FROM cart_items WHERE buyer_id=? AND course_id=c.id)
    ORDER BY title",[$buyer,$buyer,$buyer])->fetchAll();
workspace('Cart',$user);
?>
<h1>Your cart</h1>
<div class="checkout"><section class="panel"><h2>Courses</h2>
<?php if (!$rows): ?><p>Your cart is empty.</p><?php endif ?>
<?php foreach ($rows as $row): ?>
<article class="row"><div class="grow"><h3><?= esc($row['title']) ?></h3>
<small><?= esc($row['name']) ?></small></div>
<strong><?= $row['available']?'$'.esc($row['price']):'Unavailable' ?></strong>
<form method="post"><?= csrf() ?><input type="hidden" name="course" value="<?= $row['id'] ?>">
<button class="quiet" name="action" value="remove">Remove</button></form></article>
<?php endforeach ?>
<?php if ($choices): ?>
<form method="post" class="stack"><?= csrf() ?><label>Add a course<select name="course" required>
<?php foreach ($choices as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['title']) ?> · $<?= esc($c['price']) ?></option><?php endforeach ?>
</select></label><button class="quiet" name="action" value="add">Add to cart</button></form>
<?php endif ?></section>
<aside class="panel"><h2>Order summary</h2>
<?php if (in_array(0,array_column($rows,'available'))): ?><p>Remove unavailable items before checkout.</p>
<?php else: ?>
<?php if ($rows): ?>
<form method="post" class="stack"><?= csrf() ?>
<?php if ($coupon): ?>
<strong><?= esc($coupon['code']) ?> · <?= $coupon['percent_off'] ?>% off</strong>
<span>Discount −<?= money((int)array_sum(array_column($rows,'cents'))-$total) ?></span>
<button class="quiet" name="action" value="clear">Remove coupon</button>
<?php else: ?>
<label>Coupon code<input name="code" required maxlength="24"></label>
<button class="quiet" name="action" value="apply">Apply coupon</button>
<?php endif ?></form><?php endif ?>
<div class="heading">Total <strong><?= money($total) ?></strong></div>
<p>Simulated checkout. No real payment will be taken.</p>
<form method="post"><?= csrf() ?><input type="hidden" name="version" value="<?= cartVersion($rows,$coupon) ?>">
<button name="action" value="checkout" <?= !$rows?'disabled':'' ?>><?= $rows && !$total?'Enroll for free':'Complete purchase' ?></button></form>
<?php endif ?></aside></div>
<?php endWorkspace(); ?>
