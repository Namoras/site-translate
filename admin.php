<?php
/** Settings, list of texts, editor and the REST addresses they use. */
if (!defined('ABSPATH')) exit;
/* All languages that can be added */
const SITR_ALL = ['de' => ['Deutsch', 'de_DE'], 'fr' => ['Français', 'fr_FR'], 'it' => ['Italiano', 'it_IT'], 'es' => ['Español', 'es_ES'], 'pl' => ['Polski', 'pl_PL'], 'nl' => ['Nederlands', 'nl_NL'], 'no' => ['Norsk', 'nb_NO'], 'sv' => ['Svenska', 'sv_SE'], 'da' => ['Dansk', 'da_DK'], 'fi' => ['Suomi', 'fi_FI'], 'pt' => ['Português', 'pt_PT'], 'cs' => ['Čeština', 'cs_CZ'], 'sk' => ['Slovenčina', 'sk_SK'], 'hu' => ['Magyar', 'hu_HU'], 'ro' => ['Română', 'ro_RO'], 'bg' => ['Български', 'bg_BG'], 'el' => ['Ελληνικά', 'el_GR'], 'lt' => ['Lietuvių', 'lt_LT'], 'lv' => ['Latviešu', 'lv_LV'], 'et' => ['Eesti', 'et_EE'], 'en' => ['English', 'en_US'], 'tr' => ['Türkçe', 'tr_TR'], 'uk' => ['Українська', 'uk_UA'], 'ja' => ['日本語', 'ja_JP'], 'ko' => ['한국어', 'ko_KR'], 'zh' => ['中文', 'zh_CN'], 'hr' => ['Hrvatski', 'hr_HR'], 'sl' => ['Slovenščina', 'sl_SI']];

add_action('admin_menu', function () {
    add_menu_page(__('Translations', 'site-translate'), __('Translations', 'site-translate'), sitr_cap(), 'sitr', 'sitr_page_main', 'dashicons-translation', 58);
    add_submenu_page('sitr', __('Languages', 'site-translate'), __('Languages', 'site-translate'), sitr_cap(), 'sitr', 'sitr_page_main');
    add_submenu_page('sitr', __('Translate in the page', 'site-translate'), __('Translate in the page', 'site-translate'), sitr_cap(), 'sitr-edit', 'sitr_page_edit');
    add_submenu_page('sitr', __('All texts', 'site-translate'), __('All texts', 'site-translate'), sitr_cap(), 'sitr-texts', 'sitr_page_texts');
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
        'pc' => __('Translated: %1 %', 'site-translate'), 'all' => __('Everything on this page is translated.', 'site-translate'),
    ]]);
});

