<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../src/bootstrap.php';

if (current_user() !== null) {
    redirect(url('index.php'));
}
if (setting('registration_open') !== '1') {
    message_page('Registration', 'Registration is closed at the moment.', url('index.php'), 'Return to the index');
}

$errors = [];
$code = get_str('code');
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $code = post_str('code');
    $username = post_str('username');
    $password = post_str('password');
    $confirm = post_str('password2');

    if (attempts_blocked('')) {
        $errors[] = 'Too many failed attempts. Try again in 15 minutes.';
    } else {
        $invite = invite_find($code);
        if ($invite === null || invite_status($invite) !== 'unused') {
            attempt_record('');
            $errors[] = 'The invitation code is invalid, used, revoked or expired.';
        }
        $error = username_error($username);
        if ($error !== null) {
            $errors[] = $error;
        } elseif (db_val('SELECT COUNT(*) FROM users WHERE username = ?', [$username]) > 0) {
            $errors[] = 'The username is already taken.';
        }
        $error = password_error($password);
        if ($error !== null) {
            $errors[] = $error;
        } elseif ($password !== $confirm) {
            $errors[] = 'The passwords do not match.';
        }
    }

    if ($errors === []) {
        db()->beginTransaction();
        $claimed = db_run(
            'UPDATE invites SET used_at = ? WHERE id = ? AND used_at IS NULL AND revoked = 0 AND expires_at >= ?',
            [time(), $invite['id'], time()]
        );
        if ($claimed !== 1) {
            db()->rollBack();
            $errors[] = 'The invitation code is invalid, used, revoked or expired.';
        } else {
            $id = user_create($username, $password, 'user', $invite['created_by']);
            db_run('UPDATE invites SET used_by = ? WHERE id = ?', [$id, $invite['id']]);
            db()->commit();
            $new = db_row('SELECT * FROM users WHERE id = ?', [$id]);
            audit('register', 'invite=' . $invite['id'], $new);
            login_user($new);
            flash_set('Your account has been created. Fill in your card.');
            redirect(url('edit.php'));
        }
    }
}

page_head('Register', 'register');
errors_box($errors);
echo '<form method="post" action="' . e(url('register.php')) . '">' . csrf_field();
echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th colspan="2" align="left">Registration</th></tr>';
echo '<tr><td class="row1" colspan="2"><span class="gensmall">An invitation code from an existing member is required. '
    . 'Items marked with * are required.</span></td></tr>';
echo '<tr><td class="row1" width="30%"><b>Invitation code: *</b></td><td class="row2">'
    . '<input type="text" name="code" size="25" maxlength="19" value="' . e($code) . '"></td></tr>';
echo '<tr><td class="row1"><b>Username: *</b><br><span class="gensmall">3 to 20 characters: a-z, 0-9, _ and -</span></td>'
    . '<td class="row2"><input type="text" name="username" size="25" maxlength="20" value="' . e($username) . '"></td></tr>';
echo '<tr><td class="row1"><b>Password: *</b><br><span class="gensmall">At least 8 characters</span></td>'
    . '<td class="row2"><input type="password" name="password" size="25" maxlength="72"></td></tr>';
echo '<tr><td class="row1"><b>Confirm password: *</b></td><td class="row2">'
    . '<input type="password" name="password2" size="25" maxlength="72"></td></tr>';
echo '<tr><td class="cat" colspan="2" align="center"><input type="submit" class="mainoption" value="Register"></td></tr>';
echo '</table></form>';
page_foot();
