<?php
/**
 * Moving from TranslatePress. Its tables are only read, never changed.
 * While TranslatePress is active it goes on serving visitors: this plugin only collects texts and takes over the finished translations.
 */
if (!defined('ABSPATH')) exit;
function sitr_trp_settings() { $s = get_option('trp_settings', []); return is_array($s) && !empty($s['default-language']) ? $s : []; }
/** [our language => its locale in TranslatePress] */
function sitr_trp_langs() {
    $s = sitr_trp_settings(); $o = []; if (!$s) return $o;
    foreach ((array) ($s['translation-languages'] ?? []) as $x) if ($x !== $s['default-language']) { $k = strtolower($s['url-slugs'][$x] ?? substr($x, 0, 2)); if (preg_match('~^' . SITR_CODE . '$~', $k)) $o[$k] = $x; }
    return $o;
}
/** Adds the languages of TranslatePress with the same addresses. They stay hidden. */
function sitr_trp_add() {
    $l = sitr_langs(true);
    foreach (sitr_trp_langs() as $k => $x) if (!isset($l[$k])) { $n = $x; foreach (SITR_ALL as $a) if ($a[1] === $x) $n = $a[0]; if ($n === $x && isset(SITR_ALL[substr($x, 0, 2)])) $n = SITR_ALL[substr($x, 0, 2)][0]; $l[$k] = ['name' => $n, 'locale' => $x, 'public' => 0]; }
    update_option('sitr_langs', $l); sitr_langs(true);
    $s = sitr_trp_settings(); $own = ($s['add-subdirectory-to-default-language'] ?? '') === 'yes' ? strtolower($s['url-slugs'][$s['default-language']] ?? '') : ''; $f = (array) ($s['publish-languages'] ?? []);
    update_option('sitr_prefix', preg_match('~^' . SITR_CODE . '$~', $own) && !isset($l[$own]) ? $own : ''); update_option('sitr_first', (string) array_search(reset($f), sitr_trp_langs(), true));
    foreach (sitr_trp_langs() as $k => $x) sitr_trp_slugs($k, $x);
}
function sitr_trp_has($t) { global $wpdb; return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($t))) === $t; }
function sitr_trp_slugs($k, $loc) {
    global $wpdb; $m = sitr_slugs($k, true); $a = $wpdb->prefix . 'trp_slug_originals'; $b = $wpdb->prefix . 'trp_slug_translations'; $n = 0;
    $rows = []; /* older versions kept the addresses of posts in post meta; the newer tables win */
    foreach (['_trp_automatically_translated_slug_' . strtolower($loc), '_trp_translated_slug_' . strtolower($loc)] as $x) $rows = array_merge($rows, $wpdb->get_results($wpdb->prepare("SELECT p.post_name o, m.meta_value t FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id WHERE m.meta_key = %s", $x)));
    if (sitr_trp_has($a) && sitr_trp_has($b)) $rows = array_merge($rows, $wpdb->get_results($wpdb->prepare("SELECT o.original o, t.translated t FROM $a o JOIN $b t ON t.original_id = o.id WHERE t.language = %s AND t.translated <> ''", $loc)));
    $new = [];
    foreach ($rows as $r) { $o = rawurldecode($r->o); $t = rawurldecode($r->t); if ($o === '' || $t === '' || strpbrk($o . $t, '/?#') !== false) continue; if ($t === $o) unset($new[$o]); else $new[$o] = $t; }
    $no = [];
    foreach ($new as $o => $t) {
        if (isset($m[$o])) continue;
        if (!in_array($t, $m, true)) { $m[$o] = $t; $n++; continue; }
        $ok = false; foreach (sitr_slug_before($o) as $b) if (!in_array($t, array_filter($m, function ($k) use ($b) { return strpos($k, $b . '/') === 0; }, ARRAY_FILTER_USE_KEY), true)) { $m[$b . '/' . $o] = $t; $ok = true; }
        if ($ok) $n++; else $no[$o] = $t;
    }
    update_option('sitr_slugs_skipped_' . $k, $no, false);
    update_option('sitr_slugs_' . $k, $m); sitr_slugs($k, true);
    return $n;
}
/** The same text the way we compare it: real characters instead of HTML codes, single spaces. */
function sitr_trp_same($s) { return sitr_norm(str_replace(['{', '}'], ['(', ')'], html_entity_decode(html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_HTML5, 'UTF-8'))); }
/** A plugin says “Add to cart”, a British site shows “Add to basket”: the text that the original language really shows, to be read together with the translation. */
function sitr_trp_shown($t, $def) {
    global $wpdb; $d = $wpdb->prefix . 'trp_gettext_' . $def; if ($d === $t || !sitr_trp_has($d)) return ['', ''];
    foreach ([$t, $d] as $x) if (array_diff(['original_id', 'plural_form'], (array) $wpdb->get_col("SHOW COLUMNS FROM $x"))) return ['', ''];
    return [', d.translated AS shown', " LEFT JOIN $d d ON d.original_id = t.original_id AND d.plural_form <=> t.plural_form AND d.translated <> ''"];
}
/** A text of a plugin and its translation in our form: with {1}marks{/1} in place of the tags. */
function sitr_trp_pair($o, $t, $k) {
    if (strpos($o, '<') !== false) {
        $x = []; foreach ([$o, $t] as $h) { $p = new Sitr_Page((string) $h, $k); if (count($p->need) !== 1) return null; $x[] = reset($p->need); }
        list($o, $t) = $x;
    } else { $o = sitr_trp_same($o); $t = sitr_trp_same($t); }
    return $o !== '' && $t !== '' && sitr_has_words($o) && sitr_same_tags($o, $t) ? [$o, $t] : null;
}
/**
 * Fills our missing texts from TranslatePress. It translates every piece between two tags alone, we translate whole sentences,
 * so a sentence is put together from its pieces, exactly as visitors see it now. A sentence is taken only when all its pieces are translated.
 */
