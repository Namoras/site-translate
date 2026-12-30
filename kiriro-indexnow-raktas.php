<?php
/**
 * Plugin Name: Kiriro IndexNow raktas
 * Description: IndexNow rakto failą /<raktas>.txt atiduoda svetainės šaknyje, nepriklausomai nuo kalbų įskiepio (t65, 2026-12-30).
 */
if (!defined('ABSPATH')) {
    exit;
}

// „IndexNow“ įskiepis raktą atiduoda tik per template_redirect ir lygina adresą su get_home_url().
// Svetainėse, kur originalo kalba turi priešdėlį (/lt/), šaknies adresas /<raktas>.txt grąžindavo 404,
// todėl paieškos (Bing, Yandex, Seznam, Naver, Yep) negalėjo patvirtinti rakto ir pateikti adresai būdavo atmetami.
(function () {
    if (empty($_SERVER['REQUEST_URI'])) {
        return;
    }
    $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
    if ($method !== 'GET' && $method !== 'HEAD') {
        return;
    }
    $path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (!preg_match('~^/([A-Za-z0-9\-]{8,128})\.txt$~', $path, $m)) {
        return;
    }
    $key = trim((string) base64_decode((string) get_option('indexnow-admin_api_key'), true));
    if ($key === '' || !hash_equals($key, $m[1])) {
        return;
    }
    status_header(200);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Robots-Tag: noindex');
    header('Cache-Control: no-cache, must-revalidate, max-age=0');
    header('X-LiteSpeed-Cache-Control: no-cache');
    if ($method !== 'HEAD') {
        echo $key;
    }
    exit;
})();
