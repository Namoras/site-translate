<?php
/** What visitors and search engines see. */
if (!defined('ABSPATH')) exit;
/** Is this language open for this visitor? */
function sitr_open($lang) { $l = sitr_langs(); return isset($l[$lang]) && (sitr_public($lang) || sitr_can()); }
function sitr_scan_key() { $k = get_option('sitr_scan_key'); if (!$k) { $k = wp_generate_password(32, false); update_option('sitr_scan_key', $k, false); } return $k; }

add_action('template_redirect', function () {
    $L = sitr_lang();
    if (is_feed() || is_robots() || is_embed()) return;
    if ($L === '') { if (sitr_prefix() !== '' && !sitr_resting()) ob_start(function ($h) { if (stripos(substr($h, 0, 2000), '<html') === false) return $h; $P = new Sitr_Page($h, ''); return $P->html(); }); return; } /* only the links */
    $p = sitr_path(); $q = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
    $scan = !empty($GLOBALS['sitr_scan']) && !is_user_logged_in();
    if (!$scan && !sitr_can() && (!sitr_open($L) || is_404() || !sitr_is_ready($p, $L))) { nocache_headers(); wp_redirect(sitr_address($p, '') . $q, 302); exit; }
    if ((!empty($GLOBALS['sitr_old']) || !empty($GLOBALS['sitr_noslash'])) && !$scan && !sitr_editing()) { wp_redirect(sitr_address($p, $L) . $q, sitr_on('slug') ? 301 : 302); exit; } /* a browser remembers 301, and the switch may be turned on again */
    $GLOBALS['sitr_collect'] = $scan;
    if ($scan) { nocache_headers(); if (!is_paged() && ($n = (int) ($GLOBALS['wp_query']->max_num_pages ?? 0)) > 1) header('X-Sitr-Pages: ' . min($n, 50)); }
    if (!sitr_public($L)) { nocache_headers(); header('X-Robots-Tag: noindex, nofollow'); }
    ob_start('sitr_buffer');
}, 0);
/* WordPress corrects addresses: keep the language */
foreach (['redirect_canonical', 'old_slug_redirect_url'] as $f) add_filter($f, function ($to) { return $to && sitr_lang() !== '' ? sitr_url($to) : $to; }, 99);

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
    foreach (sitr_langs() as $k => $l) if (isset($own['/' . $k . $p])) { if ($k === $me || sitr_public($k) || sitr_can()) $o[$k] = home_url('/' . $k . $p); } elseif ((sitr_public($k) || sitr_can() && !sitr_resting()) && (sitr_is_ready($p, $k) || $k === sitr_lang())) $o[$k] = sitr_address($p, $k);
    return $o ? [sitr_source() => sitr_address($p, '')] + $o : [];
}
add_action('wp_head', function () {
    if (sitr_editing()) echo '<meta name="sitr-path" content="' . esc_attr(sitr_path()) . '" data-sitr-keep>';
    if (sitr_lang() !== '' && ($js = apply_filters('sitr_js', []))) { $t = []; foreach ($js as $s) $t[$s] = sitr_t($s); echo '<script>window.SITR=' . wp_json_encode(['lang' => sitr_lang(), 't' => $t], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . "</script>\n"; }
    $v = sitr_versions(); if (!$v) return;
    foreach ($v as $k => $u) if ($k === sitr_source() || sitr_public($k)) $o[$k] = $u;
    if (count($o) < 2) return;
    if (!sitr_on('hreflang')) return;
    foreach ($o as $k => $u) echo '<link rel="alternate" hreflang="' . esc_attr($k === sitr_source() ? $k : sitr_code($k)) . '" href="' . esc_url($u) . "\" data-sitr-keep>\n";
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($o[sitr_source()]) . "\" data-sitr-keep>\n";
}, 2);
/** How the menu of languages looks: what the owner chose. */
function sitr_menu() { $m = get_option('sitr_menu'); return (is_array($m) ? $m : []) + ['label' => 'name', 'names' => [], 'place' => '']; }
function sitr_short($k) { return ['gb' => 'UK', 'no' => 'NO'][$k] ?? strtoupper($k); }
/** Name of a language in the menu: the owner's own, short or full. */
function sitr_label($k) { $m = sitr_menu(); if (($m['names'][$k] ?? '') !== '') return $m['names'][$k]; return $m['label'] === 'code' ? sitr_short($k) : (sitr_langs()[$k]['name'] ?? SITR_ALL[$k][0] ?? strtoupper($k)); }
add_filter('wp_nav_menu_items', function ($h, $a) { $p = sitr_menu()['place']; return $p !== '' && ($a->theme_location ?? '') === $p && ($s = sitr_switcher()) !== '' ? $h . '<li class="menu-item sitr-item">' . $s . '</li>' : $h; }, 20, 2);
/** Language switcher: [site_languages] or sitr_switcher(). A menu, so that twenty languages take the same place as two. Empty when the page has only one language. */
function sitr_switcher() {
    static $n = 0; $v = sitr_versions(); if (count($v) < 2) return '';
    $names = []; foreach (array_merge([sitr_source()], array_keys(sitr_langs())) as $k) $names[$k] = sitr_label($k);
    $cur = sitr_lang() ?: (sitr_own_lang() ?: sitr_source()); $first = array_key_first($v); $rest = $v; unset($rest[$first]);
    uksort($rest, function ($a, $b) use ($names) { return strcasecmp(remove_accents($names[$a]), remove_accents($names[$b])); });
    $h = $n++ ? '' : '<style>.sitr-switch{position:relative;display:inline-block;font-size:15px;line-height:1.3}.sitr-switch summary{display:flex;align-items:center;gap:7px;min-height:44px;padding:0 8px;cursor:pointer;list-style:none;font-weight:600;border-radius:8px;white-space:nowrap}.sitr-switch summary::-webkit-details-marker{display:none}.sitr-switch summary svg{flex:none}.sitr-switch summary .sitr-v{transition:transform .15s}.sitr-switch[open] summary .sitr-v{transform:rotate(180deg)}.sitr-switch ul{position:absolute;z-index:1000;top:calc(100% + 4px);right:0;margin:0;padding:6px;list-style:none;background:#fff;color:#1d2327;border:1px solid #d5dbe3;border-radius:12px;box-shadow:0 14px 40px #0b1f3333;max-height:min(70vh,520px);overflow:auto;min-width:180px}.sitr-switch ul.sitr-2{display:grid;grid-auto-flow:column;grid-auto-columns:1fr;width:min(380px,calc(100vw - 24px))}.sitr-switch li{margin:0;padding:0}.sitr-switch li a,.sitr-switch li span{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:42px;padding:0 12px;border-radius:8px;color:inherit;text-decoration:none;font-weight:500}.sitr-switch li a:hover,.sitr-switch li a:focus-visible{background:#eef3f9}.sitr-switch li span{font-weight:700}@media(max-width:600px){.sitr-switch .sitr-n{display:none}}@media(min-width:601px){.sitr-switch .sitr-c{display:none}}</style>';
    $h .= '<details class="sitr-switch" translate="no"><summary aria-label="' . esc_attr('Language: ' . $names[$cur]) . '"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg><span class="sitr-n">' . esc_html($names[$cur]) . '</span><span class="sitr-c">' . esc_html(sitr_short($cur)) . '</span><svg class="sitr-v" width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 4l4 4 4-4"/></svg></summary><ul' . (count($v) > 8 ? ' class="sitr-2" style="grid-template-rows:repeat(' . (int) ceil(count($v) / 2) . ',auto)"' : '') . '>';
    foreach ([$first => $v[$first]] + $rest as $k => $u) $h .= '<li>' . ($k === $cur ? '<span aria-current="true">' . esc_html($names[$k]) . '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M2 7.5l3.5 3.5L12 3.5"/></svg></span>' : '<a data-sitr-keep data-sitr-l="' . esc_attr($k) . '" hreflang="' . esc_attr(sitr_code($k)) . '" lang="' . esc_attr(sitr_code($k)) . '" href="' . esc_url($u) . '">' . esc_html($names[$k]) . '</a>') . '</li>';
    $h .= '</ul></details>';
    if ($n === 1) $h .= '<script>(function(d){d.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("[data-sitr-l]");if(a)try{localStorage.setItem("sitr-lang",a.getAttribute("data-sitr-l"))}catch(x){}d.querySelectorAll(".sitr-switch[open]").forEach(function(s){if(!s.contains(e.target))s.open=false})});d.addEventListener("toggle",function(e){var s=e.target;if(!s.matches||!s.matches(".sitr-switch[open]"))return;var u=s.querySelector("ul"),w=d.documentElement.clientWidth;u.style.translate="";var b=u.getBoundingClientRect(),x=b.left<12?12-b.left:b.right>w-12?w-12-b.right:0;if(x)u.style.translate=x+"px"},true);d.addEventListener("keydown",function(e){if(e.key==="Escape")d.querySelectorAll(".sitr-switch[open]").forEach(function(s){s.open=false;s.querySelector("summary").focus()})})})(document)</script>';
    return $h;
}
/**
 * Opens the site in the language of the visitor (setting, off by default). The language of the browser is used and not the country: a German in Lithuania reads German, and search engines keep seeing every page.
 * It works only for a visitor who comes to a page in the original language from outside. A language chosen in the menu always wins.
 */
add_action('wp_head', function () {
    if (!get_option('sitr_detect') || sitr_lang() !== '' || sitr_own_lang() !== '' || sitr_can()) return;
    $v = sitr_versions(); $to = []; foreach ($v as $k => $u) if ($k !== sitr_source()) $to[$k] = [sitr_code($k), $u]; if (!$to) return;
    echo '<script>(function(s,v){try{if(document.referrer&&new URL(document.referrer).host===location.host)return;var c=null;try{c=localStorage.getItem("sitr-lang")}catch(x){}var go=function(k){location.replace(v[k][1]+location.search+location.hash)};if(c){if(v[c])go(c);return}var l=navigator.languages||[navigator.language||""];for(var i=0;i<l.length;i++){var x=l[i].toLowerCase(),b=x.split("-")[0];if(b==="nb"||b==="nn")b="no";if(b===s)return;for(var k in v)if(v[k][0]===x){go(k);return}for(k in v){var y=v[k][0].split("-")[0];if((y==="nb"?"no":y)===b){go(k);return}}}}catch(e){}})(' . wp_json_encode(sitr_source()) . ',' . wp_json_encode($to, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ")</script>\n";
}, 1);
add_shortcode('site_languages', 'sitr_switcher');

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
