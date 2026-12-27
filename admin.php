<?php
/** Settings, list of texts, editor and the REST addresses they use. */
if (!defined('ABSPATH')) exit;
/* All languages that can be added */
const SITR_ALL = ['de' => ['Deutsch', 'de_DE'], 'fr' => ['Français', 'fr_FR'], 'it' => ['Italiano', 'it_IT'], 'es' => ['Español', 'es_ES'], 'pl' => ['Polski', 'pl_PL'], 'nl' => ['Nederlands', 'nl_NL'], 'no' => ['Norsk', 'nb_NO'], 'sv' => ['Svenska', 'sv_SE'], 'da' => ['Dansk', 'da_DK'], 'fi' => ['Suomi', 'fi_FI'], 'pt' => ['Português', 'pt_PT'], 'cs' => ['Čeština', 'cs_CZ'], 'sk' => ['Slovenčina', 'sk_SK'], 'hu' => ['Magyar', 'hu_HU'], 'ro' => ['Română', 'ro_RO'], 'bg' => ['Български', 'bg_BG'], 'el' => ['Ελληνικά', 'el_GR'], 'lt' => ['Lietuvių', 'lt_LT'], 'lv' => ['Latviešu', 'lv_LV'], 'et' => ['Eesti', 'et_EE'], 'en' => ['English', 'en_US'], 'us' => ['English (US)', 'en_US'], 'gb' => ['English (UK)', 'en_GB'], 'tr' => ['Türkçe', 'tr_TR'], 'uk' => ['Українська', 'uk_UA'], 'ja' => ['日本語', 'ja_JP'], 'ko' => ['한국어', 'ko_KR'], 'zh' => ['中文', 'zh_CN'], 'hr' => ['Hrvatski', 'hr_HR'], 'sl' => ['Slovenščina', 'sl_SI']];

/** The pages of the plugin: every subject has its own tab. */
function sitr_tabs() {
    $t = ['sitr' => __('Languages', 'site-translate'), 'sitr-switcher' => __('Language menu', 'site-translate'), 'sitr-auto' => __('Automatic translation', 'site-translate'), 'sitr-glossary' => __('Glossary', 'site-translate'), 'sitr-addresses' => __('Addresses', 'site-translate'), 'sitr-texts' => __('All texts', 'site-translate'), 'sitr-seo' => __('Check for search engines', 'site-translate'), 'sitr-settings' => __('Settings', 'site-translate'), 'sitr-tools' => __('Tools', 'site-translate')];
    if (function_exists('sitr_page_move') && sitr_trp_settings() && (sitr_resting() || get_option('sitr_moved'))) $t['sitr-move'] = __('Moving from TranslatePress', 'site-translate');
    foreach ($t as $k => $_) if (!current_user_can(sitr_tab_cap($k))) unset($t[$k]);
    return $t;
}
/** Translators see only the tabs with texts. */
function sitr_tab_cap($k) { return in_array($k, ['sitr-texts', 'sitr-addresses', 'sitr-seo', 'sitr-edit'], true) ? 'sitr_translate' : sitr_cap(); }
add_action('admin_menu', function () {
    add_menu_page(__('Translations', 'site-translate'), __('Translations', 'site-translate'), 'sitr_translate', 'sitr', 'sitr_page_main', 'dashicons-translation', 58);
    $f = ['sitr' => 'main', 'sitr-switcher' => 'switcher', 'sitr-auto' => 'auto', 'sitr-glossary' => 'glossary', 'sitr-addresses' => 'addresses', 'sitr-texts' => 'texts', 'sitr-seo' => 'seo', 'sitr-settings' => 'settings', 'sitr-tools' => 'tools', 'sitr-move' => 'move'];
    foreach (sitr_tabs() as $k => $n) add_submenu_page('sitr', $n, $n, sitr_tab_cap($k), $k, 'sitr_page_' . $f[$k]);
    add_submenu_page('sitr', __('Translate in the page', 'site-translate'), __('Translate in the page', 'site-translate'), 'sitr_translate', 'sitr-edit', 'sitr_page_edit');
}, 9);
add_action('admin_enqueue_scripts', function () {
    if (strpos((string) ($_GET['page'] ?? ''), 'sitr') !== 0) return;
    wp_enqueue_style('sitr', SITR_URL . 'assets/admin.css', [], SITR_VER);
    wp_enqueue_script('sitr', SITR_URL . 'assets/admin.js', [], SITR_VER, true);
    wp_localize_script('sitr', 'SITRA', ['rest' => rest_url('site-translate/v1/'), 'nonce' => wp_create_nonce('wp_rest'), 'home' => home_url('/'), 'key' => sitr_scan_key(), 't' => [
        'noanswer' => __('The server did not answer (%1).', 'site-translate'), 'seen' => __('Pages read: %1 of %2', 'site-translate'),
        'scan' => __('Texts: %1, translated: %2. Pages ready: %3 of %4.', 'site-translate'), 'failed' => __('Did not open: %1.', 'site-translate'),
        'going' => __('Translated %1, %2 left…', 'site-translate'), 'end' => __('Done. Translated: %1 of %2 texts.', 'site-translate'),
        'trp' => __('Taken from TranslatePress: %1. Still not translated: %2.', 'site-translate'),
        'same' => __('Left untranslated, because the translation was the same as the original: %1.', 'site-translate'),
        'tr' => __('Translation', 'site-translate'), 'save' => __('Save', 'site-translate'), 'saved' => __('Saved', 'site-translate'), 'none' => __('No texts found.', 'site-translate'),
        'in' => __('Uploaded: %1', 'site-translate'), 'bad' => __('not suitable: %1', 'site-translate'), 'kept' => __('left as checked by a person: %1', 'site-translate'), 'file' => __('This file is not suitable: %1', 'site-translate'),
        'lose' => __('The translation is not saved. Go on without it?', 'site-translate'), 'marks' => __('Keep the marks {1} {/1}: they stand for bold text, a link or an icon.', 'site-translate'),
        'filled' => __('Filled: %1. Look through them and press Save.', 'site-translate'), 'taken' => __('Another page already has this address, so these were not saved: %1', 'site-translate'),
        'copied' => __('Copied.', 'site-translate'),
        'pc' => __('Translated: %1 %', 'site-translate'), 'all' => __('Everything on this page is translated.', 'site-translate'),
    ]]);
});

