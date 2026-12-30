<?php
// Tik skaitymas: kurie aktyvūs kodo fragmentai tiesiogiai skaito „TranslatePress“ lenteles
// ir ar „Site Translate“ turi savo vertimus (eilučių skaičius), kad lentelių nebereikėtų.
global $wpdb;
$host = parse_url(home_url(), PHP_URL_HOST);
$sn_tbl = $wpdb->prefix . 'snippets';
$direct = array();
$compat = array();
if ($wpdb->get_var("SHOW TABLES LIKE '$sn_tbl'")) {
    $rows = $wpdb->get_results("SELECT id, name, code FROM $sn_tbl WHERE active=1 AND (code LIKE '%trp%' OR code LIKE '%TRP%')");
    foreach ($rows as $r) {
        $label = $r->id . ' ' . mb_substr($r->name, 0, 28);
        if (preg_match('~trp_dictionary|trp_gettext|trp_slug_|trp_original|get_table_name|TRP_Query~', $r->code)) {
            $direct[] = $label;
        } else {
            $compat[] = (int) $r->id;
        }
    }
}
$sitr = array();
foreach ($wpdb->get_results("SELECT table_name t, table_rows r, ROUND((data_length+index_length)/1048576) mb FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name LIKE '%sitr%'") as $x) {
    $sitr[] = $x->t . ':' . $x->r . ' eil., ' . $x->mb . ' MB';
}
$big = array();
foreach ($wpdb->get_results($wpdb->prepare(
    "SELECT table_name t, ROUND((data_length+index_length)/1048576) mb FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name LIKE %s ORDER BY (data_length+index_length) DESC LIMIT 3",
    $wpdb->esc_like($wpdb->prefix . 'trp_') . '%'
)) as $x) {
    $big[] = $x->t . ':' . $x->mb . ' MB';
}
$db = $wpdb->get_var("SELECT ROUND(SUM(data_length+index_length)/1048576) FROM information_schema.tables WHERE table_schema=DATABASE()");
echo json_encode(array(
    'svetaine' => $host,
    'fragmentai_tiesiogiai_skaito_trp_lenteles' => $direct,
    'fragmentai_tik_per_suderinamuma' => $compat,
    'site_translate_lenteles' => $sitr,
    'didziausios_trp' => $big,
    'visa_db_mb' => (int) $db,
    'trp_settings_yra' => get_option('trp_settings') ? 'taip' : 'ne',
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
