<?php
// SPDX-License-Identifier: AGPL-3.0-only

function photo_process(array $file): array
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return [null, 'The photo is too large.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'The photo upload failed.'];
    }
    if ($file['size'] > cfg('max_photo_bytes')) {
        return [null, 'The photo is larger than ' . fmt_bytes(cfg('max_photo_bytes')) . '.'];
    }
    $info = getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];
    if ($info === false || !in_array($info[2], $types, true)) {
        return [null, 'The photo must be a JPEG, PNG, GIF or WebP image.'];
    }
    if ($info[0] > cfg('max_photo_pixels') || $info[1] > cfg('max_photo_pixels')) {
        return [null, 'The photo dimensions are too large.'];
    }
    $source = imagecreatefromstring(file_get_contents($file['tmp_name']));
    if ($source === false) {
        return [null, 'The photo could not be read.'];
    }
    $width = imagesx($source);
    $height = imagesy($source);
    $side = min($width, $height);
    $size = cfg('photo_size');
    $target = imagecreatetruecolor($size, $size);
    imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
    imagecopyresampled($target, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $size, $size, $side, $side);
    $name = bin2hex(random_bytes(8)) . '.jpg';
    if (!imagejpeg($target, cfg('upload_dir') . '/' . $name, 85)) {
        return [null, 'The photo could not be saved.'];
    }
    return [$name, null];
}

function photo_delete(string $name): void
{
    if (preg_match('/^[0-9a-f]{16}\.jpg$/', $name) === 1) {
        @unlink(cfg('upload_dir') . '/' . $name);
    }
}

function photo_url(string $name): string
{
    return url('uploads/' . $name);
}
