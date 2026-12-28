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
    $d = (string) ($s['default-language'] ?? ''); if ($d !== '' && $d !== sitr_source_locale()) update_option('sitr_source_locale', $d); /* TranslatePress shows the original in this language even when WordPress is set to another one */
    foreach (sitr_trp_langs() as $k => $x) sitr_trp_slugs($k, $x);
    sitr_trp_words($d);
}
/** Texts of plugins and of the theme that TranslatePress translated into the original language itself, because their language pack has no such text: [domain][text] => [translation, 1 when written by a person]. */
function sitr_trp_words($loc) {
    global $wpdb; $t = $wpdb->prefix . 'trp_gettext_' . strtolower($loc); if ($loc === '' || !sitr_trp_has($t)) return; $w = [];
    $pl = !array_diff(['original_id', 'plural_form'], (array) $wpdb->get_col("SHOW COLUMNS FROM $t")) && sitr_trp_has($g = $wpdb->prefix . 'trp_gettext_original_strings');
    foreach ($wpdb->get_results("SELECT t.original, t.translated, t.status, t.domain" . ($pl ? ', t.plural_form AS pf, g.original_plural AS plural' : '') . " FROM $t t" . ($pl ? " LEFT JOIN $g g ON g.id = t.original_id" : '') . " WHERE t.status IN (1,2) AND t.translated <> '' AND t.translated <> t.original ORDER BY t.id") as $r) {
        if (strlen($r->original) > 2000 || substr_count($r->translated, '%') !== substr_count($r->original, '%') && empty($r->plural)) continue;
        $w[$r->domain][$r->original . (empty($r->plural) ? '' : "\0" . (int) $r->pf)] = [$r->translated, (int) $r->status === 2 ? 1 : 0];
    }
    update_option('sitr_words', $w, false);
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
function sitr_trp_same($s) { return sitr_norm(sitr_braces(html_entity_decode(html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_HTML5, 'UTF-8'))); }
/** A plugin says “Add to cart”, a British site shows “Add to basket”: the text that the original language really shows, to be read together with the translation. */
function sitr_trp_shown($t, $def) {
    global $wpdb; $d = $wpdb->prefix . 'trp_gettext_' . $def; $g = $wpdb->prefix . 'trp_gettext_original_strings'; $o = ['', ''];
    if (array_diff(['original_id', 'plural_form'], (array) $wpdb->get_col("SHOW COLUMNS FROM $t"))) return $o;
    $o[0] = ', t.plural_form AS pf';
    if (sitr_trp_has($g)) { $o[0] .= ', g.original_plural AS plural'; $o[1] .= " LEFT JOIN $g g ON g.id = t.original_id"; }
    if ($d !== $t && sitr_trp_has($d)) { $o[0] .= ', d.translated AS shown'; $o[1] .= " LEFT JOIN $d d ON d.original_id = t.original_id AND d.plural_form <=> t.plural_form AND d.translated <> ''"; }
    return $o;
}
/** The original texts of one row of plugin texts: [text => the form of the plural it needs, null when there is no plural]. */
function sitr_trp_origs($r) {
    $o = sitr_trp_origs_all($r); if (preg_match('~%(?:\d+\$)?[sd]~', (string) $r->translated)) $o = array_filter($o, function ($pf, $x) { return $pf !== null || preg_match('~%(?:\d+\$)?[sd]~', (string) $x); }, ARRAY_FILTER_USE_BOTH); /* the original pack may say "Į krepšelį" for "Add to cart: %s": that is not a pair */
    return $o;
}
function sitr_trp_origs_all($r) {
    $pf = (int) ($r->pf ?? 0); if (empty($r->plural)) return array_fill_keys(array_unique(array_filter([$r->original, $r->shown ?? ''], 'strlen')), null);
    return array_fill_keys(array_unique(array_filter([$r->original, $r->plural, $pf < 2 ? $r->shown ?? '' : ''], 'strlen')), $pf);
}
/** Rows of a table of TranslatePress, read in parts. Plugins are written in English, so for English TranslatePress keeps no translation: there the text of the plugin itself is the translation of what the original language shows. */
function sitr_trp_rows($t, $def, $loc) {
    global $wpdb; $get = strpos($t, 'trp_gettext_') !== false; $mid = $get ? sitr_trp_shown($t, $def) : ['', '']; $dom = $get ? ', t.domain' : '';
    for ($id = 0; $x = $wpdb->get_results($wpdb->prepare("SELECT t.id, t.original, t.translated, t.status$dom$mid[0] FROM $t t$mid[1] WHERE t.id > %d ORDER BY t.id LIMIT 3000", $id)); ) foreach ($x as $r) { $id = (int) $r->id; yield $r; }
    $d = $wpdb->prefix . 'trp_gettext_' . $def; if (!$get || strpos($loc, 'en') !== 0 || strpos($def, 'en') === 0 || !sitr_trp_has($d)) return;
    $m = sitr_trp_shown($d, $def); $pl = strpos($m[0], 'AS plural') !== false;
    for ($id = 0; $x = $wpdb->get_results($wpdb->prepare("SELECT t.id, t.original, t.translated, t.status, t.domain$m[0] FROM $d t$m[1] WHERE t.id > %d AND t.translated <> '' ORDER BY t.id LIMIT 3000", $id)); ) foreach ($x as $r) {
        $id = (int) $r->id; $en = $pl && !empty($r->plural) && (int) $r->pf > 0 ? $r->plural : $r->original;
        if ($en !== $r->translated) yield (object) ['id' => $id, 'original' => $r->translated, 'translated' => $en, 'status' => 1, 'domain' => $r->domain];
    }
}
/** Which form of the plural a language uses for a number. */
function sitr_plural($n, $loc) {
    $a = $n % 10; $b = $n % 100; $few = $a >= 2 && $a <= 4 && ($b < 12 || $b > 14);
    switch (substr($loc, 0, 2)) {
        case 'lt': return $a === 1 && $b !== 11 ? 0 : ($a >= 2 && ($b < 10 || $b >= 20) ? 1 : 2);
        case 'lv': return $a === 1 && $b !== 11 ? 0 : ($n !== 0 ? 1 : 2);
        case 'pl': return $n === 1 ? 0 : ($few ? 1 : 2);
        case 'cs': case 'sk': return $n === 1 ? 0 : ($n >= 2 && $n <= 4 ? 1 : 2);
        case 'hr': case 'uk': case 'ru': case 'sr': case 'bs': case 'be': return $a === 1 && $b !== 11 ? 0 : ($few ? 1 : 2);
        case 'ro': return $n === 1 ? 0 : ($n === 0 || $b > 0 && $b < 20 ? 1 : 2);
        case 'sl': return $b === 1 ? 0 : ($b === 2 ? 1 : ($b === 3 || $b === 4 ? 2 : 3));
        case 'fr': return $n > 1 ? 1 : 0;
        case 'ja': case 'zh': case 'ko': case 'th': case 'vi': case 'id': return 0;
    }
    return $n === 1 ? 0 : 1;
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
    $edge = function ($x) { return preg_match('~^([\s/|·•–—,.:;-]*)(.*?)([\s/|·•–—,:;-]*)$~us', $x, $m) ? array_slice($m, 1) : ['', $x, '']; }; /* " / Page 2" */
    $cut = function ($s) { return preg_split('~(\{/?\d+/?\})~', $s, -1, PREG_SPLIT_DELIM_CAPTURE); };
    $mine = $wpdb->get_results($wpdb->prepare('SELECT src FROM ' . sitr_tbl() . " WHERE lang = %s AND dst = ''", $k)); $want = [];
    foreach ($mine as $r) foreach (array_merge([$r->src], $cut($r->src)) as $x) { foreach ([trim($x), $edge($x)[1]] as $x) if (sitr_has_words($x)) $want[md5($x)] = null; }
    $def = strtolower(sitr_trp_settings()['default-language']); $has = 0; $stuck = [];
    foreach ([$wpdb->prefix . 'trp_gettext_' . strtolower($loc), $wpdb->prefix . 'trp_dictionary_' . $def . '_' . strtolower($loc)] as $t) { /* texts of the pages win over texts of plugins */
        if (!sitr_trp_has($t)) continue;
        foreach (sitr_trp_rows($t, $def, $loc) as $r) foreach (array_keys(sitr_trp_origs($r)) as $orig) {
            if ((int) $r->status === 0 || trim((string) $r->translated) === '') continue;
            if (strpos($orig, '<') !== false && preg_match('~<[a-z][^>]*>~i', $orig)) { /* a translation block: the whole paragraph with its tags */
                $pair = sitr_trp_pair($orig, $r->translated, $k); if ($pair && array_key_exists($h = md5($pair[0]), $want) && $pair[0] !== $pair[1] && !($want[$h] && $want[$h][1] > ((int) $r->status === 2 ? 2 : 1))) { /* a text checked by hand is not replaced by an automatic one */ if (!$want[$h]) $has++; $want[$h] = [$pair[1], (int) $r->status === 2 ? 2 : 1, 2]; }
                continue;
            }
            $h = md5($o = sitr_trp_same($orig)); if (!array_key_exists($h, $want)) continue;
            if ((int) $r->status !== 2 && sitr_trp_same($r->translated) === $o) { $stuck[$h] = 1; continue; } /* an automatic “translation” equal to the original usually means that the service had failed */
            $st = (int) $r->status === 2 ? 2 : 1; $raw = preg_match('~&(?:#\d+|[a-z]+);~i', $r->original) ? 1 : 0; /* the same text may be there twice, "–" and "&#8211;": pages show the second one */
            if ($want[$h] && ($want[$h][1] > $st || $want[$h][1] === $st && $want[$h][2] > $raw)) continue;
            $want[$h] = [sitr_trp_same($r->translated), $st, $raw]; $has++;
        }
    }
    /* "Showing all %d results": the number or name is put back into the translation. The texts of the shop are kept whole as well: they appear in the cart and in messages, which a scan does not see. */
    if (sitr_trp_has($t = $wpdb->prefix . 'trp_gettext_' . strtolower($loc))) {
        $miss = $name = []; foreach ($mine as $r) if (empty($want[md5($r->src)])) foreach (strpos($r->src, '{') === false ? [$r->src] : array_merge([$r->src], $cut($r->src)) as $y) foreach ([trim($y), $edge($y)[1]] as $x) if ($x !== '' && empty($want[md5($x)])) { if (preg_match('~\d|^\{|[“„«"]~u', $x)) $miss[$x] = 1; elseif (mb_strlen($x) < 300) $name[$x] = 1; }
        $dom = array_unique(array_filter(['default', wp_get_theme()->get('TextDomain'), get_template()])); $keep = [];
        $word = function ($y) use ($want, $cut) { /* the piece may be a link: "I agree to the {1}terms{/1}" */
            return implode('', array_map(function ($z) use ($want) { $q = $want[md5(trim($z))] ?? $want[md5(sitr_norm(html_entity_decode(wptexturize(trim($z)), ENT_QUOTES | ENT_HTML5, 'UTF-8')))] ?? null; /* a page shows “ ” and –, the shop has " " and - */ return $q ? str_replace(trim($z), $q[0], $z) : $z; }, !empty($want[md5(trim($y))]) ? [$y] : $cut($y))); };
        foreach (sitr_trp_rows($t, $def, $loc) as $r) if ((int) $r->status !== 0 && trim((string) $r->translated) !== '') foreach (sitr_trp_origs($r) as $orig => $pf) {
            $pair = sitr_trp_pair($orig, $r->translated, $k); if (!$pair) continue; list($o, $d) = $pair;
            if (strpos($o, '%') !== false) foreach ($miss as $src => $_) if (($pf === null || preg_match('~(\d+)\D*$~', $src, $q) && sitr_plural((int) $q[1], $loc) === $pf) && ($out = sitr_fit($src, $o, $d, $word)) !== null) { $want[md5($src)] = [$out, 1]; unset($miss[$src]); }
            /* "product quantity: Teddy bear": a name at the end or at the beginning of long fixed words. Short words, such as "%s of %s", would fit half of the site. */
            if ($name && $pf === null && substr_count($o, '%') === 1 && preg_match('~^([^%]{8,})%(?:\d+\$)?s$|^%(?:\d+\$)?s([^%]{8,})$~u', $o, $q)) foreach ($name as $src => $_) if (($q[1] !== '' ? strpos($src, $q[1]) === 0 : substr($src, -strlen($q[2])) === $q[2]) && ($out = sitr_fit($src, $o, $d, $word)) !== null) { $want[md5($src)] = [$out, 1]; unset($name[$src]); }
            if ($o !== $d && (in_array($r->domain, $dom, true) || preg_match(apply_filters('sitr_keep_domains', '~woo|paysera|stripe|payment|checkout|shipping~i'), $r->domain))) $keep[$o] = [$d, (int) $r->status === 2 ? 2 : 1];
        }
        $have = array_flip($wpdb->get_col($wpdb->prepare('SELECT hash FROM ' . sitr_tbl() . ' WHERE lang = %s', $k))); $v = [];
        foreach ($keep as $o => $x) if (!isset($have[md5($o)])) $v[] = $wpdb->prepare('(%s,%s,%s,%s,%d,%s)', $k, md5($o), $o, $x[0], $x[1], current_time('mysql', true));
        foreach (array_chunk($v, 200) as $c) $wpdb->query('INSERT IGNORE INTO ' . sitr_tbl() . ' (lang,hash,src,dst,st,upd) VALUES ' . implode(',', $c));
    }
    $n = 0;
    foreach ($mine as $r) {
        $w = $want[md5($r->src)] ?? null; $out = $w ? $w[0] : ''; $st = $w ? $w[1] : 2; $new = $w ? 1 : 0;
        if (!$w) foreach ($cut($r->src) as $x) {
            if ($x === '' || $x[0] === '{' || !sitr_has_words($x)) { $out .= $x; continue; }
            $p = $want[md5(trim($x))] ?? null; $e = ['', '', ''];
            if (!$p && ($e = $edge($x)) && !empty($want[md5($e[1])])) { $p = $want[md5($e[1])]; $out .= $e[0] . $p[0] . $e[2]; $st = min($st, $p[1]); $new = 1; continue; }
            if (!$p && isset($stuck[md5(trim($x))])) { $out .= $x; $st = 1; continue; } /* a name in a sentence, such as the name of the shop, stays as it is */
            if (!$p) { $out = ''; break; }
            $out .= (ltrim($x) !== $x ? ' ' : '') . $p[0] . (rtrim($x) !== $x ? ' ' : ''); $st = min($st, $p[1]); $new = 1;
        }
        if (!$new) $out = '';
        if ($out !== '' && sitr_save($k, $r->src, $out, $st) === true) $n++;
    }
    sitr_recount($k);
    return ['found' => $has, 'saved' => $n, 'same' => count($stuck), 'left' => sitr_left($k)];
}
