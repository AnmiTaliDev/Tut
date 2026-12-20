<?php
// SPDX-License-Identifier: AGPL-3.0-only

function cfg(string $key)
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }
    return $config[$key];
}

function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

function base_path(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    if (basename($dir) === 'admin') {
        $dir = dirname($dir);
    }
    return rtrim($dir, '/');
}

function url(string $path = ''): string
{
    return base_path() . '/' . $path;
}

function page_url(string $file, array $params = []): string
{
    $query = http_build_query($params);
    return url($file) . ($query === '' ? '' : '?' . $query);
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function fmt_date(?int $time): string
{
    return $time ? date('d M Y, H:i', $time) : 'never';
}

function fmt_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function clean_text(string $text, bool $multiline): string
{
    if (!mb_check_encoding($text, 'UTF-8')) {
        return '';
    }
    $text = str_replace("\r\n", "\n", $text);
    $text = str_replace("\r", "\n", $text);
    if ($multiline) {
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);
    } else {
        $text = preg_replace('/[\x00-\x1F\x7F]/u', '', $text);
    }
    return trim($text);
}

function post_str(string $key, bool $multiline = false): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? clean_text($value, $multiline) : '';
}

function get_str(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? clean_text($value, false) : '';
}

function post_int(string $key): int
{
    return (int) post_str($key);
}

function get_int(string $key, int $default = 0): int
{
    $value = get_str($key);
    return $value === '' ? $default : (int) $value;
}

function post_array(string $key): array
{
    $value = $_POST[$key] ?? [];
    return is_array($value) ? $value : [];
}

function text_len(string $text): int
{
    return mb_strlen($text, 'UTF-8');
}

function like_escape(string $text): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $text);
}

function paginate(int $total, int $per_page, int $page, string $file, array $params): array
{
    $pages = max(1, (int) ceil($total / $per_page));
    $page = min(max(1, $page), $pages);
    $html = 'Page <b>' . $page . '</b> of <b>' . $pages . '</b>';
    if ($pages > 1) {
        $html .= ' &nbsp;';
        $last = 0;
        for ($i = 1; $i <= $pages; $i++) {
            if ($i !== 1 && $i !== $pages && abs($i - $page) > 2) {
                continue;
            }
            if ($i - $last > 1) {
                $html .= '... ';
            }
            if ($i === $page) {
                $html .= '<b>' . $i . '</b> ';
            } else {
                $html .= '<a href="' . e(page_url($file, $params + ['page' => $i])) . '">' . $i . '</a> ';
            }
            $last = $i;
        }
    }
    return ['page' => $page, 'offset' => ($page - 1) * $per_page, 'html' => $html];
}
