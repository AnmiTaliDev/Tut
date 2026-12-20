<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../../src/bootstrap.php';

require_rank(2);

$query = get_str('q');
$where = '1 = 1';
$args = [];
if ($query !== '') {
    $where = "(u.username LIKE ? ESCAPE '\\' OR c.headline LIKE ? ESCAPE '\\')";
    $like = '%' . like_escape($query) . '%';
    $args = [$like, $like];
}
$page = get_int('page', 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = post_str('action');
    $id = post_int('id');
    $card = db_row('SELECT * FROM cards WHERE user_id = ?', [$id]);
    if ($card !== null) {
        if ($action === 'lock' || $action === 'unlock') {
            db_run('UPDATE cards SET locked = ? WHERE user_id = ?', [$action === 'lock' ? 1 : 0, $id]);
            audit('card.' . $action, 'user=' . $id);
            flash_set($action === 'lock' ? 'The card has been locked.' : 'The card has been unlocked.');
        } elseif ($action === 'photo') {
            db_run("UPDATE cards SET photo = '' WHERE user_id = ?", [$id]);
            photo_delete($card['photo']);
            audit('card.photo', 'user=' . $id);
            flash_set('The photo has been removed.');
        }
    }
    redirect(page_url('admin/cards.php', ['q' => $query, 'page' => $page]));
}

$total = db_val('SELECT COUNT(*) FROM cards c JOIN users u ON u.id = c.user_id WHERE ' . $where, $args);
$pager = paginate($total, 25, $page, 'admin/cards.php', ['q' => $query]);
$rows = db_all(
    'SELECT u.id, u.username, u.banned, c.headline, c.photo, c.hidden, c.locked, c.views, c.updated_at
     FROM cards c JOIN users u ON u.id = c.user_id WHERE ' . $where . '
     ORDER BY c.updated_at DESC LIMIT 25 OFFSET ' . $pager['offset'],
    $args
);

admin_head('Cards', 'cards');
flash_show();
echo '<form method="get" action="' . e(url('admin/cards.php')) . '"><span class="gensmall">Find a card: '
    . '<input type="text" name="q" size="20" maxlength="40" value="' . e($query) . '"> '
    . '<input type="submit" class="mainoption" value="Search"></span></form><br>';
echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th align="left">User</th><th align="left">Headline</th><th>State</th><th>Views</th><th>Updated</th><th>Actions</th></tr>';
if ($rows === []) {
    echo '<tr><td class="row1" colspan="6" align="center">No cards found.</td></tr>';
}
foreach ($rows as $i => $row) {
    $class = $i % 2 === 0 ? 'row1' : 'row2';
    $state = [];
    if ($row['locked']) {
        $state[] = 'locked';
    }
    if ($row['hidden']) {
        $state[] = 'hidden';
    }
    if ($row['banned']) {
        $state[] = 'banned';
    }
    echo '<tr><td class="' . $class . '"><a href="' . e(page_url('card.php', ['u' => $row['username']])) . '"><b>'
        . e($row['username']) . '</b></a></td>';
    echo '<td class="' . $class . '">' . e($row['headline']) . '</td>';
    echo '<td class="' . $class . '" align="center">' . e($state === [] ? 'public' : implode(', ', $state)) . '</td>';
    echo '<td class="' . $class . '" align="center">' . (int) $row['views'] . '</td>';
    echo '<td class="' . $class . '" align="center"><span class="gensmall">' . e(fmt_date($row['updated_at'])) . '</span></td>';
    echo '<td class="' . $class . '" align="center" nowrap>';
    $buttons = [[$row['locked'] ? 'unlock' : 'lock', $row['locked'] ? 'Unlock' : 'Lock']];
    if ($row['photo'] !== '') {
        $buttons[] = ['photo', 'Remove photo'];
    }
    foreach ($buttons as $button) {
        echo '<form class="inline" method="post" action="' . e(url('admin/cards.php')) . '">' . csrf_field()
            . '<input type="hidden" name="id" value="' . (int) $row['id'] . '"><input type="hidden" name="q" value="' . e($query)
            . '"><input type="hidden" name="action" value="' . $button[0] . '"><input type="submit" class="liteoption" value="'
            . e($button[1]) . '"></form> ';
    }
    echo '</td></tr>';
}
echo '</table><br><span class="gensmall">' . $pager['html'] . '</span>';
admin_foot();
