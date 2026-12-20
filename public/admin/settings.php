<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../../src/bootstrap.php';

require_rank(3);
$errors = [];

$form = [
    'motd' => setting('motd'),
    'registration_open' => setting('registration_open') === '1',
    'invites_per_user' => setting('invites_per_user'),
    'invite_days' => setting('invite_days'),
    'members_per_page' => setting('members_per_page'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $form['motd'] = post_str('motd', true);
    $form['registration_open'] = post_str('registration_open') === '1';
    $form['invites_per_user'] = post_str('invites_per_user');
    $form['invite_days'] = post_str('invite_days');
    $form['members_per_page'] = post_str('members_per_page');

    if (text_len($form['motd']) > 1000) {
        $errors[] = 'The welcome message is longer than 1000 characters.';
    }
    $ranges = ['invites_per_user' => [0, 1000, 'Invitations per member'], 'invite_days' => [1, 365, 'Invitation lifetime'],
        'members_per_page' => [5, 100, 'Members per page']];
    foreach ($ranges as $name => [$min, $max, $label]) {
        if (!ctype_digit($form[$name]) || (int) $form[$name] < $min || (int) $form[$name] > $max) {
            $errors[] = $label . ' must be a number from ' . $min . ' to ' . $max . '.';
        }
    }
    if ($errors === []) {
        setting_save('motd', $form['motd']);
        setting_save('registration_open', $form['registration_open'] ? '1' : '0');
        foreach (array_keys($ranges) as $name) {
            setting_save($name, (string) (int) $form[$name]);
        }
        audit('settings.save');
        flash_set('The settings have been saved.');
        redirect(url('admin/settings.php'));
    }
}

admin_head('Settings', 'settings');
flash_show();
errors_box($errors);
echo '<form method="post" action="' . e(url('admin/settings.php')) . '">' . csrf_field();
echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th colspan="2" align="left">General settings</th></tr>';
echo '<tr><td class="row1" width="40%"><b>Welcome message</b><br><span class="gensmall">Shown on the index page</span></td>'
    . '<td class="row2"><textarea name="motd" rows="4" cols="50">' . e($form['motd']) . '</textarea></td></tr>';
echo '<tr><td class="row1"><b>Registration</b><br><span class="gensmall">When closed, invitation codes are not accepted</span></td>'
    . '<td class="row2"><label><input type="checkbox" name="registration_open" value="1"' . ($form['registration_open'] ? ' checked' : '')
    . '> Registration is open</label></td></tr>';
echo '<tr><td class="row1"><b>Invitations per member</b><br><span class="gensmall">Default quota, not counting revoked ones</span></td>'
    . '<td class="row2"><input type="text" name="invites_per_user" size="5" maxlength="4" value="' . e($form['invites_per_user']) . '"></td></tr>';
echo '<tr><td class="row1"><b>Invitation lifetime, days</b></td><td class="row2">'
    . '<input type="text" name="invite_days" size="5" maxlength="3" value="' . e($form['invite_days']) . '"></td></tr>';
echo '<tr><td class="row1"><b>Members per page</b></td><td class="row2">'
    . '<input type="text" name="members_per_page" size="5" maxlength="3" value="' . e($form['members_per_page']) . '"></td></tr>';
echo '<tr><td class="cat" colspan="2" align="center"><input type="submit" class="mainoption" value="Save settings"></td></tr>';
echo '</table></form>';
admin_foot();
