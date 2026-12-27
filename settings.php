<?php
/** Pages of the plugin in the administration, one for every tab. */
if (!defined('ABSPATH')) exit;

function sitr_head($cur) {
    echo '<div class="wrap sitr"><h1 class="wp-heading-inline">' . esc_html__('Translations', 'site-translate') . '</h1>' . (sitr_langs() ? ' <a class="page-title-action" href="' . esc_url(admin_url('admin.php?page=sitr-edit')) . '">' . esc_html__('Translate in the page', 'site-translate') . '</a>' : '') . '<hr class="wp-header-end"><nav class="nav-tab-wrapper" aria-label="' . esc_attr__('Translations', 'site-translate') . '">';
    foreach (sitr_tabs() as $k => $n) echo '<a class="nav-tab' . ($k === $cur ? ' nav-tab-active" aria-current="page' : '') . '" href="' . esc_url(admin_url('admin.php?page=' . $k)) . '">' . esc_html($n) . '</a>';
    echo '</nav>' . (isset($_GET['ok']) ? '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Saved.', 'site-translate') . '</p></div>' : '') . (in_array($cur, ['sitr', 'sitr-auto'], true) && ($e = get_option('sitr_error')) ? '<div class="notice notice-error"><p>' . esc_html($e) . '</p></div>' : '');
}
function sitr_first($tab) { sitr_head($tab); echo '<p>' . esc_html__('Add a language first.', 'site-translate') . ' <a href="' . esc_url(admin_url('admin.php?page=sitr')) . '">' . esc_html__('Languages', 'site-translate') . '</a></p></div>'; }
function sitr_row($id, $label, $html) { echo '<tr><th scope="row">' . ($id ? '<label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>' : esc_html($label)) . '</th><td>' . $html . '</td></tr>'; }
function sitr_select($id, $name, $opts, $cur) { $h = '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">'; foreach ($opts as $v => $n) $h .= '<option value="' . esc_attr($v) . '"' . selected((string) $cur, (string) $v, false) . '>' . esc_html($n) . '</option>'; return $h . '</select>'; }
function sitr_form_open($do, $lang = '') { echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">' . sitr_hidden($do, $lang) . '<table class="form-table" role="presentation">'; }
function sitr_form_close() { echo '</table>'; submit_button(__('Save', 'site-translate')); echo '</form>'; }
/** Links to the same tab in every language. */
function sitr_lang_links($tab, $cur) { echo '<ul class="sitr-langs">'; foreach (sitr_langs() as $k => $x) echo '<li><a' . ($k === $cur ? ' class="on" aria-current="page"' : '') . ' href="' . esc_url(admin_url('admin.php?page=' . $tab . '&lang=' . $k)) . '">' . esc_html($x['name']) . ' <code>' . esc_html($k) . '</code></a></li>'; echo '</ul>'; }
function sitr_lang_now() { $k = sanitize_key($_GET['lang'] ?? ''); return isset(sitr_langs()[$k]) ? $k : (string) array_key_first(sitr_langs()); }

/* ---------- Languages ---------- */
function sitr_page_main() {
    if (!sitr_boss()) { sitr_page_texts(); return; } /* a translator opens the menu */
    $l = sitr_langs(); $trp = sitr_trp_langs(); sitr_head('sitr');
    if (get_option('sitr_again') && $l) echo '<div class="notice notice-warning"><p>' . esc_html__('Press “Collect texts” once more for every language: from this version texts are collected only the way a visitor sees them.', 'site-translate') . '</p></div>';
    foreach ($l as $k => $x) if ($no = get_option('sitr_slugs_skipped_' . $k)) echo '<div class="notice notice-warning"><p>' . esc_html(sprintf(/* translators: 1: language, 2: list */ __('%1$s: these addresses could not be taken over, because another page already has the same one: %2$s', 'site-translate'), $x['name'], implode(', ', array_map(function ($a, $b) { return $a . ' → ' . $b; }, array_keys($no), $no)))) . '</p></div>';
    if (sitr_resting()) echo '<div class="notice notice-info"><p>' . esc_html__('TranslatePress is active, so visitors still see its translations. Collect the texts, take over the translations and check the pages here. When everything is good, deactivate TranslatePress and show the languages.', 'site-translate') . '</p></div>';
    if (array_diff_key($trp, $l)) echo '<p>' . esc_html__('This site has translations of TranslatePress.', 'site-translate') . ' ' . sitr_form('trp', '', __('Add its languages and addresses', 'site-translate')) . '</p>';
    if ($l) {
        echo '<table class="widefat striped sitr-l"><thead><tr><th class="sitr-o"><span class="screen-reader-text">' . esc_html__('Order', 'site-translate') . '</span></th><th>' . esc_html__('Language', 'site-translate') . '</th><th>' . esc_html__('Translated', 'site-translate') . '</th><th>' . esc_html__('Seen by', 'site-translate') . '</th><th>' . esc_html__('Actions', 'site-translate') . '</th></tr></thead><tbody>'; $i = 0; $n = count($l);
        foreach ($l as $k => $x) {
            $s = sitr_stats($k); $pub = !empty($x['public']); $pc = $s[0] ? (int) floor(100 * $s[1] / $s[0]) : 0; $i++;
            $arrow = function ($do, $sign, $label, $on) use ($k) { return $on ? sitr_form($do, $k, $sign, 'button-link sitr-a') : '<span class="sitr-a">&nbsp;</span>'; };
            echo '<tr data-lang="' . esc_attr($k) . '"><td class="sitr-o">' . $arrow('up', '↑', '', $i > 1) . $arrow('down', '↓', '', $i < $n) . '</td><td><strong>' . esc_html($x['name']) . '</strong><br><code>/' . esc_html($k) . '/</code></td><td><div class="sitr-bar2" role="img" aria-label="' . $pc . ' %"><i style="width:' . $pc . '%"></i></div>'
                . esc_html(sprintf(/* translators: 1: number, 2: bigger number */ __('Texts: %1$s of %2$s', 'site-translate'), number_format_i18n($s[1]), number_format_i18n($s[0]))) . '<br>' . esc_html(sprintf(/* translators: 1: number, 2: bigger number */ __('Pages ready: %1$s of %2$s', 'site-translate'), number_format_i18n($s[3]), number_format_i18n($s[2]))) . '</td><td><span class="sitr-pill' . (sitr_public($k) ? ' on' : '') . '">' . esc_html(sitr_public($k) ? __('Everyone', 'site-translate') : __('Only you', 'site-translate')) . '</span><br>' . sitr_form('public', $k, $pub ? __('Hide', 'site-translate') : __('Show to everyone', 'site-translate'), 'button-link') . '</td><td><button type="button" class="button button-primary" data-do="auto"' . (sitr_order($k) ? '' : ' disabled title="' . esc_attr__('Enter a Claude or DeepL key first.', 'site-translate') . '"') . '>' . esc_html__('Translate automatically', 'site-translate') . '</button> <button type="button" class="button" data-do="scan">' . esc_html__('Collect texts', 'site-translate') . '</button> '
                . (isset($trp[$k]) ? '<button type="button" class="button" data-do="trp">' . esc_html__('Take from TranslatePress', 'site-translate') . '</button> ' : '')
                . '<a class="button" href="' . esc_url(admin_url('admin.php?page=sitr-edit&path=/&lang=' . $k)) . '">' . esc_html__('Translate in the page', 'site-translate') . '</a> ' . sitr_form('remove', $k, __('Remove', 'site-translate'), 'button-link button-link-delete', __('Remove this language? Its translations stay saved.', 'site-translate')) . '<p class="sitr-say" role="status"></p></td></tr>';
        }
        echo '</tbody></table>';
        if (count($l) > 1) echo '<p><button type="button" class="button" id="sitr-scan">' . esc_html__('Collect texts for all languages', 'site-translate') . '</button> <span id="sitr-scan-say" role="status"></span></p>';
        if (count($l) > 1 && sitr_key() !== '') echo '<p><button type="button" class="button" id="sitr-all">' . esc_html__('Translate all languages, one after another', 'site-translate') . '</button> <span class="description">' . esc_html__('Keep this page open.', 'site-translate') . '</span></p>';
    } else echo '<p>' . esc_html__('No languages yet.', 'site-translate') . '</p>';
    echo '<h2>' . esc_html__('Add a language', 'site-translate') . '</h2><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="sitr-add">' . sitr_hidden('add') . '<select name="lang" aria-label="' . esc_attr__('Language', 'site-translate') . '">';
    foreach (SITR_ALL as $k => $x) if (!isset($l[$k]) && $k !== sitr_source()) echo '<option value="' . esc_attr($k) . '">' . esc_html($x[0]) . ' /' . esc_html($k) . '/</option>';
    echo '</select> <button class="button">' . esc_html__('Add', 'site-translate') . '</button></form></div>';
}

/* ---------- The menu of languages ---------- */
function sitr_page_switcher() {
    $m = sitr_menu(); $f = get_option('sitr_float'); $on = is_array($f) || $f; if (!is_array($f)) $f = []; sitr_head('sitr-switcher');
    $all = [sitr_source() => SITR_ALL[sitr_source()][0] ?? strtoupper(sitr_source())]; foreach (sitr_langs() as $k => $x) $all[$k] = $x['name'];
    sitr_form_open('switcher');
    sitr_row('', __('Languages are shown as', 'site-translate'), '<label><input type="radio" name="label" value="name"' . checked($m['label'], 'name', false) . '> ' . esc_html__('Full names: Deutsch, Français', 'site-translate') . '</label><br><label><input type="radio" name="label" value="code"' . checked($m['label'], 'code', false) . '> ' . esc_html__('Short: DE, FR', 'site-translate') . '</label>');
    $h = '<div class="sitr-names">'; foreach ($all as $k => $n) $h .= '<label><span>' . esc_html($n) . '</span><input type="text" name="names[' . esc_attr($k) . ']" maxlength="40" value="' . esc_attr($m['names'][$k] ?? '') . '" placeholder="' . esc_attr($m['label'] === 'code' ? sitr_short($k) : $n) . '"></label>';
    sitr_row('', __('Your own names', 'site-translate'), $h . '</div><p class="description">' . esc_html__('Leave empty to use the choice above.', 'site-translate') . '</p>');
    $loc = ['' => __('Do not add', 'site-translate')] + get_registered_nav_menus();
    sitr_row('m-place', __('Add to the menu of the site', 'site-translate'), sitr_select('m-place', 'place', $loc, $m['place']) . '<p class="description">' . wp_kses(__('Or put the shortcode <code>[site_languages]</code> anywhere: into a page, a widget or a template.', 'site-translate'), ['code' => []]) . '</p>');
    sitr_row('', __('Floating menu', 'site-translate'), '<label><input type="checkbox" name="float" value="1"' . checked((bool) $on, true, false) . '> ' . esc_html__('show it in a corner of every page', 'site-translate') . '</label>');
    sitr_row('m-pos', __('Corner', 'site-translate'), sitr_select('m-pos', 'pos', ['bottom-right' => __('Bottom right', 'site-translate'), 'bottom-left' => __('Bottom left', 'site-translate'), 'top-right' => __('Top right', 'site-translate'), 'top-left' => __('Top left', 'site-translate')], $f['pos'][0] ?? 'bottom-right') . ' <label><input type="checkbox" name="short" value="1"' . checked(!empty($f['short'][1]), true, false) . '> ' . esc_html__('short on a phone', 'site-translate') . '</label>');
    $col = function ($n, $l, $v) { return '<label class="sitr-col">' . esc_html($l) . ' <input type="color" name="' . $n . '" value="' . esc_attr($v) . '"></label> '; };
    sitr_row('', __('Colours', 'site-translate'), $col('bg', __('Background', 'site-translate'), $f['bg'] ?? '#ffffff') . $col('text', __('Text', 'site-translate'), $f['text'] ?? '#222222') . $col('line', __('Border', 'site-translate'), $f['line'] ?? '#cccccc'));
    sitr_form_close(); echo '</div>';
}

/* ---------- Automatic translation ---------- */
function sitr_page_auto() {
    sitr_head('sitr-auto'); $row = 'sitr_row'; $sel = 'sitr_select'; sitr_form_open('auto');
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
    $row('s-ab', __('About the site', 'site-translate'), '<textarea id="s-ab" name="about" rows="3" class="large-text">' . esc_textarea(get_option('sitr_about', '')) . '</textarea><p class="description">' . esc_html__('One or two sentences, so that the translator knows the subject.', 'site-translate') . '</p>');
    sitr_form_close();
    if ($u = array_reverse((array) get_option('sitr_usage', []), true)) {
        echo '<h2>' . esc_html__('Used every month', 'site-translate') . '</h2><table class="widefat striped sitr-use"><thead><tr><th>' . esc_html__('Month', 'site-translate') . '</th><th>Claude, USD</th><th>' . esc_html__('DeepL, characters', 'site-translate') . '</th></tr></thead><tbody>';
        foreach ($u as $m => $_) echo '<tr><td>' . esc_html($m) . '</td><td>' . esc_html(number_format_i18n(sitr_used('claude', $m), 2)) . '</td><td>' . esc_html(number_format_i18n(sitr_used('deepl', $m))) . '</td></tr>';
        echo '</tbody></table>';
    }
    echo '</div>';
}

/* ---------- Glossary ---------- */
function sitr_page_glossary() {
    if (!sitr_langs()) { sitr_first('sitr-glossary'); return; }
    $k = sitr_lang_now(); $x = sitr_langs()[$k]; $by = get_option('sitr_engine_lang', []); $fo = get_option('sitr_formal', []); sitr_head('sitr-glossary');
    echo '<h2>' . esc_html__('Words that are never translated', 'site-translate') . '</h2><p>' . esc_html__('The same for all languages: names of products, buttons and brands. One in a line.', 'site-translate') . '</p><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">' . sitr_hidden('keep') . '<input type="hidden" name="back" value="' . esc_attr($k) . '"><textarea name="keep" rows="5" class="large-text code" aria-label="' . esc_attr__('Words that are never translated', 'site-translate') . '">' . esc_textarea(get_option('sitr_keep', '')) . '</textarea>'; submit_button(__('Save', 'site-translate'), 'secondary', 'submit', false); echo '</form>';
    echo '<h2>' . esc_html__('Every language', 'site-translate') . '</h2>'; sitr_lang_links('sitr-glossary', $k); sitr_form_open('glossary', $k);
    sitr_row('g-formal', __('Form of address', 'site-translate'), sitr_select('g-formal', 'formal', ['' => __('As is usual in this language', 'site-translate'), 'formal' => __('Formal: Sie, vous', 'site-translate'), 'informal' => __('Informal: du, tu', 'site-translate')], $fo[$k] ?? ''));
    sitr_row('g-terms', __('Glossary', 'site-translate'), '<textarea id="g-terms" name="terms" rows="14" class="large-text code" placeholder="point cloud = Punktwolke">' . esc_textarea(get_option('sitr_terms_' . $k, '')) . '</textarea><p class="description">' . esc_html__('Glossary, one term in a line: original = translation', 'site-translate') . '. ' . esc_html__('It is used for new translations; texts that are translated already do not change.', 'site-translate') . '</p>');
    sitr_row('g-by', __('Translator', 'site-translate'), sitr_select('g-by', 'by', ['' => __('Main translator', 'site-translate')] + SITR_ENGINES, $by[$k] ?? ''));
    sitr_form_close(); echo '</div>';
}

/* ---------- Addresses ---------- */
/** Parts of the addresses of the site: [part, its translation, title of the page, translated title as an address]. */
function sitr_address_list($k) {
    $have = sitr_slugs($k); $o = []; $on = array_flip(sitr_paths()); $all = [];
    foreach (get_posts(['post_type' => array_keys(sitr_types()), 'post_status' => 'publish', 'numberposts' => -1]) as $p) if (isset($on[sitr_path(get_permalink($p))])) $all[] = [$p->post_name, $p->post_title];
    foreach (get_taxonomies(['public' => true]) as $t) { $x = get_terms(['taxonomy' => $t, 'hide_empty' => true]); if (!is_wp_error($x)) foreach ($x as $y) if (isset($on[sitr_path(get_term_link($y))])) $all[] = [$y->slug, $y->name]; }
    $need = []; foreach ($all as $x) { $n = sitr_norm(html_entity_decode($x[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')); $need[md5($n)] = $n; } sitr_load($need, $k);
    foreach ($all as list($slug, $title)) {
        if ($slug === '' || isset($o[$slug])) continue; $n = sitr_norm(html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8')); $t = sitr_get($n, $k); $new = '';
        if ($t !== null) { $new = sitr_slug(sitr_plain($t), $k); if ($new === rawurldecode($slug)) $new = ''; }
        $o[$slug] = [rawurldecode($slug), $have[$slug] ?? '', $title, $new];
    }
    foreach ($have as $a => $b) if (!isset($o[$a])) $o[$a] = [(string) $a, $b, '', '']; /* parts such as "product" */
    ksort($o); return array_values($o);
}
function sitr_page_addresses() {
    if (!sitr_langs()) { sitr_first('sitr-addresses'); return; }
    $k = sitr_lang_now(); sitr_head('sitr-addresses');
    echo '<p>' . esc_html__('A page may have its own address in every language, for example /de/preise/ and not /de/prices/. Earlier translated addresses keep working and lead to the new one.', 'site-translate') . '</p>'; sitr_lang_links('sitr-addresses', $k);
    echo '<p class="sitr-bar"><button type="button" class="button" id="sa-fill">' . esc_html__('Fill the empty ones from translated titles', 'site-translate') . '</button> <button type="button" class="button button-primary" id="sa-save">' . esc_html__('Save', 'site-translate') . '</button> <span id="sa-say" role="status"></span></p><table class="widefat striped" id="sa-list" data-lang="' . esc_attr($k) . '"><thead><tr><th>' . esc_html__('Page', 'site-translate') . '</th><th>' . esc_html__('Original', 'site-translate') . '</th><th>' . esc_html__('Translation', 'site-translate') . '</th></tr></thead><tbody></tbody></table></div>';
}

/* ---------- Settings ---------- */
function sitr_page_settings() {
    sitr_head('sitr-settings'); $row = 'sitr_row'; $sel = 'sitr_select'; sitr_form_open('settings');
    $row('s-src', __('Language of the site', 'site-translate'), $sel('s-src', 'source', array_map(function ($x) { return $x[0]; }, array_diff_key(SITR_ALL, ['us' => 1, 'gb' => 1])), sitr_source()));
<<<<<<< HEAD
    $h = ''; foreach (sitr_parts() as $k => $x) $h .= '<p><label><input type="checkbox" name="parts[]" value="' . $k . '"' . checked(sitr_on($k), true, false) . '> ' . esc_html($x[0]) . '</label>' . ($x[1] !== '' ? '<br><span class="description">' . esc_html($x[1]) . '</span>' : '') . ($k === 'slug' ? '<br><label class="sitr-sub"><input type="checkbox" name="slug_auto" value="1"' . checked((bool) get_option('sitr_slug_auto', 1), true, false) . '> ' . esc_html__('translate the addresses of new pages by itself', 'site-translate') . '</label><br><span class="description sitr-sub">' . esc_html__('Addresses that visitors and search engines already know do not change.', 'site-translate') . '</span>' : '') . '</p>';
    $row('', __('What is translated', 'site-translate'), '<fieldset class="sitr-parts">' . $h . '</fieldset>');
=======
    $row('', __('Addresses', 'site-translate'), '<label><input type="checkbox" name="slug_auto" value="1"' . checked((bool) get_option('sitr_slug_auto', 1), true, false) . '> ' . esc_html__('translate the addresses of new pages', 'site-translate') . '</label><p class="description">' . esc_html__('Addresses that visitors and search engines already know do not change.', 'site-translate') . '</p>');
    if (sitr_source() === 'en') $row('', __('Prices', 'site-translate'), '<label><input type="checkbox" name="numbers" value="1"' . checked((bool) get_option('sitr_numbers', 1), true, false) . '> ' . esc_html__('write them the way each language does: €1,200 is 1.200 € in German', 'site-translate') . '</label>');
>>>>>>> origin/main
    $row('', __('Visitors', 'site-translate'), '<label><input type="checkbox" name="detect" value="1"' . checked((bool) get_option('sitr_detect'), true, false) . '> ' . esc_html__('open the site in the language of the visitor’s browser', 'site-translate') . '</label><p class="description">' . esc_html__('A language that the visitor chooses in the menu always wins.', 'site-translate') . '</p>');
    $off = (array) get_option('sitr_types_off', []); $h = ''; foreach (sitr_types() as $k => $n) $h .= '<label style="margin-right:16px"><input type="checkbox" name="types[]" value="' . esc_attr($k) . '"' . checked(!in_array($k, $off, true), true, false) . '> ' . esc_html($n) . '</label>';
    $row('', __('Kinds of content', 'site-translate'), $h);
    $row('s-sk', __('Do not translate', 'site-translate'), '<textarea id="s-sk" name="skip" rows="4" class="large-text code" placeholder="/blog/">' . esc_textarea(get_option('sitr_skip', '')) . '</textarea><p class="description">' . esc_html__('One address in a line. The page and everything under it stay in the original language. Press “Collect texts” after a change.', 'site-translate') . '</p>');
    $row('s-el', __('Parts of a page that are not translated', 'site-translate'), '<textarea id="s-el" name="skip_el" rows="3" class="large-text code" placeholder=".reviews">' . esc_textarea(get_option('sitr_skip_el', '')) . '</textarea><p class="description">' . esc_html__('A class or an id in a line, for example .reviews or #map. The class “notranslate” always works.', 'site-translate') . '</p>');
    $h = ''; foreach (sitr_roles() as $k => $n) $h .= '<label style="margin-right:16px"><input type="checkbox" name="roles[]" value="' . esc_attr($k) . '"' . checked(in_array($k, (array) get_option('sitr_roles', []), true), true, false) . '> ' . esc_html($n) . '</label>';
    if ($h !== '') $row('', __('Who may translate', 'site-translate'), $h . '<p class="description">' . esc_html__('Administrators always may. The others can change texts and addresses, but not languages, keys and settings, and they cannot start paid translation.', 'site-translate') . '</p>');
    if ($own = sitr_own()) $row('', __('Own pages of the site', 'site-translate'), '<code>' . implode('</code> <code>', array_map('esc_html', array_keys($own))) . '</code><p class="description">' . esc_html__('The site already has these pages under a language address. They are shown instead of a translation and are not changed.', 'site-translate') . '</p>');
    sitr_form_close(); echo '</div>';
}
