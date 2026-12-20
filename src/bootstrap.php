<?php
// SPDX-License-Identifier: AGPL-3.0-only

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/photo.php';
require_once __DIR__ . '/invites.php';
require_once __DIR__ . '/users.php';
require_once __DIR__ . '/card.php';
require_once __DIR__ . '/view.php';

function handle_exception(Throwable $error): void
{
    error_log((string) $error);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo "Internal server error.\n";
}

ini_set('display_errors', '0');
set_exception_handler('handle_exception');
date_default_timezone_set(setting('timezone'));
mb_internal_encoding('UTF-8');

header("Content-Security-Policy: default-src 'self'; img-src 'self'; style-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

session_name('tut_sid');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => is_https(),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if (!defined('TUT_INSTALLER') && !is_installed()) {
    redirect(url('install.php'));
}
