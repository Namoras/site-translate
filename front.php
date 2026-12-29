<?php
/** What visitors and search engines see. */
if (!defined('ABSPATH')) exit;
/** Is this language open for this visitor? */
function sitr_open($lang) { $l = sitr_langs(); return isset($l[$lang]) && (sitr_public($lang) || sitr_can()); }
function sitr_scan_key() { $k = get_option('sitr_scan_key'); if (!$k) { $k = wp_generate_password(32, false); update_option('sitr_scan_key', $k, false); } return $k; }

add_action('template_redirect', function () {
    $L = sitr_lang();
    if (is_feed() || is_robots() || is_embed()) return;
    /* A page that the site made by hand in a language: its own words stay, and what it shares with the other pages (menu, footer, forms, links) is in that language too. Nothing is collected here. */
    if ($L === '' && !sitr_resting() && ($own = sitr_own_lang()) !== '' && sitr_open($own) && apply_filters('sitr_own_shared', true, $own)) {
        if (!sitr_public($own)) { if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true); nocache_headers(); }
        ob_start(function ($h) use ($own) { return stripos(substr($h, 0, 2000), '<html') === false ? $h : sitr_html($h, $own); }); return;
    }
    if ($L === '') { if (sitr_prefix() !== '' && !sitr_resting()) ob_start(function ($h) { if (stripos(substr($h, 0, 2000), '<html') === false) return $h; $P = new Sitr_Page($h, ''); return $P->html(); }); return; } /* only the links */
    $p = sitr_path(); $q = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
    $scan = !empty($GLOBALS['sitr_scan']) && !is_user_logged_in();
    if (!$scan && !sitr_can() && (!sitr_open($L) || !is_404() && !sitr_is_ready($p, $L))) { /* nothing to show in this language: the original. A bit later, because an old address may first be sent to a new one, which has a translation. */
        add_action('template_redirect', function () use ($p, $q) { $GLOBALS['sitr_leave'] = 1; nocache_headers(); wp_redirect(sitr_address($p, '') . $q, 302); exit; }, 98); return;
    }
    if ((!empty($GLOBALS['sitr_old']) || !empty($GLOBALS['sitr_noslash'])) && !$scan && !sitr_editing()) { wp_redirect(sitr_address($p, $L) . $q, sitr_on('slug') ? 301 : 302); exit; } /* a browser remembers 301, and the switch may be turned on again */
    $GLOBALS['sitr_collect'] = $scan;
    if ($scan || !sitr_public($L) || sitr_editing()) { /* a cache of pages must neither keep these pages nor answer in place of a scan */
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true); do_action('litespeed_control_set_nocache', 'site-translate'); if (!headers_sent()) header('X-LiteSpeed-Cache-Control: no-cache');
    }
    if ($scan) { nocache_headers(); if (!is_paged() && ($n = (int) ($GLOBALS['wp_query']->max_num_pages ?? 0)) > 1) header('X-Sitr-Pages: ' . min($n, 50)); }
    if (!sitr_public($L)) { nocache_headers(); header('X-Robots-Tag: noindex, nofollow'); }
    ob_start('sitr_buffer');
}, 0);
/* WordPress corrects addresses: keep the language */
foreach (['redirect_canonical', 'old_slug_redirect_url'] as $f) add_filter($f, function ($to) { return $to && sitr_lang() !== '' ? sitr_url($to) : $to; }, 99);

/* An old address that the site sends to a new one: /de/old/ leads to /de/new/, not to the original. An address without a translation stays as it is. */
add_filter('wp_redirect', function ($u) {
    $L = sitr_lang(); if ($L === '' || !is_string($u) || $u === '' || !empty($GLOBALS['sitr_leave']) || is_admin() || !sitr_open($L) || !apply_filters('sitr_keep_language', true, $u)) return $u;
    return sitr_url($u, $L);
}, 98);

