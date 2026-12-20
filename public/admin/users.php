<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../../src/bootstrap.php';

require_rank(2);

$query = get_str('q');
$where = '1 = 1';
$args = [];
if ($query !== '') {
    $where = "u.username LIKE ? ESCAPE '\\'";
    $args = ['%' . like_escape($query) . '%'];
}
$total = db_val('SELECT COUNT(*) FROM users u WHERE ' . $where, $args);
$pager = paginate($total, 25, get_int('page', 1), 'admin/users.php', ['q' => $query]);
$rows = db_all(
    'SELECT u.*, inv.username AS inviter,
        (SELECT COUNT(*) FROM users x WHERE x.invited_by = u.id) AS invited_count
     FROM users u LEFT JOIN users inv ON inv.id = u.invited_by
     WHERE ' . $where . ' ORDER BY u.id DESC LIMIT 25 OFFSET ' . $pager['offset'],
    $args
);

admin_head('Users', 'users');
flash_show();
echo '<form method="get" action="' . e(url('admin/users.php')) . '"><span class="gensmall">Find a user: '
    . '<input type="text" name="q" size="20" maxlength="20" value="' . e($query) . '"> '
    . '<input type="submit" class="mainoption" value="Search"></span></form><br>';
echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th>ID</th><th align="left">Username</th><th>Role</th><th>Status</th><th>Invited by</th>'
    . '<th>Invited</th><th>Joined</th><th>Last login</th></tr>';
if ($rows === []) {
    echo '<tr><td class="row1" colspan="8" align="center">No users found.</td></tr>';
}
foreach ($rows as $i => $row) {
    $class = $i % 2 === 0 ? 'row1' : 'row2';
    echo '<tr><td class="' . $class . '" align="center">' . (int) $row['id'] . '</td>';
    echo '<td class="' . $class . '"><a href="' . e(page_url('admin/user.php', ['id' => $row['id']])) . '"><b>'
        . e($row['username']) . '</b></a></td>';
    echo '<td class="' . $class . '" align="center">' . e($row['role']) . '</td>';
    echo '<td class="' . $class . '" align="center">' . ($row['banned'] ? '<span class="error">banned</span>' : 'active') . '</td>';
    echo '<td class="' . $class . '" align="center">' . e($row['inviter'] ?? '-') . '</td>';
    echo '<td class="' . $class . '" align="center">' . (int) $row['invited_count'] . '</td>';
    echo '<td class="' . $class . '" align="center"><span class="gensmall">' . e(fmt_date($row['created_at'])) . '</span></td>';
    echo '<td class="' . $class . '" align="center"><span class="gensmall">' . e(fmt_date($row['last_login'])) . '</span></td></tr>';
}
echo '</table><br><span class="gensmall">' . $pager['html'] . '</span>';
admin_foot();
