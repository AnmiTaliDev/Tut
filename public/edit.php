<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$card = db_row('SELECT * FROM cards WHERE user_id = ?', [$user['id']]);
$links = card_links($user['id']);
$errors = [];
$kinds = link_kinds();
$max_links = cfg('max_links');

$form = [
    'headline' => $card['headline'],
    'location' => $card['location'],
    'about' => $card['about'],
    'hidden' => (bool) $card['hidden'],
    'links' => array_map(
        fn($link) => ['kind' => $link['kind'], 'label' => $link['label'], 'url' => $link['url']],
        $links
    ),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $form['headline'] = post_str('headline');
    $form['location'] = post_str('location');
    $form['about'] = post_str('about', true);
    $form['hidden'] = post_str('hidden') === '1';
    $form['links'] = [];

    if (text_len($form['headline']) > cfg('headline_max')) {
        $errors[] = 'The headline is longer than ' . cfg('headline_max') . ' characters.';
    }
    if (text_len($form['location']) > cfg('location_max')) {
        $errors[] = 'The location is longer than ' . cfg('location_max') . ' characters.';
    }
    if (text_len($form['about']) > cfg('about_max')) {
        $errors[] = 'The text about you is longer than ' . cfg('about_max') . ' characters.';
    }

    $kind_list = post_array('link_kind');
    $label_list = post_array('link_label');
    $url_list = post_array('link_url');
    for ($i = 0; $i < $max_links; $i++) {
        $kind = is_string($kind_list[$i] ?? null) ? $kind_list[$i] : 'other';
        $label = is_string($label_list[$i] ?? null) ? clean_text($label_list[$i], false) : '';
        $value = is_string($url_list[$i] ?? null) ? clean_text($url_list[$i], false) : '';
        if ($value === '') {
            continue;
        }
        if (!isset($kinds[$kind])) {
            $kind = 'other';
        }
        if (text_len($label) > cfg('link_label_max')) {
            $errors[] = 'Link ' . ($i + 1) . ': the label is longer than ' . cfg('link_label_max') . ' characters.';
        }
        $normalized = link_normalize($kind, $value);
        if ($normalized === null) {
            $errors[] = 'Link ' . ($i + 1) . ': the address is not valid.';
            $normalized = $value;
        }
        $form['links'][] = ['kind' => $kind, 'label' => $label, 'url' => $normalized];
    }

    $new_photo = null;
    if ($errors === []) {
        [$new_photo, $photo_error] = photo_process($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        if ($photo_error !== null) {
            $errors[] = $photo_error;
        }
    }

    if ($errors === []) {
        $photo = $card['photo'];
        if ($new_photo !== null) {
            $photo = $new_photo;
        } elseif (post_str('remove_photo') === '1') {
            $photo = '';
        }
        db()->beginTransaction();
        db_run(
            'UPDATE cards SET headline = ?, location = ?, about = ?, photo = ?, hidden = ?, updated_at = ? WHERE user_id = ?',
            [$form['headline'], $form['location'], $form['about'], $photo, $form['hidden'] ? 1 : 0, time(), $user['id']]
        );
        db_run('DELETE FROM links WHERE user_id = ?', [$user['id']]);
        foreach ($form['links'] as $position => $link) {
            db_run(
                'INSERT INTO links (user_id, kind, label, url, position) VALUES (?, ?, ?, ?, ?)',
                [$user['id'], $link['kind'], $link['label'], $link['url'], $position]
            );
        }
        db()->commit();
        if ($photo !== $card['photo']) {
            photo_delete($card['photo']);
        }
        flash_set('Your card has been saved.');
        redirect(page_url('card.php', ['u' => $user['username']]));
    }
}

page_head('Edit card', 'edit');
flash_show();
errors_box($errors);
echo '<form method="post" enctype="multipart/form-data" action="' . e(url('edit.php')) . '">' . csrf_field();
echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th colspan="2" align="left">Your card</th></tr>';
echo '<tr><td class="row1" width="30%"><b>Headline</b><br><span class="gensmall">Who you are in a few words, up to '
    . cfg('headline_max') . ' characters</span></td><td class="row2"><input type="text" name="headline" size="50" maxlength="'
    . cfg('headline_max') . '" value="' . e($form['headline']) . '"></td></tr>';
echo '<tr><td class="row1"><b>Location</b></td><td class="row2"><input type="text" name="location" size="30" maxlength="'
    . cfg('location_max') . '" value="' . e($form['location']) . '"></td></tr>';
echo '<tr><td class="row1"><b>About you</b><br><span class="gensmall">Plain text, up to ' . cfg('about_max')
    . ' characters</span></td><td class="row2"><textarea name="about" rows="8" cols="55">' . e($form['about'])
    . '</textarea></td></tr>';
echo '<tr><td class="row1"><b>Photo</b><br><span class="gensmall">JPEG, PNG, GIF or WebP, up to '
    . e(fmt_bytes(cfg('max_photo_bytes'))) . '. It is cropped to a square.</span></td><td class="row2">';
if ($card['photo'] !== '') {
    echo '<img class="photo" src="' . e(photo_url($card['photo'])) . '" width="96" height="96" alt=""><br>'
        . '<label><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label><br>';
}
echo '<input type="file" name="photo" size="35"></td></tr>';
echo '<tr><td class="row1"><b>Visibility</b></td><td class="row2"><label><input type="checkbox" name="hidden" value="1"'
    . ($form['hidden'] ? ' checked' : '') . '> Hide my card from other members</label></td></tr>';
echo '<tr><td class="cat" colspan="2"><span class="cattitle">Links</span></td></tr>';
echo '<tr><td class="row1"><b>Social networks and sites</b><br><span class="gensmall">Up to ' . $max_links
    . ' links. Leave the address empty to skip a row.</span></td><td class="row2">';
for ($i = 0; $i < $max_links; $i++) {
    $link = $form['links'][$i] ?? ['kind' => 'website', 'label' => '', 'url' => ''];
    echo '<select name="link_kind[]">';
    foreach ($kinds as $key => $label) {
        echo '<option value="' . e($key) . '"' . ($key === $link['kind'] ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    echo '</select> <input type="text" name="link_label[]" size="14" maxlength="' . cfg('link_label_max')
        . '" placeholder="Label" value="' . e($link['label']) . '"> <input type="text" name="link_url[]" size="32" maxlength="'
        . cfg('link_url_max') . '" placeholder="Address" value="' . e($link['url']) . '"><br>';
}
echo '</td></tr>';
echo '<tr><td class="cat" colspan="2" align="center"><input type="submit" class="mainoption" value="Save card"></td></tr>';
echo '</table></form>';
page_foot();
