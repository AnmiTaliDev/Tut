<?php
// SPDX-License-Identifier: AGPL-3.0-only

require __DIR__ . '/../src/bootstrap.php';

csrf_require();
if (current_user() !== null) {
    audit('logout');
    logout_user();
}
redirect(url('index.php'));
