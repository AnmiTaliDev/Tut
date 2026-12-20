<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../../src/bootstrap.php';

$me = require_rank(3);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = post_str('action');
    if ($action === 'create') {
        $count = post_int('count');
        $note = post_str('note');
        if ($count < 1 || $count > 20) {
            $errors[] = 'Create from 1 to 20 invitations at once.';
        } elseif (text_len($note) > 60) {
            $errors[] = 'The note is longer than 60 characters.';
        } else {
            for ($i = 0; $i < $count; $i++) {
                invite_create($me['id'], $note);
            }
            audit('invite.create', 'count=' . $count . ' by admin');
            flash_set($count . ' invitation(s) created.');
            redirect(url('admin/invites.php'));
        }
    } elseif ($action === 'revoke') {
        $changed = db_run('UPDATE invites SET revoked = 1 WHERE id = ? AND used_at IS NULL AND revoked = 0', [post_int('id')]);
        if ($changed === 1) {
            audit('invite.revoke', 'id=' . post_int('id') . ' by admin');
            flash_set('The invitation has been revoked.');
        }
        redirect(url('admin/invites.php'));
    }
}

$filter = get_str('status');
$now = time();
$conditions = [
    'unused' => 'i.used_at IS NULL AND i.revoked = 0 AND i.expires_at >= ' . $now,
    'used' => 'i.used_at IS NOT NULL',
    'revoked' => 'i.used_at IS NULL AND i.revoked = 1',
    'expired' => 'i.used_at IS NULL AND i.revoked = 0 AND i.expires_at < ' . $now,
];
$where = $conditions[$filter] ?? '1 = 1';
$total = db_val('SELECT COUNT(*) FROM invites i WHERE ' . $where);
$pager = paginate($total, 25, get_int('page', 1), 'admin/invites.php', ['status' => $filter]);
$rows = db_all(
    'SELECT i.*, cu.username AS creator, uu.username AS used_name
     FROM invites i LEFT JOIN users cu ON cu.id = i.created_by LEFT JOIN users uu ON uu.id = i.used_by
     WHERE ' . $where . ' ORDER BY i.id DESC LIMIT 25 OFFSET ' . $pager['offset']
);

admin_head('Invitations', 'invites');
flash_show();
errors_box($errors);

echo '<form method="post" action="' . e(url('admin/invites.php')) . '">' . csrf_field()
    . '<input type="hidden" name="action" value="create">';
echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th align="left">Create invitations</th></tr><tr><td class="row1"><span class="gensmall">';
echo 'Count: <input type="text" name="count" size="3" maxlength="2" value="1"> Note: '
    . '<input type="text" name="note" size="30" maxlength="60"> <input type="submit" class="mainoption" value="Create"></span></td></tr></table></form><br>';

echo '<span class="gensmall">Show: ';
foreach (['' => 'all', 'unused' => 'unused', 'used' => 'used', 'revoked' => 'revoked', 'expired' => 'expired'] as $key => $label) {
    $text = $key === $filter ? '<b>' . $label . '</b>' : $label;
    echo '<a href="' . e(page_url('admin/invites.php', $key === '' ? [] : ['status' => $key])) . '">' . $text . '</a> ';
}
echo '</span><br><br>';

echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th align="left">Code</th><th>Status</th><th>Creator</th><th>Used by</th><th>Created</th><th>&nbsp;</th></tr>';
if ($rows === []) {
    echo '<tr><td class="row1" colspan="6" align="center">No invitations found.</td></tr>';
}
foreach ($rows as $i => $row) {
    $class = $i % 2 === 0 ? 'row1' : 'row2';
    $status = invite_status($row);
    echo '<tr><td class="' . $class . '"><span class="code">' . e(invite_format($row['code'])) . '</span>';
    if ($row['note'] !== '') {
        echo '<br><span class="gensmall">' . e($row['note']) . '</span>';
    }
    echo '</td><td class="' . $class . '" align="center">' . e($status) . '</td>';
    echo '<td class="' . $class . '" align="center">' . e($row['creator'] ?? '-') . '</td>';
    echo '<td class="' . $class . '" align="center">' . e($row['used_name'] ?? '-') . '</td>';
    echo '<td class="' . $class . '" align="center"><span class="gensmall">' . e(fmt_date($row['created_at'])) . '</span></td>';
    echo '<td class="' . $class . '" align="center">';
    if ($status === 'unused') {
        echo '<form class="inline" method="post" action="' . e(url('admin/invites.php')) . '">' . csrf_field()
            . '<input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="' . (int) $row['id']
            . '"><input type="submit" class="liteoption" value="Revoke"></form>';
    }
    echo '</td></tr>';
}
echo '</table><br><span class="gensmall">' . $pager['html'] . '</span>';
admin_foot();
