<?php
// SPDX-License-Identifier: AGPL-3.0-only

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . cfg('db_path'), null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA journal_mode = WAL');
    }
    return $pdo;
}

function db_run(string $sql, array $args = []): int
{
    $statement = db()->prepare($sql);
    $statement->execute($args);
    return $statement->rowCount();
}

function db_all(string $sql, array $args = []): array
{
    $statement = db()->prepare($sql);
    $statement->execute($args);
    return $statement->fetchAll();
}

function db_row(string $sql, array $args = []): ?array
{
    $statement = db()->prepare($sql);
    $statement->execute($args);
    $row = $statement->fetch();
    return $row === false ? null : $row;
}

function db_val(string $sql, array $args = []): int
{
    $statement = db()->prepare($sql);
    $statement->execute($args);
    return (int) $statement->fetchColumn();
}

function db_insert_id(): int
{
    return (int) db()->lastInsertId();
}

function db_install_schema(): void
{
    db()->exec(file_get_contents(__DIR__ . '/schema.sql'));
}

function is_installed(): bool
{
    if (!is_file(cfg('db_path'))) {
        return false;
    }
    if (db_val("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'users'") === 0) {
        return false;
    }
    return db_val('SELECT COUNT(*) FROM users') > 0;
}