add_action('admin_post_sitr', function () {
    if (!sitr_boss()) wp_die(esc_html__('You are not allowed to do this.', 'site-translate'));
    check_admin_referer('sitr'); $l = sitr_langs(); $do = sanitize_key($_POST['do'] ?? ''); $k = sanitize_key($_POST['lang'] ?? '');
    if ($do === 'add' && isset(SITR_ALL[$k]) && $k !== sitr_source() && !isset($l[$k])) { $l[$k] = ['name' => SITR_ALL[$k][0], 'locale' => SITR_ALL[$k][1], 'public' => 0]; update_option('sitr_langs', $l); }
    elseif ($do === 'public' && isset($l[$k])) { $l[$k]['public'] = empty($l[$k]['public']) ? 1 : 0; update_option('sitr_langs', $l); do_action('sitr_changed', $k); }
    elseif ($do === 'remove' && isset($l[$k])) { unset($l[$k]); update_option('sitr_langs', $l); /* the translations stay in the table */ }
    elseif ($do === 'trp') sitr_trp_add();
    elseif (in_array($do, ['up', 'down'], true) && isset($l[$k])) {
        $o = array_keys($l); $i = array_search($k, $o, true); $j = $do === 'up' ? $i - 1 : $i + 1;
        if (isset($o[$j])) { $o[$i] = $o[$j]; $o[$j] = $k; update_option('sitr_langs', array_replace(array_flip($o), $l)); }
    } elseif (in_array($do, ['export', 'import', 'reset', 'gone', 'forget'], true)) $to = sitr_tools_do($do, $k);
    elseif ($do === 'settings') {
        update_option('sitr_off', array_values(array_diff(array_keys(sitr_parts()), array_map('sanitize_key', (array) ($_POST['parts'] ?? []))))); update_option('sitr_roles', array_values(array_intersect(array_keys(sitr_roles()), array_map('sanitize_key', (array) ($_POST['roles'] ?? []))))); foreach (array_keys(sitr_langs()) as $x) do_action('sitr_changed', $x);
        if (isset($_POST['source'], SITR_ALL[$_POST['source']])) { $s = SITR_ALL[$_POST['source']]; if (sitr_source() !== $_POST['source']) update_option('sitr_source_locale', $s[1]); }
        update_option('sitr_detect', empty($_POST['detect']) ? 0 : 1); update_option('sitr_slug_auto', empty($_POST['slug_auto']) ? 0 : 1); if (sitr_source() === 'en') update_option('sitr_numbers', empty($_POST['numbers']) ? 0 : 1);
        $all = array_keys(sitr_types()); update_option('sitr_types_off', array_values(array_diff($all, array_map('sanitize_key', (array) ($_POST['types'] ?? [])))), false);
        foreach (['skip', 'skip_el'] as $f) update_option('sitr_' . $f, sanitize_textarea_field(wp_unslash($_POST[$f] ?? '')), true);
        sitr_own(true); $to = 'sitr-settings';
    } elseif ($do === 'auto') {
        $lim = [];
        foreach (SITR_ENGINES as $e => $_) {
            $opt = $e === 'claude' ? 'sitr_key' : 'sitr_key_' . $e; $key = trim((string) wp_unslash($_POST['key'][$e] ?? ''));
            if ($key !== '') update_option($opt, sanitize_text_field($key), false); elseif (!empty($_POST['nokey'][$e])) delete_option($opt);
            $lim[$e] = max(0, (float) str_replace(',', '.', (string) ($_POST['limit'][$e] ?? 0)));
        }
        update_option('sitr_limits', $lim, false);
        if (isset(SITR_ENGINES[$_POST['engine'] ?? ''])) update_option('sitr_engine', $_POST['engine']);
        if (isset(SITR_MODELS[$_POST['model'] ?? ''])) update_option('sitr_model', $_POST['model']);
        update_option('sitr_fallback', empty($_POST['fallback']) ? 0 : 1); update_option('sitr_auto', empty($_POST['auto']) ? 0 : 1);
        update_option('sitr_about', sanitize_textarea_field(wp_unslash($_POST['about'] ?? '')), false); delete_option('sitr_error'); $to = 'sitr-auto';
    } elseif ($do === 'keep') { update_option('sitr_keep', sanitize_textarea_field(wp_unslash($_POST['keep'] ?? '')), false); $to = 'sitr-glossary&lang=' . sanitize_key($_POST['back'] ?? ''); }
    elseif ($do === 'glossary' && isset($l[$k])) {
        $by = (array) get_option('sitr_engine_lang', []); unset($by[$k]); if (isset(SITR_ENGINES[$_POST['by'] ?? ''])) $by[$k] = $_POST['by'];
        $fo = (array) get_option('sitr_formal', []); unset($fo[$k]); if (in_array($_POST['formal'] ?? '', ['formal', 'informal'], true)) $fo[$k] = $_POST['formal'];
        update_option('sitr_engine_lang', $by, false); update_option('sitr_formal', $fo, false); update_option('sitr_terms_' . $k, sanitize_textarea_field(wp_unslash($_POST['terms'] ?? '')), false); $to = 'sitr-glossary&lang=' . $k;
    } elseif ($do === 'switcher') {
        $n = []; foreach ((array) wp_unslash($_POST['names'] ?? []) as $x => $v) { $v = sanitize_text_field((string) $v); if ($v !== '') $n[sanitize_key($x)] = mb_substr($v, 0, 40); }
        $loc = sanitize_key($_POST['place'] ?? '');
        update_option('sitr_menu', ['label' => ($_POST['label'] ?? '') === 'code' ? 'code' : 'name', 'names' => $n, 'place' => isset(get_registered_nav_menus()[$loc]) ? $loc : '']);
        $c = function ($f, $d) { $v = sanitize_hex_color((string) ($_POST[$f] ?? '')); return $v ?: $d; }; $p = in_array($_POST['pos'] ?? '', ['bottom-right', 'bottom-left', 'top-right', 'top-left'], true) ? $_POST['pos'] : 'bottom-right';
        update_option('sitr_float', empty($_POST['float']) ? 0 : ['pos' => [$p, $p], 'bg' => $c('bg', '#ffffff'), 'text' => $c('text', '#222222'), 'line' => $c('line', '#cccccc'), 'short' => [0, (int) !empty($_POST['short'])]]); $to = 'sitr-switcher';
    }
    wp_safe_redirect(admin_url('admin.php?page=' . ($to ?? 'sitr') . '&ok=1')); exit;
});
function sitr_hidden($do, $lang = '') { return wp_nonce_field('sitr', '_wpnonce', true, false) . '<input type="hidden" name="action" value="sitr"><input type="hidden" name="do" value="' . esc_attr($do) . '">' . ($lang !== '' ? '<input type="hidden" name="lang" value="' . esc_attr($lang) . '">' : ''); }
function sitr_form($do, $lang, $label, $class = 'button', $ask = '') { return '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="sitr-in"' . ($ask !== '' ? ' data-ask="' . esc_attr($ask) . '"' : '') . '>' . sitr_hidden($do, $lang) . '<button class="' . $class . '">' . esc_html($label) . '</button></form>'; }
function sitr_stats($k) {
    global $wpdb; $t = sitr_tbl(); $p = sitr_tbl('pages');
    return [(int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE lang = %s", $k)), (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE lang = %s AND dst <> ''", $k)), (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $p WHERE lang = %s", $k)), count(sitr_ready($k))];
}
function sitr_types() { $o = []; foreach (get_post_types([], 'objects') as $k => $t) if (is_post_type_viewable($t) && !in_array($k, ['attachment', 'elementor_library', 'e-floating-buttons'], true)) $o[$k] = $t->labels->name; return $o; }
function sitr_lang_select($id, $cur = '') { echo '<select id="' . $id . '" aria-label="' . esc_attr__('Language', 'site-translate') . '">'; foreach (sitr_langs() as $k => $x) echo '<option value="' . esc_attr($k) . '"' . selected($k, $cur, false) . '>' . esc_html($x['name']) . '</option>'; echo '</select>'; }
function sitr_page_texts() {
    if (!sitr_langs()) { sitr_first('sitr-texts'); return; }
    sitr_head('sitr-texts'); echo '<p class="sitr-bar">'; sitr_lang_select('st-lang');
    echo ' <select id="st-show" aria-label="' . esc_attr__('Show', 'site-translate') . '"><option value="">' . esc_html__('All', 'site-translate') . '</option><option value="no">' . esc_html__('Not translated', 'site-translate') . '</option><option value="auto">' . esc_html__('Automatic', 'site-translate') . '</option><option value="hand">' . esc_html__('Checked by a person', 'site-translate') . '</option></select> <input type="search" id="st-q" placeholder="' . esc_attr__('Search in originals and translations', 'site-translate') . '" class="regular-text"></p><div id="st-list"></div><p><button type="button" class="button" id="st-more" hidden>' . esc_html__('Show more', 'site-translate') . '</button></p><h2>' . esc_html__('File', 'site-translate') . '</h2><p><button type="button" class="button" id="st-out">' . esc_html__('Download translations', 'site-translate') . '</button> <button type="button" class="button" id="st-miss">' . esc_html__('Download untranslated texts', 'site-translate') . '</button> <label class="button">' . esc_html__('Upload translations', 'site-translate') . ' <input type="file" id="st-in" accept=".json" hidden></label> <span id="st-say" role="status"></span></p></div>';
}
function sitr_page_edit() {
    $l = sitr_langs(); if (!$l) { sitr_first('sitr'); return; }
    $k = sanitize_key($_GET['lang'] ?? ''); if (!isset($l[$k])) $k = array_key_first($l);
    $p = sitr_path('/' . ltrim((string) wp_unslash($_GET['path'] ?? '/'), '/'));
    echo '<div id="sitr-ed" data-lang="' . esc_attr($k) . '" data-path="' . esc_attr($p) . '"><aside><header>'; sitr_lang_select('se-lang', $k);
    echo '<span id="se-pc"></span></header><p class="se-tip">' . esc_html__('Click a text in the page and change its translation here.', 'site-translate') . '</p><div id="se-box" hidden><label>' . esc_html__('Original', 'site-translate') . '</label><div id="se-src"></div><label for="se-dst">' . esc_html__('Translation', 'site-translate') . '</label><textarea id="se-dst" rows="6"></textarea><p id="se-marks" class="description"></p><p><button type="button" class="button button-primary" id="se-save">' . esc_html__('Save', 'site-translate') . '</button> <button type="button" class="button" id="se-next">' . esc_html__('Next untranslated', 'site-translate') . '</button></p><p id="se-say" role="status"></p></div><details><summary>' . esc_html__('Hidden texts of this page', 'site-translate') . '</summary><p class="description">' . esc_html__('Title and description for Google, picture descriptions.', 'site-translate') . '</p><div id="se-rest"></div></details></aside><iframe id="se-fr" title="' . esc_attr__('Page', 'site-translate') . '"></iframe></div>';
}

/* ---------- REST ---------- */
add_action('rest_api_init', function () {
    $can = function () { return sitr_can(); };
    $lang = function ($q) { $k = (string) $q->get_param('lang'); return isset(sitr_langs()[$k]) ? $k : ''; };
    $r = function ($p, $m, $f, $boss = false) use ($can, $lang) { register_rest_route('site-translate/v1', $p, ['methods' => $m, 'permission_callback' => $boss ? 'sitr_boss' : $can, 'callback' => function ($q) use ($f, $lang) { $k = $lang($q); return $k === '' ? new WP_Error('sitr', __('There is no such language.', 'site-translate'), ['status' => 400]) : $f($q, $k); }]); };
    $r('/paths', 'GET', function () { return sitr_paths(); });
    $r('/addresses', 'GET', function ($q, $k) { return sitr_address_list($k); });
    $r('/spread', 'POST', function ($q, $k) { delete_option('sitr_again'); sitr_prune(); $o = []; sitr_spread($k, array_keys(sitr_langs())); foreach (sitr_langs() as $x => $_) { sitr_recount($x); $s = sitr_stats($x); $o[$x] = ['texts' => $s[0], 'done' => $s[1], 'pages' => $s[2], 'ready' => $s[3]]; } return $o; }, true);
    $r('/recount', 'POST', function ($q, $k) { if ($q->get_param('scanned')) { delete_option('sitr_again'); sitr_prune(); } sitr_recount($k); $s = sitr_stats($k); return ['texts' => $s[0], 'done' => $s[1], 'pages' => $s[2], 'ready' => $s[3]]; }, true);
    $r('/trp', 'POST', function ($q, $k) { return sitr_trp_import($k); }, true);
    $r('/auto', 'POST', function ($q, $k) { @set_time_limit(180); $x = sitr_auto($k); if (!is_wp_error($x) && !$x['left']) sitr_recount($k); return $x; }, true);
    $r('/save', 'POST', function ($q, $k) { $x = sitr_save($k, (string) $q->get_param('src'), (string) $q->get_param('dst'), 2); if ($x !== true) return new WP_Error('sitr', $x === 'no language' ? $x : __('Keep the marks {1} {/1} exactly as in the original.', 'site-translate'), ['status' => 400]); sitr_recount($k); return ['ok' => 1]; });
    $r('/page', 'GET', function ($q, $k) {
        global $wpdb; $p = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . sitr_tbl('pages') . ' WHERE lang = %s AND path = %s', $k, sitr_path((string) $q->get_param('path'))));
        if (!$p) return ['rows' => [], 'words' => 0, 'done' => 0];
        $h = (array) json_decode($p->hashes, true); $o = [];
        foreach (array_chunk(array_keys($h), 300) as $c) foreach ($wpdb->get_results($wpdb->prepare('SELECT hash, src, dst, st FROM ' . sitr_tbl() . " WHERE lang = %s AND hash IN ('" . implode("','", array_map('esc_sql', $c)) . "')", $k)) as $x) $o[] = $x;
        return ['rows' => $o, 'words' => (int) $p->words, 'done' => (int) $p->done];
    });
    $r('/texts', 'GET', function ($q, $k) {
        global $wpdb; $w = $wpdb->prepare('lang = %s', $k); $s = (string) $q->get_param('show');
        $w .= $s === 'no' ? " AND dst = ''" : ($s === 'auto' ? " AND dst <> '' AND st = 1" : ($s === 'hand' ? ' AND st = 2' : ''));
        if (($f = trim((string) $q->get_param('q'))) !== '') { $f = '%' . $wpdb->esc_like($f) . '%'; $w .= $wpdb->prepare(' AND (src LIKE %s OR dst LIKE %s)', $f, $f); }
        return $wpdb->get_results('SELECT hash, src, dst, st FROM ' . sitr_tbl() . " WHERE $w ORDER BY upd DESC, hash LIMIT " . (int) $q->get_param('from') . ', 50');
    });
    $r('/file', 'GET', function ($q, $k) { global $wpdb; $n = $q->get_param('missing') ? " AND dst = ''" : " AND dst <> ''"; $o = []; foreach ($wpdb->get_results($wpdb->prepare('SELECT src, dst, st FROM ' . sitr_tbl() . ' WHERE lang = %s' . $n . ' ORDER BY upd, hash', $k)) as $x) $o[] = $x->dst === '' ? [$x->src, ''] : [$x->src, $x->dst, (int) $x->st]; return ['lang' => $k, 'texts' => $o, 'slugs' => (object) ($q->get_param('missing') ? [] : sitr_slugs($k))]; });
    $r('/file', 'POST', function ($q, $k) {
        $n = $kept = 0; $bad = []; $st = $q->get_param('checked') ? 2 : 1;
        foreach ((array) $q->get_param('texts') as $x) { if (!is_array($x) || !isset($x[0], $x[1]) || trim($x[1]) === '') continue; $t = isset($x[2]) ? ((int) $x[2] === 2 ? 2 : 1) : $st; if ($t < 2 && sitr_is_checked($k, (string) $x[0])) { $kept++; continue; } if (sitr_save($k, (string) $x[0], (string) $x[1], $t) === true) $n++; else $bad[] = $x[0]; }
        if (is_array($s = $q->get_param('slugs'))) $no = sitr_set_slugs($k, $s);
        sitr_recount($k); return ['taken' => (object) ($no ?? []), 'saved' => $n, 'kept' => $kept, 'bad' => $bad];
    });
});
