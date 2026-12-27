<?php
/**
 * Moving from TranslatePress in three steps: prepare, check, switch. And one step back.
 * Until the switch visitors see TranslatePress. The switch is one request, so no language disappears even for a moment.
 */
if (!defined('ABSPATH')) exit;

/** TranslatePress and its add-ons that are active now. */
function sitr_move_plugins() { return array_values(array_filter((array) get_option('active_plugins', []), function ($p) { return stripos(dirname($p), 'translatepress') !== false; })); }
function sitr_move_langs() { return array_intersect_key(sitr_trp_langs(), sitr_langs(true)); }
/** Languages that TranslatePress shows to visitors. */
function sitr_move_shown() { $s = sitr_trp_settings(); return array_keys(array_intersect(sitr_move_langs(), (array) ($s['publish-languages'] ?? []))); }

/** The original of a page is the same for every language, so its texts are collected once and copied to the other languages. */
function sitr_move_spread($from) {
    global $wpdb; $n = 0;
    foreach (sitr_move_langs() as $k => $_) if ($k !== $from) {
        $wpdb->query($wpdb->prepare('INSERT IGNORE INTO ' . sitr_tbl() . " (lang,hash,src,dst,st,upd) SELECT %s, hash, src, '', 0, upd FROM " . sitr_tbl() . ' WHERE lang = %s AND st < 9', $k, $from));
        $wpdb->query($wpdb->prepare('INSERT INTO ' . sitr_tbl('pages') . ' (lang,path,words,done,hashes,upd,idx,seo) SELECT %s, path, words, 0, hashes, upd, idx, seo FROM ' . sitr_tbl('pages') . ' AS x WHERE x.lang = %s ON DUPLICATE KEY UPDATE words = VALUES(words), hashes = VALUES(hashes), idx = VALUES(idx), seo = VALUES(seo)', $k, $from)); $n++;
    }
    return $n;
}
function sitr_move_get($url) { return wp_remote_get($url, ['timeout' => 40, 'redirection' => 0, 'sslverify' => false, 'cookies' => [], 'headers' => ['Cache-Control' => 'no-cache']]); }
function sitr_move_scan_url($k, $path) { return add_query_arg(['sitr_scan' => 1, 'sitr_key' => sitr_scan_key()], sitr_address($path, $k)); }

/** What matters in a page: for search engines and for a reader. */
function sitr_move_read($html) {
    $d = new DOMDocument(); $e = libxml_use_internal_errors(true); $d->loadHTML('<?xml encoding="UTF-8">' . $html); libxml_clear_errors(); libxml_use_internal_errors($e);
    $x = new DOMXPath($d); $one = function ($q) use ($x) { $n = $x->query($q); return $n && $n->length ? sitr_trp_same($n->item(0)->nodeValue) : ''; };
    $o = ['title' => $one('//title'), 'description' => $one('//meta[@name="description"]/@content'), 'h1' => $one('//h1'), 'canonical' => $one('//link[@rel="canonical"]/@href'), 'og:title' => $one('//meta[@property="og:title"]/@content')];
    $skip = 'not(ancestor::script or ancestor::style or ancestor::noscript or ancestor::template or ancestor::*[contains(@class,"trp-language") or contains(@class,"trp-floating") or contains(@class,"trp_") or contains(@class,"trp-") or contains(@class,"related") or contains(@class,"sitr-")])'; $t = []; foreach ($x->query('//body//text()[' . $skip . ']') as $n) if (($s = sitr_trp_same($n->nodeValue)) !== '') $t[] = $s;
    foreach ($x->query('//body//img[' . $skip . ']/@alt') as $n) if (($s = sitr_trp_same($n->nodeValue)) !== '') $t[] = $s;
    $o['text'] = $t; preg_match_all('~"@type"\s*:\s*"(\w+)"~', $html, $m); sort($m[1]); $o['data'] = implode(',', array_unique($m[1]));
    return $o;
}
/** One page as visitors see it now and as they would see it after the switch. */
function sitr_move_check($k, $path) {
    $a = sitr_move_get(sitr_address($path, $k)); $b = sitr_move_get(sitr_move_scan_url($k, $path)); $r = ['path' => $path, 'url' => sitr_address($path, $k), 'diff' => [], 'same' => 0, 'lost' => []];
    foreach ([$a, $b] as $i => $x) if (is_wp_error($x)) { $r['diff']['error'] = [$x->get_error_message(), '']; return $r; }
    $ca = wp_remote_retrieve_response_code($a); $cb = wp_remote_retrieve_response_code($b);
    if ($ca !== 200 || $cb !== 200) { $r['diff']['status'] = [$ca . ' ' . wp_remote_retrieve_header($a, 'location'), $cb . ' ' . wp_remote_retrieve_header($b, 'location')]; if ($ca === $cb) $r['same'] = 100; return $r; }
    return sitr_move_compare(sitr_move_read(wp_remote_retrieve_body($a)), sitr_move_read(wp_remote_retrieve_body($b)), $r);
}
/** Two readings of one page. */
function sitr_move_compare($a, $b, $r) {
    foreach (['title', 'description', 'h1', 'canonical', 'og:title', 'data'] as $f) if ($a[$f] !== $b[$f]) $r['diff'][$f] = [$a[$f], $b[$f]];
    $w = function ($t) { return array_count_values(preg_split('~[^\p{L}\p{N}]+~u', mb_strtolower(implode(' ', $t)), -1, PREG_SPLIT_NO_EMPTY)); };
    $wa = $w($a['text']); $wb = $w($b['text']); $hit = 0; foreach ($wa as $x => $n) $hit += min($n, $wb[$x] ?? 0);
    $r['same'] = $wa ? round(100 * $hit / array_sum($wa), 1) : 100; $r['lost'] = array_slice(array_values(array_diff(array_unique($a['text']), $b['text'])), 0, 12); $r['new'] = array_slice(array_values(array_diff(array_unique($b['text']), $a['text'])), 0, 12);
    return $r;
}
function sitr_move_flush() {
    wp_cache_flush(); do_action('litespeed_purge_all'); foreach (['rocket_clean_domain', 'w3tc_flush_all', 'wp_cache_clear_cache', 'sg_cachepress_purge_cache'] as $f) if (function_exists($f)) $f();
}
/** Puts plugins into the list of active ones without starting them now: they start with the next request. */
function sitr_move_on(array $p) { $a = (array) get_option('active_plugins', []); $a = array_values(array_unique(array_merge($a, $p))); sort($a); update_option('active_plugins', $a); }

