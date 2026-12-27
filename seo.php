<?php
/**
 * Addresses of new pages and a check of what search engines see: titles, descriptions, addresses, numbers.
 * The check reads only what the scan has saved, so it opens at once and shows every correction immediately.
 */
if (!defined('ABSPATH')) exit;

/** An address part from a text. Letters of the language stay (нашивка, σημαία); a long one ends with a whole word and is never cut in the middle. */
function sitr_slug($s, $lang, $max = 60) {
    $s = remove_accents(html_entity_decode(wp_strip_all_tags((string) $s), ENT_QUOTES | ENT_HTML5, 'UTF-8'), sitr_langs()[$lang]['locale'] ?? '');
    if (in_array(substr($lang, 0, 2), ['fr', 'it', 'ca'], true)) $s = preg_replace(['~(?<![\p{L}\p{N}])(?:\p{L}|qu)[\'’‘`´ʼ](?=\p{L})~iu', '~(?<=\p{L})[\'’‘`´ʼ](?=\p{L})~u'], ['', '-'], $s); /* "d’Undet" is undet, "dell’area" is dell-area */
    $s = trim(preg_replace(['~[\'’‘`´ʼ]~u', '~[^\p{L}\p{M}\p{N}_]+~u'], ['', '-'], mb_strtolower($s)), '-');
    if (mb_strlen($s) > $max) { $c = mb_substr($s, 0, $max); if (mb_substr($s, $max, 1) !== '-' && ($i = mb_strrpos($c, '-')) > 0) $c = mb_substr($c, 0, $i); $s = trim(preg_replace('~(?:-[\p{L}\p{M}]{1,3}){1,2}$~u', '', $c), '-'); } /* does not end with "and", "für" */
    return $s;
}
/** Remembers a page that the scan sees for the first time in a language: nobody knows its address yet, so it may get a translated one. */
function sitr_slug_wait($lang, $path) {
    if (!get_option('sitr_slug_auto', 1) || !sitr_on('slug') || sitr_resting() || $path === '/' || is_paged() || sitr_always($path)) return;
    $q = get_queried_object(); $t = '';
    if ($q instanceof WP_Post && is_singular()) {
        $m = get_option('sitr_moved'); /* pages from the time of TranslatePress keep the addresses that search engines know */
        if (!empty(sitr_langs()[$lang]['keep']) && (empty($m['time']) || strtotime($q->post_date_gmt . ' UTC') < $m['time'])) return;
        $slug = $q->post_name; $t = get_the_title($q);
    } elseif ($q instanceof WP_Term && empty(sitr_langs()[$lang]['keep'])) { $slug = $q->slug; $t = $q->name; }
    if ($t === '' || rawurldecode(basename($path)) !== ($slug = rawurldecode($slug)) || isset(sitr_slugs($lang)[$slug])) return;
    $w = (array) get_option('sitr_slug_wait_' . $lang, []); $w[$slug] = sitr_norm(html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8')); update_option('sitr_slug_wait_' . $lang, $w, false);
}
/** The texts of a new page are copied to the other languages, and so is its waiting for an address. */
function sitr_slug_spread($from, $to) {
    global $wpdb; $w = array_filter((array) get_option('sitr_slug_wait_' . $from, [])); if (!$w) return;
    $m = (array) get_option('sitr_slug_wait_' . $to, []); $have = sitr_slugs($to); $n = count($m);
    foreach ($wpdb->get_col($wpdb->prepare('SELECT a.path FROM ' . sitr_tbl('pages') . ' a LEFT JOIN ' . sitr_tbl('pages') . ' b ON b.path = a.path AND b.lang = %s WHERE a.lang = %s AND b.path IS NULL', $to, $from)) as $p) { $s = rawurldecode(basename($p)); if (isset($w[$s]) && !isset($have[$s])) $m[$s] = $w[$s]; }
    if (count($m) !== $n) update_option('sitr_slug_wait_' . $to, $m, false);
}
/** Gives the waiting pages their addresses as soon as their names are translated. The old address leads to the new one. */
function sitr_slug_new($lang) {
    $w = array_filter((array) get_option('sitr_slug_wait_' . $lang, [])); if (!$w || !isset(sitr_langs()[$lang])) return 0;
    $need = []; foreach ($w as $t) { $t = (string) $t; $need[md5($t)] = $t; } unset($GLOBALS['sitr_mem'][$lang]); sitr_load($need, $lang); $new = [];
    foreach ($w as $slug => $t) if (($x = sitr_get((string) $t, $lang)) !== null) { unset($w[$slug]); if (($x = sitr_slug($x, $lang)) !== '' && array_diff(explode('-', $x), explode('-', (string) $slug))) $new[$slug] = $x; }
    if (!$new) return 0;
    $no = sitr_set_slugs($lang, $new); update_option('sitr_slug_wait_' . $lang, $w, false);
    if ($no) update_option('sitr_slugs_skipped_' . $lang, $no + (array) get_option('sitr_slugs_skipped_' . $lang, []), false); /* another page has the same one: the original address stays, nothing like "-2" is added */
    return count($new) - count($no);
}

/** Title, description and main heading of a page, as hashes of their texts. */
function sitr_seo_marks($html, array $need) {
    $f = function ($re) use ($html, $need) { if (!preg_match($re, $html, $m)) return ''; $h = md5(sitr_norm(html_entity_decode(wp_strip_all_tags($m[2] ?? $m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'))); return isset($need[$h]) ? $h : ''; };
    return $f('~<title[^>]*>(.*?)</title>~is') . '|' . $f('~<meta\s[^>]*name=["\']description["\'][^>]*content=(["\'])(.*?)\1~is') . '|' . $f('~<h1[^>]*>(.*?)</h1>~is');
}
/** Longest title and description that Google shows whole; the translator is asked to fit into them. */
const SITR_SEO = ['title' => 60, 'desc' => 155];
function sitr_seo_max($lang) {
    global $wpdb; $o = [];
    foreach ($wpdb->get_col($wpdb->prepare('SELECT seo FROM ' . sitr_tbl('pages') . " WHERE lang = %s AND seo <> ''", $lang)) as $s) { $x = explode('|', $s); if (!empty($x[0])) $o[$x[0]] = SITR_SEO['title']; if (!empty($x[1])) $o[$x[1]] = SITR_SEO['desc']; }
    return $o;
}
function sitr_seo_types() {
    return ['title' => __('Title is not translated', 'site-translate'), 'long' => __('Title is too long', 'site-translate'), 'twice' => __('Several pages have the same title', 'site-translate'), 'desc' => __('Description is not translated', 'site-translate'), 'dlong' => __('Description is too long', 'site-translate'), 'dtwice' => __('Several pages have the same description', 'site-translate'), 'nodesc' => __('The original page has no description', 'site-translate'), 'slug' => __('Address is in the original language', 'site-translate'), 'cut' => __('Address is cut in the middle of a word', 'site-translate'), 'num' => __('Numbers differ from the original', 'site-translate'), 'price' => __('Number is written the English way', 'site-translate')];
}
/** [[type, path, text]] */
function sitr_seo($lang) {
    global $wpdb; $o = []; $t = $d = []; $slugs = sitr_slugs($lang); $rows = []; $need = [];
    foreach ($wpdb->get_results($wpdb->prepare('SELECT path, seo FROM ' . sitr_tbl('pages') . " WHERE lang = %s AND pub = 1 AND idx = 1 AND seo <> '' AND path NOT LIKE %s ORDER BY path", $lang, '%/page/%')) as $p) { if (sitr_always($p->path)) continue; $rows[$p->path] = $x = array_pad(explode('|', $p->seo), 3, ''); foreach ($x as $h) if ($h !== '') $need[$h] = 1; }
    $txt = []; foreach (array_chunk(array_keys($need), 400) as $c) foreach ($wpdb->get_results($wpdb->prepare('SELECT hash, src, dst FROM ' . sitr_tbl() . " WHERE lang = %s AND hash IN ('" . implode("','", array_map('esc_sql', $c)) . "')", $lang)) as $r) $txt[$r->hash] = [$r->src, $r->dst];
    foreach ($rows as $p => $x) {
        if (!sitr_on('seo')) $x[0] = $x[1] = '';
        $r = $txt[$x[0]] ?? null;
        if ($r && $r[1] === '' && sitr_has_words($r[0])) $o[] = ['title', $p, $r[0]];
        elseif ($r) { $v = $r[1] !== '' ? $r[1] : $r[0]; $t[$v][] = $p; if (mb_strlen($v) > SITR_SEO['title'] + 5) $o[] = ['long', $p, mb_strlen($v) . ': ' . $v]; }
        $r = $txt[$x[1]] ?? null;
        if ($x[1] === '') { if (sitr_on('seo')) $o[] = ['nodesc', $p, '']; }
        elseif ($r && $r[1] === '') $o[] = ['desc', $p, $r[0]];
        elseif ($r) { $d[$r[1]][] = $p; if (mb_strlen($r[1]) > SITR_SEO['desc'] + 10) $o[] = ['dlong', $p, mb_strlen($r[1]) . ': ' . $r[1]]; }
        $s = rawurldecode(basename($p)); if ($p === '/' || $s === '') continue;
        $b = basename(dirname($p)); $to = $slugs[rawurldecode($b) . '/' . $s] ?? $slugs[$s] ?? '';
        if (!sitr_on('slug')) continue; if ($to === '') { $h = $txt[$x[2]][1] ?? ''; if ($h !== '' && sitr_slug($h, $lang) !== $s) $o[] = ['slug', $p, $s]; }
        elseif (strlen(rawurlencode($to)) > 180 && ($h = $txt[$x[2]][1] ?? '') !== '' && preg_match('~(?:^|-)' . preg_quote(mb_substr($to, (int) mb_strrpos('-' . $to, '-')), '~') . '[^-]~u', sitr_slug($h, $lang, 999))) $o[] = ['cut', $p, $to];
    }
    foreach (['twice' => $t, 'dtwice' => $d] as $k => $l) foreach ($l as $v => $ps) if (count($ps) > 1) foreach ($ps as $p) $o[] = [$k, $p, (string) $v];
    $eng = sitr_source() === 'en' && sitr_number('1,200', $lang) !== '1,200'; /* a comma means something else in this language */
    $n = function ($s) { preg_match_all('~\d+~', preg_replace('~\{/?\d+/?\}|%\d\$[sd]~', ' ', $s), $m); $m = array_map(function ($x) { return ltrim($x, '0'); }, $m[0]); sort($m); return $m; };
    foreach ($wpdb->get_results($wpdb->prepare('SELECT src, dst FROM ' . sitr_tbl() . " WHERE lang = %s AND dst <> '' AND st = 1 AND (src REGEXP '[0-9]' OR dst REGEXP '[0-9]') ORDER BY hash", $lang)) as $r) {
        if ($n($r->src) !== $n($r->dst)) $o[] = ['num', '', $r->src . ' → ' . $r->dst];
        elseif ($eng && preg_match('~(?<![\d,.])\d{1,3}(?:,\d{3})+(?![\d,])~', $r->dst)) $o[] = ['price', '', $r->src . ' → ' . $r->dst];
    }
    return $o;
}

function sitr_page_seo() {
    if (!sitr_langs()) { sitr_first('sitr-seo'); return; }
    $k = sitr_lang_now(); $types = sitr_seo_types(); $only = sanitize_key($_GET['type'] ?? ''); $all = sitr_seo($k); $by = array_count_values(array_column($all, 0));
    $u = function ($a) use ($k) { return esc_url(add_query_arg($a + ['page' => 'sitr-seo', 'lang' => $k], admin_url('admin.php'))); };
    sitr_head('sitr-seo'); echo '<p>' . esc_html__('What does this list show?', 'site-translate') . sitr_tip('seo_tab') . '</p>'; sitr_lang_links('sitr-seo', $k);
    if (!$all) { echo '<p><strong>' . esc_html__('Nothing to correct.', 'site-translate') . '</strong> ' . esc_html__('If the list has never been filled, press “Collect texts” once.', 'site-translate') . '</p></div>'; return; }
    echo '<ul class="subsubsub" style="float:none">'; foreach ($types as $x => $n) if (!empty($by[$x])) echo '<li><a href="' . $u(['type' => $x]) . '"' . ($x === $only ? ' class="current"' : '') . '>' . esc_html($n) . ' <span class="count">(' . (int) $by[$x] . ')</span></a>&nbsp; </li>'; echo '</ul>';
    echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('What', 'site-translate') . '</th><th>' . esc_html__('Page', 'site-translate') . '</th><th>' . esc_html__('Text', 'site-translate') . '</th></tr></thead><tbody>'; $i = 0;
    foreach ($all as $r) if (($only === '' || $r[0] === $only) && $i++ < 500) echo '<tr><td>' . esc_html($types[$r[0]]) . '</td><td>' . ($r[1] === '' ? '' : '<a href="' . esc_url(admin_url('admin.php?page=sitr-edit&lang=' . $k . '&path=' . rawurlencode($r[1]))) . '">' . esc_html($r[1]) . '</a>') . '</td><td>' . esc_html(mb_strlen($r[2]) > 300 ? mb_substr($r[2], 0, 300) . '…' : $r[2]) . '</td></tr>';
    echo '</tbody></table></div>';
}
if (defined('WP_CLI') && WP_CLI) WP_CLI::add_command('sitr-seo', function ($a, $o) {
    foreach (isset($o['lang']) ? explode(',', $o['lang']) : array_keys(sitr_langs()) as $k) { $x = sitr_seo($k); WP_CLI::log($k . ': ' . wp_json_encode(array_count_values(array_column($x, 0)))); if (!empty($o['show'])) foreach ($x as $r) if ($o['show'] === 'all' || $o['show'] === $r[0]) WP_CLI::log("  $r[0] $r[1] $r[2]"); }
});