function sitr_trp_import($k) {
    global $wpdb; $loc = sitr_trp_langs()[$k] ?? ''; if ($loc === '') return new WP_Error('sitr', __('TranslatePress has no such language.', 'site-translate'));
    @set_time_limit(300);
    $cut = function ($s) { return preg_split('~(\{/?\d+/?\})~', $s, -1, PREG_SPLIT_DELIM_CAPTURE); };
    $mine = $wpdb->get_results($wpdb->prepare('SELECT src FROM ' . sitr_tbl() . " WHERE lang = %s AND dst = ''", $k)); $want = [];
    foreach ($mine as $r) foreach (array_merge([$r->src], $cut($r->src)) as $x) { $x = trim($x); if (sitr_has_words($x)) $want[md5($x)] = null; }
    $def = strtolower(sitr_trp_settings()['default-language']); $has = 0; $stuck = [];
    foreach ([$wpdb->prefix . 'trp_gettext_' . strtolower($loc), $wpdb->prefix . 'trp_dictionary_' . $def . '_' . strtolower($loc)] as $t) { /* texts of the pages win over texts of plugins */
        if (!sitr_trp_has($t)) continue;
        $mid = strpos($t, 'trp_gettext_') !== false ? sitr_trp_shown($t, $def) : ['', '']; $rows = [];
        for ($id = 0; $rows = $wpdb->get_results($wpdb->prepare("SELECT t.id, t.original, t.translated, t.status$mid[0] FROM $t t$mid[1] WHERE t.id > %d ORDER BY t.id LIMIT 3000", $id)); ) foreach ($rows as $r) foreach (array_unique([$r->original, $r->shown ?? $r->original]) as $orig) {
            $id = (int) $r->id; if ((int) $r->status === 0 || trim((string) $r->translated) === '') continue;
            $h = md5($o = sitr_trp_same($orig)); if (!array_key_exists($h, $want)) continue;
            if ((int) $r->status !== 2 && sitr_trp_same($r->translated) === $o) { $stuck[$h] = 1; continue; } /* an automatic “translation” equal to the original usually means that the service had failed */
            $st = (int) $r->status === 2 ? 2 : 1; if ($want[$h] && $want[$h][1] > $st) continue;
            $want[$h] = [sitr_trp_same($r->translated), $st]; $has++;
        }
    }
    /* "Showing all %d results": the number or name is put back into the translation. The texts of the shop are kept whole as well: they appear in the cart and in messages, which a scan does not see. */
    if (sitr_trp_has($t = $wpdb->prefix . 'trp_gettext_' . strtolower($loc))) {
        $miss = []; foreach ($mine as $r) if (empty($want[md5($r->src)])) $miss[$r->src] = 1;
        $mid = sitr_trp_shown($t, $def); $dom = array_unique(array_filter(['default', wp_get_theme()->get('TextDomain'), get_template()])); $keep = [];
        $word = function ($y) use ($want) { $q = $want[md5(trim($y))] ?? null; return $q ? $q[0] : $y; };
        foreach ($wpdb->get_results("SELECT t.original, t.translated, t.status, t.domain$mid[0] FROM $t t$mid[1] WHERE t.status <> 0 AND t.translated <> ''") as $r) foreach (array_unique([$r->original, $r->shown ?? $r->original]) as $orig) {
            $pair = sitr_trp_pair($orig, $r->translated, $k); if (!$pair) continue; list($o, $d) = $pair;
            if (strpos($o, '%') !== false) foreach ($miss as $src => $_) if (($out = sitr_fit($src, $o, $d, $word)) !== null) { $want[md5($src)] = [$out, 1]; unset($miss[$src]); }
            if ($o !== $d && (in_array($r->domain, $dom, true) || preg_match(apply_filters('sitr_keep_domains', '~woo|paysera|stripe|payment|checkout|shipping~i'), $r->domain))) $keep[$o] = [$d, (int) $r->status === 2 ? 2 : 1];
        }
        $have = array_flip($wpdb->get_col($wpdb->prepare('SELECT hash FROM ' . sitr_tbl() . ' WHERE lang = %s', $k))); $v = [];
        foreach ($keep as $o => $x) if (!isset($have[md5($o)])) $v[] = $wpdb->prepare('(%s,%s,%s,%s,%d,%s)', $k, md5($o), $o, $x[0], $x[1], current_time('mysql', true));
        foreach (array_chunk($v, 200) as $c) $wpdb->query('INSERT IGNORE INTO ' . sitr_tbl() . ' (lang,hash,src,dst,st,upd) VALUES ' . implode(',', $c));
    }
    $n = 0;
    foreach ($mine as $r) {
        $w = $want[md5($r->src)] ?? null; $out = $w ? $w[0] : ''; $st = $w ? $w[1] : 2;
        if (!$w && strpos($r->src, '{') !== false) foreach ($cut($r->src) as $x) {
            if ($x === '' || $x[0] === '{' || !sitr_has_words($x)) { $out .= $x; continue; }
            $p = $want[md5(trim($x))] ?? null; if (!$p) { $out = ''; break; }
            $out .= (ltrim($x) !== $x ? ' ' : '') . $p[0] . (rtrim($x) !== $x ? ' ' : ''); $st = min($st, $p[1]);
        }
        if ($out !== '' && sitr_save($k, $r->src, $out, $st) === true) $n++;
    }
    sitr_recount($k);
    return ['found' => $has, 'saved' => $n, 'same' => count($stuck), 'left' => sitr_left($k)];
}
