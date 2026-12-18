<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__.'/../src/database.php';
$db = db();
$columns = [
    'courses' => [
        'cover_image' => 'VARCHAR(255) NULL',
    ],
    'materials' => [
        'file_path' => 'VARCHAR(255) NULL',
        'mime_type' => 'VARCHAR(100) NULL',
        'file_size' => 'INT UNSIGNED NULL',
    ],
];

foreach ($columns as $table => $definitions) {
    foreach ($definitions as $column => $definition) {
        $exists = $db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
        $exists->execute([$table, $column]);
        if (!(int)$exists->fetchColumn()) {
            $db->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            echo "Added {$table}.{$column}.\n";
        }
    }
}

$db->exec("CREATE TABLE IF NOT EXISTS saved_courses (
    user_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, course_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
)");
$db->exec("CREATE TABLE IF NOT EXISTS course_reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    body VARCHAR(600) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY one_review_per_buyer (user_id, course_id),
    CONSTRAINT rating_between_one_and_five CHECK (rating BETWEEN 1 AND 5),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
)");
$db->exec("CREATE TABLE IF NOT EXISTS lesson_progress (
    user_id INT UNSIGNED NOT NULL,
    material_id INT UNSIGNED NOT NULL,
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, material_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE
)");

echo "Marketplace migration is up to date. Existing accounts, courses and purchases were preserved.\n";