/** The floating switcher of TranslatePress: its place and colours, so that visitors find ours where the old one was. 0 when it is not used. */
function sitr_move_float() {
    $w = get_option('trp_language_switcher_settings'); $s = sitr_trp_settings(); $f = is_array($w) ? ($w['floater'] ?? null) : null;
    if (!is_array($f)) return ($s['trp-ls-floater'] ?? '') === 'yes' ? ['pos' => [$s['floater-position'] ?? 'bottom-right', $s['floater-position'] ?? 'bottom-right'], 'bg' => ($s['floater-color'] ?? '') === 'dark' ? '#000000' : '#ffffff', 'text' => ($s['floater-color'] ?? '') === 'dark' ? '#ffffff' : '#222222', 'line' => '#cccccc', 'short' => [0, 0]] : 0;
    if (empty($f['enabled'])) return 0;
    $c = function ($k, $d) use ($f) { return preg_match('~^#[0-9a-f]{3,8}$~i', (string) ($f[$k] ?? '')) ? $f[$k] : $d; }; $l = $f['layoutCustomizer'] ?? [];
    return ['pos' => [$l['desktop']['position'] ?? 'bottom-right', $l['mobile']['position'] ?? 'bottom-right'], 'bg' => $c('bgColor', '#ffffff'), 'text' => $c('textColor', '#222222'), 'line' => $c('borderColor', '#cccccc'), 'short' => [(int) in_array($l['desktop']['languageNames'] ?? '', ['none', 'short'], true), (int) in_array($l['mobile']['languageNames'] ?? '', ['none', 'short'], true)]];
}
/** Shows the languages and switches TranslatePress off. If a language does not open, everything goes back by itself. */
function sitr_move_go() {
    if (is_multisite()) return new WP_Error('sitr', __('On a network of sites deactivate TranslatePress by hand.', 'site-translate'));
    $off = sitr_move_plugins(); $show = sitr_move_shown(); if (!$off || !$show) return new WP_Error('sitr', __('TranslatePress is not active or shows no languages.', 'site-translate'));
    update_option('sitr_float', sitr_move_float());
    $was = $l = sitr_langs(true); foreach ($show as $k) { $l[$k]['public'] = 1; $l[$k]['keep'] = 1; }
    update_option('sitr_langs', $l); sitr_langs(true); foreach ($show as $k) sitr_mark($k);
    update_option('sitr_moved', ['plugins' => $off, 'langs' => $was, 'time' => time()], false);
    update_option('active_plugins', array_values(array_diff((array) get_option('active_plugins', []), $off))); /* its own clean-up is not started, so everything stays as it was for the way back */
    sitr_move_flush(); $bad = [];
    foreach ($show as $k) { $x = sitr_move_get(sitr_address('/', $k)); if (is_wp_error($x) || wp_remote_retrieve_response_code($x) !== 200) $bad[] = $k; }
    if ($bad) { sitr_move_back(); /* translators: %s: languages */ return new WP_Error('sitr', sprintf(__('These languages did not open, so TranslatePress was switched on again: %s', 'site-translate'), implode(', ', $bad))); }
    foreach ($show as $k) do_action('sitr_changed', $k);
    return ['langs' => $show, 'plugins' => $off];
}
/** Back to TranslatePress exactly as it was. */
function sitr_move_back() {
    $m = get_option('sitr_moved'); if (empty($m['plugins'])) return new WP_Error('sitr', __('There is nothing to go back to.', 'site-translate'));
    $there = array_filter($m['plugins'], function ($p) { return is_file(WP_PLUGIN_DIR . '/' . $p); }); if (!$there) return new WP_Error('sitr', __('TranslatePress was deleted from this site.', 'site-translate'));
    sitr_move_on($there); update_option('sitr_langs', $m['langs']); sitr_langs(true); delete_option('sitr_moved'); delete_option('sitr_float'); sitr_move_flush();
    return ['plugins' => array_values($there)];
}

