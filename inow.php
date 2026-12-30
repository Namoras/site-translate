<?php
// Vienkartinis visų žemėlapio adresų pateikimas per IndexNow (Bing, Yandex, Seznam, Naver, Yep).
// Be „go“ – tik suskaičiuoja. Rakto nerodo (tik ilgį).
$go = isset($args[0]) && $args[0] === 'go';
$host = parse_url(home_url(), PHP_URL_HOST);

// Raktas – Microsoft „IndexNow“ įskiepio nustatymas.
$key = '';
$src = '';
global $wpdb;
$rows = $wpdb->get_results("SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE '%indexnow%' AND option_name LIKE '%key%'");
foreach ($rows as $r) {
    $v = trim((string) $r->option_value);
    foreach (array($v, (string) base64_decode($v, true)) as $cand) {
        $cand = trim($cand);
        if (preg_match('~^[A-Za-z0-9\-]{8,128}$~', $cand) && !preg_match('~^(1|0|true|false|yes|no)$~i', $cand)) {
            // tikras raktas turi būti pasiekiamas adresu /<raktas>.txt
            $resp = wp_remote_get(home_url('/' . $cand . '.txt'), array('timeout' => 20));
            if (!is_wp_error($resp) && wp_remote_retrieve_response_code($resp) === 200 && strpos(wp_remote_retrieve_body($resp), $cand) !== false) {
                $key = $cand;
                $src = $r->option_name;
                break 2;
            }
        }
    }
}
if ($key === '') {
    echo "$host: raktas nerastas arba jo failas nepasiekiamas (nustatymu su 'indexnow' ir 'key': " . count($rows) . ")\n";
    return;
}

// Adresai iš žemėlapių.
$get = function ($u) {
    $r = wp_remote_get($u, array('timeout' => 40));
    if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) {
        return array(null, is_wp_error($r) ? 'klaida' : wp_remote_retrieve_response_code($r));
    }
    preg_match_all('~<loc>\s*([^<\s]+)\s*</loc>~', wp_remote_retrieve_body($r), $m);
    return array(array_map('html_entity_decode', $m[1]), 200);
};
list($subs, $code) = $get(home_url('/sitemap_index.xml'));
if ($subs === null) {
    echo "$host: sitemap_index.xml neatsidaro ($code)\n";
    return;
}
$urls = array();
$bad = 0;
foreach ($subs as $s) {
    if (substr($s, -4) !== '.xml') {
        $urls[$s] = 1;
        continue;
    }
    list($locs, $c) = $get($s);
    if ($locs === null) {
        $bad++;
        continue;
    }
    foreach ($locs as $l) {
        if (parse_url($l, PHP_URL_HOST) === $host) {
            $urls[$l] = 1;
        }
    }
    usleep(300000);
}
$urls = array_keys($urls);
echo "$host: raktas rastas (ilgis " . strlen($key) . "), zemelapiu " . count($subs) . " (neatsidare $bad), adresu " . count($urls) . "\n";
if (!$go) {
    echo "bandymas – nepateikta. Pavyzdys: " . (isset($urls[0]) ? $urls[0] : '-') . " ... " . (count($urls) ? $urls[count($urls) - 1] : '-') . "\n";
    return;
}
$sent = 0;
foreach (array_chunk($urls, 10000) as $i => $chunk) {
    $r = wp_remote_post('https://api.indexnow.org/indexnow', array(
        'timeout' => 60,
        'headers' => array('Content-Type' => 'application/json; charset=utf-8'),
        'body' => wp_json_encode(array(
            'host' => $host,
            'key' => $key,
            'keyLocation' => home_url('/' . $key . '.txt'),
            'urlList' => $chunk,
        )),
    ));
    $c = is_wp_error($r) ? 'klaida: ' . $r->get_error_message() : wp_remote_retrieve_response_code($r);
    echo "  dalis " . ($i + 1) . ": " . count($chunk) . " adresu, atsakymas $c\n";
    if ($c === 200 || $c === 202) {
        $sent += count($chunk);
    }
}
echo "$host: pateikta $sent is " . count($urls) . "\n";
