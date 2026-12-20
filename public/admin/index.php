<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../../src/bootstrap.php';

$me = require_rank(2);

$photos = glob(cfg('upload_dir') . '/*.jpg') ?: [];
$photo_bytes = 0;
foreach ($photos as $path) {
    $photo_bytes += (int) filesize($path);
}
$db_bytes = (int) @filesize(cfg('db_path'));

$stats = [
    'Members' => db_val('SELECT COUNT(*) FROM users'),
    'Banned members' => db_val('SELECT COUNT(*) FROM users WHERE banned = 1'),
    'Staff members' => db_val("SELECT COUNT(*) FROM users WHERE role <> 'user'"),
    'Cards with content' => db_val("SELECT COUNT(*) FROM cards WHERE headline <> '' OR about <> ''"),
    'Cards locked by staff' => db_val('SELECT COUNT(*) FROM cards WHERE locked = 1'),
    'Links' => db_val('SELECT COUNT(*) FROM links'),
    'Invitations issued' => db_val('SELECT COUNT(*) FROM invites'),
    'Invitations used' => db_val('SELECT COUNT(*) FROM invites WHERE used_at IS NOT NULL'),
    'Invitations open' => db_val('SELECT COUNT(*) FROM invites WHERE used_at IS NULL AND revoked = 0 AND expires_at >= ' . time()),
    'Photos' => count($photos) . ' (' . fmt_bytes($photo_bytes) . ')',
    'Database size' => fmt_bytes($db_bytes),
    'PHP version' => PHP_VERSION,
    'SQLite version' => db()->query('SELECT sqlite_version()')->fetchColumn(),
];

$recent = db_all('SELECT id, username, role, created_at FROM users ORDER BY id DESC LIMIT 8');
$log = db_all('SELECT * FROM audit_log ORDER BY id DESC LIMIT 10');

admin_head('Administration index', 'index');
flash_show();

echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th colspan="2" align="left">Board statistics</th></tr>';
$i = 0;
foreach ($stats as $label => $value) {
    $class = $i++ % 2 === 0 ? 'row1' : 'row2';
    echo '<tr><td class="' . $class . '" width="50%">' . e($label) . '</td><td class="' . $class . '"><b>' . e((string) $value) . '</b></td></tr>';
}
echo '</table><br>';

echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th colspan="3" align="left">Newest members</th></tr>';
foreach ($recent as $i => $row) {
    $class = $i % 2 === 0 ? 'row1' : 'row2';
    echo '<tr><td class="' . $class . '"><a href="' . e(page_url('admin/user.php', ['id' => $row['id']])) . '">'
        . e($row['username']) . '</a></td><td class="' . $class . '">' . e($row['role']) . '</td><td class="'
        . $class . '"><span class="gensmall">' . e(fmt_date($row['created_at'])) . '</span></td></tr>';
}
echo '</table><br>';

echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th colspan="4" align="left">Latest actions</th></tr>';
foreach ($log as $i => $row) {
    $class = $i % 2 === 0 ? 'row1' : 'row2';
    echo '<tr><td class="' . $class . '"><span class="gensmall">' . e(fmt_date($row['created_at'])) . '</span></td>'
        . '<td class="' . $class . '">' . e($row['user_name']) . '</td><td class="' . $class . '">' . e($row['action'])
        . '</td><td class="' . $class . '"><span class="gensmall">' . e($row['detail']) . '</span></td></tr>';
}
echo '</table>';
admin_foot();
