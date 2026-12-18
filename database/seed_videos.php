<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require_once __DIR__.'/../src/database.php';

$videos=[
    ['Java for Beginners','Java for loops · Bro Code','Rn16ugyorX0'],
    ['Responsive CSS Grid','CSS Grid in 100 Seconds · Fireship','uuOXPWCh-6o'],
    ['Probability Practice','Introduction to probability · The Organic Chemistry Tutor','SkidyDQuupA'],
];
$db=db();
$db->beginTransaction();
$find=$db->prepare("SELECT c.id FROM courses c JOIN users u ON c.seller_id=u.id
    WHERE u.email='maya@example.test' AND c.title=? AND c.status='published' ORDER BY c.id LIMIT 1 FOR UPDATE");
$add=$db->prepare("INSERT INTO materials(course_id,title,kind,content,is_preview,position)
    SELECT ?,?,'video',?,1,COALESCE(MAX(position),0)+1 FROM materials WHERE course_id=?
    HAVING COUNT(CASE WHEN kind='video' AND content LIKE ? THEN 1 END)=0");
$added=0;
foreach ($videos as [$course,$title,$key]) {
    $find->execute([$course]);
    if ($id=$find->fetchColumn()) {
        $add->execute([$id,$title,'https://www.youtube.com/watch?v='.$key,$id,'%'.$key.'%']);
        $added+=$add->rowCount();
    }
}
$db->commit();
echo "Added $added video previews.\n";
