<?php
// SPDX-License-Identifier: AGPL-3.0-only

function invite_normalize(string $code): string
{
    return strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', $code));
}

function invite_format(string $code): string
{
    return implode('-', str_split($code, 4));
}

function invite_create(?int $user_id, string $note): string
{
    $code = strtoupper(bin2hex(random_bytes(8)));
    $expires = time() + (int) setting('invite_days') * 86400;
    db_run(
        'INSERT INTO invites (code, created_by, note, created_at, expires_at) VALUES (?, ?, ?, ?, ?)',
        [$code, $user_id, $note, time(), $expires]
    );
    return $code;
}

function invite_status(array $invite): string
{
    if ($invite['used_by'] !== null || $invite['used_at'] !== null) {
        return 'used';
    }
    if ($invite['revoked']) {
        return 'revoked';
    }
    if ($invite['expires_at'] < time()) {
        return 'expired';
    }
    return 'unused';
}

function invite_find(string $code): ?array
{
    $code = invite_normalize($code);
    if (strlen($code) !== 16) {
        return null;
    }
    return db_row('SELECT * FROM invites WHERE code = ?', [$code]);
}

function invite_quota(array $user): ?int
{
    if ($user['role'] === 'admin') {
        return null;
    }
    if ($user['invite_quota'] !== null) {
        return (int) $user['invite_quota'];
    }
    return (int) setting('invites_per_user');
}

function invites_left(array $user): ?int
{
    $quota = invite_quota($user);
    if ($quota === null) {
        return null;
    }
    $made = db_val('SELECT COUNT(*) FROM invites WHERE created_by = ? AND revoked = 0', [$user['id']]);
    return max(0, $quota - $made);
}
