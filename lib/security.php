<?php

function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password(?string $password, ?string $stored): bool
{
    if (!$stored || !is_string($stored)) {
        return false;
    }
    return password_verify((string) $password, $stored);
}

function random_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

function uuid(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function safe_equal(?string $a, ?string $b): bool
{
    return hash_equals((string) $a, (string) $b);
}

function parse_cookies(string $header = ''): array
{
    $result = [];
    foreach (explode(';', $header) as $part) {
        $index = strpos($part, '=');
        if ($index === false) {
            continue;
        }
        $key = trim(substr($part, 0, $index));
        $value = trim(substr($part, $index + 1));
        if ($key === '') {
            continue;
        }
        $result[$key] = urldecode($value);
    }
    return $result;
}