/* ---------- What a site may have used from TranslatePress ---------- */
add_action('init', function () {
    if (sitr_resting() || !sitr_trp_settings()) return;
    if (!shortcode_exists('language-switcher')) add_shortcode('language-switcher', 'sitr_switcher');
    if (!shortcode_exists('trp_language')) add_shortcode('trp_language', function ($a, $c = '') { $L = sitr_lang() !== '' ? sitr_langs()[sitr_lang()]['locale'] : sitr_source_locale(); return ($a['language'] ?? '') === $L ? do_shortcode($c) : ''; });
}, 99);
/* The floating switcher */
add_action('wp_footer', function () {
    if (!get_option('sitr_float') || sitr_resting()) return;
    $v = sitr_versions(); if (count($v) < 2) return; $cur = sitr_lang() ?: sitr_source(); $li = '';
    $name = function ($k) { return sitr_langs()[$k]['name'] ?? SITR_ALL[$k][0] ?? strtoupper($k); };
    foreach ($v as $k => $u) if ($k !== $cur) $li .= '<li><a data-sitr-keep hreflang="' . esc_attr(isset(sitr_langs()[$k]) ? sitr_code($k) : $k) . '" href="' . esc_url($u) . '">' . esc_html($name($k)) . '</a></li>';
    $f = get_option('sitr_float'); if (!is_array($f)) $f = ['pos' => ['bottom-right', 'bottom-right'], 'bg' => '#ffffff', 'text' => '#222222', 'line' => '#cccccc', 'short' => [0, 0]];
    $css = function ($p, $short) { $up = strpos($p, 'top') === 0; $x = strpos($p, 'left') !== false ? 'left' : 'right'; $y = $x === 'left' ? 'right' : 'left';
        return '.sitr-float{' . ($up ? 'top:0;bottom:auto;border-radius:0 0 8px 8px' : 'bottom:0;top:auto;border-radius:8px 8px 0 0') . ";$x:12px;$y:auto;min-width:" . ($short ? 0 : 130) . 'px}.sitr-float .sitr-fn{display:' . ($short ? 'none' : 'inline') . '}.sitr-float .sitr-fc{display:' . ($short ? 'inline' : 'none') . '}'; };
    $code = strtoupper(isset(sitr_langs()[$cur]) ? sitr_code($cur) : $cur);
    echo '<details class="sitr-float" translate="no"><summary aria-label="' . esc_attr('Language: ' . $name($cur)) . '"><span class="sitr-fn">' . esc_html($name($cur)) . '</span><span class="sitr-fc">' . esc_html($code) . '</span></summary><ul>' . $li . '</ul></details><style>.sitr-float{position:fixed;z-index:9999;background:' . esc_attr($f['bg']) . ';color:' . esc_attr($f['text']) . ';border:1px solid ' . esc_attr($f['line']) . ';font:14px/1.4 sans-serif}.sitr-float summary{padding:10px 14px;cursor:pointer}.sitr-float ul{list-style:none;margin:0;padding:0 0 6px;max-height:50vh;overflow:auto}.sitr-float a{display:block;padding:9px 14px;color:inherit;text-decoration:none}.sitr-float a:hover,.sitr-float a:focus{background:#0000000d}' . $css($f['pos'][0], $f['short'][0]) . '@media(max-width:768px){' . $css($f['pos'][1], $f['short'][1]) . '}</style>';
});

