<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../src/database.php';
$db = db();
$db->beginTransaction();
if ($db->query('SELECT 1 FROM users LIMIT 1')->fetchColumn()) {
    $db->rollBack();
    exit("Existing accounts found. No sample data added.\n");
}
$account = $db->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
$account->execute(['Maya Chen', 'maya@example.test', password_hash('DemoMaya42!', PASSWORD_DEFAULT)]);
$seller = $db->lastInsertId();
$account->execute(['Sam Lee', 'sam@example.test', password_hash('DemoSam42!', PASSWORD_DEFAULT)]);

$category = $db->prepare('INSERT INTO categories (name) VALUES (?)');
$course = $db->prepare('INSERT INTO courses (seller_id, category_id, title, description, price, status) VALUES (?, ?, ?, ?, ?, ?)');
$lesson = $db->prepare('INSERT INTO materials (course_id, title, kind, content, is_preview, position) VALUES (?, ?, ?, ?, ?, ?)');
$samples = [
    ['Programming', 'Java for Beginners', 'Trace loops and write small Java programs for your first lab.', '7.00',
     'What does for (int i = 1; i < 4; i++) { System.out.print(i); } print?',
     'It prints 123. Change the condition to i <= 4 and trace each iteration in a table.'],
    ['Design', 'Responsive CSS Grid', 'Build a study planner that fits a phone or laptop.', '6.50',
     'Sketch a three-column timetable. Which items should stack first on a phone?',
     'Use grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)). Test at 360px and 1024px.'],
    ['Mathematics', 'Probability Practice', 'Solve independent event problems with tree diagrams.', '5.00',
     'Flip a fair coin twice. List all possible ordered outcomes.',
     'HH, HT, TH and TT are equally likely. Exactly one head occurs in two cases out of four.'],
];
foreach ($samples as [$subject, $title, $description, $price, $preview, $notes]) {
    $category->execute([$subject]);
    $course->execute([$seller, $db->lastInsertId(), $title, $description, $price, 'published']);
    $id = $db->lastInsertId();
    $lesson->execute([$id, 'Try an exercise', 'exercise', $preview, 1, 1]);
    $lesson->execute([$id, 'Solution and practice', 'notes', $notes, 0, 2]);
}
$course->execute([$seller,  $db->query('SELECT MIN(id) FROM categories')->fetchColumn(), 'Unpublished practice draft', 'For testing catalog visibility.', '3.00', 'draft']);
$db->commit();
echo "Demo accounts and courses created.\n";
