<?php

require_once __DIR__ . '/lib/routes.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; connect-src 'self'; frame-src https: http:; font-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
header_remove('X-Powered-By');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
if ($isHttps) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

try {
    handle_request();
} catch (Throwable $error) {
    if (headers_sent()) {
        return;
    }
    $expected = $error instanceof HttpError;
    $status = $expected ? $error->status : 500;
    $message = $expected ? $error->getMessage() : 'An unexpected error occurred';
    if (!$expected) {
        error_log((string) $error);
    }

    $pathname = request_path();
    $wantsJson = wants_json(request_body()) || $pathname === '/api/health';

    if ($wantsJson) {
        json_response($status, ['ok' => false, 'error' => $message]);
    }
    if (strpos($pathname, '/api/auth/login') === 0) {
        redirect_to('/admin/login?error=' . rawurlencode($message), 303);
    }
    if ($status === 401) {
        redirect_to('/admin/login', 303);
    }

    $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    $back = '/';
    if ($referer !== '') {
        $parsed = parse_url($referer);
        if ($parsed !== false) {
            $path = $parsed['path'] ?? '/';
            $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
            $back = safe_path($path . $query, '/');
        }
    }
    $separator = strpos($back, '?') !== false ? '&' : '?';
    redirect_to($back . $separator . 'error=' . rawurlencode($message), 303);
}
