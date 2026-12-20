<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../../src/bootstrap.php';

require_rank(2);

$total = db_val('SELECT COUNT(*) FROM audit_log');
$pager = paginate($total, 40, get_int('page', 1), 'admin/log.php', []);
$rows = db_all('SELECT * FROM audit_log ORDER BY id DESC LIMIT 40 OFFSET ' . $pager['offset']);

admin_head('Action log', 'log');
echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th>Time</th><th align="left">User</th><th align="left">Action</th><th align="left">Detail</th><th>IP</th></tr>';
if ($rows === []) {
    echo '<tr><td class="row1" colspan="5" align="center">The log is empty.</td></tr>';
}
foreach ($rows as $i => $row) {
    $class = $i % 2 === 0 ? 'row1' : 'row2';
    echo '<tr><td class="' . $class . '" align="center"><span class="gensmall">' . e(fmt_date($row['created_at'])) . '</span></td>';
    echo '<td class="' . $class . '">' . e($row['user_name']) . '</td>';
    echo '<td class="' . $class . '">' . e($row['action']) . '</td>';
    echo '<td class="' . $class . '"><span class="gensmall">' . e($row['detail']) . '</span></td>';
    echo '<td class="' . $class . '" align="center"><span class="gensmall">' . e($row['ip']) . '</span></td></tr>';
}
echo '</table><br><span class="gensmall">' . $pager['html'] . '</span>';
admin_foot();
