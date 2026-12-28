<?php
/** Switches of the parts of a site, who may translate, and the tab "Tools": settings in a file, a report for help, what happens when the plugin is deleted. */
if (!defined('ABSPATH')) exit;

/** Parts that every site may switch off. */
function sitr_parts() {
    return ['slug' => [__('Addresses', 'site-translate'), __('/de/preise/ and not /de/prices/. When this is off, translated addresses lead to the original ones and nothing is lost.', 'site-translate')],
        'seo' => [__('Titles and descriptions for search engines', 'site-translate'), __('Also what is shown when a page is shared.', 'site-translate')],
        'alt' => [__('Descriptions of pictures', 'site-translate'), ''],
        'data' => [__('Structured data', 'site-translate'), __('Names and descriptions that search engines read from the code of a page.', 'site-translate')]]
        + (class_exists('WooCommerce') ? ['mail' => [__('E-mails to customers', 'site-translate'), __('In the language in which the order was made.', 'site-translate')]] : [])
        + ['hreflang' => [__('Links between languages for search engines (hreflang)', 'site-translate'), __('Switch it off only if another plugin adds them.', 'site-translate')],
        'sitemap' => [__('Translated pages in the sitemap', 'site-translate'), ''],
        'search' => [__('Search in the language of the visitor', 'site-translate'), __('“Katze” on a German page finds what is called “cat” in the original.', 'site-translate')]];
}

/* ---------- Who may translate ---------- */
add_filter('user_has_cap', function ($all, $caps, $args, $user) {
    if (in_array('sitr_translate', $caps, true) && (!empty($all[sitr_cap()]) || array_intersect((array) get_option('sitr_roles', []), (array) $user->roles))) $all['sitr_translate'] = true;
    return $all;
}, 10, 4);
/** Roles that can be given the right to translate: those that write on the site. */
function sitr_roles() { $o = []; foreach (wp_roles()->roles as $k => $r) if (!empty($r['capabilities']['edit_posts']) && empty($r['capabilities'][sitr_cap()])) $o[$k] = translate_user_role($r['name']); return $o; }

/* ---------- Settings in a file ---------- */
/** Settings that may go to another site. Keys never do. */
function sitr_setting_names() {
    $o = ['source_locale', 'langs', 'off', 'roles', 'types_off', 'skip', 'skip_el', 'js_text', 'sisters', 'keep', 'formal', 'engine', 'engine_lang', 'fallback', 'model', 'model_openai', 'auto', 'about', 'limits', 'menu', 'places', 'float', 'detect', 'slug_auto', 'numbers', 'delete_all'];
    foreach (sitr_langs() as $k => $_) $o[] = 'terms_' . $k;
    return $o;
}
function sitr_settings_out() { $o = []; foreach (sitr_setting_names() as $n) if (($v = get_option('sitr_' . $n, null)) !== null) $o[$n] = $v; return ['plugin' => 'site-translate', 'version' => SITR_VER, 'settings' => $o]; }
/** Takes only known settings, cleaned. New languages come hidden, languages of this site stay as they are. True or an error. */
function sitr_settings_in($j) {
    if (!is_array($j) || ($j['plugin'] ?? '') !== 'site-translate' || !is_array($j['settings'] ?? null)) return new WP_Error('sitr', __('This is not a settings file of Site Translate.', 'site-translate'));
    $s = $j['settings']; $clean = function ($v) use (&$clean) { if (is_array($v)) { $o = []; foreach ($v as $k => $x) $o[is_int($k) ? $k : sanitize_key($k)] = $clean($x); return $o; } return is_string($v) ? sanitize_textarea_field($v) : (is_int($v) || is_float($v) || is_bool($v) ? $v : ''); };
    $l = sitr_langs(); foreach ((array) ($s['langs'] ?? []) as $k => $x) if (!isset($l[$k]) && is_array($x) && preg_match('~^' . SITR_CODE . '$~', (string) $k) && preg_match('~^[a-z]{2,3}(_[A-Za-z_]+)?$~', (string) ($x['locale'] ?? ''))) $l[$k] = ['name' => sanitize_text_field((string) ($x['name'] ?? $k)), 'locale' => $x['locale'], 'public' => 0];
    unset($s['langs']); update_option('sitr_langs', $l); sitr_langs(true);
    $lists = ['off', 'roles', 'types_off', 'formal', 'engine_lang', 'limits', 'menu', 'places']; $late = ['keep', 'formal', 'about', 'limits', 'engine_lang', 'types_off'];
    foreach (sitr_setting_names() as $n) if (array_key_exists($n, $s) && $n !== 'langs') {
        $v = $clean($s[$n]); if (in_array($n, $lists, true) !== is_array($v) && $n !== 'float') continue;
        if ($n === 'engine' && !isset(SITR_ENGINES[$v]) || $n === 'model' && !isset(SITR_MODELS[$v]) || $n === 'model_openai' && !isset(SITR_GPT[$v]) || $n === 'source_locale' && !in_array($v, array_column(SITR_ALL, 1), true)) continue;
        if ($n === 'roles') $v = array_values(array_intersect($v, array_keys(sitr_roles())));
        if ($n === 'off') $v = array_values(array_intersect($v, ['slug', 'seo', 'alt', 'data', 'mail', 'hreflang', 'sitemap']));
        if (is_array($v) && $n === 'float') foreach (['bg', 'text', 'line'] as $c) $v[$c] = sanitize_hex_color((string) ($v[$c] ?? '')) ?: ['bg' => '#ffffff', 'text' => '#222222', 'line' => '#cccccc'][$c];
        update_option('sitr_' . $n, $v, !in_array($n, $late, true) && strpos($n, 'terms_') !== 0);
    }
    return true;
}
/** Everything as after the installation, except languages, translations, addresses, keys and the monthly limits, so that nobody spends without a limit by accident. */
function sitr_settings_reset() { foreach (array_diff(sitr_setting_names(), ['langs', 'source_locale', 'limits']) as $n) delete_option('sitr_' . $n); }

