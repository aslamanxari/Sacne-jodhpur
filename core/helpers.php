<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    if (
        str_starts_with($path, 'http://') ||
        str_starts_with($path, 'https://') ||
        str_starts_with($path, 'mailto:') ||
        str_starts_with($path, 'tel:') ||
        str_starts_with($path, '#')
    ) {
        return $path;
    }
    $path = ltrim($path, '/');
    return $path === '' ? (BASE_URL ?: '/') : BASE_URL . '/' . $path;
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    return BASE_URL . '/public/' . $path;
}

function upload_url(?string $path): string
{
    if (!$path) {
        return '';
    }
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    return BASE_URL . '/public/uploads/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http') ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'page-' . time();
}

function safe_slug(?string $slug, string $fallback = 'contact-us'): string
{
    $clean = trim(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$slug) ?? '', '/');
    return $clean !== '' ? $clean : $fallback;
}

function sanitize_html(string $html): string
{
    $html = preg_replace('/<(script|object|embed|applet|meta|link)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
    $html = preg_replace('/<(script|object|embed|applet|meta|link)\b[^>]*\/?>/is', '', $html) ?? $html;
    $html = preg_replace_callback('/<iframe\b[^>]*>.*?<\/iframe>/is', static function (array $m): string {
        $uploadsPrefix = preg_quote(BASE_URL . '/public/uploads/', '/');
        if (preg_match('/\bsrc\s*=\s*["\'](https:\/\/(?:www\.youtube\.com\/embed\/|maps\.google\.com\/|www\.google\.com\/maps)[^"\']*|' . $uploadsPrefix . '[^"\']*)["\']/i', $m[0], $srcMatch)) {
            if (!str_contains($srcMatch[1], '..')) {
                return $m[0];
            }
        }
        return '';
    }, $html) ?? $html;
    $html = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
    $html = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1=$2#$2', $html) ?? $html;
    return trim($html);
}

function get_all_settings(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    try {
        $rows = db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        foreach ($rows as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable) {
        // DB might not be seeded yet
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $all = get_all_settings();
    return $all[$key] ?? $default;
}

function flash(string $key, ?string $message = null, string $type = 'success'): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if ($message !== null) {
        $_SESSION['_flash'][$key] = ['message' => $message, 'type' => $type];
        return null;
    }
    if (isset($_SESSION['_flash'][$key])) {
        $data = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $data;
    }
    return null;
}

function get_menus(string $location = 'header'): array
{
    static $publishedSlugs = null;
    if ($publishedSlugs === null) {
        $slugs = db()->query('SELECT slug FROM pages WHERE is_published = 1')->fetchAll(PDO::FETCH_COLUMN);
        $publishedSlugs = array_flip($slugs ?: []);
    }

    $stmt = db()->prepare('SELECT * FROM menus WHERE location = ? AND is_active = 1 ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$location]);
    $rows = $stmt->fetchAll();

    $tree = [];
    $children = [];
    foreach ($rows as $row) {
        $url = trim((string)($row['url'] ?? ''));
        if ($url !== '' && $url !== '/' && !str_starts_with($url, '#') && !preg_match('#^https?://#i', $url)) {
            $path = ltrim((string)(parse_url($url, PHP_URL_PATH) ?? ''), '/');
            if ($path !== '' && preg_match('/^[a-zA-Z0-9_-]+$/', $path) && !isset($publishedSlugs[$path])) {
                continue;
            }
        }

        if ((int)$row['parent_id'] === 0) {
            $row['children'] = [];
            $tree[$row['id']] = $row;
        } else {
            $children[$row['parent_id']][] = $row;
        }
    }
    foreach ($children as $parentId => $items) {
        if (isset($tree[$parentId])) {
            $tree[$parentId]['children'] = $items;
        }
    }
    return array_values($tree);
}

function current_route(): string
{
    $route = $_GET['route'] ?? '';
    return trim($route, '/');
}
