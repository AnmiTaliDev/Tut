<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = post_str('action');
    $current = post_str('current');
    if (attempts_blocked($user['username'])) {
        $errors[] = 'Too many failed attempts. Try again in 15 minutes.';
    } elseif (!password_verify($current, $user['password_hash'])) {
        attempt_record($user['username']);
        $errors[] = 'The current password is wrong.';
    } elseif ($action === 'password') {
        $new = post_str('new');
        $error = password_error($new);
        if ($error !== null) {
            $errors[] = $error;
        } elseif ($new !== post_str('new2')) {
            $errors[] = 'The new passwords do not match.';
        } else {
            db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            audit('password.change');
            session_regenerate_id(true);
            flash_set('Your password has been changed.');
            redirect(url('account.php'));
        }
    } elseif ($action === 'delete') {
        if ($user['role'] === 'admin') {
            $errors[] = 'Administrators cannot delete their own account.';
        } elseif (post_str('confirm') !== '1') {
            $errors[] = 'Tick the confirmation box to delete the account.';
        } else {
            audit('account.delete');
            user_delete($user['id']);
            logout_user();
            message_page('Account deleted', 'Your account and your card have been deleted.', url('index.php'), 'Return to the index');
        }
    }
}

page_head('Account', 'account');
flash_show();
errors_box($errors);

echo '<form method="post" action="' . e(url('account.php')) . '">' . csrf_field();
echo '<input type="hidden" name="action" value="password">';
echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th colspan="2" align="left">Change password</th></tr>';
echo '<tr><td class="row1" width="30%"><b>Current password:</b></td><td class="row2"><input type="password" name="current" size="25" maxlength="72"></td></tr>';
echo '<tr><td class="row1"><b>New password:</b></td><td class="row2"><input type="password" name="new" size="25" maxlength="72"></td></tr>';
echo '<tr><td class="row1"><b>Confirm new password:</b></td><td class="row2"><input type="password" name="new2" size="25" maxlength="72"></td></tr>';
echo '<tr><td class="cat" colspan="2" align="center"><input type="submit" class="mainoption" value="Change password"></td></tr>';
echo '</table></form><br>';

if ($user['role'] !== 'admin') {
    echo '<form method="post" action="' . e(url('account.php')) . '">' . csrf_field();
    echo '<input type="hidden" name="action" value="delete">';
    echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
    echo '<tr><th colspan="2" align="left">Delete account</th></tr>';
    echo '<tr><td class="row1" width="30%"><b>Current password:</b></td><td class="row2"><input type="password" name="current" size="25" maxlength="72"></td></tr>';
    echo '<tr><td class="row1"><b>Confirmation:</b></td><td class="row2"><label><input type="checkbox" name="confirm" value="1"> '
        . 'Delete my account, my card and my photo. This cannot be undone.</label></td></tr>';
    echo '<tr><td class="cat" colspan="2" align="center"><input type="submit" class="liteoption" value="Delete account"></td></tr>';
    echo '</table></form>';
}
page_foot();
