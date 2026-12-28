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
    global $wpdb; $like = '%' . $wpdb->esc_like($word) . '%'; $name = $text = [$word => 1];
    foreach ($wpdb->get_col($wpdb->prepare('SELECT src FROM ' . sitr_tbl() . " WHERE lang = %s AND dst <> '' AND dst LIKE %s ORDER BY CHAR_LENGTH(src) LIMIT 1000", $lang, $like)) as $s) {
        $x = sitr_search_part($s); $n = mb_strlen($x); if ($n < 3) continue;
        if ($n <= 200) $name[$x] = 1; if ($n >= 12) $text[mb_substr($x, 0, 120)] = 1; /* a short word is a part of many others: "red" is in "shared" */
    }
    $o = []; foreach (['post_title' => $name, 'post_content' => $text, 'post_excerpt' => $text] as $f => $l) foreach (array_chunk(array_map('strval', array_keys($l)), 150) as $c) {
        $w = implode(' OR ', array_map(function ($x) use ($wpdb, $f) { return $wpdb->prepare("$f LIKE %s", '%' . $wpdb->esc_like($x) . '%'); }, $c));
        foreach ($wpdb->get_results("SELECT ID, post_title FROM $wpdb->posts WHERE post_status = 'publish' AND post_type NOT IN ('revision','nav_menu_item') AND ($w) LIMIT 5000") as $p) {
            if ($f !== 'post_title') { $o[$p->ID] = $o[$p->ID] ?? 0; continue; }
            foreach ($c as $x) if (preg_match('~(?<![\p{L}\p{N}])' . preg_quote($x, '~') . (mb_strlen($x) < 5 ? '(?![\p{L}\p{N}])' : '') . '~iu', $p->post_title)) { $o[$p->ID] = 1; break; }
        }
    }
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
