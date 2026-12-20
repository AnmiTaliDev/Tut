<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../src/bootstrap.php';

$viewer = current_user();
$card = card_load(get_str('u'));
if ($card === null || !card_can_view($card, $viewer)) {
    http_response_code(404);
    message_page('Card not found', 'There is no such card.', url('members.php'), 'Browse members');
}

$own = $viewer !== null && $viewer['id'] === $card['uid'];
if (!$own && card_is_public($card) && empty($_SESSION['seen'][$card['uid']])) {
    $_SESSION['seen'][$card['uid']] = true;
    db_run('UPDATE cards SET views = views + 1 WHERE user_id = ?', [$card['uid']]);
    $card['views']++;
}

page_head($card['username'], $own ? 'card' : 'members');
flash_show();
if (!card_is_public($card)) {
    $why = $card['banned'] ? 'The account is banned.' : ($card['locked'] ? 'The card is hidden by the staff.'
        : ($card['hidden'] ? 'The card is hidden by its owner.' : 'The card is empty.'));
    notice_box('This card is not public. ' . $why);
}
echo card_html($card, card_links($card['uid']));
echo '<br><span class="gensmall">';
if ($own) {
    echo '<a href="' . e(url('edit.php')) . '">Edit your card</a>';
} elseif ($viewer !== null && user_rank($viewer) >= 2) {
    echo '<a href="' . e(page_url('admin/user.php', ['id' => $card['uid']])) . '">Manage this user</a>';
}
echo '</span>';
page_foot();
