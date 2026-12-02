<?php
/**
 * talknook - shared helpers.
 * Author: Vaibhav - https://github.com/thisisforlearn
 * License: GPL-3.0
 */

declare(strict_types=1);

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): int
{
    return time();
}

function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    return is_string($path) ? $path : '/';
}

function url(string $path = '/'): string
{
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . $path;
    }
    return $path;
}

function asset(string $path): string
{
    $path = '/' . ltrim($path, '/');
    $config = $GLOBALS['talknook_config'] ?? [];
    $version = is_array($config) ? (string)($config['asset_version'] ?? '1') : '1';
    return $path . '?v=' . rawurlencode($version);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function form_method(): string
{
    if (!is_post()) {
        return 'GET';
    }
    $override = strtoupper((string)($_POST['_method'] ?? ''));
    return in_array($override, ['POST', 'PUT', 'PATCH', 'DELETE'], true) ? $override : 'POST';
}

function flash(string $message, string $type = 'info'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($items) ? $items : [];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(Auth::csrfToken()) . '">';
}

function ago(int $timestamp): string
{
    $diff = max(0, now() - $timestamp);
    if ($diff < 60) {
        return $diff . 's ago';
    }
    if ($diff < 3600) {
        return intdiv($diff, 60) . 'm ago';
    }
    if ($diff < 86400) {
        return intdiv($diff, 3600) . 'h ago';
    }
    if ($diff < 2592000) {
        return intdiv($diff, 86400) . 'd ago';
    }
    if ($diff < 31536000) {
        return intdiv($diff, 2592000) . 'mo ago';
    }
    return intdiv($diff, 31536000) . 'y ago';
}

function number_short(int $number): string
{
    $abs = abs($number);
    if ($abs >= 1000000) {
        return round($number / 1000000, 1) . 'm';
    }
    if ($abs >= 1000) {
        return round($number / 1000, 1) . 'k';
    }
    return (string)$number;
}

function slugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    return trim($value, '-');
}

function valid_username(string $value): bool
{
    return (bool)preg_match('/^[A-Za-z0-9_]{3,32}$/', $value);
}

function safe_url(string $value): ?string
{
    $value = trim($value);
    if ($value === '' || !preg_match('#^https?://#i', $value)) {
        return null;
    }
    $parts = parse_url($value);
    if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
        return null;
    }
    $scheme = strtolower((string)$parts['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }
    $host = strtolower((string)$parts['host']);
    if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        return null;
    }
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $public = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        if ($public === false) {
            return null;
        }
    } else {
        $ips = @gethostbynamel($host);
        if (is_array($ips)) {
            foreach ($ips as $ip) {
                $public = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
                if ($public === false) {
                    return null;
                }
            }
        }
    }
    return $value;
}

/** Accept a root-relative local upload or a validated external http(s) URL. */
function media_url(string $value): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    if (str_starts_with($value, '/')) {
        if (str_starts_with($value, '//') || str_contains($value, '..') || str_contains($value, '\\')) {
            return null;
        }
        return preg_match('#^/uploads/\d{6}/[a-f0-9]{24}\.(jpg|png|gif|webp)$#', $value) ? $value : null;
    }
    return safe_url($value);
}

/** Whitelisted video embeds. No arbitrary third-party iframes are allowed. */
function embed_url(string $value): ?string
{
    $parts = parse_url($value);
    if ($parts === false || empty($parts['host'])) {
        return null;
    }
    $host = strtolower($parts['host']);
    $path = $parts['path'] ?? '';

    if ($host === 'youtube.com' || $host === 'www.youtube.com' || $host === 'm.youtube.com') {
        if (str_starts_with($path, '/watch')) {
            parse_str($parts['query'] ?? '', $query);
            $id = (string)($query['v'] ?? '');
            if (preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
                return 'https://www.youtube-nocookie.com/embed/' . $id;
            }
        }
        if (preg_match('#^/(?:embed|shorts)/([A-Za-z0-9_-]{11})#', $path, $m)) {
            return 'https://www.youtube-nocookie.com/embed/' . $m[1];
        }
    }
    if ($host === 'youtu.be' && preg_match('#^/([A-Za-z0-9_-]{11})#', $path, $m)) {
        return 'https://www.youtube-nocookie.com/embed/' . $m[1];
    }
    if (($host === 'player.vimeo.com' || $host === 'vimeo.com') && preg_match('#/(?:video/)?(\d{6,12})#', $path, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }
    return null;
}

/** Minimal safe text formatter. No user HTML is ever stored or rendered. */
function format_body(string $text): string
{
    $text = h($text);
    $links = [];

    // Pull links into placeholders so bold/quote regexes never touch generated HTML.
    if (str_contains($text, 'http')) {
        $text = preg_replace_callback('~(https?://[^\s<>"\']+)~', static function (array $m) use (&$links): string {
            $encoded = $m[1];
            $raw = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (safe_url($raw) === null) {
                return $encoded;
            }
            $key = "\x02L" . count($links) . "\x03";
            $links[$key] = '<a href="' . h($raw) . '" rel="nofollow noopener noreferrer" target="_blank">' . h($raw) . '</a>';
            return $key;
        }, $text) ?? $text;
    }

    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text) ?? $text;
    $text = preg_replace('/^&gt;\s?(.*)$/m', '<span class="quote-line">&gt; $1</span>', $text) ?? $text;
    foreach ($links as $key => $html) {
        $text = str_replace($key, $html, $text);
    }
    return nl2br($text, false);
}

function render(string $view, array $data = [], string $title = ''): void
{
    $data['page_title'] = $title !== '' ? $title . ' - talknook' : 'talknook';
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../views/layout_header.php';
    require __DIR__ . '/../views/' . $view . '.php';
    require __DIR__ . '/../views/layout_footer.php';
}

function abort(int $code = 404, string $message = 'Not found'): never
{
    http_response_code($code);
    // Errors must not trigger sidebar/community DB queries on bot probes.
    require __DIR__ . '/../views/error_minimal.php';
    exit;
}

function ip_key(): string
{
    // Never include client-controlled headers such as User-Agent in a rate-limit bucket.
    return substr(hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown')), 0, 24);
}

function pager(int $page, int $totalPages): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $out = '<nav class="pager" aria-label="Pagination">';
    if ($page > 1) {
        $out .= '<a class="btn btn-small" href="' . h(url(current_path_with_page($page - 1))) . '">Prev</a>';
    }
    $out .= '<span>Page ' . $page . ' / ' . $totalPages . '</span>';
    if ($page < $totalPages) {
        $out .= '<a class="btn btn-small" href="' . h(url(current_path_with_page($page + 1))) . '">Next</a>';
    }
    return $out . '</nav>';
}

function current_path_with_page(int $page): string
{
    $path = request_path();
    $query = $_GET;
    $query['page'] = $page;
    return $path . '?' . http_build_query($query);
}