/* ---------- The page in the administration ---------- */
add_action('admin_menu', function () { if (sitr_trp_settings() && (sitr_resting() || get_option('sitr_moved'))) add_submenu_page('sitr', __('Moving from TranslatePress', 'site-translate'), __('Moving from TranslatePress', 'site-translate'), sitr_cap(), 'sitr-move', 'sitr_page_move'); }, 11);
add_action('rest_api_init', function () {
    $r = function ($p, $f) { register_rest_route('site-translate/v1', '/move/' . $p, ['methods' => 'POST', 'permission_callback' => 'sitr_can', 'callback' => function ($q) use ($f) { @set_time_limit(300); return $f($q); }]); };
    $lang = function ($q) { $k = (string) $q->get_param('lang'); return isset(sitr_move_langs()[$k]) ? $k : ''; };
    $no = new WP_Error('sitr', __('There is no such language.', 'site-translate'), ['status' => 400]);
    $r('start', function () { sitr_trp_add(); return ['langs' => array_keys(sitr_move_langs()), 'names' => array_map(function ($x) { return $x['name']; }, sitr_langs(true)), 'paths' => sitr_paths()]; });
    $r('spread', function ($q) use ($lang, $no) { $k = $lang($q); return $k === '' ? $no : ['ok' => sitr_move_spread($k)]; });
    $r('import', function ($q) use ($lang, $no) { $k = $lang($q); if ($k === '') return $no; $x = sitr_trp_import($k); if (is_wp_error($x)) return $x; $s = sitr_stats($k); return $x + ['texts' => $s[0], 'done' => $s[1], 'pages' => $s[2], 'ready' => $s[3]]; });
    $r('check', function ($q) use ($lang, $no) { $k = $lang($q); return $k === '' ? $no : sitr_move_check($k, sitr_path('/' . ltrim((string) $q->get_param('path'), '/'))); });
    $r('go', function () { return sitr_move_go(); });
    $r('back', function () { return sitr_move_back(); });
});
function sitr_page_move() {
    wp_enqueue_script('sitr-move', SITR_URL . 'assets/move.js', ['sitr'], SITR_VER, true); $on = sitr_resting();
    wp_localize_script('sitr-move', 'SITRM', ['t' => ['read' => __('Pages read: %1 of %2', 'site-translate'), 'take' => __('Taking translations: %1', 'site-translate'), 'ready' => __('Prepared. Now check the pages.', 'site-translate'), 'row' => __('%1 of %2 texts', 'site-translate'), 'check' => __('Checked: %1 of %2', 'site-translate'), 'good' => __('All checked pages look the same.', 'site-translate'), 'other' => __('Pages that differ: %1 of %2. The first value is TranslatePress, the second is this plugin.', 'site-translate'), 'sure' => __('Switch all languages from TranslatePress to Site Translate now?', 'site-translate'), 'going' => __('Switching…', 'site-translate'), 'done' => __('Done. Visitors now see Site Translate.', 'site-translate'), 'back' => __('Done. Visitors see TranslatePress again.', 'site-translate'), 'failed' => __('Did not open: %1.', 'site-translate')]]);
    echo '<div class="wrap sitr"><h1>' . esc_html__('Moving from TranslatePress', 'site-translate') . '</h1><p>' . esc_html__('Your translations and addresses stay the same. Until the last step visitors see TranslatePress, and you can go back with one click.', 'site-translate') . '</p>';
    if ($on) echo '<h2>1. ' . esc_html__('Prepare', 'site-translate') . '</h2><p>' . esc_html__('Reads every page once and takes over the languages, addresses and translations. Keep this page open.', 'site-translate') . '</p><p><button type="button" class="button button-primary" id="sm-1">' . esc_html__('Prepare', 'site-translate') . '</button> <span id="sm-1s" role="status"></span></p><table class="widefat striped" id="sm-t" hidden><thead><tr><th>' . esc_html__('Language', 'site-translate') . '</th><th>' . esc_html__('Texts translated', 'site-translate') . '</th><th>' . esc_html__('Pages ready', 'site-translate') . '</th></tr></thead><tbody></tbody></table>'
        . '<h2>2. ' . esc_html__('Check', 'site-translate') . '</h2><p>' . esc_html__('Compares pages of TranslatePress with the same pages after the switch: address, title, description, headings, texts and data for Google.', 'site-translate') . '</p><p><label>' . esc_html__('Pages in every language', 'site-translate') . ' <input type="number" id="sm-n" min="1" value="5" class="small-text"></label> <button type="button" class="button" id="sm-2">' . esc_html__('Check', 'site-translate') . '</button> <span id="sm-2s" role="status"></span></p><div id="sm-r"></div>'
        . '<h2>3. ' . esc_html__('Switch', 'site-translate') . '</h2><p><button type="button" class="button button-primary" id="sm-3">' . esc_html__('Switch to Site Translate', 'site-translate') . '</button> <span id="sm-3s" role="status"></span></p>';
    else echo '<p><strong>' . esc_html__('Visitors see Site Translate.', 'site-translate') . '</strong> ' . esc_html__('Do not delete TranslatePress for some weeks, so that you can go back.', 'site-translate') . '</p><p><button type="button" class="button" id="sm-4">' . esc_html__('Go back to TranslatePress', 'site-translate') . '</button> <span id="sm-3s" role="status"></span></p>';
    echo '</div>';
}

