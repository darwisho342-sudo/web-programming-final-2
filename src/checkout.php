<?php
declare(strict_types=1);

function cartRows(int $buyer, bool $lock=false): array {
    return query("SELECT c.id,c.title,c.price,c.price*100 AS cents,u.name,
        (c.status='published' AND c.seller_id<>i.buyer_id AND p.course_id IS NULL) available
        FROM cart_items i JOIN courses c ON c.id=i.course_id JOIN users u ON u.id=c.seller_id
        LEFT JOIN purchases p ON p.course_id=c.id AND p.buyer_id=i.buyer_id
        WHERE i.buyer_id=? ORDER BY c.id".($lock?' FOR UPDATE':''),[$buyer])->fetchAll();
}
function activeCoupon(bool $lock=false): ?array {
    if (empty($_SESSION['coupon'])) return null;
    return query('SELECT code,percent_off FROM coupons WHERE active=1 AND code=?'.($lock?' FOR UPDATE':''),
        [$_SESSION['coupon']])->fetch() ?: null;
}
function amountDue(array $row, ?array $coupon): int {
    return intdiv((int)$row['cents']*(100-($coupon['percent_off'] ?? 0))+50,100);
}
function cartVersion(array $rows, ?array $coupon): string {
    return hash('sha256',serialize([$rows,$coupon]));
}
function checkout(int $buyer, string $version): never {
    db()->beginTransaction();
    try {
        $rows = cartRows($buyer,true);
        $coupon=activeCoupon(true);
        if (!$rows || in_array(0,array_column($rows,'available')) || !hash_equals(cartVersion($rows,$coupon),$version)) {
            db()->rollBack();
            go('cart.php','Your cart changed. Review the latest prices and availability.');
        }
        $receipt=strtoupper(bin2hex(random_bytes(8)));
        foreach ($rows as $row) {
            $paid=number_format(amountDue($row,$coupon)/100,2,'.','');
            query('INSERT INTO purchases
                (buyer_id,course_id,price_paid,original_price,receipt,title_at_purchase,discount_code)
                VALUES (?,?,?,?,?,?,?)',
                [$buyer,$row['id'],$paid,$row['price'],$receipt,$row['title'],$coupon['code'] ?? null]);
        }
        query('DELETE FROM cart_items WHERE buyer_id=?',[$buyer]);
        db()->commit();
        unset($_SESSION['coupon']);
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
    go('receipt.php?order='.$receipt,'Purchase complete. No real payment was taken.');
}
