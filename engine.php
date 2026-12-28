<?php
/** Finds the texts of a finished page and puts the translations in their place. Nothing else in the page changes. */
if (!defined('ABSPATH')) exit;
/* Tags inside a sentence. Everything else ends the sentence. */
const SITR_INLINE = ['a', 'abbr', 'b', 'strong', 'em', 'i', 'span', 'small', 'code', 'kbd', 'u', 's', 'sub', 'sup', 'mark', 'font', 'q', 'cite', 'time', 'var', 'wbr', 'img', 'bdi', 'ins', 'del', 'label'];
const SITR_VOID = ['img', 'wbr', 'br', 'hr', 'input', 'meta', 'link', 'source', 'area', 'base', 'col', 'embed', 'param', 'track'];

/** The page as a list of [kind, text, tag name]: t - text, o - opening tag, c - closing tag, v - tag without content, x - leave as it is. */
function sitr_tokens($html) {
    $out = []; $n = strlen($html); $i = 0;
    while ($i < $n) {
        if ($html[$i] !== '<') { $e = strpos($html, '<', $i); if ($e === false) $e = $n; $out[] = ['t', substr($html, $i, $e - $i), '']; $i = $e; continue; }
        if (substr($html, $i, 4) === '<!--') { $e = strpos($html, '-->', $i + 4); $e = $e === false ? $n : $e + 3; $out[] = ['x', substr($html, $i, $e - $i), '!']; $i = $e; continue; }
        if (!preg_match('~\G<(/?)([a-zA-Z][a-zA-Z0-9:-]*)|\G<[!?]~', $html, $m, 0, $i)) { $out[] = ['t', '<', '']; $i++; continue; }
        /* end of the tag, quotes respected */
        $j = $i + strlen($m[0]);
        while ($j < $n) { $k = strcspn($html, "\"'>", $j); $j += $k; if ($j >= $n || $html[$j] === '>') break; $q = strpos($html, $html[$j], $j + 1); if ($q === false) { $j = $n; break; } $j = $q + 1; }
        $e = min($n, $j + 1); $raw = substr($html, $i, $e - $i); $i = $e;
        if (!isset($m[2])) { $out[] = ['x', $raw, '!']; continue; }
        $name = strtolower($m[2]);
        if ($m[1] === '/') { $out[] = ['c', $raw, $name]; continue; }
        if (in_array($name, ['script', 'style', 'textarea', 'svg', 'template', 'noscript', 'iframe', 'pre', 'math'], true) && substr($raw, -2) !== '/>') {
            $e = stripos($html, '</' . $name, $i); if ($e === false) $e = $n; else { $e = strpos($html, '>', $e); $e = $e === false ? $n : $e + 1; }
            $out[] = ['x', $raw . substr($html, $i, $e - $i), $name]; $i = $e; continue;
        }
        $out[] = [in_array($name, SITR_VOID, true) || substr($raw, -2) === '/>' ? 'v' : 'o', $raw, $name];
    }
    return $out;
}
function sitr_attr($tag, $a) { return preg_match('~\s' . $a . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+))~i', $tag, $m) ? html_entity_decode($m[1] !== '' ? $m[1] : (isset($m[2]) && $m[2] !== '' ? $m[2] : (isset($m[3]) ? $m[3] : '')), ENT_QUOTES | ENT_HTML5, 'UTF-8') : null; }
function sitr_set_attr($tag, $a, $v) { return preg_replace_callback('~(\s' . $a . '\s*=\s*)(?:"[^"]*"|\'[^\']*\'|[^\s>"\']+)~i', function ($m) use ($v) { return $m[1] . '"' . htmlspecialchars($v, ENT_COMPAT | ENT_HTML5, 'UTF-8', true) . '"'; }, $tag, 1); }
/** [sign between thousands, language], or null when the language writes numbers as English does. */
function sitr_number_style($lang) {
    $l = strtolower(substr(sitr_langs()[$lang]['locale'] ?? '', 0, 2)); $dot = ['de', 'it', 'es', 'nl', 'da', 'pt', 'ro', 'el', 'tr', 'sl', 'hr']; $gap = ['fr', 'pl', 'cs', 'sk', 'hu', 'fi', 'sv', 'no', 'nb', 'bg', 'uk', 'lt', 'lv', 'et'];
    return in_array($l, $dot, true) ? ['.', $l] : (in_array($l, $gap, true) ? ["\u{A0}", $l] : null);
}
/** Prices of WooCommerce: the sign of the currency has its own element there, so the number and its sign are put right together. "€8.50" is "8,50 €" in German. */
function sitr_shop_prices($h, $lang) {
    if (strpos($h, 'woocommerce-Price-currencySymbol') === false || !get_option('sitr_numbers', 1) || sitr_source() !== 'en' || !($st = sitr_number_style($lang))) return $h;
    $num = function ($n) use ($st) { return preg_match('~^(\d+|\d{1,3}(?:,\d{3})+)(?:\.(\d{1,2}))?$~', $n, $m) ? str_replace(',', $st[0], $m[1]) . (isset($m[2]) ? ',' . $m[2] : '') : $n; };
    $sign = '(<span class="woocommerce-Price-currencySymbol"[^>]*>)([^<]*)</span>'; $sp = '((?:&nbsp;|&#160;|\x{A0}|\s)*)'; $d = '(\d[\d.,\x{A0}]*)';
    $r = preg_replace_callback('~' . $sign . $sp . $d . '~u', function ($m) use ($num, $st) { $s = $m[1] . $m[2] . '</span>'; $n = $num($m[4]); return $st[1] !== 'nl' && html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8') === '€' ? $n . '&nbsp;' . $s : $s . ($m[3] !== '' ? $m[3] : ($st[1] === 'nl' ? '&nbsp;' : '')) . $n; }, $h);
    $r = $r === null ? null : preg_replace_callback('~(?<![\d.,])' . $d . $sp . $sign . '~u', function ($m) use ($num) { return $num($m[1]) . $m[2] . $m[3] . $m[4] . '</span>'; }, $r);
    return $r ?? $h;
}
/** A price or a number alone, written the way the language does: "€1,200" is one euro twenty for a German, so it becomes "1.200 €". Only from English, and only when nothing but the number stands there. */
function sitr_number($s, $lang) {
    static $on = null; if ($on === null) $on = get_option('sitr_numbers', 1) && sitr_source() === 'en';
    if (!$on || $lang === '' || strpbrk($s, '0123456789') === false) return $s;
    $st = sitr_number_style($lang); if (!$st) return $s; $l = $st[1];
    $x = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); $nb = "\u{A0}";
    if (!preg_match('~^(\s*[+–-]?)([€$£]?)([\s\x{A0}]?)(\d{1,3}(?:,\d{3})+|\d+)(\.\d{1,2})?([\s\x{A0}]?)([€$£]?)([*+]?\s*)$~u', $x, $m)) return $s;
    $c = $m[2] ?: $m[7]; if ($c === '' && strpos($m[4], ',') === false) return $s; /* a plain number or a version, 7.4, stays */
    $n = str_replace(',', $st[0], $m[4]) . ($m[5] !== '' ? ',' . substr($m[5], 1) : '');
    return $m[1] . ($c === '' ? $n : ($l === 'nl' || $c !== '€' ? $c . ($l === 'nl' ? $nb : '') . $n : $n . $nb . $c)) . $m[8];
}
/** Does the owner want this element to stay in the original? ".class" or "#id" in the settings. */
function sitr_skip_el($tag) {
    static $l = null; if ($l === null) { $l = []; foreach (preg_split('/[\s,]+/', (string) get_option('sitr_skip_el', '')) as $x) if (preg_match('~^([.#])([\w-]+)$~', $x, $m)) $l[$m[1]][$m[2]] = 1; }
    if (!$l) return false;
    if (isset($l['#']) && ($i = sitr_attr($tag, 'id')) !== null && isset($l['#'][trim($i)])) return true;
    return isset($l['.']) && ($c = sitr_attr($tag, 'class')) !== null && array_intersect_key($l['.'], array_flip(preg_split('/\s+/', $c)));
}
/** Names of the attributes of a tag that hold text for people. */
function sitr_text_attrs($tag, $name) {
    $r = [];
    if ($name === 'meta' && !sitr_on('seo')) return $r;
    if ($name === 'meta') { $k = strtolower((string) (sitr_attr($tag, 'name') ?: sitr_attr($tag, 'property'))); return in_array($k, ['description', 'og:title', 'og:description', 'og:image:alt', 'twitter:title', 'twitter:description'], true) ? ['content'] : []; }
    if ($name === 'link' || $name === 'iframe') return $r;
    foreach (['alt', 'title', 'placeholder', 'aria-label', 'data-title'] as $a) if (stripos($tag, $a . '=') !== false && ($a !== 'alt' || sitr_on('alt'))) $r[] = $a;
    /* texts that wait in the tag until a script shows them: <button data-text="All prices">. A single word may be a key for the script, so only two words and more are taken. */
    if (stripos($tag, ' data-') !== false) foreach (apply_filters('sitr_data_attributes', ['text', 'label', 'subtitle', 'heading', 'caption', 'tooltip', 'tip', 'note', 'word', 'name', 'link', 'description', 'desc', 'message']) as $a) if (stripos($tag, ' data-' . $a . '=') !== false && preg_match('~^[^{\[<#./][^{}<>=]*\p{L}{2}[^{}<>=]* [^{}<>=]*$~u', (string) sitr_attr($tag, 'data-' . $a))) $r[] = 'data-' . $a;
    if (strpos($tag, 'data-order_button_text=') !== false) $r[] = 'data-order_button_text'; /* WooCommerce puts these on the order button by a script */
    if (strpos($tag, 'place_order') !== false) $r[] = 'data-value';
    if ($name === 'input' && preg_match('/^(submit|button|reset)$/i', (string) sitr_attr($tag, 'type'))) $r[] = 'value';
    return $r;
}
function sitr_plain($s) { return trim(preg_replace('/ {2,}/', ' ', preg_replace('~\{/?\d+/?\}~', '', $s))); }
class Sitr_Page {
    public $need = []; public $words = []; private $same = []; private $p = []; private $lang; private $edit; private $body = false; private $side = 0; private $title = false; private $tt = '';
    function __construct($html, $lang, $edit = false) {
        $this->lang = $lang; $this->edit = $edit; $run = []; $skip = ''; $deep = 0;
        foreach (sitr_tokens($html) as $t) {
            if ($skip !== '') { /* inside an element that must not be translated */
                if ($t[2] === $skip) { if ($t[0] === 'o') $deep++; elseif ($t[0] === 'c' && --$deep === 0) $skip = ''; }
                $this->p[] = in_array($t[0], ['o', 'v'], true) ? ['g', $t[1], $t[2], 1] : $t[1]; continue;
            }
            if ($t[0] === 'o' && ($t[2] === 'address' || preg_match('~\stranslate\s*=\s*["\']?no|\sdata-no-translation\b|\sclass\s*=\s*["\'][^"\']*\bnotranslate\b|\sid\s*=\s*["\']wpadminbar~i', $t[1]) || sitr_skip_el($t[1]) || $t[2] === 'title' && !$this->body && !sitr_on('seo'))) { /* an address is a name and a street, also of a customer: words of the dictionary must not change it */ $this->run($run); $run = []; $skip = $t[2]; $deep = 1; $this->p[] = ['g', $t[1], $t[2], 1]; continue; }
            if ($t[0] === 't' || (in_array($t[2], SITR_INLINE, true) && $t[0] !== 'x')) { $run[] = $t; continue; }
            $this->run($run); $run = [];
            if ($t[0] === 'o' && $t[2] === 'body') $this->body = true;
            if (in_array($t[2], ['nav', 'aside', 'header', 'footer'], true)) $this->side = max(0, $this->side + ($t[0] === 'o' ? 1 : -1)); /* menus are the same everywhere: they do not count as the text of the page */
            if ($t[2] === 'title') $this->title = $t[0] === 'o' && !$this->body;
            if ($t[2] === 'textarea' && $t[0] === 'x' && preg_match('~^<textarea(?:[^>"\']|"[^"]*"|\'[^\']*\')*>~i', $t[1], $m)) { $this->p[] = $this->tag(['o', $m[0], 'textarea']); $this->p[] = substr($t[1], strlen($m[0])); continue; } /* what a visitor has written there stays, the hint in the empty field is translated */
            $this->p[] = $t[0] === 'o' || $t[0] === 'v' ? $this->tag($t) : ($t[2] === 'script' ? ['s', $t[1]] : $t[1]);
        }
        $this->run($run);
        if ($this->tt !== '') $this->words[$this->tt] = max($this->words[$this->tt], (int) ceil(array_sum($this->words) * .2)); /* without its title a page is never ready */
        $all = []; foreach ($this->words as $h => $_) $all[$h] = sitr_plain($this->need[$h]);
        foreach ($this->need as $h => $x) if (!isset($this->words[$h]) && mb_strlen($x) >= 12) foreach ($all as $k => $y) if (strpos($y, $x) === 0) { $this->same[$h] = $this->need[$k]; unset($this->need[$h]); break; }
    }
    private function word($s) {
        $h = md5($s);
        if (!isset($this->same[$h])) return sitr_get($s, $this->lang);
        $t = sitr_get($s, $this->lang) ?? sitr_get($this->same[$h], $this->lang); if ($t === null) return null;
        $t = sitr_plain($t); return mb_strlen($t) > 110 ? preg_replace('/[\s,;:.–-]+\S*$/u', '', mb_substr($t, 0, 110)) : preg_replace('/[\s.:→›»]+$/u', '', $t); /* the longer text may end with an arrow that a script adds by itself */
    }
    private function want($s, $count = false) { $s = sitr_norm($s); if (!sitr_has_words($s)) return ''; $h = md5($s); $this->need[$h] = $s; if ($count) $this->words[$h] = $this->side ? ($this->words[$h] ?? 0) : max(1, count(preg_split('/\s+/u', trim(preg_replace('~\{/?\d+/?\}~', ' ', $s))))); if ($count && $this->title) $this->tt = $h; return $s; }
    private $desc = ''; private $plain = [];
    private function tag($t) { if ($t[2] === 'meta' && $this->desc === '' && sitr_attr($t[1], 'name') === 'description') $this->desc = sitr_norm((string) sitr_attr($t[1], 'content')); foreach (sitr_text_attrs($t[1], $t[2]) as $a) $this->want((string) sitr_attr($t[1], $a), $t[2] === 'meta' && $a === 'content' && sitr_attr($t[1], 'name') === 'description'); return ['g', $t[1], $t[2], 0]; }
    private function raw($t) { $this->p[] = $t[0] === 'o' || $t[0] === 'v' ? $this->tag($t) : ($t[0] === 't' ? sitr_number($t[1], $this->lang) : $t[1]); }
    /** Splits a piece between two block tags into texts. */
    private function run(array $r) {
        $n = count($r);
        if (!$n) return;
        $pair = []; $st = [];
        for ($i = 0; $i < $n; $i++) {
            if ($r[$i][0] === 'o') $st[] = $i;
            elseif ($r[$i][0] === 'c') { for ($k = count($st) - 1; $k >= 0; $k--) if ($r[$st[$k]][2] === $r[$i][2]) { $pair[$st[$k]] = $i; $pair[$i] = $st[$k]; $st = array_slice($st, 0, $k); break; } }
        }
        $cut = [];
        for ($i = 0; $i < $n; $i++) if (($r[$i][0] === 'o' || $r[$i][0] === 'c') && !isset($pair[$i])) $cut[] = $i;
        $a = 0; $cut[] = $n;
        foreach ($cut as $c) { $this->seg($r, $pair, $a, $c - 1); if ($c < $n) $this->raw($r[$c]); $a = $c + 1; }
    }
    private function letters($r, $a, $b) { for ($i = $a; $i <= $b; $i++) if ($r[$i][0] === 't' && preg_match('/\p{L}/u', $x = html_entity_decode($r[$i][1], ENT_QUOTES | ENT_HTML5, 'UTF-8')) && !preg_match('~^\s*\{+[\w.-]+\}+\s*$~', $x)) return true; /* {title}: a script or another plugin puts something in its place */ return false; }
    private function seg($r, $pair, $a, $b) {
        $end = [];
        while ($a <= $b) { /* take off what is not a part of the text */
            $x = $r[$a];
            if ($x[0] === 't' && !preg_match('/\S/u', $x[1])) { $this->p[] = $x[1]; $a++; continue; }
            if ($x[0] === 'v') { $this->raw($x); $a++; continue; }
            if ($x[0] === 'o' && isset($pair[$a])) {
                if ($pair[$a] > $b) break;
                if ($pair[$a] === $b) { $this->raw($x); $a++; $end[] = $r[$b]; $b--; continue; }
                if (!$this->letters($r, $a, $pair[$a])) { for ($i = $a, $z = $pair[$a]; $i <= $z; $i++) $this->raw($r[$i]); $a = $z + 1; continue; }
            }
            $x = $r[$b];
            if ($x[0] === 't' && !preg_match('/\S/u', $x[1])) { $end[] = $x; $b--; continue; }
            if ($x[0] === 'v') { $end[] = $x; $b--; continue; }
            if ($x[0] === 'c' && isset($pair[$b]) && $pair[$b] > $a && !$this->letters($r, $pair[$b], $b)) { for ($i = $b, $z = $pair[$b]; $i >= $z; $i--) $end[] = $r[$i]; $b = $z - 1; continue; }
            break;
        }
        if ($a <= $b) {
            $own = false; /* words beside the inner tags? If not, every inner tag is a text of its own */
            for ($i = $a; $i <= $b; $i++) { if ($r[$i][0] === 'o') { $i = $pair[$i]; continue; } if ($r[$i][0] === 't' && $this->letters($r, $i, $i)) { $own = true; break; } }
            if (!$own) {
                for ($i = $a; $i <= $b; $i++) { if ($r[$i][0] === 'o') { $this->seg($r, $pair, $i, $pair[$i]); $i = $pair[$i]; } else $this->raw($r[$i]); }
            } else {
                $s = ''; $tags = []; $no = 0; $id = [];
                for ($i = $a; $i <= $b; $i++) {
                    if ($r[$i][0] === 't') { $s .= sitr_braces(html_entity_decode($r[$i][1], ENT_QUOTES | ENT_HTML5, 'UTF-8')); continue; }
                    if ($r[$i][0] === 'c') { $k = '{/' . $id[$pair[$i]] . '}'; $tags[$k] = $r[$i][1]; }
                    else { $id[$i] = ++$no; $k = '{' . $no . ($r[$i][0] === 'v' ? '/' : '') . '}'; $tags[$k] = $this->tag($r[$i]); }
                    $s .= $k;
                }
                preg_match('/^[\s\x{00A0}]*/u', $s, $l); preg_match('/[\s\x{00A0}]*$/u', $s, $z);
                $key = $this->want($s, true);
                if ($key === '') for ($i = $a; $i <= $b; $i++) $this->raw($r[$i]);
                else { $raw = []; for ($i = $a; $i <= $b; $i++) $raw[] = $r[$i][0] === 'o' || $r[$i][0] === 'v' ? $this->tag($r[$i]) : $r[$i][1]; $this->p[] = ['w', $key, $tags, $l[0] !== '' ? ' ' : '', $z[0] !== '' ? ' ' : '', $raw, $this->body]; }
            }
        }
        foreach (array_reverse($end) as $x) $this->raw($x);
    }
    private function out_tag($g) {
        list(, $s, $name, $no) = $g; $L = $this->lang;
        if (!$no) foreach (sitr_text_attrs($s, $name) as $a) { $t = $this->word(sitr_norm((string) sitr_attr($s, $a))); if ($t !== null) $s = sitr_set_attr($s, $a, $t); }
        if (strpos($s, 'data-sitr-keep') !== false) return $s;
        if (strpos($s, ' data-href=') !== false && ($u = (string) sitr_attr($s, 'data-href')) !== '' && ($v = sitr_url($u, $L)) !== $u) $s = sitr_set_attr($s, 'data-href', $v);
        if ($name === 'a' || $name === 'area' || $name === 'form') { $k = $name === 'form' ? 'action' : 'href'; $u = sitr_attr($s, $k); if ($u) { $v = sitr_url($u, $L); if ($v === $u && $name !== 'form') $v = sitr_sister_url($u, $L); if ($v !== $u) $s = sitr_set_attr($s, $k, $v); } }
        elseif ($name === 'html') { if ($L === '') return $s; $loc = sitr_langs()[$L]['locale'] ?? $L; $s = preg_match('~\slang\s*=~i', $s) ? sitr_set_attr($s, 'lang', str_replace('_', '-', $loc)) : str_replace('<html', '<html lang="' . esc_attr(str_replace('_', '-', $loc)) . '"', $s); }
        elseif ($name === 'link' && preg_match('~rel=["\']?(canonical|next|prev)~i', $s)) { $u = (string) sitr_attr($s, 'href'); $v = sitr_no_lang($u); if ($v !== $u && stripos($s, 'canonical') !== false && sitr_path($v) !== sitr_path()) $v = sitr_bare($u); /* the owner may point to another page on purpose */ $s = sitr_set_attr($s, 'href', sitr_url($v, $L)); }
        elseif ($name === 'meta') { $k = (string) sitr_attr($s, 'property'); if ($k === 'og:url') $s = sitr_set_attr($s, 'content', sitr_url(sitr_no_lang((string) sitr_attr($s, "content")), $L)); elseif ($k === 'og:locale' && $L !== '') $s = sitr_set_attr($s, 'content', sitr_langs()[$L]['locale'] ?? $L); }
        return $s;
    }
    private function piece($x) { return is_string($x) ? $x : ($x[0] === 'g' ? $this->out_tag($x) : ''); }
    function html() {
        $o = ''; $L = $this->lang;
        foreach ($this->p as $x) {
            if (is_string($x)) { $o .= $x; continue; }
            if ($x[0] === 'g') { $o .= $this->out_tag($x); continue; }
            if ($x[0] === 's') { $o .= $this->script($x[1]); continue; }
            $t = sitr_get($x[1], $L); $s = '';
            if ($t === null || !sitr_same_tags($x[1], $t)) foreach ($x[5] as $r) $s .= $this->piece($r);
            else { foreach (preg_split('~(\{/?\d+/?\})~', $t, -1, PREG_SPLIT_DELIM_CAPTURE) as $q) $s .= isset($x[2][$q]) ? $this->piece($x[2][$q]) : htmlspecialchars($q, ENT_NOQUOTES | ENT_HTML5, 'UTF-8', true); $s = $x[3] . $s . $x[4]; }
            $o .= $this->edit && $x[6] ? '<sitr-t data-h="' . md5($x[1]) . '"' . ($t === null ? ' data-no' : '') . '>' . $s . '</sitr-t>' : $s;
        }
        return $L === '' ? $o : sitr_shop_prices($o, $L);
    }
    /** Structured data for search engines. */
    /** Complianz keeps the links of the cookie banner in a script: "page_links":{"eu":{"cookie-statement":{"title":"Cookie Policy","url":"https://..."}}} */
    private function banner($s) {
        $L = $this->lang;
        return preg_replace_callback('~("page_links":)(\{(?:[^{}]|\{(?:[^{}]|\{[^{}]*\})*\})*\})~', function ($m) use ($L) {
            $j = json_decode($m[2], true); if (!is_array($j)) return $m[0];
            array_walk_recursive($j, function (&$v, $k) use ($L) { if (!is_string($v) || $v === '') return; if ($k === 'url') $v = sitr_url(sitr_no_lang($v), $L); elseif ($k === 'title') $v = sitr_t(sitr_norm($v), $L); });
            return $m[1] . wp_json_encode($j, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
        }, $s) ?? $s;
    }
    private function script($s) {
        if (strpos($s, '"page_links":{') !== false) return $this->banner($s);
        if (!preg_match('~^(<script[^>]*application/ld\+json[^>]*>)(.*)(</script\s*>)$~is', $s, $m)) return $s;
        $j = json_decode($m[2], true);
        if (!is_array($j)) return $s;
        $L = $this->lang;
        $walk = function (&$v, $k) use (&$walk, $L) {
            if (is_array($v)) { foreach ($v as $a => &$b) $walk($b, is_int($a) ? $k : (string) $a); return; }
            if (!is_string($v)) return;
            if (in_array($k, ['name', 'headline', 'description', 'text', 'articleSection', 'caption'], true)) { if (!sitr_on('data')) return; $t = sitr_get($n = sitr_ld_text($v), $L); if ($t !== null) $v = $t; elseif ($k === 'description' || $k === 'name') $this->plain[md5($n)] = 1; }
            elseif (in_array($k, ['url', 'item', 'mainEntityOfPage', '@id'], true)) { if (strpos($v, '/#website') === false) $v = sitr_url(sitr_no_lang($v), $L); }
            elseif ($k === 'inLanguage' && $L !== '') $v = sitr_code($L);
        };
        $was = $j;
        if ($L !== '' && sitr_on('data')) { /* names that the page itself does not show, such as products of a list, have to be read first */
            $need = []; $all = function ($v, $k) use (&$all, &$need) {
                if (is_array($v)) { foreach ($v as $a => $b) $all($b, is_int($a) ? $k : (string) $a); return; }
                if (is_string($v) && in_array($k, ['name', 'headline', 'description', 'text', 'articleSection', 'caption'], true) && sitr_has_words($n = sitr_ld_text($v))) $need[md5($n)] = $n;
            };
            $all($j, ''); if ($need) sitr_load($need, $L);
        }
        $walk($j, '');
        if ($L !== '' && $this->plain && sitr_on('data')) { /* the name of the page or the description of its product is only here and has no translation: the title and the description of the page, in its language */
            $d = $this->desc !== '' ? sitr_get($this->desc, $L) : null; $n = $this->tt !== '' && isset($GLOBALS['sitr_mem'][$L][$this->tt]) && $GLOBALS['sitr_mem'][$L][$this->tt][0] !== '' ? $GLOBALS['sitr_mem'][$L][$this->tt][0] : null;
            $no = function ($x, $k) { return isset($x[$k]) && is_string($x[$k]) && isset($this->plain[md5(sitr_ld_text($x[$k]))]); };
            $fix = function (&$x, $list) use (&$fix, $d, $n, $no) { if (!is_array($x)) return;
                $t = (array) ($x['@type'] ?? []); $list = $list || in_array('ItemList', $t, true);
                if (!$list && $d !== null && array_intersect($t, ['Product', 'ProductGroup', 'WebPage', 'ItemPage', 'CollectionPage']) && $no($x, 'description')) $x['description'] = $d;
                if (!$list && $n !== null && array_intersect($t, ['WebPage', 'ItemPage', 'CollectionPage']) && $no($x, 'name')) $x['name'] = sitr_plain($n);
                foreach ($x as &$y) $fix($y, $list); };
            $fix($j, false);
        }
        if ($j === $was) return $s;
        return $m[1] . wp_json_encode($j, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . $m[3];
    }
}
/** A text of structured data the way pages show it: "Pin&#039;s" is "Pin's". */
function sitr_ld_text($s) { return sitr_norm(html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8')); }
/** A piece of HTML in a language (used for search indexes and similar). */
function sitr_html($html, $lang) {
    if ($lang === '' || trim($html) === '') return $html;
    $p = new Sitr_Page($html, $lang); sitr_load($p->need, $lang);
    return $p->html();
}
