<?php
// SPDX-License-Identifier: AGPL-3.0-only

function setting_defaults(): array
{
    return [
        'site_name' => 'Тут',
        'tagline' => 'Business cards for people',
        'source_url' => '',
        'timezone' => 'UTC',
        'motd' => 'Welcome. Registration is by invitation only.',
        'registration_open' => '1',
        'invites_per_user' => '3',
        'invite_days' => '14',
        'members_per_page' => '20',
    ];
}

function setting(string $name): string
{
    static $values = null;
    if ($values === null) {
        $values = setting_defaults();
        $has_table = is_file(cfg('db_path'))
            && db_val("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'settings'") > 0;
        if ($has_table) {
            foreach (db_all('SELECT name, value FROM settings') as $row) {
                $values[$row['name']] = $row['value'];
            }
        }
    }
    return $values[$name];
}

function setting_save(string $name, string $value): void
{
    db_run(
        'INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT (name) DO UPDATE SET value = excluded.value',
        [$name, $value]
    );
}

function settings_form_current(): array
{
    $form = [];
    foreach (array_keys(setting_defaults()) as $name) {
        $form[$name] = setting($name);
    }
    return $form;
}

function settings_form_read(): array
{
    $form = [];
    foreach (array_keys(setting_defaults()) as $name) {
        $form[$name] = post_str($name, $name === 'motd');
    }
    $form['registration_open'] = $form['registration_open'] === '1' ? '1' : '0';
    return $form;
}

function settings_errors(array $form): array
{
    $errors = [];
    if ($form['site_name'] === '' || text_len($form['site_name']) > 40) {
        $errors[] = 'The site name must be 1 to 40 characters long.';
    }
    if (text_len($form['tagline']) > 100) {
        $errors[] = 'The tagline is longer than 100 characters.';
    }
    if ($form['source_url'] !== '') {
        $scheme = strtolower((string) parse_url($form['source_url'], PHP_URL_SCHEME));
        $valid = filter_var($form['source_url'], FILTER_VALIDATE_URL) && ($scheme === 'http' || $scheme === 'https');
        if (!$valid || strlen($form['source_url']) > 255) {
            $errors[] = 'The source code address must be a valid http or https URL.';
        }
    }
    if (!in_array($form['timezone'], DateTimeZone::listIdentifiers(), true)) {
        $errors[] = 'Unknown time zone.';
    }
    if (text_len($form['motd']) > 1000) {
        $errors[] = 'The welcome message is longer than 1000 characters.';
    }
    $ranges = [
        'invites_per_user' => [0, 1000, 'Invitations per member'],
        'invite_days' => [1, 365, 'Invitation lifetime'],
        'members_per_page' => [5, 100, 'Members per page'],
    ];
    foreach ($ranges as $name => [$min, $max, $label]) {
        if (!ctype_digit($form[$name]) || (int) $form[$name] < $min || (int) $form[$name] > $max) {
            $errors[] = $label . ' must be a number from ' . $min . ' to ' . $max . '.';
        }
    }
    return $errors;
}

function settings_save(array $form): void
{
    foreach (['invites_per_user', 'invite_days', 'members_per_page'] as $name) {
        $form[$name] = (string) (int) $form[$name];
    }
    foreach ($form as $name => $value) {
        setting_save($name, $value);
    }
}

function settings_rows_html(array $form): string
{
    $out = '<tr><td class="row1" width="40%"><b>Site name</b></td><td class="row2">'
        . '<input type="text" name="site_name" size="30" maxlength="40" value="' . e($form['site_name']) . '"></td></tr>';
    $out .= '<tr><td class="row1"><b>Tagline</b><br><span class="gensmall">Shown under the site name</span></td><td class="row2">'
        . '<input type="text" name="tagline" size="50" maxlength="100" value="' . e($form['tagline']) . '"></td></tr>';
    $out .= '<tr><td class="row1"><b>Time zone</b></td><td class="row2"><select name="timezone">';
    foreach (DateTimeZone::listIdentifiers() as $zone) {
        $out .= '<option value="' . e($zone) . '"' . ($zone === $form['timezone'] ? ' selected' : '') . '>' . e($zone) . '</option>';
    }
    $out .= '</select></td></tr>';
    $out .= '<tr><td class="row1"><b>Source code address</b><br><span class="gensmall">Link to the source of the running '
        . 'version, shown in the footer. Required by the AGPL for public sites.</span></td><td class="row2">'
        . '<input type="text" name="source_url" size="50" maxlength="255" value="' . e($form['source_url']) . '"></td></tr>';
    $out .= '<tr><td class="row1"><b>Welcome message</b><br><span class="gensmall">Shown on the index page</span></td>'
        . '<td class="row2"><textarea name="motd" rows="4" cols="50">' . e($form['motd']) . '</textarea></td></tr>';
    $out .= '<tr><td class="row1"><b>Registration</b><br><span class="gensmall">When closed, invitation codes are not accepted</span></td>'
        . '<td class="row2"><label><input type="checkbox" name="registration_open" value="1"'
        . ($form['registration_open'] === '1' ? ' checked' : '') . '> Registration is open</label></td></tr>';
    $out .= '<tr><td class="row1"><b>Invitations per member</b><br><span class="gensmall">Default quota, revoked ones are not counted</span></td>'
        . '<td class="row2"><input type="text" name="invites_per_user" size="5" maxlength="4" value="' . e($form['invites_per_user']) . '"></td></tr>';
    $out .= '<tr><td class="row1"><b>Invitation lifetime, days</b></td><td class="row2">'
        . '<input type="text" name="invite_days" size="5" maxlength="3" value="' . e($form['invite_days']) . '"></td></tr>';
    $out .= '<tr><td class="row1"><b>Members per page</b></td><td class="row2">'
        . '<input type="text" name="members_per_page" size="5" maxlength="3" value="' . e($form['members_per_page']) . '"></td></tr>';
    return $out;
}
