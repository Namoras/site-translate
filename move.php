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

/** The floating switcher of TranslatePress: its place, distance and colours, so that visitors find ours where the old one was. 0 when it is not used. */
function sitr_move_float() {
    $w = get_option('trp_language_switcher_settings'); $s = sitr_trp_settings(); $f = is_array($w) ? ($w['floater'] ?? null) : null;
    $o = ['on' => 'all', 'gap' => 0, 'side' => 10, 'unit' => '%']; /* TranslatePress: at the very edge, a tenth of the window from the side */
    if (!is_array($f)) return ($s['trp-ls-floater'] ?? '') === 'yes' ? $o + ['pos' => [$s['floater-position'] ?? 'bottom-right', $s['floater-position'] ?? 'bottom-right'], 'bg' => ($s['floater-color'] ?? '') === 'dark' ? '#000000' : '#ffffff', 'text' => ($s['floater-color'] ?? '') === 'dark' ? '#ffffff' : '#222222', 'line' => '#cccccc', 'short' => [0, 0]] : 0;
    if (empty($f['enabled'])) return 0;
    $l = $f['layoutCustomizer'] ?? []; $bg = sitr_solid($f['bgColor'] ?? '', '#ffffff'); $n = sitr_move_names($l);
    return $o + ['pos' => [$l['desktop']['position'] ?? 'bottom-right', $l['mobile']['position'] ?? 'bottom-right'], 'bg' => $bg, 'text' => sitr_solid($f['textColor'] ?? '', '#222222', $bg), 'line' => sitr_solid($f['borderColor'] ?? '', '#cccccc', $bg), 'short' => [(int) ($n[0] !== 'full'), (int) ($n[1] !== 'full')]];
}
/** A colour without transparency, as it is seen on $under: the colour fields of a browser know only six digits. */
function sitr_solid($c, $d, $under = '#ffffff') {
    if (!preg_match('~^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$~i', (string) $c)) return $d;
    $x = substr($c, 1); if (strlen($x) < 5) $x = preg_replace('~(.)~', '$1$1', $x); $a = strlen($x) === 8 ? hexdec(substr($x, 6)) / 255 : 1; $r = '#';
    for ($i = 0; $i < 6; $i += 2) $r .= sprintf('%02x', (int) round($a * hexdec(substr($x, $i, 2)) + (1 - $a) * hexdec(substr($under, $i + 1, 2))));
    return $r;
}
/** Names in TranslatePress on a computer and on a phone: full, short or none. */
function sitr_move_names($l) { $r = []; foreach (['desktop', 'mobile'] as $d) $r[] = in_array($x = $l[$d]['languageNames'] ?? 'full', ['short', 'none'], true) ? $x : 'full'; return $r; }
/** Flags, names and the menu of the site where TranslatePress showed the languages. */
function sitr_move_menu() {
    $w = get_option('trp_language_switcher_settings'); $s = sitr_trp_settings(); $m = sitr_menu(); $f = is_array($w) ? ($w['floater'] ?? null) : null;
    if (is_array($f)) {
        $l = $f['layoutCustomizer'] ?? []; $n = sitr_move_names($l); $m['icon'] = ($l['desktop']['flagIconPosition'] ?? 'before') === 'hide' ? 'none' : 'flag';
        $m['label'] = $n === ['none', 'none'] && $m['icon'] === 'flag' ? 'none' : ($n === ['short', 'short'] ? 'code' : 'name');
    } elseif (isset($s['floater-options'])) { $m['icon'] = strpos($s['floater-options'], 'flags') === 0 ? 'flag' : 'none'; $m['label'] = strpos($s['floater-options'], 'short') !== false ? 'code' : ($s['floater-options'] === 'only-flags' ? 'none' : 'name'); if ($m['label'] === 'none') $m['icon'] = 'flag'; }
    foreach (get_nav_menu_locations() as $loc => $id) foreach ((array) ($id ? wp_get_nav_menu_items($id) : []) as $i) if (($i->object ?? '') === 'language_switcher') { $m['place'] = $loc; break 2; }
    return $m;
}
/** Shows the languages and switches TranslatePress off. If a language does not open, everything goes back by itself. */
function sitr_move_go() {
    if (is_multisite()) return new WP_Error('sitr', __('On a network of sites deactivate TranslatePress by hand.', 'site-translate'));
    $off = sitr_move_plugins(); if ($off && !sitr_trp_langs()) sitr_trp_add(); /* a site in one language whose addresses begin with /lt/: only that part is kept */
    $show = sitr_move_shown(); if (!$off || !$show && sitr_prefix() === '') return new WP_Error('sitr', __('TranslatePress is not active or shows no languages.', 'site-translate'));
    $look = ['float' => get_option('sitr_float'), 'menu' => get_option('sitr_menu')]; /* a menu that the owner has already placed is left as it is */
    if (sitr_float()['on'] === '' && sitr_menu()['place'] === '' && !array_filter(array_column(sitr_places(), 'on'))) { update_option('sitr_menu', sitr_move_menu()); update_option('sitr_float', sitr_move_float()); }
    $was = $l = sitr_langs(true); foreach ($show as $k) { $l[$k]['public'] = 1; $l[$k]['keep'] = 1; }
    update_option('sitr_langs', $l); sitr_langs(true); foreach ($show as $k) sitr_mark($k);
    update_option('sitr_moved', ['plugins' => $off, 'langs' => $was, 'time' => time(), 'look' => $look], false);
    update_option('active_plugins', array_values(array_diff((array) get_option('active_plugins', []), $off))); /* its own clean-up is not started, so everything stays as it was for the way back */
    /* Yoast remembers the address of a page as it was when somebody opened it first: with TranslatePress it may be /eng/x/ or /et/x/. Emptied, it is made again. */
    if (function_exists('YoastSEO')) try { YoastSEO()->helpers->indexable->reset_permalink_indexables(); } catch (Throwable $e) { unset($e); }
    sitr_move_flush(); $bad = [];
    foreach ($show ?: [''] as $k) { $x = sitr_move_get($k === '' ? sitr_site('/' . sitr_prefix() . '/') : sitr_address('/', $k)); if (is_wp_error($x) || wp_remote_retrieve_response_code($x) !== 200) $bad[] = $k ?: sitr_prefix(); }
    if ($bad) { sitr_move_back(); /* translators: %s: languages */ return new WP_Error('sitr', sprintf(__('These languages did not open, so TranslatePress was switched on again: %s', 'site-translate'), implode(', ', $bad))); }
    foreach ($show as $k) do_action('sitr_changed', $k);
    return ['langs' => $show, 'plugins' => $off];
}
/** Back to TranslatePress exactly as it was. */
function sitr_move_back() {
    $m = get_option('sitr_moved'); if (empty($m['plugins'])) return new WP_Error('sitr', __('There is nothing to go back to.', 'site-translate'));
    $there = array_filter($m['plugins'], function ($p) { return is_file(WP_PLUGIN_DIR . '/' . $p); }); if (!$there) return new WP_Error('sitr', __('TranslatePress was deleted from this site.', 'site-translate'));
    sitr_move_on($there); update_option('sitr_langs', $m['langs']); sitr_langs(true); delete_option('sitr_moved');
    foreach (($m['look'] ?? []) + ['float' => false] as $k => $v) $v === false ? delete_option('sitr_' . $k) : update_option('sitr_' . $k, $v);
    sitr_move_flush();
    return ['plugins' => array_values($there)];
}