/** Does the original page want to be in search results? Pages with "noindex" and copies that name another main page (canonical) stay out of the sitemap. */
function sitr_indexable($html, $path, $lang) {
    $h = substr($html, 0, stripos($html, '</head') ?: strlen($html)); preg_match_all('~<(?:meta|link)\s[^>]*>~i', $h, $m);
    foreach ($m[0] as $t) {
        if (strcasecmp((string) sitr_attr($t, 'name'), 'robots') === 0 && get_option('blog_public') && preg_match('~\b(noindex|none)\b~i', (string) sitr_attr($t, 'content'))) return 0;
        if (strcasecmp((string) sitr_attr($t, 'rel'), 'canonical') === 0 && ($u = (string) sitr_attr($t, 'href')) !== '') {
            $x = function ($u) { return untrailingslashit(rawurldecode(preg_replace('~^https?:~i', '', $u))); };
            if (!in_array($x($u), [$x(home_url($path)), $x(sitr_address($path, $lang))], true)) return 0;
        }
    }
    return 1;
}

function sitr_buffer($html) {
    $L = sitr_lang();
    if (stripos(substr($html, 0, 2000), '<html') === false) return $html;
    $P = new Sitr_Page($html, $L, sitr_editing());
    $need = $P->need + ($GLOBALS['sitr_extra'] ?? []);
    sitr_load($need, $L);
    if (sitr_collecting() && !sitr_skipped(sitr_path()) && !(is_singular() && in_array(get_post_type(), (array) get_option('sitr_types_off', []), true)) && !is_404() && !is_search() && http_response_code() === 200) {
        sitr_remember($need, $L);
        global $wpdb; $w = array_sum($P->words); $d = 0; $h = $P->words;
        foreach ($need as $k => $s) if (!isset($h[$k])) $h[$k] = 0;
        foreach ($P->words as $k => $n) if (sitr_get($need[$k], $L) !== null) $d += $n;
        $path = substr(sitr_path(), 0, 180); $j = wp_json_encode($h); $was = $wpdb->get_row($wpdb->prepare('SELECT hashes, done FROM ' . sitr_tbl('pages') . ' WHERE lang = %s AND path = %s', $L, $path));
        if (!$was || $was->hashes !== $j || (int) $was->done !== $d) {
            $wpdb->query($wpdb->prepare('INSERT INTO ' . sitr_tbl('pages') . ' (lang,path,words,done,hashes,upd) VALUES (%s,%s,%d,%d,%s,%s) ON DUPLICATE KEY UPDATE words = VALUES(words), done = VALUES(done), hashes = VALUES(hashes), upd = VALUES(upd)', $L, $path, $w, $d, $j, current_time('mysql', true)));
            sitr_mark($L);
        } /* the date is the date of a real change */
        $wpdb->query($wpdb->prepare('UPDATE ' . sitr_tbl('pages') . ' SET idx = %d, seo = %s WHERE lang = %s AND path = %s', sitr_indexable($html, $path, $L), sitr_seo_marks($html, $need), $L, $path));
        if (!$was) sitr_slug_wait($L, $path);
    }
    return $P->html();
}

