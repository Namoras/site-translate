<?php
// Tik skaitymas: kuriuo adresu pasiekiamas IndexNow rakto failas. Rakto reikšmės nerodo.
$host = parse_url(home_url(), PHP_URL_HOST);
$key = trim((string) base64_decode((string) get_option('indexnow-admin_api_key'), true));
if (!preg_match('~^[A-Za-z0-9\-]{8,128}$~', $key)) {
    echo "$host: rakto nera\n";
    return;
}
$out = array();
foreach (array('', 'lt/', 'eng/', 'de/') as $p) {
    $resp = wp_remote_get('https://' . $host . '/' . $p . $key . '.txt', array('timeout' => 20, 'redirection' => 0));
    $code = is_wp_error($resp) ? 'klaida' : wp_remote_retrieve_response_code($resp);
    $body = is_wp_error($resp) ? '' : trim(wp_remote_retrieve_body($resp));
    $loc = is_wp_error($resp) ? '' : str_replace($key, 'RAKTAS', (string) wp_remote_retrieve_header($resp, 'location'));
    $out[] = '/' . $p . 'RAKTAS.txt -> ' . $code . ($loc ? ' nukreipia ' . $loc : '') . ($body === $key ? ' RAKTAS TEISINGAS' : ' (ilgis ' . strlen($body) . ')');
}
echo "$host | get_home_url: " . get_home_url() . " | galioja: " . get_option('indexnow-is_valid_api_key') . "\n  " . implode("\n  ", $out) . "\n";
$fail = get_option('indexnow-failed_count');
$pass = get_option('indexnow-passed_count');
foreach (array('nepavyko' => $fail, 'pavyko' => $pass) as $n => $o) {
    if (is_object($o)) {
        $a = (array) $o;
        echo "  $n: " . substr(preg_replace('~\s+~', ' ', wp_json_encode($a)), 0, 150) . "\n";
    }
}
