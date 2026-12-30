<?php
// Tik skaitymas: kas liko iš „TranslatePress“ ir kas juo dar naudojasi.
global $wpdb;
$host = parse_url(home_url(), PHP_URL_HOST);
$dirs = array();
foreach (glob(WP_PLUGIN_DIR . '/*', GLOB_ONLYDIR) as $d) {
    $b = basename($d);
    if (stripos($b, 'translatepress') !== false || stripos($b, 'trp-') === 0) {
        $dirs[] = $b;
    }
}
$active = array();
foreach ((array) get_option('active_plugins', array()) as $p) {
    if (stripos($p, 'translatepress') !== false || stripos($p, 'trp') !== false) {
        $active[] = $p;
    }
}
$like = $wpdb->esc_like($wpdb->prefix . 'trp_') . '%';
$t = $wpdb->get_row($wpdb->prepare(
    "SELECT COUNT(*) n, ROUND(SUM(data_length+index_length)/1048576) mb, SUM(table_rows) r FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name LIKE %s",
    $like
));
$opts = $wpdb->get_row("SELECT COUNT(*) n, ROUND(SUM(LENGTH(option_value))/1024) kb FROM {$wpdb->options} WHERE option_name LIKE 'trp\\_%'");
$sn_tbl = $wpdb->prefix . 'snippets';
$sn = 'nera lenteles';
if ($wpdb->get_var("SHOW TABLES LIKE '$sn_tbl'")) {
    $sn = (int) $wpdb->get_var("SELECT COUNT(*) FROM $sn_tbl WHERE active=1 AND (code LIKE '%trp\\_%' OR code LIKE '%TRP\\_%' OR code LIKE '%translatepress%')");
}
$names = array();
$sitr = WP_PLUGIN_DIR . '/site-translate';
if (is_dir($sitr)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sitr, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (substr($f->getFilename(), -4) !== '.php') {
            continue;
        }
        if (preg_match_all('~(?:trp_[a-z_]+|TRP_[A-Za-z_]+|translatepress[a-z\-]*)~', file_get_contents($f->getPathname()), $m)) {
            foreach ($m[0] as $x) {
                $names[$x] = isset($names[$x]) ? $names[$x] + 1 : 1;
            }
        }
    }
}
arsort($names);
$mu = array();
foreach (glob(WPMU_PLUGIN_DIR . '/*.php') as $f) {
    if (preg_match('~trp_|TRP_|translatepress~', file_get_contents($f))) {
        $mu[] = basename($f);
    }
}
$cron = array();
foreach ((array) _get_cron_array() as $ts => $hooks) {
    foreach ((array) $hooks as $h => $x) {
        if (stripos($h, 'trp') !== false) {
            $cron[$h] = 1;
        }
    }
}
echo json_encode(array(
    'svetaine' => $host,
    'aplankai' => $dirs,
    'aktyvus' => $active,
    'lenteles' => (int) $t->n,
    'lenteliu_mb' => (int) $t->mb,
    'eilutes' => (int) $t->r,
    'nustatymai' => (int) $opts->n,
    'nustatymu_kb' => (int) $opts->kb,
    'aktyvus_fragmentai_su_trp' => $sn,
    'mu_su_trp' => $mu,
    'cron' => array_keys($cron),
    'site_translate_mini' => array_slice($names, 0, 30, true),
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
