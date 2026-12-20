<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../src/bootstrap.php';

$query = get_str('q');
$sorts = ['new' => 'u.id DESC', 'name' => 'u.username COLLATE NOCASE ASC', 'views' => 'c.views DESC, u.id DESC'];
$sort = get_str('sort');
if (!isset($sorts[$sort])) {
    $sort = 'new';
}

$where = CARD_PUBLIC_SQL;
$args = [];
if ($query !== '') {
    $where .= " AND (u.username LIKE ? ESCAPE '\\' OR c.headline LIKE ? ESCAPE '\\' OR c.location LIKE ? ESCAPE '\\')";
    $like = '%' . like_escape($query) . '%';
    $args = [$like, $like, $like];
}

$per_page = (int) setting('members_per_page');
$total = db_val('SELECT COUNT(*) FROM cards c JOIN users u ON u.id = c.user_id WHERE ' . $where, $args);
$params = ['q' => $query, 'sort' => $sort];
$pager = paginate($total, $per_page, get_int('page', 1), 'members.php', $params);
$rows = db_all(
    'SELECT u.username, u.created_at, c.headline, c.location, c.views
     FROM cards c JOIN users u ON u.id = c.user_id WHERE ' . $where . '
     ORDER BY ' . $sorts[$sort] . ' LIMIT ' . $per_page . ' OFFSET ' . $pager['offset'],
    $args
);

page_head('Members', 'members');
echo '<form method="get" action="' . e(url('members.php')) . '">';
echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th align="left">Search members</th></tr><tr><td class="row1"><span class="gensmall">';
echo 'Find: <input type="text" name="q" size="25" maxlength="40" value="' . e($query) . '"> Sort by: <select name="sort">';
foreach (['new' => 'Newest', 'name' => 'Username', 'views' => 'Views'] as $key => $label) {
    echo '<option value="' . $key . '"' . ($key === $sort ? ' selected' : '') . '>' . $label . '</option>';
}
echo '</select> <input type="submit" class="mainoption" value="Search"></span></td></tr></table></form><br>';

echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
echo '<tr><th align="left">Member</th><th align="left">Headline</th><th align="left">Location</th>'
    . '<th>Joined</th><th>Views</th></tr>';
if ($rows === []) {
    echo '<tr><td class="row1" colspan="5" align="center">No cards found.</td></tr>';
}
foreach ($rows as $i => $row) {
    $class = $i % 2 === 0 ? 'row1' : 'row2';
    echo '<tr><td class="' . $class . '"><a href="' . e(page_url('card.php', ['u' => $row['username']])) . '"><b>'
        . e($row['username']) . '</b></a></td>';
    echo '<td class="' . $class . '">' . e($row['headline']) . '</td>';
    echo '<td class="' . $class . '">' . e($row['location']) . '</td>';
    echo '<td class="' . $class . '" align="center"><span class="gensmall">' . e(date('d M Y', $row['created_at'])) . '</span></td>';
    echo '<td class="' . $class . '" align="center">' . (int) $row['views'] . '</td></tr>';
}
echo '</table><br><span class="gensmall">' . $pager['html'] . '</span>';
page_foot();
