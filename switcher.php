<?php
/** The menu of languages: how it looks, the places where it is shown, and the tab "Language menu". */
if (!defined('ABSPATH')) exit;

/** How the menu looks: what the owner chose. */
function sitr_menu() { $m = get_option('sitr_menu'); return (is_array($m) ? $m : []) + ['label' => 'name', 'names' => [], 'place' => '', 'icon' => 'globe', 'flags' => [], 'which' => 'all', 'out' => '']; }
/** Languages that another site of the owner has: a shop in Lithuanian at example.lt beside the others at example.eu. In a line codes and an address: "lt https://example.lt" or "de fr https://example.eu/{lang}/". */
function sitr_out() {
    static $c = []; $t = (string) sitr_menu()['out']; if (isset($c[$t])) return $c[$t]; $o = [];
    foreach (preg_split('/\R/', $t) as $x) {
        $w = preg_split('/[\s,]+/', trim($x), -1, PREG_SPLIT_NO_EMPTY); $u = (string) array_pop($w); if (!$w || !preg_match('~^https?://[^/\s]+~i', $u)) continue;
        foreach ($w as $k) { $k = strtolower($k); if (preg_match('~^' . SITR_CODE . '$~', $k) && $k !== sitr_source()) $o[$k] = str_replace('{lang}', $k, $u); }
    }
    return $c[$t] = $o;
}
/** The other site without the part of a language: https://example.eu/de/ is https://example.eu. */
function sitr_twin_site($u, $k) { return preg_replace('~/' . preg_quote($k, '~') . '$~', '', rtrim($u, '/')); }
/** The same product on the other site, found by its SKU. Other pages, and a product that the other site does not have, lead to the address from the settings. */
function sitr_twin($u, $k) {
    static $sku = null, $t = null;
    if ($sku === null) { $x = function_exists('wc_get_product') && is_singular('product') ? wc_get_product(get_queried_object_id()) : null; $sku = $x ? (string) $x->get_sku() : ''; }
    if ($sku === '') return $u; if ($t === null) $t = (array) get_option('sitr_twins', []);
    $s = sitr_twin_site($u, $k); $p = $t[$s]['s:' . $sku] ?? ''; return $p === '' ? $u : ($s === rtrim($u, '/') ? $s : $s . '/' . $k) . $p;
}
/** Once a day: which products the other sites have. It is read from the public list of WooCommerce, so the other site needs no plugin. When a site does not answer, the earlier list stays. */
function sitr_twins_read() {
    $old = (array) get_option('sitr_twins', []); $new = [];
    foreach (sitr_out() as $k => $u) {
        $s = sitr_twin_site($u, $k); if (isset($new[$s])) continue; $l = []; $b = rtrim((string) wp_parse_url($s, PHP_URL_PATH), '/'); $h = preg_replace('~^www\.~', '', strtolower((string) wp_parse_url($s, PHP_URL_HOST)));
        for ($i = 1; $i <= 100; $i++) {
            $r = wp_safe_remote_get($s . '/wp-json/wc/store/v1/products?per_page=100&page=' . $i, ['timeout' => 20]); $j = is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200 ? null : json_decode(wp_remote_retrieve_body($r), true);
            if (!is_array($j)) { $l = $old[$s] ?? []; break; } if (!$j) break;
            foreach ($j as $x) {
                $sku = is_array($x) && is_string($x['sku'] ?? null) ? $x['sku'] : ''; $w = $sku === '' || !is_string($x['permalink'] ?? null) ? null : wp_parse_url($x['permalink']); $p = $w['path'] ?? '';
                if ($p === '' || !empty($w['query']) || preg_replace('~^www\.~', '', strtolower($w['host'] ?? '')) !== $h || $b !== '' && strpos($p, $b . '/') !== 0) continue;
                $l['s:' . $sku] = $l['s:' . $sku] ?? substr($p, strlen($b));
            }
        }
        $new[$s] = $l;
    }
    if ($new !== $old) { update_option('sitr_twins', $new, false); sitr_move_flush(); }
}
add_action('sitr_twins', 'sitr_twins_read');
add_action('admin_init', function () { $on = class_exists('WooCommerce') && sitr_out(); $at = wp_next_scheduled('sitr_twins'); if ($on && !$at) wp_schedule_event(time() + 5, 'daily', 'sitr_twins'); elseif (!$on && $at) wp_clear_scheduled_hook('sitr_twins'); });
/** Pages of the other sites for search engines: the front page and the same product. Not for a language that this site has too: two addresses of one language would contradict each other. */
function sitr_out_links() {
    $o = []; $front = sitr_path() === '/';
    foreach (sitr_out() as $k => $u) { if (isset(sitr_langs()[$k])) continue; if ($front) $o[$k] = wp_parse_url($u, PHP_URL_PATH) ? $u : $u . '/'; elseif (sitr_twin_site($u, $k) === rtrim($u, '/') && ($t = sitr_twin($u, $k)) !== $u) $o[$k] = $t; }
    return $o;
}
/** The choice of a language of another site is not remembered: this site would look for it here. */
function sitr_out_mark($k) { return isset(sitr_out()[$k]) ? ' data-sitr-out' : ''; }
function sitr_short($k) { return ['gb' => 'UK', 'no' => 'NO'][$k] ?? strtoupper($k); }
/** Name of a language in the menu: the owner's own, short or full. */
function sitr_label($k) { $m = sitr_menu(); if (($m['names'][$k] ?? '') !== '') return $m['names'][$k]; return $m['label'] === 'code' ? sitr_short($k) : sitr_name($k); }
/** A language taken over from another plugin may have only its code for a name. */
function sitr_name($k) { $l = sitr_langs()[$k] ?? []; $n = (string) ($l['name'] ?? ''); return $n !== '' && $n !== ($l['locale'] ?? '') && $n !== $k ? $n : (SITR_ALL[$k][0] ?? ($n !== '' ? $n : strtoupper($k))); }
/** The languages of the menu: what visitors see. A hidden language is there only on its own pages, also for the owner. */
function sitr_menu_versions() {
    $v = sitr_versions();
    if (!$v && !is_admin() && (is_404() || is_search())) { $v = [sitr_source() => sitr_address('/', '')]; foreach (sitr_langs() as $k => $_) if (sitr_public($k) || $k === sitr_lang()) $v[$k] = sitr_address('/', $k); } /* there is no such page in the other languages: their front page */
    foreach ($v as $k => $_) if ($k !== sitr_source() && !sitr_public($k) && $k !== sitr_lang() && $k !== sitr_own_lang()) unset($v[$k]);
    if (!is_admin() && ($o = sitr_out())) {
        $p = sitr_path(); $cur = sitr_lang() ?: (sitr_own_lang() ?: sitr_source()); if (!$v) $v = [sitr_source() => sitr_address($p, '')];
        foreach ($o as $k => $u) if ($k !== $cur) $v[$k] = (string) apply_filters('sitr_out_url', sitr_twin($u, $k), $k, $p);
    }
    return $v;
}
/** Country of the flag: the owner's own, or from the locale (de_AT is Austria). */
function sitr_flag_code($k) {
    $f = sitr_menu()['flags'][$k] ?? ''; if ($f !== '') return $f;
    $x = $k === sitr_source() ? sitr_source_locale() : (sitr_langs()[$k]['locale'] ?? ''); if (!preg_match('~_([A-Z]{2})\b~', $x, $m)) $m = preg_match('~_([A-Z]{2})\b~', SITR_ALL[$k][1] ?? '', $n) ? $n : ['', ['fi' => 'FI', 'el' => 'GR', 'lv' => 'LV', 'et' => 'EE', 'uk' => 'UA', 'hr' => 'HR', 'ja' => 'JP', 'ga' => 'IE', 'mt' => 'MT', 'vi' => 'VN', 'th' => 'TH'][substr($x ?: $k, 0, 2)] ?? ''];
    return $m[1];
}
function sitr_flag($k) { $c = sitr_flag_code($k); return $c !== '' && is_file(SITR_DIR . 'assets/flags/' . $c . '.svg') ? '<img class="sitr-flag" src="' . esc_url(SITR_URL . 'assets/flags/' . $c . '.svg') . '" width="21" height="14" alt="" data-sitr-keep>' : ''; }

