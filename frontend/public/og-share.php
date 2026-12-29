<?php

declare(strict_types=1);

$api = 'https://api.towntech-eg.com';
$resource = $_GET['resource'] ?? '';

if ($resource === 'sitemap') {
    $path = '/sitemap.xml';
} else {
    $path = (string) ($_GET['path'] ?? '');
    if (!preg_match('#^/(products|product|categories|category|builds)/[A-Za-z0-9_-]+$#', $path)) {
        http_response_code(404);
        exit;
    }
}

if (!function_exists('curl_init')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'The public metadata bridge requires PHP cURL.';
    exit;
}

$userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'TownTechMetadataBridge/1.0'), 0, 400);
$curl = curl_init($api.$path);
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_USERAGENT => $userAgent,
]);
$body = curl_exec($curl);
$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
$contentType = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
curl_close($curl);

if (!is_string($body)) {
    http_response_code(502);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Metadata service is temporarily unavailable.';
    exit;
}

http_response_code($status >= 200 && $status < 600 ? $status : 502);
header('Content-Type: '.($contentType !== '' ? $contentType : 'text/html; charset=UTF-8'));
header('Cache-Control: public, max-age=300');
echo $body;
