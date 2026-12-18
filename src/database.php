<?php
declare(strict_types=1);

function db(): PDO
{
    static $connection;
    $database = getenv('COURSE_TEST_DB') === '1' ? 'course_commons_v2_test' : 'course_commons_v2';
    return $connection ??= new PDO(
        "mysql:host=127.0.0.1;dbname={$database};charset=utf8mb4",
        getenv('DB_USER') ?: 'root',
        getenv('DB_PASSWORD') ?: '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}
