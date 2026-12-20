<?php
// SPDX-License-Identifier: AGPL-3.0-only

function page_head(string $title, string $active = ''): void
{
    header('Content-Type: text/html; charset=utf-8');
    $user = current_user();
    $items = [['index', 'Home', 'index.php'], ['members', 'Members', 'members.php']];
    if ($user !== null) {
        $items[] = ['card', 'My card', 'card.php?u=' . rawurlencode($user['username'])];
        $items[] = ['edit', 'Edit card', 'edit.php'];
        $items[] = ['invites', 'Invites', 'invites.php'];
        $items[] = ['account', 'Account', 'account.php'];
        if (user_rank($user) >= 2) {
            $items[] = ['admin', 'Admin panel', 'admin/index.php'];
        }
        $items[] = ['logout', 'Log out [' . $user['username'] . ']', 'logout.php?csrf=' . csrf_token()];
    } else {
        $items[] = ['login', 'Log in', 'login.php'];
        $items[] = ['register', 'Register', 'register.php'];
    }
    echo '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">' . "\n";
    echo '<html lang="en"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
    echo '<title>' . e($title) . ' - ' . e(setting('site_name')) . '</title>';
    echo '<link rel="stylesheet" type="text/css" href="' . e(url('assets/style.css')) . '"></head><body>';
    echo '<a name="top"></a>';
    echo '<table class="wrap" width="100%" cellspacing="0" cellpadding="10" border="0"><tr><td class="bodyline">';
    echo '<table width="100%" cellspacing="0" cellpadding="0" border="0"><tr>';
    echo '<td class="logocell" valign="middle"><a href="' . e(url('index.php')) . '" class="logolink">'
        . '<span class="logo">' . e(setting('site_name')) . '</span></a><br>'
        . '<span class="tagline">' . e(setting('tagline')) . '</span></td>';
    echo '<td class="logocell" align="right" valign="middle"><span class="gensmall">'
        . ($user !== null ? 'Logged in as <b>' . e($user['username']) . '</b>' : 'You are not logged in')
        . '</span></td></tr></table>';
    echo '<table class="navbar" width="100%" cellspacing="0" cellpadding="2" border="0"><tr><td align="center">';
    $links = [];
    foreach ($items as $item) {
        $class = $item[0] === $active ? 'mainmenu current' : 'mainmenu';
        $links[] = '<a class="' . $class . '" href="' . e(url($item[2])) . '">' . e($item[1]) . '</a>';
    }
    echo implode(' &nbsp;|&nbsp; ', $links);
    echo '</td></tr></table><br>';
    echo '<span class="nav"><a href="' . e(url('index.php')) . '">' . e(setting('site_name')) . ' Index</a></span><br><br>';
}

function page_foot(): void
{
    $source = setting('source_url');
    echo '<br><div class="copyright">Powered by <b>Tut</b> &copy; ' . e(cfg('since')) . ' ' . e(cfg('owner'))
        . '. Released under the GNU Affero General Public License, version 3 only.';
    if ($source !== '') {
        echo ' <a href="' . e($source) . '">Source code</a>.';
    }
    echo '</div></td></tr></table></body></html>';
}

function admin_head(string $title, string $active): void
{
    $user = current_user();
    page_head($title, 'admin');
    $items = [['index', 'Admin index', 'admin/index.php', 2], ['users', 'Users', 'admin/users.php', 2],
        ['cards', 'Cards', 'admin/cards.php', 2], ['invites', 'Invites', 'admin/invites.php', 3],
        ['settings', 'Settings', 'admin/settings.php', 3], ['log', 'Action log', 'admin/log.php', 2]];
    echo '<table width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td width="170" valign="top">';
    echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
    echo '<tr><th>Administration</th></tr>';
    foreach ($items as $item) {
        if (user_rank($user) < $item[3]) {
            continue;
        }
        $label = $item[0] === $active ? '<b>' . e($item[1]) . '</b>' : e($item[1]);
        echo '<tr><td class="row1"><a href="' . e(url($item[2])) . '">' . $label . '</a></td></tr>';
    }
    echo '<tr><td class="row2"><a href="' . e(url('index.php')) . '">Board index</a></td></tr>';
    echo '</table></td><td width="12">&nbsp;</td><td valign="top">';
    echo '<span class="maintitle">' . e($title) . '</span><br><br>';
}

function admin_foot(): void
{
    echo '</td></tr></table>';
    page_foot();
}

function errors_box(array $errors): void
{
    if ($errors === []) {
        return;
    }
    echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
    echo '<tr><th align="left">Error</th></tr><tr><td class="row1"><span class="error">';
    foreach ($errors as $error) {
        echo e($error) . '<br>';
    }
    echo '</span></td></tr></table><br>';
}

function notice_box(string $text): void
{
    echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
    echo '<tr><th align="left">Information</th></tr><tr><td class="row1">' . e($text) . '</td></tr></table><br>';
}

function message_page(string $title, string $text, string $link = '', string $label = ''): never
{
    page_head($title);
    echo '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
    echo '<tr><th align="left">' . e($title) . '</th></tr>';
    echo '<tr><td class="row1" align="center"><br>' . e($text) . '<br><br>';
    if ($link !== '') {
        echo '<a href="' . e($link) . '">' . e($label) . '</a><br><br>';
    }
    echo '</td></tr></table>';
    page_foot();
    exit;
}

function flash_set(string $text): void
{
    $_SESSION['flash'] = $text;
}

function flash_show(): void
{
    if (isset($_SESSION['flash'])) {
        notice_box($_SESSION['flash']);
        unset($_SESSION['flash']);
    }
}