add_action('admin_post_sitr', function () {
    if (!sitr_can()) wp_die(esc_html__('You are not allowed to do this.', 'site-translate'));
    check_admin_referer('sitr'); $l = sitr_langs(); $do = sanitize_key($_POST['do'] ?? ''); $k = sanitize_key($_POST['lang'] ?? '');
    if ($do === 'add' && isset(SITR_ALL[$k]) && $k !== sitr_source() && !isset($l[$k])) { $l[$k] = ['name' => SITR_ALL[$k][0], 'locale' => SITR_ALL[$k][1], 'public' => 0]; update_option('sitr_langs', $l); }
    elseif ($do === 'public' && isset($l[$k])) { $l[$k]['public'] = empty($l[$k]['public']) ? 1 : 0; update_option('sitr_langs', $l); do_action('sitr_changed', $k); }
    elseif ($do === 'remove' && isset($l[$k])) { unset($l[$k]); update_option('sitr_langs', $l); /* the translations stay in the table */ }
    elseif ($do === 'trp') sitr_trp_add();
    elseif ($do === 'save') {
        $lim = []; $by = [];
        foreach (SITR_ENGINES as $e => $_) {
            $opt = $e === 'claude' ? 'sitr_key' : 'sitr_key_' . $e; $key = trim((string) wp_unslash($_POST['key'][$e] ?? ''));
            if ($key !== '') update_option($opt, sanitize_text_field($key), false); elseif (!empty($_POST['nokey'][$e])) delete_option($opt);
            $lim[$e] = max(0, (float) str_replace(',', '.', (string) ($_POST['limit'][$e] ?? 0)));
        }
        foreach ($l as $x => $_) { if (isset(SITR_ENGINES[$_POST['by'][$x] ?? ''])) $by[$x] = $_POST['by'][$x]; if (isset($_POST['terms'][$x])) update_option('sitr_terms_' . $x, sanitize_textarea_field(wp_unslash($_POST['terms'][$x])), false); }
        update_option('sitr_limits', $lim, false); update_option('sitr_engine_lang', $by, false);
        if (isset(SITR_ENGINES[$_POST['engine'] ?? ''])) update_option('sitr_engine', $_POST['engine']);
        update_option('sitr_fallback', empty($_POST['fallback']) ? 0 : 1); update_option('sitr_auto', empty($_POST['auto']) ? 0 : 1); update_option('sitr_detect', empty($_POST['detect']) ? 0 : 1); update_option('sitr_slug_auto', empty($_POST['slug_auto']) ? 0 : 1);
        if (isset(SITR_MODELS[$_POST['model'] ?? ''])) update_option('sitr_model', $_POST['model']);
        if (isset($_POST['source'], SITR_ALL[$_POST['source']])) { $s = SITR_ALL[$_POST['source']]; if (sitr_source() !== $_POST['source']) update_option('sitr_source_locale', $s[1]); }
        $all = array_keys(sitr_types()); update_option('sitr_types_off', array_values(array_diff($all, array_map('sanitize_key', (array) ($_POST['types'] ?? [])))), false);
        update_option('sitr_skip', sanitize_textarea_field(wp_unslash($_POST['skip'] ?? '')), true); sitr_own(true);
        update_option('sitr_about', sanitize_textarea_field(wp_unslash($_POST['about'] ?? '')), false); delete_option('sitr_error');
    }
    wp_safe_redirect(admin_url('admin.php?page=sitr&ok=1')); exit;
});
function sitr_hidden($do, $lang = '') { return wp_nonce_field('sitr', '_wpnonce', true, false) . '<input type="hidden" name="action" value="sitr"><input type="hidden" name="do" value="' . esc_attr($do) . '">' . ($lang !== '' ? '<input type="hidden" name="lang" value="' . esc_attr($lang) . '">' : ''); }
function sitr_form($do, $lang, $label, $class = 'button', $ask = '') { return '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="sitr-in"' . ($ask !== '' ? ' data-ask="' . esc_attr($ask) . '"' : '') . '>' . sitr_hidden($do, $lang) . '<button class="' . $class . '">' . esc_html($label) . '</button></form>'; }
function sitr_stats($k) {
    global $wpdb; $t = sitr_tbl(); $p = sitr_tbl('pages');
    return [(int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE lang = %s", $k)), (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE lang = %s AND dst <> ''", $k)), (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $p WHERE lang = %s", $k)), count(sitr_ready($k))];
}
function sitr_page_main() {
    $l = sitr_langs(); $trp = sitr_trp_langs(); $post = esc_url(admin_url('admin-post.php'));
    /* translators: 1: a number, 2: a bigger number */
    $of = __('%1$d of %2$d', 'site-translate');
    echo '<div class="wrap sitr"><h1>' . esc_html__('Translations', 'site-translate') . '</h1>' . (isset($_GET['ok']) ? '<div class="notice notice-success"><p>' . esc_html__('Saved.', 'site-translate') . '</p></div>' : '') . (($e = get_option('sitr_error')) ? '<div class="notice notice-error"><p>' . esc_html($e) . '</p></div>' : '');
    if (get_option('sitr_again') && $l) echo '<div class="notice notice-warning"><p>' . esc_html__('Press “Collect texts” once more for every language: from this version texts are collected only the way a visitor sees them.', 'site-translate') . '</p></div>';
    foreach ($l as $k => $x) if ($no = get_option('sitr_slugs_skipped_' . $k)) echo '<div class="notice notice-warning"><p>' . esc_html(sprintf(/* translators: 1: language, 2: list */ __('%1$s: these addresses could not be taken over, because another page already has the same one: %2$s', 'site-translate'), $x['name'], implode(', ', array_map(function ($a, $b) { return $a . ' → ' . $b; }, array_keys($no), $no)))) . '</p></div>';
    if (sitr_resting()) echo '<div class="notice notice-info"><p>' . esc_html__('TranslatePress is active, so visitors still see its translations. Collect the texts, take over the translations and check the pages here. When everything is good, deactivate TranslatePress and show the languages.', 'site-translate') . '</p></div>';
    if (array_diff_key($trp, $l)) echo '<p>' . esc_html__('This site has translations of TranslatePress.', 'site-translate') . ' ' . sitr_form('trp', '', __('Add its languages and addresses', 'site-translate')) . '</p>';
    echo '<h2>' . esc_html__('Languages', 'site-translate') . '</h2><table class="widefat striped sitr-l"><thead><tr><th>' . esc_html__('Language', 'site-translate') . '</th><th>' . esc_html__('Texts translated', 'site-translate') . '</th><th>' . esc_html__('Pages ready', 'site-translate') . '</th><th>' . esc_html__('Seen by', 'site-translate') . '</th><th></th></tr></thead><tbody>';
    foreach ($l as $k => $x) {
        $s = sitr_stats($k); $pub = !empty($x['public']);
        echo '<tr data-lang="' . esc_attr($k) . '"><td><strong>' . esc_html($x['name']) . '</strong> /' . esc_html($k) . '/</td><td>' . esc_html(sprintf($of, $s[1], $s[0])) . '</td><td>' . esc_html(sprintf($of, $s[3], $s[2])) . '</td><td>' . esc_html(sitr_public($k) ? __('Everyone', 'site-translate') : __('Only you', 'site-translate')) . ' ' . sitr_form('public', $k, $pub ? __('Hide', 'site-translate') : __('Show to everyone', 'site-translate')) . '</td><td><button type="button" class="button" data-do="scan">' . esc_html__('Collect texts', 'site-translate') . '</button> '
            . (isset($trp[$k]) ? '<button type="button" class="button" data-do="trp">' . esc_html__('Take from TranslatePress', 'site-translate') . '</button> ' : '')
            . '<button type="button" class="button button-primary" data-do="auto"' . (sitr_order($k) ? '' : ' disabled title="' . esc_attr__('Enter a Claude or DeepL key first.', 'site-translate') . '"') . '>' . esc_html__('Translate automatically', 'site-translate') . '</button> <a class="button" href="' . esc_url(admin_url('admin.php?page=sitr-edit&path=/&lang=' . $k)) . '">' . esc_html__('Translate in the page', 'site-translate') . '</a> ' . sitr_form('remove', $k, __('Remove', 'site-translate'), 'button-link button-link-delete', __('Remove this language? Its translations stay saved.', 'site-translate')) . '<p class="sitr-say" role="status"></p></td></tr>';
    }
    if (!$l) echo '<tr><td colspan="5">' . esc_html__('No languages yet.', 'site-translate') . '</td></tr>';
    echo '</tbody></table><form method="post" action="' . $post . '" class="sitr-add">' . sitr_hidden('add') . '<label>' . esc_html__('Add a language', 'site-translate') . ' <select name="lang">';
    foreach (SITR_ALL as $k => $x) if (!isset($l[$k]) && $k !== sitr_source()) echo '<option value="' . esc_attr($k) . '">' . esc_html($x[0]) . '</option>';
    echo '</select></label> <button class="button">' . esc_html__('Add', 'site-translate') . '</button></form>';
    echo '<h2>' . esc_html__('Settings', 'site-translate') . '</h2><form method="post" action="' . $post . '">' . sitr_hidden('save') . '<table class="form-table">';
    $row = function ($id, $label, $html) { echo '<tr><th>' . ($id ? '<label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>' : esc_html($label)) . '</th><td>' . $html . '</td></tr>'; };
    $sel = function ($id, $name, $opts, $cur) { $h = '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">'; foreach ($opts as $v => $n) $h .= '<option value="' . esc_attr($v) . '"' . selected((string) $cur, (string) $v, false) . '>' . esc_html($n) . '</option>'; return $h . '</select>'; };
    $row('s-src', __('Language of the site', 'site-translate'), $sel('s-src', 'source', array_map(function ($x) { return $x[0]; }, SITR_ALL), sitr_source()));
    foreach (SITR_ENGINES as $e => $n) {
        $has = sitr_key($e) !== ''; $lim = sitr_limit($e);
        $h = defined('SITR_' . strtoupper($e) . '_KEY') ? esc_html__('The key is set in wp-config.php.', 'site-translate') : '<input id="k-' . $e . '" type="password" name="key[' . $e . ']" class="regular-text" autocomplete="new-password" placeholder="' . ($has ? esc_attr__('The key is saved', 'site-translate') : '') . '">' . ($has ? ' <label><input type="checkbox" name="nokey[' . $e . ']" value="1"> ' . esc_html__('delete the key', 'site-translate') . '</label>' : '');
        $h .= '<p><label>' . esc_html($e === 'claude' ? __('Monthly limit, USD', 'site-translate') : __('Monthly limit, characters', 'site-translate')) . ' <input type="number" min="0" step="' . ($e === 'claude' ? '0.01' : '1') . '" name="limit[' . $e . ']" value="' . esc_attr($lim > 0 ? $lim : '') . '" class="small-text" style="width:9em"></label></p>';
        /* translators: %s: amount */
        $h .= '<p class="description">' . esc_html(sprintf(__('Used this month: %s', 'site-translate'), $e === 'claude' ? number_format_i18n(sitr_used($e), 2) . ' USD' : number_format_i18n(sitr_used($e)))) . '. ' . esc_html($e === 'claude' ? __('Get a key at platform.claude.com.', 'site-translate') : __('Get a key at deepl.com (API Free or API Pro).', 'site-translate')) . '</p>';
        /* translators: %s: Claude or DeepL */
        $row('k-' . $e, sprintf(__('%s key', 'site-translate'), $n), $h);
    }
    $row('s-eng', __('Main translator', 'site-translate'), $sel('s-eng', 'engine', SITR_ENGINES, get_option('sitr_engine', 'claude')) . ' <label><input type="checkbox" name="fallback" value="1"' . checked((bool) get_option('sitr_fallback', 1), true, false) . '> ' . esc_html__('use the other one when this one cannot work', 'site-translate') . '</label>');
    $row('s-mod', __('Claude model', 'site-translate'), $sel('s-mod', 'model', array_map(function ($x) { return $x[0]; }, SITR_MODELS), get_option('sitr_model', 'claude-sonnet-5-6')));
    $row('', __('New texts', 'site-translate'), '<label><input type="checkbox" name="auto" value="1"' . checked((bool) get_option('sitr_auto', 1), true, false) . '> ' . esc_html__('translate automatically when a page is published or changed', 'site-translate') . '</label>');
    $row('', __('Addresses', 'site-translate'), '<label><input type="checkbox" name="slug_auto" value="1"' . checked((bool) get_option('sitr_slug_auto', 1), true, false) . '> ' . esc_html__('translate the addresses of new pages', 'site-translate') . '</label><p class="description">' . esc_html__('Addresses that visitors and search engines already know do not change.', 'site-translate') . '</p>');
    $row('', __('Visitors', 'site-translate'), '<label><input type="checkbox" name="detect" value="1"' . checked((bool) get_option('sitr_detect'), true, false) . '> ' . esc_html__('open the site in the language of the visitor’s browser', 'site-translate') . '</label><p class="description">' . esc_html__('A language that the visitor chooses in the menu always wins.', 'site-translate') . '</p>');
    $off = (array) get_option('sitr_types_off', []); $h = ''; foreach (sitr_types() as $k => $n) $h .= '<label style="margin-right:16px"><input type="checkbox" name="types[]" value="' . esc_attr($k) . '"' . checked(!in_array($k, $off, true), true, false) . '> ' . esc_html($n) . '</label>';
    $row('', __('What to translate', 'site-translate'), $h);
    $row('s-sk', __('Do not translate', 'site-translate'), '<textarea id="s-sk" name="skip" rows="4" class="large-text code" placeholder="/blog/">' . esc_textarea(get_option('sitr_skip', '')) . '</textarea><p class="description">' . esc_html__('One address in a line. The page and everything under it stay in the original language. Press “Collect texts” after a change.', 'site-translate') . '</p>');
    if ($own = sitr_own()) $row('', __('Own pages of the site', 'site-translate'), '<code>' . implode('</code> <code>', array_map('esc_html', array_keys($own))) . '</code><p class="description">' . esc_html__('The site already has these pages under a language address. They are shown instead of a translation and are not changed.', 'site-translate') . '</p>');
    $row('s-ab', __('About the site', 'site-translate'), '<textarea id="s-ab" name="about" rows="3" class="large-text">' . esc_textarea(get_option('sitr_about', '')) . '</textarea><p class="description">' . esc_html__('One or two sentences, so that the translator knows the subject.', 'site-translate') . '</p>');
    $by = get_option('sitr_engine_lang', []);
    foreach ($l as $k => $x) $row('t-' . $k, $x['name'], $sel('b-' . $k, 'by[' . $k . ']', ['' => __('Main translator', 'site-translate')] + SITR_ENGINES, $by[$k] ?? '') . '<p><label for="t-' . esc_attr($k) . '">' . esc_html__('Glossary, one term in a line: original = translation', 'site-translate') . '</label></p><textarea id="t-' . esc_attr($k) . '" name="terms[' . esc_attr($k) . ']" rows="6" class="large-text code">' . esc_textarea(get_option('sitr_terms_' . $k, '')) . '</textarea>');
    echo '</table>'; submit_button(__('Save', 'site-translate')); echo '</form></div>';
}
function sitr_types() { $o = []; foreach (get_post_types([], 'objects') as $k => $t) if (is_post_type_viewable($t) && !in_array($k, ['attachment', 'elementor_library', 'e-floating-buttons'], true)) $o[$k] = $t->labels->name; return $o; }
function sitr_first($title) { echo '<div class="wrap"><h1>' . esc_html($title) . '</h1><p>' . esc_html__('Add a language first.', 'site-translate') . '</p></div>'; }
function sitr_lang_select($id, $cur = '') { echo '<select id="' . $id . '" aria-label="' . esc_attr__('Language', 'site-translate') . '">'; foreach (sitr_langs() as $k => $x) echo '<option value="' . esc_attr($k) . '"' . selected($k, $cur, false) . '>' . esc_html($x['name']) . '</option>'; echo '</select>'; }
function sitr_page_texts() {
    if (!sitr_langs()) { sitr_first(__('All texts', 'site-translate')); return; }
    echo '<div class="wrap sitr"><h1>' . esc_html__('All texts', 'site-translate') . '</h1><p class="sitr-bar">'; sitr_lang_select('st-lang');
    echo ' <select id="st-show" aria-label="' . esc_attr__('Show', 'site-translate') . '"><option value="">' . esc_html__('All', 'site-translate') . '</option><option value="no">' . esc_html__('Not translated', 'site-translate') . '</option><option value="auto">' . esc_html__('Automatic', 'site-translate') . '</option><option value="hand">' . esc_html__('Checked by a person', 'site-translate') . '</option></select> <input type="search" id="st-q" placeholder="' . esc_attr__('Search in originals and translations', 'site-translate') . '" class="regular-text"></p><div id="st-list"></div><p><button type="button" class="button" id="st-more" hidden>' . esc_html__('Show more', 'site-translate') . '</button></p><h2>' . esc_html__('File', 'site-translate') . '</h2><p><button type="button" class="button" id="st-out">' . esc_html__('Download translations', 'site-translate') . '</button> <button type="button" class="button" id="st-miss">' . esc_html__('Download untranslated texts', 'site-translate') . '</button> <label class="button">' . esc_html__('Upload translations', 'site-translate') . ' <input type="file" id="st-in" accept=".json" hidden></label> <span id="st-say" role="status"></span></p></div>';
}
function sitr_page_edit() {
    $l = sitr_langs(); if (!$l) { sitr_first(__('Translate in the page', 'site-translate')); return; }
    $k = sanitize_key($_GET['lang'] ?? ''); if (!isset($l[$k])) $k = array_key_first($l);
    $p = sitr_path('/' . ltrim((string) wp_unslash($_GET['path'] ?? '/'), '/'));
    echo '<div id="sitr-ed" data-lang="' . esc_attr($k) . '" data-path="' . esc_attr($p) . '"><aside><header>'; sitr_lang_select('se-lang', $k);
    echo '<span id="se-pc"></span></header><p class="se-tip">' . esc_html__('Click a text in the page and change its translation here.', 'site-translate') . '</p><div id="se-box" hidden><label>' . esc_html__('Original', 'site-translate') . '</label><div id="se-src"></div><label for="se-dst">' . esc_html__('Translation', 'site-translate') . '</label><textarea id="se-dst" rows="6"></textarea><p id="se-marks" class="description"></p><p><button type="button" class="button button-primary" id="se-save">' . esc_html__('Save', 'site-translate') . '</button> <button type="button" class="button" id="se-next">' . esc_html__('Next untranslated', 'site-translate') . '</button></p><p id="se-say" role="status"></p></div><details><summary>' . esc_html__('Hidden texts of this page', 'site-translate') . '</summary><p class="description">' . esc_html__('Title and description for Google, picture descriptions.', 'site-translate') . '</p><div id="se-rest"></div></details></aside><iframe id="se-fr" title="' . esc_attr__('Page', 'site-translate') . '"></iframe></div>';
}

/* ---------- REST ---------- */
add_action('rest_api_init', function () {
    $can = function () { return sitr_can(); };
    $lang = function ($q) { $k = (string) $q->get_param('lang'); return isset(sitr_langs()[$k]) ? $k : ''; };
    $r = function ($p, $m, $f) use ($can, $lang) { register_rest_route('site-translate/v1', $p, ['methods' => $m, 'permission_callback' => $can, 'callback' => function ($q) use ($f, $lang) { $k = $lang($q); return $k === '' ? new WP_Error('sitr', __('There is no such language.', 'site-translate'), ['status' => 400]) : $f($q, $k); }]); };
    $r('/paths', 'GET', function () { return sitr_paths(); });
    $r('/recount', 'POST', function ($q, $k) { if ($q->get_param('scanned')) { delete_option('sitr_again'); sitr_prune(); } sitr_recount($k); $s = sitr_stats($k); return ['texts' => $s[0], 'done' => $s[1], 'pages' => $s[2], 'ready' => $s[3]]; });
    $r('/trp', 'POST', function ($q, $k) { return sitr_trp_import($k); });
    $r('/auto', 'POST', function ($q, $k) { @set_time_limit(180); $x = sitr_auto($k); if (!is_wp_error($x) && !$x['left']) sitr_recount($k); return $x; });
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
