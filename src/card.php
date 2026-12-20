<?php
// SPDX-License-Identifier: AGPL-3.0-only

const CARD_PUBLIC_SQL = "c.hidden = 0 AND c.locked = 0 AND u.banned = 0 AND (c.headline <> '' OR c.about <> '')";

function link_kinds(): array
{
    return [
        'website' => 'Website',
        'email' => 'E-mail',
        'telegram' => 'Telegram',
        'github' => 'GitHub',
        'gitlab' => 'GitLab',
        'mastodon' => 'Mastodon',
        'twitter' => 'Twitter',
        'youtube' => 'YouTube',
        'vk' => 'VKontakte',
        'discord' => 'Discord',
        'other' => 'Other',
    ];
}

function link_normalize(string $kind, string $value): ?string
{
    if ($kind === 'email') {
        $address = preg_replace('/^mailto:/i', '', $value);
        if (!filter_var($address, FILTER_VALIDATE_EMAIL) || strlen($address) > cfg('link_url_max') - 7) {
            return null;
        }
        return 'mailto:' . $address;
    }
    if (!preg_match('/^[a-z][a-z0-9+.-]*:/i', $value)) {
        $value = 'https://' . $value;
    }
    if (strlen($value) > cfg('link_url_max') || !filter_var($value, FILTER_VALIDATE_URL)) {
        return null;
    }
    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    if ($scheme !== 'http' && $scheme !== 'https') {
        return null;
    }
    if (preg_match('/[\s<>"\']/', $value)) {
        return null;
    }
    return $value;
}

function card_load(string $username): ?array
{
    return db_row(
        'SELECT u.id AS uid, u.username, u.role, u.banned, u.created_at, c.*
         FROM users u JOIN cards c ON c.user_id = u.id WHERE u.username = ?',
        [$username]
    );
}

function card_links(int $user_id): array
{
    return db_all('SELECT * FROM links WHERE user_id = ? ORDER BY position', [$user_id]);
}

function card_is_public(array $card): bool
{
    return !$card['hidden'] && !$card['locked'] && !$card['banned']
        && ($card['headline'] !== '' || $card['about'] !== '');
}

function card_can_view(array $card, ?array $viewer): bool
{
    if (card_is_public($card)) {
        return true;
    }
    if ($viewer === null) {
        return false;
    }
    return $viewer['id'] === $card['uid'] || user_rank($viewer) >= 2;
}

function card_link_html(array $link): string
{
    $kinds = link_kinds();
    $kind = $kinds[$link['kind']] ?? 'Other';
    $shown = $link['label'] !== '' ? $link['label'] : preg_replace('/^(https?:\/\/|mailto:)/i', '', $link['url']);
    return '<tr><td class="row2" width="90"><span class="gensmall"><b>' . e($kind) . '</b></span></td>'
        . '<td class="row1"><a href="' . e($link['url']) . '" rel="nofollow noopener noreferrer ugc" target="_blank">'
        . e($shown) . '</a></td></tr>';
}

function card_html(array $card, array $links): string
{
    $out = '<table class="forumline" width="100%" cellspacing="1" cellpadding="4" border="0">';
    $out .= '<tr><th colspan="2" align="left">' . e($card['username']) . '</th></tr>';
    $out .= '<tr><td class="row1 profileleft" width="180" valign="top" align="center">';
    if ($card['photo'] !== '') {
        $out .= '<img class="photo" src="' . e(photo_url($card['photo'])) . '" width="' . (int) cfg('photo_size')
            . '" height="' . (int) cfg('photo_size') . '" alt="">';
    } else {
        $out .= '<div class="nophoto">No photo</div>';
    }
    $out .= '<br><span class="gensmall">Member since: ' . e(date('d M Y', $card['created_at'])) . '<br>'
        . 'Views: ' . (int) $card['views'];
    if ($card['role'] !== 'user') {
        $out .= '<br>Rank: <b>' . ($card['role'] === 'admin' ? 'Administrator' : 'Moderator') . '</b>';
    }
    $out .= '</span></td><td class="row2" valign="top">';
    $out .= '<div class="headline">' . ($card['headline'] !== '' ? e($card['headline']) : '&nbsp;') . '</div>';
    if ($card['location'] !== '') {
        $out .= '<div class="gensmall">Location: ' . e($card['location']) . '</div>';
    }
    $out .= '<hr><div class="about">' . nl2br(e($card['about'])) . '</div>';
    if ($links !== []) {
        $out .= '<br><table class="forumline" width="100%" cellspacing="1" cellpadding="3" border="0">'
            . '<tr><td class="cat" colspan="2"><span class="cattitle">Links</span></td></tr>';
        foreach ($links as $link) {
            $out .= card_link_html($link);
        }
        $out .= '</table>';
    }
    $out .= '</td></tr></table>';
    return $out;
}
