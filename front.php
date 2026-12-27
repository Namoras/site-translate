<?php
/** What visitors and search engines see. */
if (!defined('ABSPATH')) exit;
/** Is this language open for this visitor? */
function sitr_open($lang) { $l = sitr_langs(); return isset($l[$lang]) && (sitr_public($lang) || sitr_can()); }
function sitr_scan_key() { $k = get_option('sitr_scan_key'); if (!$k) { $k = wp_generate_password(32, false); update_option('sitr_scan_key', $k, false); } return $k; }

add_action('template_redirect', function () {
    $L = sitr_lang();
    if ($L === '' || is_feed() || is_robots() || is_embed()) return;
    $p = sitr_path(); $q = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
    $scan = !empty($GLOBALS['sitr_scan']) && !is_user_logged_in();
    if (!$scan && !sitr_can() && (!sitr_open($L) || is_404() || !sitr_is_ready($p, $L))) { nocache_headers(); wp_redirect(home_url($p) . $q, 302); exit; }
    if ((!empty($GLOBALS['sitr_old']) || !empty($GLOBALS['sitr_noslash'])) && !$scan && !sitr_editing()) { wp_redirect(sitr_address($p, $L) . $q, 301); exit; }
    $GLOBALS['sitr_collect'] = $scan;
    if ($scan) { nocache_headers(); if (!is_paged() && ($n = (int) ($GLOBALS['wp_query']->max_num_pages ?? 0)) > 1) header('X-Sitr-Pages: ' . min($n, 50)); }
    if (!sitr_public($L)) { nocache_headers(); header('X-Robots-Tag: noindex, nofollow'); }
    ob_start('sitr_buffer');
}, 0);
/* WordPress corrects addresses: keep the language */
foreach (['redirect_canonical', 'old_slug_redirect_url'] as $f) add_filter($f, function ($to) { return $to && sitr_lang() !== '' ? sitr_url($to) : $to; }, 99);

function sitr_buffer($html) {
    $L = sitr_lang();
    if (stripos(substr($html, 0, 2000), '<html') === false) return $html;
    $P = new Sitr_Page($html, $L, sitr_editing());
    $need = $P->need + ($GLOBALS['sitr_extra'] ?? []);
    sitr_load($need, $L);
    if (sitr_collecting() && !is_404() && !is_search() && http_response_code() === 200) {
        sitr_remember($need, $L);
        global $wpdb; $w = array_sum($P->words); $d = 0; $h = $P->words;
        foreach ($need as $k => $s) if (!isset($h[$k])) $h[$k] = 0;
        foreach ($P->words as $k => $n) if (sitr_get($need[$k], $L) !== null) $d += $n;
        $path = substr(sitr_path(), 0, 180); $j = wp_json_encode($h); $was = $wpdb->get_row($wpdb->prepare('SELECT hashes, done FROM ' . sitr_tbl('pages') . ' WHERE lang = %s AND path = %s', $L, $path));
        if (!$was || $was->hashes !== $j || (int) $was->done !== $d) {
            $wpdb->query($wpdb->prepare('INSERT INTO ' . sitr_tbl('pages') . ' (lang,path,words,done,hashes,upd) VALUES (%s,%s,%d,%d,%s,%s) ON DUPLICATE KEY UPDATE words = VALUES(words), done = VALUES(done), hashes = VALUES(hashes), upd = VALUES(upd)', $L, $path, $w, $d, $j, current_time('mysql', true)));
            sitr_mark($L);
        } /* the date is the date of a real change */
    }
    return $P->html();
}

