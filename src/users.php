<?php
// SPDX-License-Identifier: AGPL-3.0-only

function user_create(string $username, string $password, string $role, ?int $invited_by): int
{
    db_run(
        'INSERT INTO users (username, password_hash, role, invited_by, created_at) VALUES (?, ?, ?, ?, ?)',
        [$username, password_hash($password, PASSWORD_DEFAULT), $role, $invited_by, time()]
    );
    $id = db_insert_id();
    db_run('INSERT INTO cards (user_id, updated_at) VALUES (?, ?)', [$id, time()]);
    return $id;
}

function user_delete(int $id): void
{
    $card = db_row('SELECT photo FROM cards WHERE user_id = ?', [$id]);
    if ($card !== null) {
        photo_delete($card['photo']);
    }
    db_run('DELETE FROM users WHERE id = ?', [$id]);
}

function user_can_manage(array $actor, array $target): bool
{
    return $actor['id'] !== $target['id'] && user_rank($actor) > user_rank($target);
}
