<?php
/**
 * Serves Open Graph meta for crawlers on product/category pages, otherwise serves the SPA.
 */

$BACKEND = 'https://sahl-space-backend.first-link-logistics.com';
$SITE = 'https://sahl-space.com';
$DEFAULT_IMAGE = $SITE . '/og-image.png';
$INDEX = __DIR__ . '/index.html';

$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isBot = (bool) preg_match(
    '/facebookexternalhit|Facebot|Twitterbot|LinkedInBot|WhatsApp|TelegramBot|Discordbot|Slackbot|Pinterest|Applebot|Google-InspectionTool|Googlebot|bingbot|Bytespider|GPTBot|ChatGPT-User|ClaudeBot|curl|wget|python-requests|vkShare|W3C_Validator/i',
    $ua
);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

function fetch_json(string $url): ?array
{
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 5,
            'ignore_errors' => true,
            'header' => "Accept: application/json\r\nUser-Agent: SahlSpace-OG/1.0\r\n",
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
        ],
    ]);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false || $raw === '') {
        return null;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}

function clean_desc(?string $text, string $fallback): string
{
    if (!$text) {
        return $fallback;
    }
    $clean = preg_replace('/^-\s*/m', '', $text);
    $clean = preg_replace('/\n+/', ' ', $clean);
    $clean = trim((string) $clean);
    if (function_exists('mb_strlen')) {
        if (mb_strlen($clean) > 200) {
            $clean = mb_substr($clean, 0, 197) . '...';
        }
    } elseif (strlen($clean) > 200) {
        $clean = substr($clean, 0, 197) . '...';
    }
    return $clean ?: $fallback;
}

function image_abs(?string $url, string $backend, string $default): string
{
    if (!$url) {
        return $default;
    }
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }
    $url = ltrim($url, '/');
    if (strpos($url, 'storage/') === 0) {
        return $backend . '/' . $url;
    }
    return $backend . '/storage/' . $url;
}

$og = null;

if (preg_match('~^/products/([^/?#]+)~', $path, $m)) {
    $slug = rawurlencode($m[1]);
    $product = fetch_json($BACKEND . '/api/products/' . $slug);
    if ($product && !empty($product['name'])) {
        $name = (string) $product['name'];
        $img = $product['images'][0]['image_url'] ?? null;
        $og = [
            'title' => $name . ' - Sahl Space',
            'description' => clean_desc($product['description'] ?? null, "Check out {$name} on Sahl Space."),
            'image' => image_abs(is_string($img) ? $img : null, $BACKEND, $DEFAULT_IMAGE),
            'url' => $SITE . '/products/' . rawurlencode((string) ($product['slug'] ?? $m[1])),
            'type' => 'product',
        ];
    }
} elseif (preg_match('~^/main-categories/([^/?#]+)~', $path, $m)) {
    $slug = rawurlencode($m[1]);
    $cat = fetch_json($BACKEND . '/api/main-categories/' . $slug);
    if ($cat && !empty($cat['name'])) {
        $name = (string) $cat['name'];
        $img = $cat['image_url'] ?? null;
        $og = [
            'title' => $name . ' - Sahl Space',
            'description' => clean_desc($cat['description'] ?? null, "Check out {$name} on Sahl Space."),
            'image' => image_abs(is_string($img) ? $img : null, $BACKEND, $DEFAULT_IMAGE),
            'url' => $SITE . '/main-categories/' . rawurlencode((string) ($cat['slug'] ?? $m[1])),
            'type' => 'website',
        ];
    }
}

if (isset($_GET['debug_og']) && $_GET['debug_og'] === '1') {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['path' => $path, 'isBot' => $isBot, 'og' => $og], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

if ($og && $isBot) {
    header('Content-Type: text/html; charset=UTF-8');
    $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $title = $esc($og['title']);
    $desc = $esc($og['description']);
    $img = $esc($og['image']);
    $url = $esc($og['url']);
    $type = $esc($og['type']);
    echo "<!DOCTYPE html>\n<html lang=\"en\"><head>\n";
    echo "<meta charset=\"utf-8\">\n";
    echo "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n";
    echo "<title>{$title}</title>\n";
    echo "<meta name=\"description\" content=\"{$desc}\">\n";
    echo "<link rel=\"canonical\" href=\"{$url}\">\n";
    echo "<meta property=\"og:type\" content=\"{$type}\">\n";
    echo "<meta property=\"og:url\" content=\"{$url}\">\n";
    echo "<meta property=\"og:title\" content=\"{$title}\">\n";
    echo "<meta property=\"og:description\" content=\"{$desc}\">\n";
    echo "<meta property=\"og:image\" content=\"{$img}\">\n";
    echo "<meta property=\"og:image:width\" content=\"1200\">\n";
    echo "<meta property=\"og:image:height\" content=\"630\">\n";
    echo "<meta property=\"og:site_name\" content=\"Sahl Space\">\n";
    echo "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
    echo "<meta name=\"twitter:title\" content=\"{$title}\">\n";
    echo "<meta name=\"twitter:description\" content=\"{$desc}\">\n";
    echo "<meta name=\"twitter:image\" content=\"{$img}\">\n";
    echo "</head><body><p><a href=\"{$url}\">{$title}</a></p></body></html>";
    exit;
}

if (!is_file($INDEX)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Not found';
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
readfile($INDEX);