/* ---------- Links between the languages for search engines ---------- */
function sitr_versions() {
    if (is_404() || is_search() || is_admin()) return [];
    $p = sitr_path(); $o = [];
    foreach (sitr_langs() as $k => $l) if ((sitr_public($k) || sitr_can() && !sitr_resting()) && (sitr_is_ready($p, $k) || $k === sitr_lang())) $o[$k] = sitr_address($p, $k);
    return $o ? [sitr_source() => home_url($p)] + $o : [];
}
add_action('wp_head', function () {
    if (sitr_editing()) echo '<meta name="sitr-path" content="' . esc_attr(sitr_path()) . '" data-sitr-keep>';
    if (sitr_lang() !== '' && ($js = apply_filters('sitr_js', []))) { $t = []; foreach ($js as $s) $t[$s] = sitr_t($s); echo '<script>window.SITR=' . wp_json_encode(['lang' => sitr_lang(), 't' => $t], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . "</script>\n"; }
    $v = sitr_versions(); if (!$v) return;
    foreach ($v as $k => $u) if ($k === sitr_source() || sitr_public($k)) $o[$k] = $u;
    if (count($o) < 2) return;
    foreach ($o as $k => $u) echo '<link rel="alternate" hreflang="' . esc_attr($k === sitr_source() ? $k : sitr_code($k)) . '" href="' . esc_url($u) . "\" data-sitr-keep>\n";
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($o[sitr_source()]) . "\" data-sitr-keep>\n";
}, 2);
/** Language switcher: [site_languages] or sitr_switcher(). Empty when the page has only one language. */
function sitr_switcher() {
    $v = sitr_versions(); if (count($v) < 2) return '';
    $names = [sitr_source() => SITR_ALL[sitr_source()][0] ?? strtoupper(sitr_source())]; foreach (sitr_langs() as $k => $l) $names[$k] = $l['name'];
    $cur = sitr_lang() ?: sitr_source(); $h = '<nav class="sitr-switch" translate="no" aria-label="Language">';
    foreach ($v as $k => $u) $h .= $k === $cur ? '<span aria-current="true" title="' . esc_attr($names[$k]) . '">' . esc_html(strtoupper($k)) . '</span>' : '<a data-sitr-keep hreflang="' . esc_attr(sitr_code($k)) . '" lang="' . esc_attr(sitr_code($k)) . '" title="' . esc_attr($names[$k]) . '" href="' . esc_url($u) . '">' . esc_html(strtoupper($k)) . '</a>';
    return $h . '</nav>';
}
add_shortcode('site_languages', 'sitr_switcher');

/* ---------- Sitemap of WordPress ---------- */
add_action('init', function () {
    if (!class_exists('WP_Sitemaps_Provider') || !function_exists('wp_register_sitemap_provider')) return;
    $on = array_filter(array_keys(sitr_langs()), 'sitr_public');
    if (!$on) return;
    require_once SITR_DIR . 'sitemap.php';
    wp_register_sitemap_provider('languages', new Sitr_Sitemap());
}, 20);

/* ---------- New and changed pages ---------- */
add_action('save_post', function ($id, $p) {
    if (wp_is_post_revision($id) || wp_is_post_autosave($id) || $p->post_status !== 'publish' || !sitr_langs() || !is_post_type_viewable($p->post_type)) return;
    $q = get_option('sitr_queue', []); $q[$id] = 1; update_option('sitr_queue', $q, false);
    if (!wp_next_scheduled('sitr_work')) wp_schedule_single_event(time() + 60, 'sitr_work');
}, 20, 2);
/** Opens the changed pages in every language, so that new texts are found, and translates them when there is a key. */
add_action('sitr_work', function () {
    if (get_transient('sitr_busy')) { wp_schedule_single_event(time() + 180, 'sitr_work'); return; }
    set_transient('sitr_busy', 1, 600); @set_time_limit(300);
    $q = get_option('sitr_queue', []); delete_option('sitr_queue');
    foreach (array_slice(array_keys($q), 0, 30) as $id) { $u = get_permalink($id); if (!$u) continue; foreach (sitr_langs() as $k => $l) wp_remote_get(add_query_arg(['sitr_scan' => 1, 'sitr_key' => sitr_scan_key()], sitr_address(sitr_path($u), $k)), ['timeout' => 20, 'redirection' => 0]); }
    if (sitr_key() !== '' && get_option('sitr_auto', 1)) foreach (sitr_langs() as $k => $l) { $end = time() + 100; while (time() < $end) { $r = sitr_auto($k); if (is_wp_error($r) || !$r['left'] || !$r['done'] && !$r['bad']) break; } }
    foreach (sitr_langs() as $k => $l) sitr_recount($k);
    if (count($q) > 30) { update_option('sitr_queue', array_slice($q, 30, null, true), false); wp_schedule_single_event(time() + 60, 'sitr_work'); }
    elseif (sitr_key() !== '' && get_option('sitr_auto', 1) && array_filter(array_keys(sitr_langs()), 'sitr_left')) wp_schedule_single_event(time() + (get_option('sitr_error') ? HOUR_IN_SECONDS : 60), 'sitr_work'); /* the rest later; after an error or a reached limit once an hour */
    delete_transient('sitr_busy');
});
add_action('admin_bar_menu', function ($b) {
    if (is_admin() || !sitr_can() || !sitr_langs()) return;
    $c = sitr_lang(); $k = $c !== '' ? $c : array_key_first(sitr_langs());
    $b->add_node(['id' => 'sitr', 'title' => esc_html__('Translate page', 'site-translate'), 'href' => admin_url('admin.php?page=sitr-edit&lang=' . $k . '&path=' . rawurlencode(sitr_path()))]);
}, 90);
/* Chrome would turn the translated page back into the language of the editor */
add_action('wp_head', function () { if (sitr_lang() && sitr_can()) echo '<meta name="google" content="notranslate">' . "\n"; }, 1);