/* ---------- What a site may have used from TranslatePress ---------- */
add_action('init', function () {
    if (sitr_resting() || !sitr_trp_settings()) return;
    if (!shortcode_exists('language-switcher')) add_shortcode('language-switcher', 'sitr_switcher');
    if (!shortcode_exists('trp_language')) add_shortcode('trp_language', function ($a, $c = '') { $L = sitr_lang() !== '' ? sitr_langs()[sitr_lang()]['locale'] : sitr_source_locale(); return ($a['language'] ?? '') === $L ? do_shortcode($c) : ''; });
}, 99);
/* ---------- The page in the administration ---------- */
add_action('rest_api_init', function () {
    $r = function ($p, $f) { register_rest_route('site-translate/v1', '/move/' . $p, ['methods' => 'POST', 'permission_callback' => 'sitr_boss', 'callback' => function ($q) use ($f) { @set_time_limit(300); return $f($q); }]); };
    $lang = function ($q) { $k = (string) $q->get_param('lang'); return isset(sitr_move_langs()[$k]) ? $k : ''; };
    $no = new WP_Error('sitr', __('There is no such language.', 'site-translate'), ['status' => 400]);
    $r('start', function () { sitr_trp_add(); return ['langs' => array_keys(sitr_move_langs()), 'names' => array_map(function ($x) { return $x['name']; }, sitr_langs(true)), 'paths' => sitr_paths()]; });
    $r('spread', function ($q) use ($lang, $no) { $k = $lang($q); return $k === '' ? $no : ['ok' => sitr_spread($k, array_keys(sitr_move_langs()))]; });
    $r('import', function ($q) use ($lang, $no) { $k = $lang($q); if ($k === '') return $no; $x = sitr_trp_import($k); if (is_wp_error($x)) return $x; $s = sitr_stats($k); return $x + ['texts' => $s[0], 'done' => $s[1], 'pages' => $s[2], 'ready' => $s[3]]; });
    $r('check', function ($q) use ($lang, $no) { $k = $lang($q); return $k === '' ? $no : sitr_move_check($k, sitr_path('/' . ltrim((string) $q->get_param('path'), '/'))); });
    $r('go', function () { return sitr_move_go(); });
    $r('back', function () { return sitr_move_back(); });
});
function sitr_page_move() {
    wp_enqueue_script('sitr-move', SITR_URL . 'assets/move.js', ['sitr'], SITR_VER, true); $on = sitr_resting();
    wp_localize_script('sitr-move', 'SITRM', ['t' => ['read' => __('Pages read: %1 of %2', 'site-translate'), 'take' => __('Taking translations: %1', 'site-translate'), 'ready' => __('Prepared. Now check the pages.', 'site-translate'), 'row' => __('%1 of %2 texts', 'site-translate'), 'check' => __('Checked: %1 of %2', 'site-translate'), 'good' => __('All checked pages look the same.', 'site-translate'), 'other' => __('Pages that differ: %1 of %2. The first value is TranslatePress, the second is this plugin.', 'site-translate'), 'sure' => __('Switch all languages from TranslatePress to Site Translate now?', 'site-translate'), 'going' => __('Switching…', 'site-translate'), 'done' => __('Done. Visitors now see Site Translate.', 'site-translate'), 'back' => __('Done. Visitors see TranslatePress again.', 'site-translate'), 'failed' => __('Did not open: %1.', 'site-translate')]]);
    sitr_head('sitr-move'); echo '<p>' . esc_html__('Your translations and addresses stay the same. Until the last step visitors see TranslatePress, and you can go back with one click.', 'site-translate') . '</p>';
    if ($on) echo '<h2>1. ' . esc_html__('Prepare', 'site-translate') . '</h2><p>' . esc_html__('Reads every page once and takes over the languages, addresses and translations. Keep this page open.', 'site-translate') . '</p><p><button type="button" class="button button-primary" id="sm-1">' . esc_html__('Prepare', 'site-translate') . '</button> <span id="sm-1s" role="status"></span></p><table class="widefat striped" id="sm-t" hidden><thead><tr><th>' . esc_html__('Language', 'site-translate') . '</th><th>' . esc_html__('Texts translated', 'site-translate') . '</th><th>' . esc_html__('Pages ready', 'site-translate') . '</th></tr></thead><tbody></tbody></table>'
        . '<h2>2. ' . esc_html__('Check', 'site-translate') . '</h2><p>' . esc_html__('Compares pages of TranslatePress with the same pages after the switch: address, title, description, headings, texts and data for Google.', 'site-translate') . '</p><p><label>' . esc_html__('Pages in every language', 'site-translate') . ' <input type="number" id="sm-n" min="1" value="5" class="small-text"></label> <button type="button" class="button" id="sm-2">' . esc_html__('Check', 'site-translate') . '</button> <span id="sm-2s" role="status"></span></p><div id="sm-r"></div>'
        . '<h2>3. ' . esc_html__('Switch', 'site-translate') . '</h2><p><button type="button" class="button button-primary" id="sm-3">' . esc_html__('Switch to Site Translate', 'site-translate') . '</button> <span id="sm-3s" role="status"></span></p>';
    else echo '<p><strong>' . esc_html__('Visitors see Site Translate.', 'site-translate') . '</strong> ' . esc_html__('Do not delete TranslatePress for some weeks, so that you can go back.', 'site-translate') . '</p><p><button type="button" class="button" id="sm-4">' . esc_html__('Go back to TranslatePress', 'site-translate') . '</button> <span id="sm-3s" role="status"></span></p>';
    echo '</div>';
}

