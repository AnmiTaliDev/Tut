<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../../src/bootstrap.php';

require_rank(3);
$errors = [];
$form = settings_form_current();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $form = settings_form_read();
    $errors = settings_errors($form);
    if ($errors === []) {
        settings_save($form);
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
echo settings_rows_html($form);
echo '<tr><td class="cat" colspan="2" align="center"><input type="submit" class="mainoption" value="Save settings"></td></tr>';
echo '</table></form>';
admin_foot();
