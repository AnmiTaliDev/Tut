<?php
// SPDX-License-Identifier: AGPL-3.0-only

function user_rank(?array $user): int
{
    if ($user === null) {
        return 0;
    }
    return ['user' => 1, 'mod' => 2, 'admin' => 3][$user['role']];
}

function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $id = $_SESSION['uid'] ?? null;
    if (!is_int($id) || (defined('TUT_INSTALLER') && !is_installed())) {
        return null;
    }
    $row = db_row('SELECT * FROM users WHERE id = ?', [$id]);
    if ($row === null || $row['banned']) {
        unset($_SESSION['uid']);
        return null;
    }
    $user = $row;
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        redirect(url('login.php?return=' . rawurlencode(basename($_SERVER['SCRIPT_NAME']))));
    }
    return $user;
}

function require_rank(int $rank): array
{
    $user = require_login();
    if (user_rank($user) < $rank) {
        http_response_code(403);
        message_page('Access denied', 'You are not allowed to open this page.', url('index.php'), 'Return to the index');
    }
    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['uid'] = (int) $user['id'];
    db_run('UPDATE users SET last_login = ? WHERE id = ?', [time(), $user['id']]);
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function dummy_hash(): string
{
    static $hash = null;
    if ($hash === null) {
        $hash = password_hash('dummy', PASSWORD_DEFAULT);
    }
    return $hash;
}

function attempts_blocked(string $username): bool
{
    $since = time() - 900;
    if (db_val('SELECT COUNT(*) FROM attempts WHERE ip = ? AND created_at > ?', [client_ip(), $since]) >= 10) {
        return true;
    }
    if ($username === '') {
        return false;
    }
    return db_val('SELECT COUNT(*) FROM attempts WHERE username = ? AND created_at > ?', [strtolower($username), $since]) >= 5;
}

function attempt_record(string $username): void
{
    db_run('INSERT INTO attempts (ip, username, created_at) VALUES (?, ?, ?)', [client_ip(), strtolower($username), time()]);
    db_run('DELETE FROM attempts WHERE created_at < ?', [time() - 86400]);
}

function attempts_clear(string $username): void
{
    db_run('DELETE FROM attempts WHERE username = ?', [strtolower($username)]);
}

function password_error(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'The password must be at least 8 characters long.';
    }
    if (strlen($password) > 72) {
        return 'The password must be at most 72 bytes long.';
    }
    return null;
}

function username_error(string $username): ?string
{
    if (!preg_match('/^[A-Za-z0-9_-]{3,20}$/', $username)) {
        return 'The username must be 3 to 20 characters: latin letters, digits, underscore or hyphen.';
    }
    return null;
}
