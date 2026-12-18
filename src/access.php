<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';

function accessibleMaterial(int $id): array {
    $viewer = $_SESSION['user_id'] ?? 0;
    return query("SELECT m.*,c.title AS course FROM materials m JOIN courses c ON c.id=m.course_id
        WHERE m.id=? AND ((c.status='published' AND m.is_preview=1) OR c.seller_id=?
        OR EXISTS(SELECT 1 FROM purchases p WHERE p.course_id=c.id AND p.buyer_id=?))",
        [$id,$viewer,$viewer])->fetch() ?: fail(403,'Material unavailable.');
}
