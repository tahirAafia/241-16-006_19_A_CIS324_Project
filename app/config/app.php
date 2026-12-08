<?php
/**
 * Base URL helper — always points to /.../public
 * Works for pages in public/ and public/admin/
 */
$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
// Strip filename
$dir = dirname($script);
// If we are in /admin, go up one level to public
if (substr($dir, -6) === '/admin') {
    $dir = dirname($dir);
}
$base = rtrim($dir, '/');
if ($base === '/' || $base === '\\' || $base === '.') {
    $base = '';
}
define('BASE_URL', $base);

function url(string $path = ''): string {
    $path = ltrim($path, '/');
    return (BASE_URL === '' ? '' : BASE_URL) . '/' . $path;
}

function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

function e(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}