/* ---------- Report ---------- */
/** [[name, value, is it a problem]]. Nothing secret: only whether a key is there. */
function sitr_report() {
    global $wpdb, $wp_version; $o = []; $a = function ($n, $v, $bad = false) use (&$o) { $o[] = [$n, (string) $v, $bad]; }; $act = implode(' ', (array) get_option('active_plugins', []));
    $a('Site Translate', SITR_VER); $a('WordPress', $wp_version); $a('PHP', PHP_VERSION); $a('WooCommerce', defined('WC_VERSION') ? WC_VERSION : '–'); $t = wp_get_theme(); $a('Theme', $t->get('Name') . ' ' . $t->get('Version')); $a('Memory', WP_MEMORY_LIMIT);
    $p = (string) get_option('permalink_structure'); $a('Permalinks', $p === '' ? __('plain: addresses such as /de/ do not work, choose another kind in Settings > Permalinks', 'site-translate') : $p, $p === '');
    $x = []; foreach (['translatepress-multilingual' => 'TranslatePress', 'sitepress' => 'WPML', 'polylang' => 'Polylang', 'weglot' => 'Weglot', 'gtranslate' => 'GTranslate', 'multilingualpress' => 'MultilingualPress', 'qtranslate' => 'qTranslate'] as $k => $n) if (stripos($act, $k) !== false) $x[] = $n;
    $a('Other translation plugins', $x ? implode(', ', $x) . ' – ' . __('two such plugins at once disturb each other', 'site-translate') : '–', (bool) $x);
    $x = []; foreach (['litespeed-cache', 'wp-rocket', 'w3-total-cache', 'wp-super-cache', 'sg-cachepress', 'autoptimize', 'wp-fastest-cache'] as $k) if (stripos($act, $k . '/') !== false) $x[] = $k; $a('Cache plugins', $x ? implode(', ', $x) : '–');
    $cron = defined('DISABLE_WP_CRON') && DISABLE_WP_CRON; $a('Tasks of WordPress (cron)', $cron ? __('switched off in wp-config.php: new pages are translated only if the server runs them itself', 'site-translate') : 'on', $cron);
    foreach (SITR_ENGINES as $e => $n) $a($n, sitr_key($e) !== '' ? 'key is set' : 'no key'); $a('Original language', sitr_source_locale() . (sitr_prefix() !== '' ? ' /' . sitr_prefix() . '/' : ''));
    foreach (sitr_langs() as $k => $l) { $s = sitr_stats($k); $a('/' . $k . '/ ' . $l['locale'], (sitr_public($k) ? 'public' : 'hidden') . ", texts $s[1]/$s[0], pages $s[3]/$s[2], addresses " . count(sitr_slugs($k))); }
    $a('Switched off', implode(', ', (array) get_option('sitr_off', [])) ?: '–'); $a('Waiting pages', count((array) get_option('sitr_queue', [])));
    foreach (['', 'pages'] as $n) if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like(sitr_tbl($n)))) !== sitr_tbl($n)) $a('Table ' . sitr_tbl($n), __('is missing: deactivate and activate the plugin', 'site-translate'), true);
    $e = (string) get_option('sitr_error', ''); $a('Last error', $e ?: '–', $e !== '');
    return $o;
}

