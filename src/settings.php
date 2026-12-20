<?php
// SPDX-License-Identifier: AGPL-3.0-only

function setting_defaults(): array
{
    return [
        'motd' => 'Welcome. Registration is by invitation only.',
        'registration_open' => '1',
        'invites_per_user' => '3',
        'invite_days' => '14',
        'members_per_page' => '20',
    ];
}

function setting(string $name): string
{
    static $values = null;
    if ($values === null) {
        $values = setting_defaults();
        foreach (db_all('SELECT name, value FROM settings') as $row) {
            $values[$row['name']] = $row['value'];
        }
    }
    return $values[$name];
}

function setting_save(string $name, string $value): void
{
    db_run(
        'INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT (name) DO UPDATE SET value = excluded.value',
        [$name, $value]
    );
}
