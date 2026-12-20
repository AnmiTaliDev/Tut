<?php
// SPDX-License-Identifier: AGPL-3.0-only

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_require(): void
{
    $sent = $_POST['csrf'] ?? $_GET['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        message_page(
            'Error',
            'The form token is invalid or has expired. Go back, reload the page and try again.',
            url('index.php'),
            'Return to the index'
        );
    }
}
