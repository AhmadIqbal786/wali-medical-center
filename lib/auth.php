<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/http.php';

function create_session(string $adminId): string
{
    $config = config();
    $token = random_token(32);
    $expires = (new DateTimeImmutable('now'))
        ->modify('+' . (int) $config['sessionDays'] . ' days')
        ->format('Y-m-d H:i:s');
    $statement = db()->prepare('INSERT INTO sessions (id, token, admin_id, expires_at, created_at) VALUES (?, ?, ?, ?, ?)');
    $statement->execute([uuid(), $token, $adminId, $expires, now()]);
    set_cookie('wmc_admin', $token, ['maxAge' => (int) $config['sessionDays'] * 24 * 60 * 60, 'secure' => false]);
    return $token;
}

function current_admin(): ?array
{
    $token = cookie_value('wmc_admin');
    if (!$token) {
        return null;
    }
    $statement = db()->prepare('SELECT admin_id FROM sessions WHERE token = ? AND expires_at > ? LIMIT 1');
    $statement->execute([$token, now()]);
    $session = $statement->fetch();
    if (!$session) {
        return null;
    }
    $admin = db()->prepare('SELECT id, email, name FROM admin_users WHERE id = ? LIMIT 1');
    $admin->execute([$session['admin_id']]);
    $row = $admin->fetch();
    return $row ?: null;
}

function destroy_session(): void
{
    $token = cookie_value('wmc_admin');
    if ($token) {
        $statement = db()->prepare('DELETE FROM sessions WHERE token = ?');
        $statement->execute([$token]);
    }
    clear_cookie('wmc_admin');
}

function clean_sessions(): void
{
    $statement = db()->prepare('DELETE FROM sessions WHERE expires_at <= ?');
    $statement->execute([now()]);
}

function login_admin(string $email, string $password): ?array
{
    $statement = db()->prepare('SELECT * FROM admin_users WHERE email = ? LIMIT 1');
    $statement->execute([strtolower(trim($email))]);
    $admin = $statement->fetch();
    if (!$admin || !verify_password($password, $admin['password_hash'])) {
        return null;
    }
    unset($admin['password_hash']);
    return $admin;
}

function login_key(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

function login_allowed(string $key): bool
{
    $statement = db()->prepare('SELECT count, reset_at FROM login_attempts WHERE attempt_key = ? LIMIT 1');
    $statement->execute([$key]);
    $row = $statement->fetch();
    if (!$row) {
        return true;
    }
    if (strtotime($row['reset_at']) < time()) {
        return true;
    }
    return (int) $row['count'] < 6;
}

function login_failed(string $key): void
{
    $statement = db()->prepare('SELECT count, reset_at FROM login_attempts WHERE attempt_key = ? LIMIT 1');
    $statement->execute([$key]);
    $row = $statement->fetch();
    $count = 1;
    if ($row && strtotime($row['reset_at']) >= time()) {
        $count = (int) $row['count'] + 1;
    }
    $reset = (new DateTimeImmutable('now'))->modify('+15 minutes')->format('Y-m-d H:i:s');
    if ($row) {
        $update = db()->prepare('UPDATE login_attempts SET count = ?, reset_at = ? WHERE attempt_key = ?');
        $update->execute([$count, $reset, $key]);
    } else {
        $insert = db()->prepare('INSERT INTO login_attempts (attempt_key, count, reset_at) VALUES (?, ?, ?)');
        $insert->execute([$key, $count, $reset]);
    }
}

function login_succeeded(string $key): void
{
    $statement = db()->prepare('DELETE FROM login_attempts WHERE attempt_key = ?');
    $statement->execute([$key]);
}
