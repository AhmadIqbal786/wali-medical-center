<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_encode_safe($value): string
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
}

function str_val($value, string $fallback = ''): string
{
    if ($value === null) {
        return $fallback;
    }
    if (is_array($value)) {
        $value = end($value);
    }
    return trim((string) $value);
}

function nullable_str($value): ?string
{
    $result = str_val($value);
    return $result === '' ? null : $result;
}

function bool_val($value): bool
{
    if (is_array($value)) {
        $value = end($value);
    }
    return $value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'on';
}

function request_header(string $name): string
{
    $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    if (isset($_SERVER[$key])) {
        return (string) $_SERVER[$key];
    }
    if (strtoupper($name) === 'CONTENT_TYPE' && isset($_SERVER['CONTENT_TYPE'])) {
        return (string) $_SERVER['CONTENT_TYPE'];
    }
    return '';
}

function request_method(): string
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
}

function request_path(): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = parse_url($uri, PHP_URL_PATH);
    if ($path === null || $path === false || $path === '') {
        $path = '/';
    }
    $trimmed = rtrim($path, '/');
    return $trimmed === '' ? '/' : $trimmed;
}

function cookie_value(string $name): ?string
{
    return isset($_COOKIE[$name]) ? (string) $_COOKIE[$name] : null;
}

function set_cookie(string $name, string $value, array $options = []): void
{
    $config = config();
    $expires = 0;
    if (array_key_exists('maxAge', $options)) {
        $expires = time() + (int) $options['maxAge'];
    }
    $secure = !empty($options['secure']) || strpos($config['siteUrl'], 'https://') === 0;
    setcookie($name, $value, [
        'expires' => $expires,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[$name] = $value;
}

function clear_cookie(string $name): void
{
    set_cookie($name, '', ['maxAge' => -3600]);
}

function csrf_token(): string
{
    $existing = cookie_value('wmc_csrf');
    if ($existing) {
        return $existing;
    }
    $token = random_token(24);
    set_cookie('wmc_csrf', $token, ['maxAge' => 60 * 60 * 24 * 30, 'secure' => false]);
    return $token;
}

function verify_csrf(array $body): bool
{
    $cookie = cookie_value('wmc_csrf');
    $supplied = $body['_csrf'] ?? request_header('X-CSRF-Token');
    if (is_array($supplied)) {
        $supplied = end($supplied);
    }
    return $cookie !== null && safe_equal($cookie, (string) $supplied);
}

function origin_allowed(): bool
{
    $origin = request_header('Origin');
    if ($origin === '') {
        return true;
    }
    $parsed = parse_url($origin);
    if ($parsed === false || !isset($parsed['host'])) {
        return false;
    }
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $hostName = explode(':', $host)[0];
    $localHost = in_array($hostName, ['localhost', '127.0.0.1'], true);
    $originHost = strtolower($parsed['host']);
    $originAuthority = $originHost . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
    if ($originAuthority === $host) {
        return true;
    }
    return $localHost && in_array($originHost, ['localhost', '127.0.0.1'], true);
}

function request_body(): array
{
    static $body = null;
    if ($body !== null) {
        return $body;
    }
    $method = request_method();
    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        return $body = [];
    }
    $type = request_header('Content-Type');
    if (stripos($type, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            return $body = [];
        }
        $decoded = json_decode($raw, true);
        return $body = is_array($decoded) ? $decoded : [];
    }
    if (!empty($_POST)) {
        return $body = $_POST;
    }
    $raw = file_get_contents('php://input');
    if (is_string($raw) && $raw !== '') {
        $parsed = [];
        parse_str($raw, $parsed);
        return $body = $parsed;
    }
    return $body = [];
}

function effective_method(array $body): string
{
    $original = request_method();
    if ($original !== 'POST') {
        return $original;
    }
    $raw = $body['_method'] ?? request_header('X-Method-Override');
    if (is_array($raw)) {
        $raw = end($raw);
    }
    $override = strtoupper((string) $raw);
    return in_array($override, ['PUT', 'PATCH', 'DELETE'], true) ? $override : $original;
}

function send_response(int $status, string $body, string $contentType = 'text/plain; charset=utf-8'): void
{
    http_response_code($status);
    header('Content-Type: ' . $contentType);
    echo $body;
    exit;
}

function html_response(int $status, string $markup): void
{
    send_response($status, $markup, 'text/html; charset=utf-8');
}

function json_response(int $status, $data): void
{
    send_response($status, json_encode_safe($data), 'application/json; charset=utf-8');
}

function redirect_to(string $location, int $status = 303): void
{
    http_response_code($status);
    header('Location: ' . $location);
    exit;
}

function wants_json(array $body): bool
{
    return stripos(request_header('Accept'), 'application/json') !== false
        || (($body['_format'] ?? '') === 'json');
}

function respond(array $body, string $path, array $data = [], int $status = 200): void
{
    if (wants_json($body)) {
        json_response($status, array_merge(['ok' => true], $data));
        return;
    }
    redirect_to($path);
}

function safe_path($value, string $fallback = '/'): string
{
    $path = (string) ($value ?? '');
    if ($path === '' || $path[0] !== '/' || strpos($path, '//') === 0 || strpos($path, '\\') !== false || strpbrk($path, "\r\n\0") !== false) {
        return $fallback;
    }
    return $path;
}

function query_params(): array
{
    return $_GET;
}

function tjson($value): string
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
}