/* ---------- The same from the command line: wp sitr-move prepare|check|go|back ---------- */
if (defined('WP_CLI') && WP_CLI) WP_CLI::add_command('sitr-move', function ($a, $o) {
    global $wpdb; $do = $a[0] ?? ''; $say = function ($x) { if (is_wp_error($x)) WP_CLI::error($x->get_error_message()); return $x; };
    if ($do === 'prepare') {
        sitr_trp_add(); $ks = array_keys(sitr_move_langs()); if (!$ks) WP_CLI::error('no languages'); $k = $ks[0]; $q = sitr_paths(); if (isset($o['only'])) $q = array_slice($q, 0, (int) $o['only']); $bad = []; $t = microtime(true);
        for ($i = 0; $i < count($q); $i++) { $x = sitr_move_get(sitr_move_scan_url($k, $q[$i])); $c = is_wp_error($x) ? $x->get_error_message() : wp_remote_retrieve_response_code($x); if ($c !== 200) $bad[$q[$i]] = $c; elseif (($m = (int) wp_remote_retrieve_header($x, 'x-sitr-pages')) > 1) for ($j = 2; $j <= $m; $j++) $q[] = $q[$i] . 'page/' . $j . '/'; if ($i % 25 === 24) WP_CLI::log(($i + 1) . '/' . count($q) . ' ' . round(microtime(true) - $t) . 's'); if (!empty($o['pause'])) usleep((int) ($o['pause'] * 1000000)); }
        sitr_move_spread($k); foreach ($bad as $p => $c) WP_CLI::log("did not open: $p $c");
        foreach ($ks as $k) { $x = $say(sitr_trp_import($k)); $s = sitr_stats($k); WP_CLI::log("$k: texts $s[1]/$s[0], pages $s[3]/$s[2], taken $x[saved], same as original $x[same], addresses skipped " . count((array) get_option('sitr_slugs_skipped_' . $k, []))); }
    } elseif ($do === 'check') {
        $n = (int) ($o['n'] ?? 5); $all = $wpdb->get_col($wpdb->prepare('SELECT path FROM ' . sitr_tbl('pages') . ' WHERE lang = %s ORDER BY path', array_keys(sitr_move_langs())[0] ?? '')) ?: sitr_paths(); $ks = isset($o['lang']) ? explode(',', $o['lang']) : sitr_move_shown(); $sum = $c = $worse = 0;
        foreach ($ks as $k) for ($i = 0; $i < min($n, count($all)); $i++) { $x = sitr_move_check($k, $all[(int) floor($i * count($all) / min($n, count($all)))]); $c++; $sum += $x['same']; if ($x['diff'] || $x['same'] < 99) { $worse++; WP_CLI::log("$k $x[same]% $x[path]" . ($x['diff'] ? ' ' . wp_json_encode($x['diff'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '')); if (!empty($o['show'])) WP_CLI::log('   - ' . implode(' | ', $x['lost']) . "\n   + " . implode(' | ', $x['new'] ?? [])); } }
        WP_CLI::success("checked $c, differ $worse, average " . round($sum / max(1, $c), 2) . '%');
    } elseif ($do === 'snap') { /* pages as visitors see them now, to compare them after the switch with "compare" */
        $n = (int) ($o['n'] ?? 10); $all = $wpdb->get_col($wpdb->prepare('SELECT path FROM ' . sitr_tbl('pages') . ' WHERE lang = %s AND path NOT LIKE %s ORDER BY path', array_keys(sitr_move_langs())[0] ?? '', '%/page/%')); $ks = isset($o['lang']) ? explode(',', $o['lang']) : sitr_move_shown(); $out = [];
        foreach ($ks as $z => $k) for ($i = 0; $i < min($n, count($all)); $i++) { $p = $i ? $all[($i * 37 + $z * 11) % count($all)] : '/'; $u = sitr_address($p, $k); $t = microtime(true); $x = sitr_move_get($u); $out[$u] = is_wp_error($x) ? ['code' => $x->get_error_message()] : ['code' => wp_remote_retrieve_response_code($x), 'to' => wp_remote_retrieve_header($x, 'location'), 'read' => sitr_move_read(wp_remote_retrieve_body($x)), 'time' => microtime(true) - $t]; usleep((int) (($o['pause'] ?? 0.5) * 1000000)); }
        update_option('sitr_snap', $out, false); WP_CLI::success(count($out) . ' pages, ' . round(array_sum(array_column($out, 'time')) / max(1, count($out)), 2) . ' s each');
    } elseif ($do === 'compare') {
        $s = (array) get_option('sitr_snap', []); $bad = $sum = $time = $c = 0;
        foreach ($s as $u => $a) {
            $t = microtime(true); $x = sitr_move_get($u); $time += microtime(true) - $t; $c++; $code = is_wp_error($x) ? $x->get_error_message() : wp_remote_retrieve_response_code($x); $to = is_wp_error($x) ? '' : wp_remote_retrieve_header($x, 'location'); usleep((int) (($o['pause'] ?? 0.5) * 1000000));
            if ($code !== $a['code'] || $to !== $a['to']) { $bad++; WP_CLI::log("$u: $a[code] $a[to] => $code $to"); continue; }
            if ($code !== 200) { $sum += 100; continue; }
            $r = sitr_move_compare($a['read'], sitr_move_read(wp_remote_retrieve_body($x)), ['diff' => [], 'same' => 0]); $sum += $r['same'];
            if ($r['diff'] || $r['same'] < 97) { $bad++; WP_CLI::log("$r[same]% $u" . ($r['diff'] ? ' ' . wp_json_encode($r['diff'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '') . (empty($o['show']) ? '' : "\n   - " . implode(' | ', $r['lost']) . "\n   + " . implode(' | ', $r['new']))); }
        }
        WP_CLI::success("compared $c, differ $bad, average " . round($sum / max(1, $c), 2) . '%, ' . round($time / max(1, $c), 2) . ' s each');
    } elseif ($do === 'missing') { /* why a text has no translation: which piece TranslatePress lacks */
        $k = $o['lang'] ?? sitr_move_shown()[0]; $have = []; $t = $wpdb->prefix . 'trp_dictionary_' . strtolower(sitr_trp_settings()['default-language']) . '_' . strtolower(sitr_trp_langs()[$k]); $n = ['none' => 0, 'empty' => 0, 'same' => 0, 'has' => 0];
        foreach ($wpdb->get_results("SELECT original, translated, status FROM $t") as $r) { $x = sitr_trp_same($r->original); $y = !$r->status || trim((string) $r->translated) === '' ? 'empty' : (sitr_trp_same($r->translated) === $x ? 'same' : 'has'); if (($have[$x] ?? '') !== 'has') $have[$x] = $y; }
        foreach ($wpdb->get_col($wpdb->prepare('SELECT src FROM ' . sitr_tbl() . " WHERE lang = %s AND dst = ''", $k)) as $src) { $w = []; $all = 'has'; foreach (preg_split('~\{/?\d+/?\}~', $src) as $x) if (sitr_has_words($x = trim($x)) && ($y = $have[$x] ?? 'none') !== 'has') { $w[] = "[$y] " . mb_substr($x, 0, 90); $all = $y; } $n[$all]++; if (!empty($o['show'])) WP_CLI::log(mb_substr($src, 0, 60) . ' => ' . implode(' ; ', $w)); }
        WP_CLI::success(wp_json_encode($n));
    } elseif ($do === 'go') WP_CLI::success(wp_json_encode($say(sitr_move_go())));
    elseif ($do === 'back') WP_CLI::success(wp_json_encode($say(sitr_move_back())));
    else WP_CLI::error('prepare | check | missing | snap | go | compare | back');
});
