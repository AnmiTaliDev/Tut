<?php
// SPDX-License-Identifier: AGPL-3.0-only

function audit(string $action, string $detail = '', ?array $actor = null): void
{
    $actor = $actor ?? current_user();
    db_run(
        'INSERT INTO audit_log (user_id, user_name, action, detail, ip, created_at) VALUES (?, ?, ?, ?, ?, ?)',
        [$actor['id'] ?? null, $actor['username'] ?? 'guest', $action, $detail, client_ip(), time()]
    );
}
