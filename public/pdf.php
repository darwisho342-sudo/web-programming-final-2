<?php
declare(strict_types=1);
require_once __DIR__.'/../src/materials.php';
$item=accessibleMaterial((int)($_GET['id'] ?? 0));
$path=pdfPath($item['file_path']);
if ($item['kind']!=='pdf' || !$path || !is_file($path)) fail(404,'PDF unavailable.');
session_write_close();
header('Content-Type: application/pdf');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Length: '.filesize($path));
header('Content-Disposition: '.(isset($_GET['download'])?'attachment':'inline').'; filename="lesson-'.$item['id'].'.pdf"');
readfile($path);
