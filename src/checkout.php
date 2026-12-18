<?php
declare(strict_types=1);

function cartRows(int $buyer, bool $lock=false): array {
    return query("SELECT c.id,c.title,c.price,c.price*100 AS cents,u.name,
        (c.status='published' AND c.seller_id<>i.buyer_id AND p.course_id IS NULL) available
        FROM cart_items i JOIN courses c ON c.id=i.course_id JOIN users u ON u.id=c.seller_id
        LEFT JOIN purchases p ON p.course_id=c.id AND p.buyer_id=i.buyer_id
        WHERE i.buyer_id=? ORDER BY c.id".($lock?' FOR UPDATE':''),[$buyer])->fetchAll();
}
function cartVersion(array $rows): string {
    return hash('sha256',serialize($rows));
}
function checkout(int $buyer, string $version): never {
    db()->beginTransaction();
    try {
        $rows = cartRows($buyer,true);
        if (!$rows || in_array(0,array_column($rows,'available')) || !hash_equals(cartVersion($rows),$version)) {
            db()->rollBack();
            go('cart.php','Your cart changed. Review the latest prices and availability.');
        }
        foreach ($rows as $row) {
            query('INSERT INTO purchases (buyer_id,course_id,price_paid) VALUES (?,?,?)',[$buyer,$row['id'],$row['price']]);
        }
        query('DELETE FROM cart_items WHERE buyer_id=?',[$buyer]);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
    go('orders.php','Purchase complete. No real payment was taken.');
}
