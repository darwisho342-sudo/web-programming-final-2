<?php
declare(strict_types=1);

function db(): PDO
{
    static $connection;
    return $connection ??= new PDO(
        'mysql:host=127.0.0.1;dbname=course_commons_v2;charset=utf8mb4',
        getenv('DB_USER') ?: 'root',
        getenv('DB_PASSWORD') ?: '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}
