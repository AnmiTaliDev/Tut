<?php
// SPDX-License-Identifier: AGPL-3.0-only

define('TUT_INSTALLER', true);
require __DIR__ . '/../src/bootstrap.php';

$problems = [];
foreach (['pdo_sqlite', 'gd', 'mbstring'] as $extension) {
    if (!extension_loaded($extension)) {
        $problems[] = 'The PHP extension ' . $extension . ' is not loaded.';
    }
}
if (extension_loaded('gd') && !function_exists('imagejpeg')) {
    $problems[] = 'The GD extension was built without JPEG support.';
}
$data_dir = dirname(cfg('db_path'));
if (!is_dir($data_dir)) {
    @mkdir($data_dir, 0750, true);
}
foreach ([$data_dir, cfg('upload_dir')] as $dir) {
    if (!is_dir($dir) || !is_writable($dir)) {
        $problems[] = 'The directory ' . $dir . ' is not writable.';
    }
}

if ($problems === [] && is_installed()) {
    http_response_code(403);
    message_page('Installation', 'The board is already installed.', url('index.php'), 'Return to the index');
}

$errors = [];
$username = '';
$first_invites = '3';
$form = settings_form_current();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $problems === []) {
    csrf_require();
    $form = settings_form_read();
    $username = post_str('username');
    $password = post_str('password');
    $first_invites = post_str('first_invites');
    $error = username_error($username);
    if ($error !== null) {
        $errors[] = $error;
    }
    $error = password_error($password);
    if ($error !== null) {
        $errors[] = $error;
    } elseif ($password !== post_str('password2')) {
        $errors[] = 'The passwords do not match.';
    }
    if (!ctype_digit($first_invites) || (int) $first_invites > 20) {
        $errors[] = 'The number of first invitations must be a number from 0 to 20.';
    }
    $errors = array_merge($errors, settings_errors($form));
    if ($errors === []) {
        if (db_val("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'users'") === 0) {
            db_install_schema();
        }
        settings_save($form);
        $id = user_create($username, $password, 'admin', null);
        $admin = db_row('SELECT * FROM users WHERE id = ?', [$id]);
        for ($i = 0; $i < (int) $first_invites; $i++) {
            invite_create($id, 'first invitations');
        }
        audit('install', '', $admin);
        login_user($admin);
        flash_set('Installation complete.');
        redirect(url('admin/index.php'));
    }
}

page_head('Installation');
echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th align="left">Requirements</th></tr><tr><td class="row1">';
if ($problems === []) {
    echo 'All requirements are met.';
} else {
    echo '<span class="error">';
    foreach ($problems as $problem) {
        echo e($problem) . '<br>';
    }
    echo '</span>';
}
echo '</td></tr></table><br>';
errors_box($errors);
if ($problems === []) {
    echo '<form method="post" action="' . e(url('install.php')) . '">' . csrf_field();
    echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
    echo '<tr><th colspan="2" align="left">Board settings</th></tr>';
    echo settings_rows_html($form);
    echo '<tr><td class="row1"><b>First invitations</b><br><span class="gensmall">How many codes to create for the administrator</span></td>'
        . '<td class="row2"><input type="text" name="first_invites" size="5" maxlength="2" value="' . e($first_invites) . '"></td></tr>';
    echo '<tr><th colspan="2" align="left">Administrator account</th></tr>';
    echo '<tr><td class="row1"><b>Username:</b></td><td class="row2"><input type="text" name="username" size="25" maxlength="20" value="' . e($username) . '"></td></tr>';
    echo '<tr><td class="row1"><b>Password:</b></td><td class="row2"><input type="password" name="password" size="25" maxlength="72"></td></tr>';
    echo '<tr><td class="row1"><b>Confirm password:</b></td><td class="row2"><input type="password" name="password2" size="25" maxlength="72"></td></tr>';
    echo '<tr><td class="cat" colspan="2" align="center"><input type="submit" class="mainoption" value="Install"></td></tr>';
    echo '</table></form>';
}
page_foot();
