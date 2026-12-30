<?php
// Tik skaitymas: kodėl IndexNow raktas nerandamas arba nepasiekiamas. Rakto reikšmės nerodo.
global $wpdb;
$host = parse_url(home_url(), PHP_URL_HOST);
$rows = $wpdb->get_results("SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE '%indexnow%'");
echo "$host: nustatymu " . count($rows) . "\n";
foreach ($rows as $r) {
    $v = trim((string) $r->option_value);
    $d = base64_decode($v, true);
    $is_key = stripos($r->option_name, 'key') !== false;
    if (!$is_key) {
        echo $r->option_name . ' | ' . substr(preg_replace('~\s+~', ' ', $v), 0, 24) . "\n";
        continue;
    }
    echo $r->option_name . ' | ilgis ' . strlen($v)
        . ' | raides-skaiciai ' . (preg_match('~^[A-Za-z0-9\-]+$~', $v) ? 'taip' : 'ne')
        . ' | b64 ilgis ' . ($d === false ? '-' : strlen(trim($d)))
        . ' | b64 raides-skaiciai ' . ($d !== false && preg_match('~^[A-Za-z0-9\-]+$~', trim($d)) ? 'taip' : 'ne') . "\n";
    foreach (array('tiesiogiai' => $v, 'b64' => $d === false ? '' : trim($d)) as $how => $cand) {
        if (!preg_match('~^[A-Za-z0-9\-]{8,128}$~', $cand)) {
            continue;
        }
        $resp = wp_remote_get(home_url('/' . $cand . '.txt'), array('timeout' => 20, 'redirection' => 0));
        $code = is_wp_error($resp) ? 'klaida' : wp_remote_retrieve_response_code($resp);
        $loc = is_wp_error($resp) ? '' : (string) wp_remote_retrieve_header($resp, 'location');
        $loc = str_replace($cand, 'RAKTAS', $loc);
        $body = is_wp_error($resp) ? '' : wp_remote_retrieve_body($resp);
        echo "   $how: kodas $code | nukreipia [" . $loc . '] | tekste raktas ' . (strpos($body, $cand) !== false ? 'taip' : 'ne') . ' | teksto ilgis ' . strlen($body) . "\n";
    }
}
