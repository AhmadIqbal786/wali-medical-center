<?php

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$requestPath = is_string($requestPath) && $requestPath !== '' ? $requestPath : '/';
$publicDir = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? (__DIR__ . '/public')));
$target = $publicDir !== false ? realpath($publicDir . $requestPath) : false;

if ($requestPath !== '/' && $publicDir !== false && $target !== false && is_file($target)) {
    $relative = str_replace('\\', '/', $target);
    $base = rtrim(str_replace('\\', '/', $publicDir), '/') . '/';
    if (strpos($relative, $base) === 0 && strtolower(pathinfo($target, PATHINFO_EXTENSION)) !== 'php') {
        return false;
    }
}

require __DIR__ . '/index.php';
