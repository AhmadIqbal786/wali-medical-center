<?php

function load_env_file(string $file): void
{
    if (!is_file($file)) {
        return;
    }
    $text = file_get_contents($file);
    foreach (preg_split('/\r?\n/', $text) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        $index = strpos($line, '=');
        if ($index === false) {
            continue;
        }
        $key = trim(substr($line, 0, $index));
        $value = trim(substr($line, $index + 1));
        $length = strlen($value);
        if ($length >= 2) {
            $first = $value[0];
            $last = $value[$length - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

function env(string $key, string $default = ''): string
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

function config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $root = dirname(__DIR__);
    load_env_file($root . '/.env');
    $config = [
        'root' => $root,
        'siteUrl' => rtrim(env('SITE_URL', 'http://localhost:8000'), '/'),
        'publicDir' => $root . '/public',
        'uploadDir' => $root . '/public/uploads',
        'adminEmail' => env('ADMIN_EMAIL', 'admin@walimedicalcenter.com'),
        'adminPassword' => env('ADMIN_PASSWORD', ''),
        'adminName' => env('ADMIN_NAME', 'Administrator'),
        'sessionDays' => 7,
        'maxUploadBytes' => 8 * 1024 * 1024,
        'timezone' => env('APP_TIMEZONE', 'Asia/Karachi'),
        'db' => [
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'name' => env('DB_NAME', 'wali_medical_center'),
            'user' => env('DB_USER', 'root'),
            'pass' => env('DB_PASS', ''),
        ],
    ];
    return $config;
}