function sitr_page_tools() {
    sitr_head('sitr-tools'); $post = esc_url(admin_url('admin-post.php')); $r = sitr_report();
    if (isset($_GET['bad'])) echo '<div class="notice notice-error"><p>' . esc_html__('This is not a settings file of Site Translate.', 'site-translate') . '</p></div>';
    echo '<h2>' . esc_html__('State', 'site-translate') . sitr_tip('state') . '</h2><table class="widefat striped sitr-rep"><tbody>'; $txt = '';
    foreach ($r as $x) { echo '<tr><th scope="row">' . esc_html($x[0]) . '</th><td>' . ($x[2] ? '<strong class="sitr-bad">' . esc_html($x[1]) . '</strong>' : esc_html($x[1])) . '</td></tr>'; $txt .= $x[0] . ': ' . $x[1] . "\n"; }
    echo '</tbody></table><p><button type="button" class="button" id="sitr-copy" data-t="' . esc_attr($txt) . '">' . esc_html__('Copy the report', 'site-translate') . '</button> <span class="description" role="status" id="sitr-copied"></span> <span class="description">' . esc_html__('Add it when you ask for help. There are no keys in it.', 'site-translate') . '</span></p>';
    echo '<h2>' . esc_html__('Settings in a file', 'site-translate') . sitr_tip('t_file') . '</h2><p>' . esc_html__('To use the same settings and glossaries on another site. Keys and translations are not in the file; translations have their own file in “All texts”.', 'site-translate') . '</p>' . sitr_form('export', '', __('Download settings', 'site-translate'));
    echo '<form method="post" enctype="multipart/form-data" action="' . $post . '" class="sitr-up">' . sitr_hidden('import') . '<input type="file" name="file" accept=".json" required aria-label="' . esc_attr__('Settings file', 'site-translate') . '"> <button class="button">' . esc_html__('Upload settings', 'site-translate') . '</button></form>';
    echo '<h2>' . esc_html__('Start again', 'site-translate') . '</h2><p>' . sitr_form('reset', '', __('Reset the settings', 'site-translate'), 'button', __('All settings and glossaries go back to the first state. Languages, translations, addresses, keys and monthly limits stay. Go on?', 'site-translate')) . sitr_tip('t_reset') . '</p>';
    if (sitr_langs()) { echo '<form method="post" action="' . $post . '" data-ask="' . esc_attr__('Delete the automatic translations of this language? Those checked by a person stay. This cannot be undone.', 'site-translate') . '">' . sitr_hidden('forget') . '<select name="lang" aria-label="' . esc_attr__('Language', 'site-translate') . '">'; foreach (sitr_langs() as $k => $x) echo '<option value="' . esc_attr($k) . '">' . esc_html($x['name']) . '</option>'; echo '</select> <button class="button">' . esc_html__('Delete automatic translations', 'site-translate') . '</button>' . sitr_tip('t_forget') . ' <span class="description">' . esc_html__('For example, to translate again with a better glossary. Those checked by a person stay.', 'site-translate') . '</span></form>'; }
    echo '<h2>' . esc_html__('When the plugin is deleted', 'site-translate') . sitr_tip('t_gone') . '</h2><form method="post" action="' . $post . '">' . sitr_hidden('gone') . '<label><input type="checkbox" name="delete_all" value="1"' . checked((bool) get_option('sitr_delete_all'), true, false) . '> ' . esc_html__('delete all translations and settings too', 'site-translate') . '</label><p class="description">' . esc_html__('When this is off, translations stay in the database and are there again after a new installation.', 'site-translate') . '</p>'; submit_button(__('Save', 'site-translate'), 'secondary', 'submit', false); echo '</form></div>';
}
/** What the forms of this tab do. Returns the page to go to. */
function sitr_tools_do($do, $k) {
    if ($do === 'export') { nocache_headers(); header('Content-Type: application/json; charset=UTF-8'); header('Content-Disposition: attachment; filename="site-translate-settings.json"'); echo wp_json_encode(sitr_settings_out(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT); exit; }
    if ($do === 'import') { $f = $_FILES['file'] ?? []; $j = !empty($f['tmp_name']) && is_uploaded_file($f['tmp_name']) && $f['size'] < 2000000 ? json_decode((string) file_get_contents($f['tmp_name']), true) : null; if (is_wp_error(sitr_settings_in($j))) return 'sitr-tools&bad=1'; }
    if ($do === 'reset') sitr_settings_reset();
    if ($do === 'gone') update_option('sitr_delete_all', empty($_POST['delete_all']) ? 0 : 1, false);
    if ($do === 'forget' && isset(sitr_langs()[$k])) { global $wpdb; $wpdb->query($wpdb->prepare('UPDATE ' . sitr_tbl() . " SET dst = '', st = 0 WHERE lang = %s AND st = 1", $k)); sitr_recount($k); }
    return 'sitr-tools';
}
add_filter('plugin_action_links_' . plugin_basename(SITR_DIR . 'site-translate.php'), function ($l) { return current_user_can(sitr_cap()) ? array_merge(['<a href="' . esc_url(admin_url('admin.php?page=' . (sitr_langs() ? 'sitr-settings' : 'sitr'))) . '">' . esc_html__('Settings', 'site-translate') . '</a>'], $l) : $l; });
