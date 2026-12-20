<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../../src/bootstrap.php';

$me = require_rank(2);
$id = $_SERVER['REQUEST_METHOD'] === 'POST' ? post_int('id') : get_int('id');
$target = db_row('SELECT * FROM users WHERE id = ?', [$id]);
if ($target === null) {
    http_response_code(404);
    message_page('User not found', 'There is no such user.', url('admin/users.php'), 'Return to the user list');
}

$errors = [];
$self = $me['id'] === $target['id'];
$can_manage = user_can_manage($me, $target);
$is_admin = $me['role'] === 'admin';
$here = page_url('admin/user.php', ['id' => $target['id']]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = post_str('action');
    if ($action === 'ban' && $can_manage) {
        $reason = post_str('reason');
        if (text_len($reason) > 200) {
            $errors[] = 'The reason is longer than 200 characters.';
        } else {
            db_run('UPDATE users SET banned = 1, ban_reason = ? WHERE id = ?', [$reason, $target['id']]);
            audit('user.ban', 'id=' . $target['id'] . ' name=' . $target['username'] . ' reason=' . $reason);
            flash_set('The user has been banned.');
            redirect($here);
        }
    } elseif ($action === 'unban' && $can_manage) {
        db_run("UPDATE users SET banned = 0, ban_reason = '' WHERE id = ?", [$target['id']]);
        audit('user.unban', 'id=' . $target['id'] . ' name=' . $target['username']);
        flash_set('The user has been unbanned.');
        redirect($here);
    } elseif ($action === 'role' && $is_admin && !$self) {
        $role = post_str('role');
        if (!in_array($role, ['user', 'mod', 'admin'], true)) {
            $errors[] = 'Unknown role.';
        } else {
            db_run('UPDATE users SET role = ? WHERE id = ?', [$role, $target['id']]);
            audit('user.role', 'id=' . $target['id'] . ' name=' . $target['username'] . ' role=' . $role);
            flash_set('The role has been changed.');
            redirect($here);
        }
    } elseif ($action === 'quota' && $is_admin) {
        $raw = post_str('quota');
        if ($raw === '') {
            $quota = null;
        } elseif (ctype_digit($raw) && (int) $raw <= 1000) {
            $quota = (int) $raw;
        } else {
            $errors[] = 'The quota must be a number from 0 to 1000 or empty.';
        }
        if ($errors === []) {
            db_run('UPDATE users SET invite_quota = ? WHERE id = ?', [$quota, $target['id']]);
            audit('user.quota', 'id=' . $target['id'] . ' quota=' . ($quota ?? 'default'));
            flash_set('The invitation quota has been changed.');
            redirect($here);
        }
    } elseif ($action === 'password' && $is_admin && !$self) {
        $new = post_str('new');
        $error = password_error($new);
        if ($error !== null) {
            $errors[] = $error;
        } else {
            db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $target['id']]);
            audit('user.password', 'id=' . $target['id'] . ' name=' . $target['username']);
            flash_set('The password has been changed.');
            redirect($here);
        }
    } elseif ($action === 'delete' && $is_admin && $can_manage) {
        if (post_str('confirm') !== '1') {
            $errors[] = 'Tick the confirmation box to delete the user.';
        } else {
            audit('user.delete', 'id=' . $target['id'] . ' name=' . $target['username']);
            user_delete($target['id']);
            flash_set('The user has been deleted.');
            redirect(url('admin/users.php'));
        }
    } else {
        $errors[] = 'This action is not allowed.';
    }
    $target = db_row('SELECT * FROM users WHERE id = ?', [$id]);
}

$inviter = $target['invited_by'] === null ? null : db_row('SELECT id, username FROM users WHERE id = ?', [$target['invited_by']]);
$invited = db_all('SELECT id, username FROM users WHERE invited_by = ? ORDER BY id', [$target['id']]);
$quota = invite_quota($target);

admin_head('User: ' . $target['username'], 'users');
flash_show();
errors_box($errors);

echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th colspan="2" align="left">Information</th></tr>';
$info = [
    'ID' => (string) $target['id'],
    'Role' => $target['role'],
    'Status' => $target['banned'] ? 'banned (' . $target['ban_reason'] . ')' : 'active',
    'Joined' => fmt_date($target['created_at']),
    'Last login' => fmt_date($target['last_login']),
    'Invitation quota' => $quota === null ? 'unlimited' : (string) $quota . ($target['invite_quota'] === null ? ' (default)' : ''),
];
$i = 0;
foreach ($info as $label => $value) {
    $class = $i++ % 2 === 0 ? 'row1' : 'row2';
    echo '<tr><td class="' . $class . '" width="30%"><b>' . e($label) . '</b></td><td class="' . $class . '">' . e($value) . '</td></tr>';
}
echo '<tr><td class="row1"><b>Invited by</b></td><td class="row1">';
echo $inviter === null ? '-' : '<a href="' . e(page_url('admin/user.php', ['id' => $inviter['id']])) . '">' . e($inviter['username']) . '</a>';
echo '</td></tr><tr><td class="row2"><b>Invited users</b></td><td class="row2">';
if ($invited === []) {
    echo '-';
}
foreach ($invited as $row) {
    echo '<a href="' . e(page_url('admin/user.php', ['id' => $row['id']])) . '">' . e($row['username']) . '</a> ';
}
echo '</td></tr><tr><td class="row1"><b>Card</b></td><td class="row1"><a href="'
    . e(page_url('card.php', ['u' => $target['username']])) . '">View the card</a></td></tr></table><br>';

if ($can_manage) {
    echo '<form method="post" action="' . e(url('admin/user.php')) . '">' . csrf_field()
        . '<input type="hidden" name="id" value="' . (int) $target['id'] . '">';
    echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
    echo '<tr><th colspan="2" align="left">' . ($target['banned'] ? 'Unban' : 'Ban') . '</th></tr>';
    if ($target['banned']) {
        echo '<tr><td class="row1" colspan="2"><input type="hidden" name="action" value="unban">'
            . '<input type="submit" class="mainoption" value="Unban the user"></td></tr>';
    } else {
        echo '<tr><td class="row1" width="30%"><b>Reason</b></td><td class="row2"><input type="hidden" name="action" value="ban">'
            . '<input type="text" name="reason" size="40" maxlength="200"> '
            . '<input type="submit" class="mainoption" value="Ban the user"></td></tr>';
    }
    echo '</table></form><br>';
}

if ($is_admin) {
    if (!$self) {
        echo '<form method="post" action="' . e(url('admin/user.php')) . '">' . csrf_field()
            . '<input type="hidden" name="id" value="' . (int) $target['id'] . '"><input type="hidden" name="action" value="role">';
        echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
        echo '<tr><th colspan="2" align="left">Role</th></tr><tr><td class="row1" width="30%"><b>Role</b></td><td class="row2"><select name="role">';
        foreach (['user' => 'Member', 'mod' => 'Moderator', 'admin' => 'Administrator'] as $key => $label) {
            echo '<option value="' . $key . '"' . ($key === $target['role'] ? ' selected' : '') . '>' . $label . '</option>';
        }
        echo '</select> <input type="submit" class="mainoption" value="Change role"></td></tr></table></form><br>';

        echo '<form method="post" action="' . e(url('admin/user.php')) . '">' . csrf_field()
            . '<input type="hidden" name="id" value="' . (int) $target['id'] . '"><input type="hidden" name="action" value="password">';
        echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
        echo '<tr><th colspan="2" align="left">Password</th></tr><tr><td class="row1" width="30%"><b>New password</b></td>'
            . '<td class="row2"><input type="password" name="new" size="25" maxlength="72"> '
            . '<input type="submit" class="mainoption" value="Set password"></td></tr></table></form><br>';
    }

    echo '<form method="post" action="' . e(url('admin/user.php')) . '">' . csrf_field()
        . '<input type="hidden" name="id" value="' . (int) $target['id'] . '"><input type="hidden" name="action" value="quota">';
    echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
    echo '<tr><th colspan="2" align="left">Invitations</th></tr><tr><td class="row1" width="30%"><b>Quota</b><br>'
        . '<span class="gensmall">Empty means the default from settings</span></td><td class="row2">'
        . '<input type="text" name="quota" size="6" maxlength="4" value="' . e($target['invite_quota'] === null ? '' : (string) $target['invite_quota'])
        . '"> <input type="submit" class="mainoption" value="Set quota"></td></tr></table></form><br>';

    if ($can_manage) {
        echo '<form method="post" action="' . e(url('admin/user.php')) . '">' . csrf_field()
            . '<input type="hidden" name="id" value="' . (int) $target['id'] . '"><input type="hidden" name="action" value="delete">';
        echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
        echo '<tr><th colspan="2" align="left">Delete</th></tr><tr><td class="row1" width="30%"><b>Confirmation</b></td>'
            . '<td class="row2"><label><input type="checkbox" name="confirm" value="1"> Delete the user, the card and the photo</label> '
            . '<input type="submit" class="liteoption" value="Delete"></td></tr></table></form>';
    }
}
if (!$can_manage && !$self) {
    echo '<span class="gensmall">You cannot ban or delete a user of the same or a higher rank. Change the role first.</span>';
}
admin_foot();
