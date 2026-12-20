<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../src/bootstrap.php';

$user = current_user();
$members = db_val('SELECT COUNT(*) FROM users WHERE banned = 0');
$cards = db_val('SELECT COUNT(*) FROM cards c JOIN users u ON u.id = c.user_id WHERE ' . CARD_PUBLIC_SQL);
$newest_member = db_row('SELECT username FROM users WHERE banned = 0 ORDER BY id DESC LIMIT 1');
$newest = db_all(
    'SELECT u.username, u.created_at, c.headline, c.location, c.photo
     FROM cards c JOIN users u ON u.id = c.user_id WHERE ' . CARD_PUBLIC_SQL . '
     ORDER BY c.updated_at DESC LIMIT 10'
);

page_head('Index', 'index');
flash_show();

echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th align="left">Welcome</th></tr>';
echo '<tr><td class="row1"><span class="genmed">' . nl2br(e(setting('motd'))) . '</span></td></tr></table><br>';

echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th align="left" colspan="4">Recently updated cards</th></tr>';
echo '<tr><td class="cat" width="130"><span class="cattitle">Member</span></td>'
    . '<td class="cat"><span class="cattitle">Headline</span></td>'
    . '<td class="cat" width="130"><span class="cattitle">Location</span></td>'
    . '<td class="cat" width="110"><span class="cattitle">Joined</span></td></tr>';
if ($newest === []) {
    echo '<tr><td class="row1" colspan="4" align="center">There are no cards yet.</td></tr>';
}
foreach ($newest as $i => $row) {
    $class = $i % 2 === 0 ? 'row1' : 'row2';
    echo '<tr><td class="' . $class . '"><a href="' . e(page_url('card.php', ['u' => $row['username']])) . '"><b>'
        . e($row['username']) . '</b></a></td>';
    echo '<td class="' . $class . '">' . e($row['headline']) . '</td>';
    echo '<td class="' . $class . '">' . e($row['location']) . '</td>';
    echo '<td class="' . $class . '"><span class="gensmall">' . e(date('d M Y', $row['created_at'])) . '</span></td></tr>';
}
echo '</table><br>';

echo '<table width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td valign="top" width="50%">';
echo '<table class="forumline" width="98%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th align="left">Statistics</th></tr><tr><td class="row1"><span class="gensmall">';
echo 'Registered members: <b>' . $members . '</b><br>Public cards: <b>' . $cards . '</b><br>';
if ($newest_member !== null) {
    echo 'Newest member: <a href="' . e(page_url('card.php', ['u' => $newest_member['username']])) . '"><b>'
        . e($newest_member['username']) . '</b></a>';
}
echo '</span></td></tr></table></td><td valign="top" width="50%">';

if ($user === null) {
    echo '<form method="post" action="' . e(url('login.php')) . '">' . csrf_field();
    echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
    echo '<tr><th align="left">Log in</th></tr><tr><td class="row1" align="center"><span class="gensmall">';
    echo 'Username: <input type="text" name="username" size="12" maxlength="20"> ';
    echo 'Password: <input type="password" name="password" size="12" maxlength="72"> ';
    echo '<input type="submit" class="mainoption" value="Log in"></span></td></tr></table></form>';
} else {
    echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
    echo '<tr><th align="left">Your account</th></tr><tr><td class="row1"><span class="gensmall">';
    echo 'Last visit: ' . e(fmt_date($user['last_login'])) . '<br>';
    $left = invites_left($user);
    echo 'Invitations left: <b>' . ($left === null ? 'unlimited' : $left) . '</b>';
    echo '</span></td></tr></table>';
}
echo '</td></tr></table>';

page_foot();
