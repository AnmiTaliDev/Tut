<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = post_str('action');
    if ($action === 'create') {
        $left = invites_left($user);
        if ($left !== null && $left < 1) {
            $errors[] = 'You have no invitations left.';
        } else {
            $note = post_str('note');
            if (text_len($note) > 60) {
                $errors[] = 'The note is longer than 60 characters.';
            } else {
                $code = invite_create($user['id'], $note);
                audit('invite.create', 'code=' . $code);
                flash_set('Invitation created.');
                redirect(url('invites.php'));
            }
        }
    } elseif ($action === 'revoke') {
        $changed = db_run(
            'UPDATE invites SET revoked = 1 WHERE id = ? AND created_by = ? AND used_at IS NULL AND revoked = 0',
            [post_int('id'), $user['id']]
        );
        if ($changed === 1) {
            audit('invite.revoke', 'id=' . post_int('id'));
            flash_set('Invitation revoked.');
        }
        redirect(url('invites.php'));
    }
}

$left = invites_left($user);
$rows = db_all(
    'SELECT i.*, u.username AS used_name FROM invites i LEFT JOIN users u ON u.id = i.used_by
     WHERE i.created_by = ? ORDER BY i.id DESC',
    [$user['id']]
);
$host = $_SERVER['HTTP_HOST'] ?? '';
$scheme = is_https() ? 'https' : 'http';

page_head('Invitations', 'invites');
flash_show();
errors_box($errors);

echo '<form method="post" action="' . e(url('invites.php')) . '">' . csrf_field();
echo '<input type="hidden" name="action" value="create">';
echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th align="left">Create an invitation</th></tr><tr><td class="row1"><span class="genmed">';
echo 'Invitations left: <b>' . ($left === null ? 'unlimited' : $left) . '</b>. A code is valid for '
    . (int) setting('invite_days') . ' days and can be used once.<br><br>';
echo 'Note (only you see it): <input type="text" name="note" size="30" maxlength="60"> '
    . '<input type="submit" class="mainoption" value="Create"></span></td></tr></table></form><br>';

echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th align="left">Your invitations</th><th>Status</th><th>Created</th><th>Expires</th><th>&nbsp;</th></tr>';
if ($rows === []) {
    echo '<tr><td class="row1" colspan="5" align="center">You have not created any invitations.</td></tr>';
}
foreach ($rows as $i => $row) {
    $class = $i % 2 === 0 ? 'row1' : 'row2';
    $status = invite_status($row);
    echo '<tr><td class="' . $class . '"><span class="code">' . e(invite_format($row['code'])) . '</span>';
    if ($row['note'] !== '') {
        echo '<br><span class="gensmall">' . e($row['note']) . '</span>';
    }
    if ($status === 'unused') {
        echo '<br><span class="gensmall">' . e($scheme . '://' . $host . page_url('register.php', ['code' => $row['code']])) . '</span>';
    }
    echo '</td><td class="' . $class . '" align="center">' . e($status);
    if ($row['used_name'] !== null) {
        echo '<br><a href="' . e(page_url('card.php', ['u' => $row['used_name']])) . '">' . e($row['used_name']) . '</a>';
    }
    echo '</td><td class="' . $class . '" align="center"><span class="gensmall">' . e(fmt_date($row['created_at'])) . '</span></td>';
    echo '<td class="' . $class . '" align="center"><span class="gensmall">' . e(fmt_date($row['expires_at'])) . '</span></td>';
    echo '<td class="' . $class . '" align="center">';
    if ($status === 'unused') {
        echo '<form method="post" action="' . e(url('invites.php')) . '">' . csrf_field()
            . '<input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="' . (int) $row['id']
            . '"><input type="submit" class="liteoption" value="Revoke"></form>';
    }
    echo '</td></tr>';
}
echo '</table>';
page_foot();
