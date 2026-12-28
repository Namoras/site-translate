<?php
/** Search in the language of the visitor: "Katze" on /de/ finds what the site has written as "cat". The texts are in the dictionary, so the search looks for the translation there and for the original in the posts. */
if (!defined('ABSPATH')) exit;

/** Language of a search: of the page, or of the page whose script asks. The administration searches in the original. */
function sitr_search_lang() {
    if (sitr_resting() || !sitr_on('search')) return '';
    $L = sitr_lang(); if ($L !== '') return $L;
    return wp_doing_ajax() || defined('REST_REQUEST') && REST_REQUEST ? sitr_from_page() : '';
}
/** The longest part of a text that is the same in a page and in the post: pages show “I’m” and – where the post has "I'm" and -. */
function sitr_search_part($s) {
    $o = ''; foreach (preg_split('~\{/?\d+/?\}|[^\p{L}\p{N}\s,.:;!?()/]+~u', $s) as $x) if (mb_strlen($x = trim($x)) > mb_strlen($o)) $o = $x;
    return $o;
}
/** Posts in which this word of the visitor is: [post => 1 in the name, 0 in the text]. */
function sitr_search_ids($word, $lang) {
    static $mem = []; if (isset($mem[$lang][$word])) return $mem[$lang][$word];
    global $wpdb; $name = $text = [$word => 1];
    $add = function (&$l, $x) { foreach ($l as $y => $_) if (mb_strlen($y = (string) $y) > 4 && strpos($x, $y) !== false) return; $l[$x] = 1; }; /* what has "red cat" in it is found by "red cat" already */
    foreach ($wpdb->get_col($wpdb->prepare('SELECT src FROM ' . sitr_tbl() . " WHERE lang = %s AND dst <> '' AND dst LIKE %s ORDER BY CHAR_LENGTH(src) LIMIT 1000", $lang, '%' . $wpdb->esc_like($word) . '%')) as $s) {
        $x = sitr_search_part($s); $n = mb_strlen($x); if ($n < 3) continue;
        if ($n <= 200) $add($name, $x); if ($n >= 12) $add($text, mb_substr($x, 0, 120)); /* a short word is a part of many others: "red" is in "shared" */
    }
    $from = "FROM $wpdb->posts WHERE post_status = 'publish' AND post_type NOT IN ('revision','nav_menu_item','attachment') AND "; $o = [];
    $any = function ($c, $f) use ($wpdb) { return '(' . implode(' OR ', array_map(function ($x) use ($wpdb, $f) { return $wpdb->prepare($f, '%' . $wpdb->esc_like($x) . '%'); }, $c)) . ')'; };
    foreach (array_chunk(array_map('strval', array_keys($text)), 100) as $c) foreach ($wpdb->get_col("SELECT ID $from" . $any($c, "CONCAT(post_content, ' ', post_excerpt) LIKE BINARY %s") . ' LIMIT 5000') as $i) $o[$i] = 0;
    foreach (array_chunk(array_map('strval', array_keys($name)), 150) as $c) foreach ($wpdb->get_results("SELECT ID, post_title $from" . $any($c, 'post_title LIKE %s') . ' LIMIT 5000') as $p)
        foreach ($c as $x) if (preg_match('~(?<![\p{L}\p{N}])' . preg_quote($x, '~') . (mb_strlen($x) < 5 ? '(?![\p{L}\p{N}])' : '') . '~iu', $p->post_title)) { $o[$p->ID] = 1; break; }
    return $mem[$lang][$word] = $o;
}
/** Every word has to be found, as in the search of WordPress. */
function sitr_search_posts($q) {
    $L = sitr_search_lang(); $w = $L === '' ? [] : array_filter((array) $q->get('search_terms'), 'is_string'); if (!$w || count($w) > 9) return [];
    $o = null; foreach ($w as $x) { $i = sitr_search_ids($x, $L); if ($o === null) $o = $i; else foreach ($o as $id => $n) { if (isset($i[$id])) $o[$id] = min($n, $i[$id]); else unset($o[$id]); } }
    return $o ?: [];
}
add_filter('posts_search', function ($sql, $q) {
    if (!is_string($sql) || trim($sql) === '' || !($o = sitr_search_posts($q))) return $sql;
    $pw = ''; if (preg_match('~\s+AND\s+\([^()]*post_password = \'\'\)\s*$~', $sql, $m)) { $pw = $m[0]; $sql = substr($sql, 0, -strlen($pw)); }
    global $wpdb; return preg_replace('~^\s*AND\s+~', ' AND ((', $sql) . ") OR $wpdb->posts.ID IN (" . implode(',', array_map('intval', array_keys($o))) . '))' . $pw . ' ';
}, 20, 2);
/* What has the word in its name comes first */
add_filter('posts_search_orderby', function ($by, $q) {
    $o = array_keys(array_filter(sitr_search_posts($q))); if (!$o) return $by;
    global $wpdb; return "($wpdb->posts.ID IN (" . implode(',', array_map('intval', $o)) . ')) DESC' . (trim((string) $by) !== '' ? ', ' . $by : '');
}, 20, 2);

/* ---------- Texts of the page with the results: "Search Results for “%s”", "Nothing found", "%d results" ---------- */
/* The scan never sees that page, because it has no address of its own. So once it is opened with a word of ours, without results and with them, and the word and the number become %s and %d.
   What visitors look for is never written down: only a page with this word and the key of the scan is read. */