/* ---------- Links between the languages for search engines ---------- */
function sitr_versions() {
    if (is_404() || is_search() || is_admin()) return [];
    $p = sitr_path(); $o = []; $own = sitr_own(); $me = sitr_own_lang(); if ($me !== '') { $p = substr($p, strlen($me) + 1); if ($p !== '/' && !array_filter(array_keys(sitr_langs()), function ($k) use ($p) { return sitr_is_ready($p, $k); })) return []; }
    foreach (sitr_langs() as $k => $l) if (isset($own['/' . $k . $p])) { if (sitr_public($k) || sitr_can()) $o[$k] = home_url('/' . $k . $p); } elseif ((sitr_public($k) || sitr_can() && !sitr_resting()) && (sitr_is_ready($p, $k) || $k === sitr_lang())) $o[$k] = sitr_address($p, $k);
    return $o ? [sitr_source() => sitr_address($p, '')] + $o : [];
}
add_action('wp_head', function () {
    if (sitr_editing()) echo '<meta name="sitr-path" content="' . esc_attr(sitr_path()) . '" data-sitr-keep>';
    if (sitr_lang() !== '' && ($js = apply_filters('sitr_js', sitr_js_list()))) { $t = $need = []; foreach ($js as $s) { $n = sitr_norm($s); $need[md5($n)] = $n; } sitr_load($need, sitr_lang()); foreach ($js as $s) $t[$s] = sitr_t($s); echo '<script>window.SITR=' . wp_json_encode(['lang' => sitr_lang(), 't' => $t], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . "</script>\n"; if (get_option('sitr_js_text')) echo sitr_js_watch(); }
    $v = sitr_versions(); $x = is_404() || is_search() || sitr_own_lang() !== '' ? [] : sitr_out_links(); if (!$v && !$x) return; if (!$v) $v = [sitr_source() => sitr_address(sitr_path(), '')]; $o = [];
    foreach ($v as $k => $u) if ($k === sitr_source() || sitr_public($k)) $o[$k] = $u;
    $o += $x;
    if (count($o) < 2) return;
    if (!sitr_on('hreflang')) return;
    foreach ($o as $k => $u) echo '<link rel="alternate" hreflang="' . esc_attr($k === sitr_source() ? $k : sitr_code($k)) . '" href="' . esc_url($u) . "\" data-sitr-keep>\n";
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($o[sitr_source()]) . "\" data-sitr-keep>\n";
}, 2);
/** After that opening the page before is this site itself. Statistics (Google Analytics and others) would count the visitor as one who was here already, so the page gives them the address that he really came from. */
add_action('wp_head', function () {
    if (get_option('sitr_detect') && !sitr_can()) echo '<script data-no-optimize="1" data-no-defer="1">(function(){try{var r=sessionStorage.getItem("sitr-ref");if(r===null)return;sessionStorage.removeItem("sitr-ref");r=JSON.parse(r);if(r[1]===location.pathname)Object.defineProperty(document,"referrer",{configurable:true,get:function(){return r[0]}})}catch(e){}})()</script>' . "\n";
}, 0);
/**
 * Opens the site in the language of the visitor (setting, off by default). The language of the browser is used and not the country: a German in Lithuania reads German, and search engines keep seeing every page.
 * It works only for a visitor who comes to a page in the original language from outside. A language chosen in the menu wins as long as he stays.
 * It is remembered for the next visit only when it is a language of his browser or of the place where he is: one click on Polish out of curiosity must not open the site in Polish for ever.
 */
const SITR_ZONE_LANGS = ['Europe/Vilnius' => 'lt', 'Europe/Riga' => 'lv', 'Europe/Tallinn' => 'et', 'Europe/Warsaw' => 'pl', 'Europe/Berlin' => 'de', 'Europe/Vienna' => 'de', 'Europe/Zurich' => 'de fr it', 'Europe/Paris' => 'fr', 'Europe/Brussels' => 'nl fr de', 'Europe/Luxembourg' => 'fr de', 'Europe/Amsterdam' => 'nl', 'Europe/Rome' => 'it', 'Europe/Madrid' => 'es', 'Atlantic/Canary' => 'es', 'Europe/Lisbon' => 'pt', 'Europe/Prague' => 'cs', 'Europe/Bratislava' => 'sk', 'Europe/Budapest' => 'hu', 'Europe/Bucharest' => 'ro', 'Europe/Chisinau' => 'ro', 'Europe/Sofia' => 'bg', 'Europe/Athens' => 'el', 'Asia/Nicosia' => 'el tr', 'Europe/Zagreb' => 'hr', 'Europe/Ljubljana' => 'sl', 'Europe/Stockholm' => 'sv', 'Europe/Copenhagen' => 'da', 'Europe/Oslo' => 'no', 'Europe/Helsinki' => 'fi sv', 'Atlantic/Reykjavik' => 'is', 'Europe/Dublin' => 'en ga', 'Europe/London' => 'en', 'Europe/Malta' => 'mt en', 'Europe/Kyiv' => 'uk', 'Europe/Kiev' => 'uk', 'Europe/Istanbul' => 'tr', 'Asia/Tokyo' => 'ja', 'Asia/Seoul' => 'ko', 'Asia/Shanghai' => 'zh', 'Asia/Taipei' => 'zh', 'Asia/Hong_Kong' => 'zh', 'Asia/Bangkok' => 'th', 'Asia/Ho_Chi_Minh' => 'vi', 'Asia/Saigon' => 'vi', 'Asia/Jakarta' => 'id', 'Asia/Makassar' => 'id', 'Asia/Jayapura' => 'id', 'America/Sao_Paulo' => 'pt', 'America/Fortaleza' => 'pt', 'America/Bahia' => 'pt', 'America/Recife' => 'pt', 'America/Manaus' => 'pt', 'America/Mexico_City' => 'es', 'America/Monterrey' => 'es', 'America/Bogota' => 'es', 'America/Lima' => 'es', 'America/Santiago' => 'es', 'America/Argentina/Buenos_Aires' => 'es', 'America/Buenos_Aires' => 'es', 'America/Caracas' => 'es', 'America/Guayaquil' => 'es', 'America/Montevideo' => 'es', 'America/Toronto' => 'en fr', 'America/Montreal' => 'fr en'];
add_action('wp_head', function () {
    if (!get_option('sitr_detect') || sitr_lang() !== '' || sitr_own_lang() !== '' || sitr_can()) return;
    $v = sitr_versions(); $to = []; foreach ($v as $k => $u) if ($k !== sitr_source()) $to[$k] = [sitr_code($k), $u]; if (!$to) return;
    echo '<script>(function(s,v,z,h){try{if(document.referrer&&new URL(document.referrer).host===location.host)return;if(/bot|crawl|spider|slurp|inspection|lighthouse|googleother|google-read|mediapartners|facebookexternal|meta-external|(?:perplexity|chatgpt|claude|mistralai|duckassist)-?user/i.test(navigator.userAgent))return;var c=null;try{c=localStorage.getItem("sitr-lang")}catch(x){}var go=function(k){try{sessionStorage.setItem("sitr-ref",JSON.stringify([document.referrer,new URL(v[k][1],location.href).pathname]))}catch(x){}location.replace(v[k][1]+location.search+location.hash)};var l=navigator.languages||[navigator.language||""],t=Intl.DateTimeFormat().resolvedOptions().timeZone,n=function(x){x=x.toLowerCase().split("-")[0];return x==="nb"||x==="nn"?"no":x};if(c&&c!==s){var ok=!v[c]||(h[t]||"").split(" ").indexOf(n(v[c][0]))>-1||(!z[c]||z[c].indexOf(t)>-1)&&l.some(function(x){return n(x)===n(v[c][0])});if(!ok){try{localStorage.removeItem("sitr-lang")}catch(x){}c=null}}if(c){if(v[c])go(c);return}for(var i=0;i<l.length;i++){var x=l[i].toLowerCase(),b=x.split("-")[0];if(b==="nb"||b==="nn")b="no";if(b===s){for(var q in v)if(i===0&&v[q][0]===x&&(!z[q]||z[q].indexOf(Intl.DateTimeFormat().resolvedOptions().timeZone)>-1)){go(q);return}return}for(var k in v)if(v[k][0]===x){go(k);return}for(k in v){var y=v[k][0].split("-")[0];if((y==="nb"?"no":y)===b){go(k);return}}}}catch(e){}})(' . wp_json_encode(sitr_source()) . ',' . wp_json_encode($to, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ',' . wp_json_encode((object) sitr_zones(), JSON_UNESCAPED_SLASHES) . ',' . wp_json_encode((object) SITR_ZONE_LANGS, JSON_UNESCAPED_SLASHES) . ")</script>\n";
}, 1);

/** Texts that scripts write into the page; the owner lists them in the settings, one in a line. */
function sitr_js_list() { return array_values(array_unique(array_filter(array_map('sitr_norm', preg_split('/\R/', (string) get_option('sitr_js_text', ''))), 'strlen'))); }
/** Puts the translation in place as soon as a script writes one of these texts. */
function sitr_js_watch() {
    /* the same parts as in the page itself stay in the original; an address is a name and a street of a customer */
    $no = ['.notranslate', '[translate=no]', '[data-no-translation]', 'address', 'textarea']; foreach (preg_split('/[\s,]+/', (string) get_option('sitr_skip_el', '')) as $e) if (preg_match('~^[.#][a-z_-][\w-]*$~i', $e)) $no[] = $e;
    return '<script>(function(d){var N=' . wp_json_encode(implode(',', $no), JSON_HEX_TAG | JSON_HEX_AMP) . ';function o(e){return e&&e.closest&&e.closest(N)}var T=(window.SITR||{}).t||{},A=["title","aria-label","placeholder","alt"];function n(s){return s.replace(/[\\s\\u00a0]+/g," ").trim()}function x(e){if(o(e.parentElement))return;var k=n(e.data),v=k.length>1&&Object.prototype.hasOwnProperty.call(T,k)&&T[k];if(v&&v!==k)e.data=e.data.replace(/^(\\s*)[\\s\\S]*?(\\s*)$/,function(m,a,b){return a+v+b})}'
        . 'function go(e){if(e.nodeType===3)return x(e);if(e.nodeType!==1||/^(SCRIPT|STYLE)$/.test(e.tagName)||(o(e)&&e.tagName!=="TEXTAREA"))return;var w=d.createTreeWalker(e,5,{acceptNode:function(q){return q.nodeType===1&&/^(SCRIPT|STYLE)$/.test(q.tagName)?2:1}}),q=e;do{if(q.nodeType===3)x(q);else if(!o(q)||q.tagName==="TEXTAREA"&&!o(q.parentElement))A.forEach(function(a){var s=q.getAttribute(a),v=s&&Object.prototype.hasOwnProperty.call(T,n(s))&&T[n(s)];if(v&&v!==s)q.setAttribute(a,v)})}while(q=w.nextNode())}'
        . 'new MutationObserver(function(m){m.forEach(function(r){if(r.type==="characterData")x(r.target);else if(r.type==="attributes")go(r.target);else r.addedNodes.forEach(go)})}).observe(d.documentElement,{childList:true,subtree:true,characterData:true,attributes:true,attributeFilter:A})})(document)</script>' . "\n";
}
/* They are collected with the page of the site that is read first */
add_action('template_redirect', function () { if (sitr_collecting() && sitr_path() === '/') foreach (sitr_js_list() as $n) if (sitr_has_words($n)) $GLOBALS['sitr_extra'][md5($n)] = $n; }, 2);

/* A translation is often longer than the original: "Punktwolkenwerkzeuge" in a narrow table. On a phone long words are divided, so that the page does not become wider than the screen. */
add_action('wp_head', function () { if (sitr_lang() !== '' && apply_filters('sitr_divide_words', true)) echo "<style>@media(max-width:600px){h1,h2,h3,h4,h5,h6,p,li,dt,dd,th,td{hyphens:auto;overflow-wrap:break-word}th,td{overflow-wrap:anywhere}}" . (sitr_lang() === 'ko' ? 'html:lang(ko) body{word-break:keep-all;overflow-wrap:break-word}' : '') . "</style>\n"; }, 3); /* Korean: a line ends between words, not in the middle of one */

/* ---------- Sitemap of WordPress ---------- */
add_action('init', function () {
    $on = array_filter(array_keys(sitr_langs()), 'sitr_public');
    if (!$on || !sitr_on('sitemap')) return;
    require_once SITR_DIR . 'sitemap.php';
    if (class_exists('Sitr_Sitemap') && function_exists('wp_register_sitemap_provider')) wp_register_sitemap_provider('languages', new Sitr_Sitemap());
}, 20);

/* ---------- New and changed pages ---------- */
add_action('save_post', function ($id, $p) {
    if (wp_is_post_revision($id) || wp_is_post_autosave($id) || $p->post_status !== 'publish' || !sitr_langs() || !is_post_type_viewable($p->post_type)) return;
    $q = get_option('sitr_queue', []); $q[$id] = 1; update_option('sitr_queue', $q, false);
    if (!wp_next_scheduled('sitr_work')) wp_schedule_single_event(time() + 60, 'sitr_work');
}, 20, 2);
/* A page is no longer published or is deleted */
$sitr_gone = function () { if (sitr_langs() && !wp_next_scheduled('sitr_work')) wp_schedule_single_event(time() + 60, 'sitr_work'); };
add_action('transition_post_status', function ($new, $old, $p) use ($sitr_gone) { if ($old === 'publish' && $new !== 'publish' && is_post_type_viewable($p->post_type)) $sitr_gone(); }, 20, 3);
add_action('deleted_post', function ($id, $p) use ($sitr_gone) { if ($p->post_status === 'publish' && is_post_type_viewable($p->post_type)) $sitr_gone(); }, 20, 2);
/** Opens the changed pages in every language, so that new texts are found, and translates them when there is a key. */
add_action('sitr_work', function () {
    if (get_transient('sitr_busy')) { wp_schedule_single_event(time() + 180, 'sitr_work'); return; }
    set_transient('sitr_busy', 1, 600); @set_time_limit(300); sitr_prune();
    $q = get_option('sitr_queue', []); delete_option('sitr_queue');
    $on = array_flip(sitr_paths()); foreach (array_slice(array_keys($q), 0, 30) as $id) { $u = get_permalink($id); if (!$u || !isset($on[sitr_path($u)])) continue; foreach (sitr_langs() as $k => $l) wp_remote_get(add_query_arg(['sitr_scan' => 1, 'sitr_key' => sitr_scan_key()], sitr_address(sitr_path($u), $k)), ['timeout' => 20, 'redirection' => 0]); }
    if (sitr_key() !== '' && get_option('sitr_auto', 1)) foreach (sitr_langs() as $k => $l) { $end = time() + 100; while (time() < $end) { $r = sitr_auto($k); if (is_wp_error($r) || !$r['left'] || !$r['done'] && !$r['bad']) break; } }
    foreach (sitr_langs() as $k => $l) sitr_recount($k);
    if (count($q) > 30) { update_option('sitr_queue', array_slice($q, 30, null, true), false); wp_schedule_single_event(time() + 60, 'sitr_work'); }
    elseif (sitr_key() !== '' && get_option('sitr_auto', 1) && array_filter(array_keys(sitr_langs()), 'sitr_left')) wp_schedule_single_event(time() + (get_option('sitr_error') ? HOUR_IN_SECONDS : 60), 'sitr_work'); /* the rest later; after an error or a reached limit once an hour */
    delete_transient('sitr_busy');
});
add_action('admin_bar_menu', function ($b) {
    if (is_admin() || !sitr_can() || !sitr_langs()) return;
    $c = sitr_lang(); $k = $c !== '' ? $c : array_key_first(sitr_langs());
    $b->add_node(['id' => 'sitr', 'title' => esc_html__('Translate page', 'site-translate'), 'href' => admin_url('admin.php?page=sitr-edit&lang=' . $k . '&path=' . rawurlencode(sitr_path()))]);
}, 90);
/* Chrome would turn the translated page back into the language of the editor */
add_action('wp_head', function () { if (sitr_lang() && sitr_can()) echo '<meta name="google" content="notranslate">' . "\n"; }, 1);
