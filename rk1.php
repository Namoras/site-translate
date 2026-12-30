<?php
// Read-only. State of this WordPress for the test of key files in the root; with the word "http" also asks for the key file and two ordinary addresses of this same site. The key itself is never printed.
$home = rtrim((string) get_option('home'), '/');
$k = base64_decode((string) get_option('indexnow-admin_api_key'));
$act = implode(',', array_filter((array) get_option('active_plugins'), function ($p) { return stripos($p, 'indexnow') !== false || stripos($p, 'site-translate') !== false; }));
global $wpdb;
echo 'ver=', defined('SITR_VER') ? SITR_VER : '-', ' fix=', (int) function_exists('sitr_root_file'), ' prefix=', get_option('sitr_prefix', ''), ' home=', $home, ' keylen=', strlen($k), ' db=', substr(md5(DB_NAME . $wpdb->prefix), 0, 6), "\n";
echo 'act=', $act, ' mu=', (int) file_exists(WPMU_PLUGIN_DIR . '/kiriro-indexnow-raktas.php'), "\n";
if (!in_array('http', $args ?? [], true)) return;
function rk_get($u) { $r = wp_remote_get($u, ['timeout' => 20, 'redirection' => 0, 'headers' => ['Cache-Control' => 'no-cache']]); if (is_wp_error($r)) return ['err ' . substr($r->get_error_message(), 0, 60), '', '']; return [wp_remote_retrieve_response_code($r), (string) wp_remote_retrieve_body($r), (string) wp_remote_retrieve_header($r, 'location')]; }
if ($k !== '') { [$c, $b] = rk_get($home . '/' . $k . '.txt?t=' . time()); echo 'raktas: ', $c, ' ', trim($b) === $k ? 'SUTAMPA' : 'NESUTAMPA ilgis ' . strlen($b), "\n"; }
[$c, $b, $l] = rk_get($home . '/?t=' . time()); echo 'saknis: ', $c, ' -> ', preg_replace('~\?.*~', '', $l), "\n";
$x = (string) get_option('sitr_prefix', ''); [$c, $b] = rk_get($home . '/' . ($x !== '' ? $x . '/' : '') . '?t=' . time()); echo 'pradzia: ', $c, ' ilgis ', strlen($b), ' canonical ', preg_match('~<link rel="canonical" href="([^"]+)"~', $b, $m) ? $m[1] : '-', "\n";