/* ---------- The same from the command line: wp sitr-move prepare|check|go|back ---------- */
if (defined('WP_CLI') && WP_CLI) WP_CLI::add_command('sitr-move', function ($a, $o) {
    global $wpdb; $do = $a[0] ?? ''; $say = function ($x) { if (is_wp_error($x)) WP_CLI::error($x->get_error_message()); return $x; };
    $take = function ($k) use ($say) { $x = $say(sitr_trp_import($k)); $s = sitr_stats($k); WP_CLI::log("$k: texts $s[1]/$s[0], pages $s[3]/$s[2], taken $x[saved], same as original $x[same], addresses skipped " . count((array) get_option('sitr_slugs_skipped_' . $k, []))); };
    if ($do === 'prepare') {
        sitr_trp_add(); $ks = array_keys(sitr_move_langs()); if (!$ks) WP_CLI::error('no languages'); $k = $ks[0]; $q = sitr_paths(); if (isset($o['only'])) $q = array_slice($q, 0, (int) $o['only']); $bad = []; $t = microtime(true);
        for ($i = 0; $i < count($q); $i++) { $x = sitr_move_get(sitr_move_scan_url($k, $q[$i])); $c = is_wp_error($x) ? $x->get_error_message() : wp_remote_retrieve_response_code($x); if ($c !== 200) $bad[$q[$i]] = $c; elseif (($m = (int) wp_remote_retrieve_header($x, 'x-sitr-pages')) > 1) for ($j = 2; $j <= $m; $j++) $q[] = $q[$i] . 'page/' . $j . '/'; if ($i % 25 === 24) WP_CLI::log(($i + 1) . '/' . count($q) . ' ' . round(microtime(true) - $t) . 's'); if (!empty($o['pause'])) usleep((int) ($o['pause'] * 1000000)); }
        if ($q && count($bad) === count($q)) WP_CLI::error('no page opened, nothing was read: ' . key($bad) . ' ' . reset($bad));
        sitr_spread($k, array_keys(sitr_move_langs())); foreach ($bad as $p => $c) WP_CLI::log("did not open: $p $c");
        foreach ($ks as $k) if (function_exists('proc_open')) WP_CLI::runcommand('sitr-move import --lang=' . $k, ['launch' => true, 'exit_error' => true]); else $take($k); /* every language in its own process: big dictionaries do not add up in the memory */
    } elseif ($do === 'import') {
        foreach (isset($o['lang']) ? explode(',', $o['lang']) : array_keys(sitr_move_langs()) as $k) $take($k);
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
    else WP_CLI::error('prepare | import | check | missing | snap | go | compare | back');
});
