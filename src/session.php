<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';

if (getenv('COURSE_TEST_DB') === '1') header('X-Commons-Test: 1');
session_name(getenv('COURSE_TEST_DB') === '1' ? 'commons_test' : 'commons_v2');
session_start(['use_strict_mode'=>1, 'cookie_httponly'=>true, 'cookie_samesite'=>'Lax',
    'cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
if (isset($_SESSION['last_seen']) && time()-$_SESSION['last_seen']>1800) {
    $_SESSION = ['notice'=>'Your session expired. Sign in again.'];
    session_regenerate_id(true);
}
$_SESSION['last_seen'] = time();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function query(string $sql, array $params = []): PDOStatement {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function esc(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function post(string $key): string {
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}
function fail(int $status, string $message): never {
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    $title=match($status) {403=>'Access denied',404=>'Page not found',429=>'Please wait',default=>'Request failed'};
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">',
        '<title>',$title,'</title><link rel="stylesheet" href="css/workspace.css"><main><section class="panel">',
        '<div class="eyebrow">Course Commons · ',$status,'</div><h1>',$title,'</h1><p>',esc($message),
        '</p><a href="account.php">Return to your account</a></section></main></html>';
    exit;
}
function go(string $page, string $notice = ''): never {
    if ($notice !== '') $_SESSION['notice'] = $notice;
    header('Location: '.$page, true, 303);
    exit;
}
function csrf(): string {
    return '<input type="hidden" name="csrf" value="'.esc($_SESSION['csrf']).'">';
}
function submitted(): bool {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}
if (submitted() && !hash_equals($_SESSION['csrf'], post('csrf'))) {
    fail(403, 'This form expired. Reload the page and try again.');
}
function currentUser(): ?array {
    if (!isset($_SESSION['user_id'])) return null;
    return query('SELECT id,name,email,created_at,avatar IS NOT NULL AS has_avatar,EXISTS(SELECT 1 FROM admins WHERE user_id=users.id) AS admin
                  FROM users WHERE id=? AND suspended=0 AND session_version=?', [$_SESSION['user_id'],$_SESSION['version'] ?? 0])->fetch() ?: null;
}
function requireUser(): array {
    return currentUser() ?? go('account.php', 'Sign in to continue.');
}