/** Style and script of the menu, once in a page. */
function sitr_switcher_assets() {
    static $done = false; if ($done) return ''; $done = true;
    $f = sitr_float(); $c = 'background:' . $f['bg'] . ';color:' . $f['text'] . ';border:1px solid ' . $f['line'];
    return '<style>.sitr-switch{position:relative;display:inline-block;font-size:15px;line-height:1.3;text-align:left}.sitr-switch summary{display:flex;align-items:center;gap:7px;min-height:44px;padding:0 8px;cursor:pointer;list-style:none;font-weight:600;border-radius:8px;white-space:nowrap}.sitr-switch summary::-webkit-details-marker{display:none}.sitr-switch summary::marker{content:""}.sitr-switch svg,.sitr-switch .sitr-flag{flex:none}.sitr-switch .sitr-flag{width:21px;height:14px;margin:0;border-radius:2px;box-shadow:0 0 0 1px #0000001f;object-fit:cover;display:block}.sitr-switch .sitr-v{transition:transform .15s}.sitr-switch[open] .sitr-v{transform:rotate(180deg)}.sitr-switch ul{position:absolute;z-index:1000;top:calc(100% + 4px);right:0;margin:0;padding:6px;list-style:none;' . $c . ';border-radius:12px;box-shadow:0 14px 40px #0b1f3333;max-height:min(70vh,520px);overflow:auto;min-width:180px}.sitr-switch.sitr-up ul{top:auto;bottom:calc(100% + 4px)}.sitr-switch ul.sitr-2{display:grid;grid-auto-flow:column;grid-auto-columns:1fr;width:min(380px,calc(100vw - 24px))}.sitr-switch li{margin:0;padding:0;list-style:none}.sitr-switch li a,.sitr-switch li>span{display:flex;align-items:center;gap:10px;min-height:42px;padding:0 12px;border-radius:8px;color:inherit;text-decoration:none;font-weight:500}.sitr-switch li svg{margin-left:auto}.sitr-switch li a:hover,.sitr-switch li a:focus-visible{background:#7f8c9b2b;color:inherit}.sitr-switch li>span{font-weight:700}'
        . '@media(max-width:600px){.sitr-switch .sitr-n{display:none}}@media(min-width:601px){.sitr-switch .sitr-c{display:none}}@media(max-width:768px){.sitr-on-desktop{display:none!important}}@media(min-width:769px){.sitr-on-phone{display:none!important}}'
        . '.sitr-tiny .sitr-switch .sitr-n,.sitr-tiny .sitr-switch .sitr-v{display:none}.sitr-tiny .sitr-switch .sitr-c{display:inline}.sitr-tiny .sitr-switch summary>svg:first-child,.sitr-tiny .sitr-switch summary>.sitr-flag:first-child{display:none}.sitr-gone,.sitr-none{display:none!important}.sitr-switch.sitr-pair{display:inline-flex;align-items:center;gap:2px;padding:3px;white-space:nowrap}.sitr-pair>a,.sitr-pair>span{display:flex;align-items:center;gap:7px;min-height:38px;padding:0 10px;border-radius:8px;color:inherit;text-decoration:none;font-weight:500}.sitr-pair>span{font-weight:700;background:#7f8c9b2b}.sitr-pair>a:hover,.sitr-pair>a:focus-visible{background:#7f8c9b2b;color:inherit}.sitr-pair>[hidden]{display:none}.sitr-at{display:inline-flex;align-items:center;flex:none}.sitr-at-footer{display:block;flex:0 0 100%;box-sizing:border-box;width:100%;padding:8px 20px}'
        . '.sitr-float{position:fixed;z-index:9999;' . $c . ';border-radius:10px;box-shadow:0 4px 18px #0b1f3326}' . sitr_float_css($f) . '</style>'
        . '<script>(function(d){'
        /* two languages: the original and the one of the visitor, which is the last one that he read here or the one of the browser */
        . 'window.sitrPair=function(r){r.querySelectorAll(".sitr-pair").forEach(function(p){var c=p.getAttribute("data-cur"),a=[].slice.call(p.querySelectorAll("a[hidden]")),k=null,s=p.getAttribute("data-src");if(c){try{localStorage.setItem("sitr-pair",c)}catch(x){}return}if(!a.length)return;var z=' . wp_json_encode((object) sitr_zones(), JSON_UNESCAPED_SLASHES) . ',here=function(e){var q=z[e.getAttribute("data-sitr-l")];return!q||q.indexOf(Intl.DateTimeFormat().resolvedOptions().timeZone)>-1};function by(n,v){return a.filter(function(e){return e.getAttribute(n).toLowerCase()===v})[0]}try{k=by("data-sitr-l",localStorage.getItem("sitr-pair")||"-");if(k&&!here(k)&&localStorage.getItem("sitr-lang")!==k.getAttribute("data-sitr-l"))k=null}catch(x){}var l=navigator.languages||[navigator.language||""];for(var i=0;i<l.length&&!k;i++){var x=l[i].toLowerCase(),b=x.split("-")[0];if(b==="nb"||b==="nn")b="no";if(b===s){if(i===0){k=by("hreflang",x);if(k&&!here(k))k=null}continue}k=by("hreflang",x)||a.filter(function(e){var y=e.hreflang.split("-")[0];return(y==="nb"?"no":y)===b})[0]}if(k)k.hidden=false;else{p.classList.add("sitr-none");var f=p.closest(".sitr-float,.sitr-item");if(f)f.classList.add("sitr-gone")}})};d.addEventListener("DOMContentLoaded",function(){window.sitrPair(d)});'
        . 'd.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("[data-sitr-l]");if(a&&!a.hasAttribute("data-sitr-out"))try{localStorage.setItem("sitr-lang",a.getAttribute("data-sitr-l"))}catch(x){}d.querySelectorAll(".sitr-switch[open]").forEach(function(s){if(!s.contains(e.target))s.open=false})});d.addEventListener("toggle",function(e){var s=e.target;if(!s.matches||!s.matches(".sitr-switch[open]"))return;var u=s.querySelector("ul"),f=s.closest(".sitr-float"),w=d.documentElement.clientWidth,h=window.innerHeight-(f?parseInt(f.style.marginBottom,10)||0:0);s.classList.remove("sitr-up");u.style.translate="";var b=u.getBoundingClientRect(),t=s.getBoundingClientRect().top;if(b.bottom>h&&t>h-t)s.classList.add("sitr-up");var x=b.left<12?12-b.left:b.right>w-12?w-12-b.right:0;if(x)u.style.translate=x+"px"},true);d.addEventListener("keydown",function(e){if(e.key==="Escape")d.querySelectorAll(".sitr-switch[open]").forEach(function(s){s.open=false;s.querySelector("summary").focus()})});'
        /* a bar fixed to the bottom, such as "Add to cart" on a phone, is not covered: the button goes above it */
        . 'var T;function lift(){T=0;var f=d.querySelector(".sitr-float"),h=window.innerHeight,w=d.documentElement.clientWidth,y=0;if(!f||!f.getClientRects().length)return;var k=getComputedStyle(f),r=f.getBoundingClientRect();if(k.position!=="fixed"||r.top+r.height/2<h/2)return;function look(q,z,own){if(q<1||q>w-1||z<1||z>h-1)return;d.elementsFromPoint(q,z).forEach(function(e){for(;e&&e!==d.body&&e!==d.documentElement;e=e.parentElement){if(f.contains(e))return;if(/fixed|sticky/.test(getComputedStyle(e).position)){var b=e.getBoundingClientRect();if(b.height<h*.4&&(own||b.width>w*.6&&b.bottom>h-6))y=Math.max(y,h-b.top);return}}})}var m=parseInt(k.marginBottom,10)||0,L=r.left,R=r.right,U=r.top+m,B=r.bottom+m;look(w/2,h-3);look((L+R)/2,h-3);[L+2,(L+R)/2,R-2].forEach(function(q){look(q,U+2,1);look(q,B-2,1)});f.style.marginBottom=y?y+(parseInt(k.bottom,10)?0:8)+"px":""}'
        . 'var V;function soon(){if(!T)T=setTimeout(lift,150);clearTimeout(V);V=setTimeout(lift,700)}["scroll","resize","load"].forEach(function(n){window.addEventListener(n,soon,{passive:true})});d.addEventListener("click",soon)})(document)</script>';
}
/** Time zones of the country of a variety of the original language, such as English (US) beside English. A browser in "en-US" is found all over the world, so the language alone says nothing about the country. */
function sitr_zones() {
    static $r = null; if ($r !== null) return $r; $r = [];
    foreach (sitr_langs() as $k => $l) if (sitr_public($k) && strtolower(substr($l['locale'], 0, 2)) === sitr_source() && preg_match('~_([A-Z]{2})\b~', $l['locale'], $m)) {
        $r[$k] = array_values((array) @DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, $m[1]));
        if ($m[1] === 'US') array_push($r[$k], 'America/Indianapolis', 'America/Louisville'); /* older names that browsers still give */
    }
    return $r;
}
/** Only two languages: the original and the one of the visitor. A cached page is the same for everybody, so on a page in the original language the browser chooses the second one. Nothing is shown to a visitor whose language the site does not have. */
function sitr_pair_html() {
    static $r = null; if ($r !== null) return $r;
    $v = sitr_menu_versions(); $src = sitr_source(); if (count($v) < 2 || !isset($v[$src])) return $r = '';
    $cur = sitr_lang() ?: (sitr_own_lang() ?: $src); $m = sitr_menu(); $only = $m['label'] === 'none';
    $f = function ($k) use ($m, $only) { $g = $m['icon'] === 'flag' ? sitr_flag($k) : ''; $n = sitr_label($k); return $only && $g !== '' ? $g : $g . '<span class="sitr-n">' . esc_html($n) . '</span><span class="sitr-c">' . esc_html(sitr_short($k)) . '</span>'; };
    $h = '<span class="sitr-switch sitr-pair" translate="no" role="group" aria-label="Language" data-src="' . esc_attr($src) . '"' . ($cur !== $src ? ' data-cur="' . esc_attr($cur) . '"' : '') . '>';
    foreach ($cur !== $src ? array_intersect_key($v, [$src => 1, $cur => 1]) + [$cur => ''] : $v as $k => $u) $h .= $k === $cur ? '<span aria-current="true">' . $f($k) . '</span>' : '<a data-sitr-keep' . sitr_out_mark($k) . ' data-sitr-l="' . esc_attr($k) . '" hreflang="' . esc_attr(sitr_code($k)) . '" lang="' . esc_attr(sitr_code($k)) . '" title="' . esc_attr(sitr_name($k)) . '" href="' . esc_url($u) . '"' . ($k === $src ? '' : ' hidden') . '>' . $f($k) . '</a>';
    return $r = $h . '</span>';
}
/** Language switcher: [site_languages] or sitr_switcher(). A menu, so that twenty languages take the same place as two. Empty when the page has only one language. */
function sitr_switcher($a = []) { $h = sitr_menu()['which'] === 'two' && empty($a['all']) ? sitr_pair_html() : sitr_switcher_html(); return $h === '' ? '' : sitr_switcher_assets() . $h; }
function sitr_switcher_html() {
    static $r = null; if ($r !== null) return $r;
    $v = sitr_menu_versions(); if (count($v) < 2) return $r = '';
    $names = []; foreach (array_merge([sitr_source()], array_keys(sitr_langs()), array_keys(sitr_out())) as $k) $names[$k] = sitr_label($k);
    $cur = sitr_lang() ?: (sitr_own_lang() ?: sitr_source()); $first = array_key_first($v); $rest = $v; unset($rest[$first]); $icon = sitr_menu()['icon'];
    uksort($rest, function ($a, $b) use ($names) { return strcasecmp(remove_accents($names[$a]), remove_accents($names[$b])); });
    $globe = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg>';
    $f = function ($k) use ($icon) { return $icon === 'flag' ? sitr_flag($k) : ''; };
    $bare = sitr_menu()['label'] === 'none' && ($icon === 'globe' || $f($cur) !== ''); /* only the picture on the button; the list always has names */
    $h = '<details class="sitr-switch" translate="no"><summary aria-label="' . esc_attr('Language: ' . $names[$cur]) . '">' . ($icon === 'globe' ? $globe : $f($cur)) . '' . ($bare ? '' : '<span class="sitr-n">' . esc_html($names[$cur]) . '</span><span class="sitr-c">' . esc_html(sitr_short($cur)) . '</span>') . '<svg class="sitr-v" width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 4l4 4 4-4"/></svg></summary><ul' . (count($v) > 8 ? ' class="sitr-2" style="grid-template-rows:repeat(' . (int) ceil(count($v) / 2) . ',auto)"' : '') . '>';
    foreach ([$first => $v[$first]] + $rest as $k => $u) $h .= '<li>' . ($k === $cur ? '<span aria-current="true">' . $f($k) . esc_html($names[$k]) . '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M2 7.5l3.5 3.5L12 3.5"/></svg></span>' : '<a data-sitr-keep' . sitr_out_mark($k) . ' data-sitr-l="' . esc_attr($k) . '" hreflang="' . esc_attr(sitr_code($k)) . '" lang="' . esc_attr(sitr_code($k)) . '" href="' . esc_url($u) . '">' . $f($k) . esc_html($names[$k]) . '</a>') . '</li>';
    return $r = $h . '</ul></details>';
}
add_shortcode('site_languages', 'sitr_switcher');

