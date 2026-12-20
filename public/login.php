<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../src/bootstrap.php';

if (current_user() !== null) {
    redirect(url('index.php'));
}

$errors = [];
$username = '';
$allowed_return = ['index.php', 'edit.php', 'invites.php', 'account.php', 'members.php'];
$return = get_str('return');
if ($return === '') {
    $return = post_str('return');
}
if (!in_array($return, $allowed_return, true)) {
    $return = 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $username = post_str('username');
    $password = post_str('password');
    if (attempts_blocked($username)) {
        $errors[] = 'Too many failed attempts. Try again in 15 minutes.';
    } else {
        $row = db_row('SELECT * FROM users WHERE username = ?', [$username]);
        $hash = $row['password_hash'] ?? dummy_hash();
        $valid = password_verify($password, $hash) && $row !== null;
        if (!$valid) {
            attempt_record($username);
            $errors[] = 'Invalid username or password.';
        } elseif ($row['banned']) {
            $errors[] = 'This account has been banned.' . ($row['ban_reason'] !== '' ? ' Reason: ' . $row['ban_reason'] : '');
        } else {
            attempts_clear($username);
            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
            }
            login_user($row);
            audit('login', '', $row);
            redirect(url($return));
        }
    }
}

page_head('Log in', 'login');
errors_box($errors);
echo '<form method="post" action="' . e(url('login.php')) . '">' . csrf_field();
echo '<input type="hidden" name="return" value="' . e($return) . '">';
echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th colspan="2" align="left">Log in</th></tr>';
echo '<tr><td class="row1" width="30%"><b>Username:</b></td><td class="row2">'
    . '<input type="text" name="username" size="25" maxlength="20" value="' . e($username) . '"></td></tr>';
echo '<tr><td class="row1"><b>Password:</b></td><td class="row2">'
    . '<input type="password" name="password" size="25" maxlength="72"></td></tr>';
echo '<tr><td class="cat" colspan="2" align="center"><input type="submit" class="mainoption" value="Log in"></td></tr>';
echo '</table></form>';
echo '<br><span class="gensmall">Registration requires an invitation. <a href="' . e(url('register.php')) . '">Register</a></span>';
page_foot();