const SITR_SEARCH_WORD = 'sitrsearchword';
const SITR_SEARCH_FOUND = 739;
/** Is this request that opening? */
function sitr_search_probe() {
    static $r = null; if ($r !== null) return $r; $k = $_GET['sitr_key'] ?? ''; $own = (string) get_option('sitr_scan_key', '');
    return $r = ($_GET['s'] ?? '') === SITR_SEARCH_WORD && is_string($k) && $own !== '' && hash_equals($own, $k);
}
add_filter('posts_search', function ($sql, $q) { return $q->is_main_query() && !empty($_GET['sitr_found']) && sitr_search_probe() ? '' : $sql; }, 99, 2);
add_filter('found_posts', function ($n, $q) { return $n && $q->is_main_query() && !empty($_GET['sitr_found']) && sitr_search_probe() ? absint($_GET['sitr_found']) : $n; }, 99, 2);
add_action('template_redirect', function () {
    if (!is_search() || !sitr_search_probe()) return;
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true); do_action('litespeed_control_set_nocache', 'site-translate'); nocache_headers(); header('X-Sitr-Search: 1');
}, -2);
/** All ways to put %s in place of the word and %d in place of the number: [text with the marks => [word as it stands there, number as it stands there]]. */
function sitr_search_forms($s, array $words, $found) {
    $put = function ($s, $list, $mark) { /* only whole words, and each place alone: "results" is also a word of "Search Results for “results”" */
        $o = []; foreach ($list as $w) if (($w = sitr_norm($w)) !== '' && preg_match_all('~(?<![\p{L}\p{N}])' . preg_quote($w, '~') . '(?![\p{L}\p{N}])~iu', $s, $m, PREG_OFFSET_CAPTURE)) foreach (array_slice($m[0], -4) as $x) $o[substr_replace($s, $mark, $x[1], strlen($x[0]))] = $x[0];
        return $o;
    };
    $o = []; $n = [(string) $found, number_format_i18n($found)];
    foreach ($put($s, $words, '%s') as $a => $w) { foreach ($put($a, $n, '%d') as $b => $d) $o[$b] = [$w, $d]; $o[$a] = [$w, '']; }
    foreach ($put($s, $n, '%d') as $b => $d) $o += [$b => ['', $d]];
    return $o;
}
/** [hash => text] of that page. Read once for all languages of a scan. */
function sitr_search_texts() {
    if (is_array($o = get_transient('sitr_search_texts'))) return $o;
    $o = []; $end = time() + 12; foreach (class_exists('WooCommerce') ? ['', 'product'] : [''] as $type) { $many = []; foreach ([0, SITR_SEARCH_FOUND, 2, 1] as $found) {
        $r = wp_remote_get(add_query_arg(array_filter(['s' => SITR_SEARCH_WORD, 'post_type' => $type, 'sitr_found' => $found, 'sitr_key' => sitr_scan_key()]), sitr_address('/', '')), ['timeout' => 10, 'redirection' => 0]);
        if (is_wp_error($r) || time() > $end) break 2; /* a slow server: the scan goes on without the rest */ if (wp_remote_retrieve_response_code($r) !== 200 || !wp_remote_retrieve_header($r, 'x-sitr-search')) continue;
        $p = new Sitr_Page(wp_remote_retrieve_body($r), ''); if ($found === SITR_SEARCH_FOUND) $many = $p->need;
        foreach ($p->need as $h => $s) {
            if ($found && $found < 3 && isset($many[$h])) continue; /* "1 result" and "all 2 results" are only here; other texts with 1 and 2 are the same on both pages */
            $f = array_key_first(sitr_search_forms($s, [SITR_SEARCH_WORD], $found ?: SITR_SEARCH_FOUND)); if ($f === null && $found) continue; /* what was found has its own pages */
            if ($f !== null) $s = $f; if (sitr_has_words($s) && stripos($s, SITR_SEARCH_WORD) === false) $o[md5($s)] = $s;
        }
    } }
    set_transient('sitr_search_texts', $o, 10 * MINUTE_IN_SECONDS); return $o;
}
add_action('template_redirect', function () { if (sitr_collecting() && sitr_path() === '/') $GLOBALS['sitr_extra'] = sitr_search_texts() + ($GLOBALS['sitr_extra'] ?? []); }, 1);
/* The word of the visitor comes back as it was typed: it is not translated, even when the site has the same word */
add_filter('sitr_missing', function ($o, $miss, $L) {
    static $busy = false; if ($busy || !did_action('wp') || !is_search() || sitr_collecting()) return $o;
    $w = get_search_query(false); if (!is_string($w)) return $o;
    $all = $need = []; foreach ($miss as $h => $s) foreach (sitr_search_forms($s, array_unique([$w, html_entity_decode(wptexturize($w), ENT_QUOTES | ENT_HTML5, 'UTF-8')]), (int) $GLOBALS['wp_query']->found_posts) as $f => $x) { $all[$h][$f] = $x; $need[md5($f)] = (string) $f; }
    $tail = ' {1}%s{/1}'; if (!preg_match('~\p{L}~u', $w)) foreach ($miss as $h => $s) if (strpos($s, '{') === false) { $all[$h][$s . $tail] = ['', '']; $need[md5($s . $tail)] = $s . $tail; } /* "Results for: <b>2026</b>": a number in its own tag is not a part of the text */
    if (!$need) return $o;
    $busy = true; sitr_load($need, $L); $busy = false;
    foreach ($all as $h => $l) foreach ($l as $f => $x) {
        if (($t = sitr_get((string) $f, $L)) === null) continue;
        if ($f !== $miss[$h] . $tail) $o[$h] = strtr($t, ['%s' => $x[0] !== '' ? $x[0] : '%s', '%d' => $x[1] !== '' ? $x[1] : '%d']);
        elseif (substr($t, -strlen($tail)) === $tail) $o[$h] = substr($t, 0, -strlen($tail)); else continue;
        break;
    }
    return $o;
}, 20, 3);
