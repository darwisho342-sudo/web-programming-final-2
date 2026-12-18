<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';

function libraryCourses(int $buyer): array {
    $courses=query('SELECT c.id,c.title,c.cover_image,u.name instructor,k.name subject,
        COUNT(m.id) total,COUNT(lp.material_id) done
        FROM purchases p JOIN courses c ON p.course_id=c.id JOIN users u ON u.id=c.seller_id
        JOIN categories k ON k.id=c.category_id LEFT JOIN materials m ON m.course_id=c.id
        LEFT JOIN lesson_progress lp ON lp.user_id=p.buyer_id AND lp.material_id=m.id
        WHERE p.buyer_id=? GROUP BY c.id ORDER BY MAX(p.purchased_at) DESC,c.id DESC',[$buyer])->fetchAll();
    foreach ($courses as &$course) {
        $total=(int)$course['total'];
        $done=(int)$course['done'];
        $course['state']=!$done?'new':($done===$total?'complete':'active');
        $course['percent']=$total ? intdiv(100*$done,$total) : 0;
    }
    return $courses;
}

function courseOutline(int $course,int $buyer): array {
    return query('SELECT m.id,m.title,m.kind,lp.material_id IS NOT NULL done
        FROM materials m JOIN purchases p ON p.course_id=m.course_id
        LEFT JOIN lesson_progress lp ON lp.material_id=m.id AND lp.user_id=p.buyer_id
        WHERE p.buyer_id=? AND p.course_id=? ORDER BY m.position,m.id',[$buyer,$course])->fetchAll();
}
function markLesson(int $buyer,int $course,int $lesson,bool $done): void {
    if (!query('SELECT 1 FROM purchases p JOIN materials m ON m.course_id=p.course_id
        WHERE p.buyer_id=? AND p.course_id=? AND m.id=?',[$buyer,$course,$lesson])->fetchColumn()) {
        fail(403,'This lesson is not in your purchases.');
    }
    if ($done) {
        query('INSERT INTO lesson_progress(user_id,material_id) VALUES (?,?)
            ON DUPLICATE KEY UPDATE material_id=VALUES(material_id)',[$buyer,$lesson]);
    } else {
        query('DELETE FROM lesson_progress WHERE user_id=? AND material_id=?',[$buyer,$lesson]);
    }
}