/* ---------- Places ---------- */
/** Header, footer and the owner's own place: ['on' => '' (not shown), all, desktop or phone, 'pos' => ..., 'sel' => ...]. */
function sitr_places() { $p = get_option('sitr_places'); $p = is_array($p) ? $p : []; $o = []; foreach (['header' => 'after', 'footer' => 'center', 'own' => 'before'] as $k => $d) $o[$k] = (is_array($p[$k] ?? null) ? $p[$k] : []) + ['on' => '', 'pos' => $d, 'sel' => '']; return $o; }
/** The floating button. The settings of TranslatePress come here too, see sitr_move_float(). */
function sitr_float() { $f = get_option('sitr_float'); return (is_array($f) ? $f : []) + ['pos' => ['bottom-right', 'bottom-right'], 'bg' => '#ffffff', 'text' => '#222222', 'line' => '#cccccc', 'short' => [0, 1], 'on' => $f ? 'all' : '', 'gap' => 16, 'side' => 16, 'unit' => 'px']; }
function sitr_float_css($f) {
    $css = function ($p, $short) use ($f) { $s = (int) $f['side'] . ($f['unit'] === '%' ? '%' : 'px'); $up = strpos($p, 'top') === 0; $l = strpos($p, 'left') !== false; $g = (int) $f['gap'];
        return '.sitr-float{' . ($up ? 'top' : 'bottom') . ':' . $g . 'px;' . ($up ? 'bottom' : 'top') . ':auto;' . ($l ? 'left' : 'right') . ':' . $s . ';' . ($l ? 'right' : 'left') . ':auto;border-radius:' . ($g ? '10px' : ($up ? '0 0 10px 10px' : '10px 10px 0 0')) . '}.sitr-float .sitr-switch .sitr-n{display:' . ($short ? 'none' : 'inline') . '}.sitr-float .sitr-switch .sitr-c{display:' . ($short ? 'inline' : 'none') . '}'; };
    return $css($f['pos'][0], $f['short'][0]) . '@media(max-width:768px){' . $css($f['pos'][1] ?? $f['pos'][0], $f['short'][1] ?? 1) . '}';
}
/** Is the owner choosing a place in the page now? */
function sitr_picking() { return isset($_GET['sitr_pick']) && sitr_boss(); }
add_filter('show_admin_bar', function ($x) { return sitr_picking() ? false : $x; }, 99);
add_filter('wp_nav_menu_items', function ($h, $a) { $p = sitr_menu()['place']; return $p !== '' && !sitr_picking() && ($a->theme_location ?? '') === $p && ($s = sitr_switcher()) !== '' ? $h . '<li class="menu-item sitr-item">' . $s . '</li>' : $h; }, 20, 2);
/* Header, footer and the own place: a theme has no common hook there, so a script puts the menu in as soon as the browser reads that part of the page. */
add_action('wp_head', function () {
    if (sitr_resting() || sitr_picking()) return;
    $o = []; foreach (sitr_places() as $k => $p) if ($p['on'] !== '' && ($k !== 'own' || $p['sel'] !== '')) $o[] = [$k, $p['pos'], $p['on'], $p['sel']];
    if (!$o || ($all = sitr_switcher_html()) === '') return; $h = sitr_menu()['which'] === 'two' ? sitr_pair_html() : $all; /* the footer always has all languages */
    echo sitr_switcher_assets() . '<script>(function(d,L,H,F,G){'
        . 'function see(e){return e&&e.getClientRects().length>0}function shut(e){for(;e&&e!==d.body;e=e.parentNode)if(e.nextSibling)return true;return false}'
        . 'function all(s,r){return [].slice.call((r||d).querySelectorAll(s))}function row(e){var c=getComputedStyle(e);return /flex/.test(c.display)&&!/column/.test(c.flexDirection)&&[].filter.call(e.children,see).length>1}'
        . 'function box(l){var e=d.createElement(l[0]==="footer"?"div":"span");e.className="sitr-at sitr-at-"+l[0]+" sitr-on-"+l[2];e.innerHTML=l[0]==="footer"&&G||H;e.sitrL=l;window.sitrPair(e);return e}'
        . 'function lum(c){c=(c.match(/[\d.]+/g)||[0,0,0]).map(Number);return c.length>3&&c[3]<.5?-1:(.3*c[0]+.59*c[1]+.11*c[2])/255}'
        . 'function ink(b){for(var e=b,x=-1;e&&e.nodeType===1&&x<0;e=e.parentNode){var c=getComputedStyle(e);if(c.backgroundImage!=="none"&&x<0&&lum(c.backgroundColor)<0)return;x=lum(c.backgroundColor)}if(x<0)x=1;var s=b.querySelector("summary")||b,v=b.querySelector(".sitr-n")||s;if(Math.abs(x-lum(getComputedStyle(v).color))<.4){s.style.color=x<.5?"#fff":"#222";all("span",s).forEach(function(q){q.style.color="inherit"})}}'
        . 'function put(l,end){var b,t,n,p;if(l[0]!=="footer"&&box(l).querySelector(".sitr-none"))return 1;if(l[0]==="own"){try{t=d.querySelector(l[3])}catch(x){}if(!t){if(end&&!F&&!d.querySelector(".sitr-float")){b=box(l);b.className="sitr-float sitr-on-"+l[2];d.body.appendChild(b);return 1}return 0}if(l[1]==="end"&&!end&&!shut(t))return 0;t.insertAdjacentElement({before:"beforebegin",after:"afterend",start:"afterbegin",end:"beforeend"}[l[1]]||"beforebegin",box(l));return 1}'
        . 'if(l[0]==="footer"){if(!end)return 0;t=all("footer,[data-elementor-type=footer],#colophon,.site-footer,[role=contentinfo]").filter(function(e){return see(e)&&!e.closest("article,aside,blockquote,[role=dialog]")}).pop();b=box(l);b.style.textAlign=l[1];(t||d.body).appendChild(b);return 1}'
        . 'return head(l,end)}'
        /* the header: beside the menu, or beside its button on a phone, in the first row where it stays in the same line */
        . 'function mid(r){return r.top+r.height/2}function wide(){return d.documentElement.scrollWidth}function fits(b,a,t,was,ow){var r=b.getBoundingClientRect(),n=a.getBoundingClientRect();return r.width>0&&n.width>0&&r.left>=-1&&r.right<=d.documentElement.clientWidth+1&&n.right<=d.documentElement.clientWidth+1&&(!ow||wide()<=ow)&&Math.abs(mid(r)-mid(n))<=Math.max(r.height,n.height)/2&&(!was||t.getBoundingClientRect().height<=was+6)}'
        . 'function head(l,end){var t=all("[data-elementor-type=header],header,#masthead,.site-header,[role=banner]").filter(see)[0],n,g,a,b,c=[],o=[],p,q,i,was,at;if(!t||!end&&!shut(t))return 0;'
        . 'n=all("nav,[role=navigation],.main-navigation,ul.menu",t).filter(function(e){return see(e)&&!e.closest("button,.sitr-at")&&e.getBoundingClientRect().width>1})[0];'
        . 'if(!n||all("a",n).filter(see).length<1)g=all("button,a,label,[role=button]",t).filter(function(e){return see(e)&&!e.closest(".sitr-at")&&/menu|toggle|hamburger|burger|offcanvas/i.test(e.className+" "+(e.getAttribute("aria-label")||"")+" "+(e.getAttribute("aria-controls")||""))&&!/search|cart/i.test(e.className)})[0];'
        . 'a=g||n;b=box(l);at=g?"before":l[1];function add(p){if(at==="end")p.parentNode.appendChild(b);else p.insertAdjacentElement(at==="before"?"beforebegin":"afterend",b)}'
        . 'if(a){for(p=a;p!==t&&(q=p.parentNode);p=q){if(q.closest("button,a,label"))continue;if(row(q))c.push(p);else{i=getComputedStyle(q);if(/flex/.test(i.display)&&!/column/.test(i.flexDirection))o.push(p)}}was=t.getBoundingClientRect().height;var ow=Math.max(wide(),d.documentElement.clientWidth+1);c=c.concat(o);'
        . 'for(var z=0;z<2;z++){b.classList.toggle("sitr-tiny",z>0);for(i=0;i<c.length;i++){add(c[i]);if(fits(b,a,t,was,ow)){b.sitr=[a,t];return 1}b.remove()}}b.classList.remove("sitr-tiny");add(c[0]||a);if(b.getBoundingClientRect().right>d.documentElement.clientWidth+1||wide()>ow){/* no room at all: a floating button is better than a page wider than the screen */b.remove();b.className="sitr-at sitr-at-header sitr-on-"+l[2]+(F||d.querySelector(".sitr-float")?" sitr-gone":" sitr-float");d.body.appendChild(b)}}'
        . 'else{p=row(t)?t:all("*",t).filter(function(e){return see(e)&&row(e)&&!e.closest("button,a,label")})[0]||t;p.appendChild(b)}b.sitr=[a||b,t];return 1}'
        /* the window became narrower or wider and the theme shows another header, or fonts changed the line: the place is looked for again */
        . 'function again(){all(".sitr-at-header").forEach(function(b){if(b.querySelector("details[open]")||!b.sitr||getComputedStyle(b).display==="none"||see(b)&&fits(b,b.sitr[0],b.sitr[1]))return;var l=b.sitrL;b.remove();head(l,1);all(".sitr-at-header").forEach(ink)})}'
        . 'function go(end){L=L.filter(function(l){return !put(l,end)})}var m=new MutationObserver(function(){go(false);if(!L.length)m.disconnect()});m.observe(d.documentElement,{childList:true,subtree:true});d.addEventListener("DOMContentLoaded",function(){m.disconnect();go(true)});window.addEventListener("load",function(){again();all(".sitr-at").forEach(ink)});var W;window.addEventListener("resize",function(){clearTimeout(W);W=setTimeout(again,200)})'
        . '})(document,' . wp_json_encode($o, JSON_HEX_TAG | JSON_HEX_AMP) . ',' . wp_json_encode($h, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ',' . (sitr_float()['on'] !== '' ? 1 : 0) . ',' . ($h === $all ? 'null' : wp_json_encode($all, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)) . ")</script>\n";
}, 3);
add_action('wp_footer', function () { $f = sitr_float(); if ($f['on'] === '' || sitr_resting() || sitr_picking() || ($h = sitr_switcher()) === '') return; echo '<div class="sitr-float sitr-on-' . esc_attr($f['on']) . '">' . $h . '</div>'; });
/* Choosing the own place by clicking in the page */
add_action('wp_footer', function () {
    if (!sitr_picking()) return; $p = sitr_places()['own']; $h = sitr_switcher_html();
    if ($h === '') $h = '<b>DE ▾</b>';
    echo sitr_switcher_assets() . '<script>var SITRP=' . wp_json_encode(['h' => $h, 'rest' => rest_url('site-translate/v1/place'), 'nonce' => wp_create_nonce('wp_rest'), 'back' => admin_url('admin.php?page=sitr-switcher'), 'sel' => $p['sel'], 'pos' => $p['pos'], 't' => [
        'ask' => __('Click the part of the page beside which the languages must be.', 'site-translate'), 'before' => __('Before it', 'site-translate'), 'after' => __('After it', 'site-translate'), 'start' => __('Inside, at the start', 'site-translate'), 'end' => __('Inside, at the end', 'site-translate'),
        'up' => __('Take a bigger part', 'site-translate'), 'save' => __('Save', 'site-translate'), 'cancel' => __('Cancel', 'site-translate'), 'fail' => __('It was not saved. Reload the page and try again.', 'site-translate')]], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script><script src="' . esc_url(SITR_URL . 'assets/pick.js?ver=' . SITR_VER) . '"></script>'; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript
}, 99);
/** Saves the own place that was clicked. */
function sitr_place_own($sel, $pos) {
    $sel = trim(preg_replace('~[<\r\n\x00]~', '', $sel)); if ($sel === '' || strlen($sel) > 400) return 0;
    $p = sitr_places(); $p['own'] = ['on' => $p['own']['on'] ?: 'all', 'pos' => in_array($pos, ['before', 'after', 'start', 'end'], true) ? $pos : 'before', 'sel' => $sel]; update_option('sitr_places', $p); sitr_move_flush(); return 1;
}

/* ---------- The tab ---------- */
/** A small drawing of a page with the place marked. */
function sitr_place_pic($at) {
    $d = ['header' => [78, 9], 'footer' => [50, 67], 'float' => [92, 66], 'menu' => [58, 9], 'own' => [50, 38]][$at];
    return '<svg class="sitr-pic" viewBox="0 0 120 80" aria-hidden="true"><rect x=".5" y=".5" width="119" height="79" rx="5" fill="#fff" stroke="#c3c4c7"/><path d="M0 18h120" stroke="#dcdcde"/><rect x="8" y="7" width="16" height="5" rx="2" fill="#c3c4c7"/><path d="M34 9.5h' . ($at === 'menu' ? 18 : 32) . '" stroke="#dcdcde" stroke-width="3" stroke-dasharray="8 4"/><rect x="8" y="26" width="52" height="5" rx="2" fill="#dcdcde"/><rect x="8" y="36" width="36" height="3" rx="1.5" fill="#eeeeee"/><rect x="0" y="60" width="120" height="19" fill="#f0f0f1"/><rect x="' . $d[0] . '" y="' . ($d[1] - 3) . '" width="20" height="10" rx="3" fill="#2271b1"/></svg>';
}
function sitr_page_switcher() {
    $m = sitr_menu(); $f = sitr_float(); $p = sitr_places(); sitr_head('sitr-switcher');
    $all = [sitr_source() => SITR_ALL[sitr_source()][0] ?? strtoupper(sitr_source())]; foreach (sitr_langs() as $k => $x) $all[$k] = $x['name']; foreach (sitr_out() as $k => $_) $all += [$k => sitr_name($k)];
    $on = ['' => __('Not shown', 'site-translate'), 'all' => __('On all devices', 'site-translate'), 'desktop' => __('Only on a computer', 'site-translate'), 'phone' => __('Only on a phone', 'site-translate')];
    $corner = ['bottom-right' => __('Bottom right', 'site-translate'), 'bottom-left' => __('Bottom left', 'site-translate'), 'top-right' => __('Top right', 'site-translate'), 'top-left' => __('Top left', 'site-translate')];
    $card = function ($at, $name, $cur, $more) use ($on) { return '<div class="sitr-card' . ($cur !== '' ? ' on' : '') . '">' . sitr_place_pic($at) . '<h3>' . esc_html($name) . sitr_tip($at) . '</h3>' . ($at === 'menu' ? '' : '<p>' . sitr_select('p-' . $at, 'on[' . $at . ']', $on, $cur) . '</p>') . $more . '</div>'; };
    $lab = function ($t, $h) { return '<p><label>' . esc_html($t) . '<br>' . $h . '</label></p>'; };
    sitr_form_open('switcher');
    $h = '<div class="sitr-cards">' . $card('header', __('Header', 'site-translate'), $p['header']['on'], $lab(__('Position', 'site-translate'), sitr_select('p-hp', 'hpos', ['after' => __('After the menu', 'site-translate'), 'before' => __('Before the menu', 'site-translate'), 'end' => __('At the end of the line', 'site-translate')], $p['header']['pos'])))
        . $card('footer', __('Footer', 'site-translate'), $p['footer']['on'], $lab(__('Position', 'site-translate'), sitr_select('p-fp', 'fpos', ['left' => __('Left', 'site-translate'), 'center' => __('Centre', 'site-translate'), 'right' => __('Right', 'site-translate')], $p['footer']['pos'])))
        . $card('float', __('Floating button', 'site-translate'), $f['on'], $lab(__('Corner on a computer', 'site-translate'), sitr_select('p-c0', 'pos0', $corner, $f['pos'][0])) . $lab(__('Corner on a phone', 'site-translate'), sitr_select('p-c1', 'pos1', $corner, $f['pos'][1] ?? $f['pos'][0])) . $lab(__('Distance from the top or bottom, pixels', 'site-translate'), '<input type="number" name="gap" min="0" max="300" class="small-text" value="' . (int) $f['gap'] . '">') . $lab(__('Distance from the side', 'site-translate'), '<input type="number" name="side" min="0" max="600" class="small-text" value="' . (int) $f['side'] . '">' . sitr_select('p-u', 'unit', ['px' => __('pixels', 'site-translate'), '%' => __('% of the width', 'site-translate')], $f['unit']))
            . '<p><label><input type="checkbox" name="short0" value="1"' . checked(!empty($f['short'][0]), true, false) . '> ' . esc_html__('short name on a computer', 'site-translate') . '</label><br><label><input type="checkbox" name="short1" value="1"' . checked(!empty($f['short'][1]), true, false) . '> ' . esc_html__('short on a phone', 'site-translate') . '</label></p>');
    if ($nav = get_registered_nav_menus()) $h .= $card('menu', __('Menu of the site', 'site-translate'), $m['place'], '<p>' . sitr_select('m-place', 'place', ['' => __('Not shown', 'site-translate')] + $nav, $m['place']) . '</p>');
    $h .= $card('own', __('Your own place', 'site-translate'), $p['own']['sel'] === '' ? '' : $p['own']['on'], '<p><a class="button" href="' . esc_url(add_query_arg('sitr_pick', 1, home_url('/'))) . '">' . esc_html__('Show the place in the page', 'site-translate') . '</a></p>' . ($p['own']['sel'] !== '' ? '<p class="description">' . esc_html__('Chosen:', 'site-translate') . ' <code>' . esc_html($p['own']['sel']) . '</code></p>' : '<p class="description">' . esc_html__('Click any part of the page, and the languages are put beside it.', 'site-translate') . '</p>'));
    sitr_row('', __('Where to show', 'site-translate'), $h . '</div><p class="description">' . wp_kses(__('Several places may be used at once. Or put the shortcode <code>[site_languages]</code> into a page, a widget or a template.', 'site-translate'), ['code' => []]) . ' <a href="' . esc_url(home_url('/')) . '" target="_blank">' . esc_html__('See the site', 'site-translate') . '</a></p>', 'where');
    $r = function ($n, $v, $cur, $t) { return '<label><input type="radio" name="' . $n . '" value="' . $v . '"' . checked($cur, $v, false) . '> ' . esc_html($t) . '</label><br>'; };
    sitr_row('', __('Which languages', 'site-translate'), $r('which', 'all', $m['which'], __('All languages in a list', 'site-translate')) . $r('which', 'two', $m['which'], __('Only two: the original and the language of the visitor', 'site-translate')) . '<p class="description">' . esc_html__('With two languages switch on the footer above as well: there all languages are always shown.', 'site-translate') . '</p>', 'which');
    sitr_row('m-out', __('Languages on another site', 'site-translate'), '<textarea id="m-out" name="out" rows="3" class="large-text code" placeholder="lt https://example.lt">' . esc_textarea($m['out']) . '</textarea><p class="description">' . esc_html__('Codes and an address in a line: “lt https://example.lt”, or “de fr https://example.eu/{lang}/” for several. The menu leads there; from a product with an SKU, to the product with the same SKU.', 'site-translate') . '</p>', 'out');
    sitr_row('', __('Languages are shown as', 'site-translate'), $r('label', 'name', $m['label'], __('Full names: Deutsch, Français', 'site-translate')) . $r('label', 'code', $m['label'], __('Short: DE, FR', 'site-translate')) . $r('label', 'none', $m['label'], __('Only the flag or the globe on the button, names in the list', 'site-translate')), 'label');
    sitr_row('', __('Before the name', 'site-translate'), $r('icon', 'globe', $m['icon'], __('Globe', 'site-translate')) . $r('icon', 'flag', $m['icon'], __('Flag', 'site-translate')) . $r('icon', 'none', $m['icon'], __('Nothing', 'site-translate')), 'icon');
    $h = '<div class="sitr-names">'; foreach ($all as $k => $n) $h .= '<div><label for="n-' . esc_attr($k) . '">' . esc_html($n) . '</label><span class="sitr-nf"><input id="n-' . esc_attr($k) . '" type="text" name="names[' . esc_attr($k) . ']" maxlength="40" value="' . esc_attr($m['names'][$k] ?? '') . '" placeholder="' . esc_attr($m['label'] === 'code' ? sitr_short($k) : $n) . '">' . sitr_flag($k) . '<input type="text" name="flags[' . esc_attr($k) . ']" maxlength="2" size="2" value="' . esc_attr($m['flags'][$k] ?? '') . '" placeholder="' . esc_attr(sitr_flag_code($k)) . '" aria-label="' . esc_attr(__('Country of the flag', 'site-translate') . ': ' . $n) . '"></span></div>';
    sitr_row('', __('Your own names and flags', 'site-translate'), $h . '</div><p class="description">' . esc_html__('Leave empty to use the choice above. A flag is two letters of a country: AT for Austria, BR for Brazil.', 'site-translate') . '</p>', 'names');
    $col = function ($n, $l, $v) { return '<label class="sitr-col">' . esc_html($l) . ' <input type="color" name="' . $n . '" value="' . esc_attr($v) . '"></label> '; };
    sitr_row('', __('Colours', 'site-translate'), $col('bg', __('Background', 'site-translate'), $f['bg']) . $col('text', __('Text', 'site-translate'), $f['text']) . $col('line', __('Border', 'site-translate'), $f['line']) . '<p class="description">' . esc_html__('Of the floating button and of the open list. In the header and the footer the button takes the colour of the site.', 'site-translate') . '</p>', 'colours');
    sitr_form_close(); echo '</div>';
}
/** Saves the form of the tab. The nonce and the right are checked before. */
function sitr_switcher_save() {
    $n = $fl = []; foreach ((array) wp_unslash($_POST['names'] ?? []) as $x => $v) { $v = sanitize_text_field((string) $v); if ($v !== '') $n[sanitize_key($x)] = mb_substr($v, 0, 40); }
    foreach ((array) wp_unslash($_POST['flags'] ?? []) as $x => $v) { $v = strtoupper(trim((string) $v)); if (preg_match('~^[A-Z]{2}$~', $v) && is_file(SITR_DIR . 'assets/flags/' . $v . '.svg')) $fl[sanitize_key($x)] = $v; }
    $one = function ($k, $ok, $d) { $v = (string) ($_POST[$k] ?? ''); return in_array($v, $ok, true) ? $v : $d; }; $on = function ($k) { $v = (string) ($_POST['on'][$k] ?? ''); return in_array($v, ['all', 'desktop', 'phone'], true) ? $v : ''; };
    $loc = sanitize_key($_POST['place'] ?? '');
    update_option('sitr_menu', ['label' => $one('label', ['code', 'none'], 'name'), 'names' => $n, 'place' => isset(get_registered_nav_menus()[$loc]) ? $loc : '', 'icon' => $one('icon', ['flag', 'none'], 'globe'), 'flags' => $fl, 'which' => $one('which', ['two'], 'all'), 'out' => sanitize_textarea_field(wp_unslash($_POST['out'] ?? ''))]);
    $p = sitr_places(); $p['header'] = ['on' => $on('header'), 'pos' => $one('hpos', ['before', 'end'], 'after')]; $p['footer'] = ['on' => $on('footer'), 'pos' => $one('fpos', ['left', 'right'], 'center')]; $p['own']['on'] = $on('own'); update_option('sitr_places', $p);
    $c = function ($f, $d) { $v = sanitize_hex_color((string) ($_POST[$f] ?? '')); return $v ?: $d; }; $co = ['bottom-right', 'bottom-left', 'top-right', 'top-left'];
    update_option('sitr_float', ['pos' => [$one('pos0', $co, 'bottom-right'), $one('pos1', $co, 'bottom-right')], 'bg' => $c('bg', '#ffffff'), 'text' => $c('text', '#222222'), 'line' => $c('line', '#cccccc'), 'short' => [(int) !empty($_POST['short0']), (int) !empty($_POST['short1'])], 'on' => $on('float'), 'gap' => min(300, max(0, (int) ($_POST['gap'] ?? 16))), 'unit' => $u = $one('unit', ['%'], 'px'), 'side' => min($u === '%' ? 45 : 600, max(0, (int) ($_POST['side'] ?? 16)))]);
    wp_clear_scheduled_hook('sitr_twins'); /* the list of products is read again right away */
    sitr_move_flush(); /* cached pages still have the old place */
}
