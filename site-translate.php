<?php
/**
 * Plugin Name: Site Translate
 * Description: Translates the whole site. Every language has its own addresses (/de/...), texts are edited by clicking on them in the page, missing texts can be translated with Claude, ChatGPT or DeepL. Free, and all translations stay in your site.
 * Version: 1.21.10
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: site-translate
 * Domain Path: /languages
 */
if (!defined('ABSPATH')) exit;
define('SITR_VER', '1.21.10');
define('SITR_DIR', plugin_dir_path(__FILE__));
define('SITR_URL', plugin_dir_url(__FILE__));
const SITR_CODE = '[a-z]{2,3}(?:-[a-z]{2,4})?'; /* a language in an address: de, eng, pt-br */
const SITR_READY = 0.9; /* a page is shown in a language when at least this share of its words is translated */

function sitr_tbl($t = '') { global $wpdb; return $wpdb->prefix . 'sitr' . ($t ? '_' . $t : ''); }
function sitr_langs($again = false) { static $l = null; if ($l === null || $again) { $l = get_option('sitr_langs', []); if (!is_array($l)) $l = []; } return $l; }
/** Language in which the site is written. */
function sitr_source_locale() { return (string) get_option('sitr_source_locale', '') ?: (get_option('WPLANG') ?: 'en_US'); }
/* The original may be written in another language than WordPress is set to: Lithuanian pages, English administration. Visitors then get the buttons and messages of the original language; the administration keeps its own. Runs before switch_to_locale(). */
add_filter('locale', function ($l) {
    $x = (string) get_option('sitr_source_locale', ''); if ($x === '' || $x === $l || sitr_resting() || ($GLOBALS['pagenow'] ?? '') === 'wp-login.php') return $l;
    if (empty($GLOBALS['sitr_mail_site']) && (is_admin() && !wp_doing_ajax() || wp_doing_ajax() && strpos((string) wp_get_raw_referer(), '/wp-admin/') !== false)) return $l;
    return $x;
}, 1);
/* Texts of plugins in the original language that no language pack has; they came from TranslatePress. */
add_action('plugins_loaded', function () {
    if (sitr_resting() || !($w = get_option('sitr_words')) || !is_array($w)) return;
    $on = function () { if (empty($GLOBALS['sitr_mail_site']) && is_admin() && !wp_doing_ajax()) return false; $s = $GLOBALS['wp_locale_switcher'] ?? null; $x = $s && is_callable([$s, 'get_switched_locale']) ? $s->get_switched_locale() : false; return !$x || $x === sitr_source_locale(); };
    $f = function ($t, $o, $d) use ($w, $on) { $x = $w[$d][$o] ?? null; return $x && ($t === $o || $x[1]) && $on() ? $x[0] : $t; };
    add_filter('gettext', $f, 5, 3); add_filter('gettext_with_context', function ($t, $o, $c, $d) use ($f) { return $f($t, $o, $d); }, 5, 4);
    $n = function ($t, $one, $many, $n, $d) use ($w, $on) { $x = $w[$d][$one . "\0" . sitr_plural((int) $n, sitr_source_locale())] ?? null; return $x && ($t === $one || $t === $many || $x[1]) && $on() ? $x[0] : $t; };
    add_filter('ngettext', $n, 5, 5); add_filter('ngettext_with_context', function ($t, $one, $many, $k, $c, $d) use ($n) { return $n($t, $one, $many, $k, $d); }, 5, 6);
}, 1);
function sitr_source() { return strtolower(substr(sitr_source_locale(), 0, 2)); }
/** Language code for search engines. An address such as /eng/ is allowed, but hreflang must be a real code. */
function sitr_code($k) { $x = sitr_langs()[$k]['locale'] ?? ''; if ($x !== '' && $k !== sitr_source() && strtolower(substr($x, 0, 2)) === sitr_source()) return strtolower(str_replace('_', '-', $x)); /* American English beside English */ return preg_match('~^[a-z]{2}(-[a-z]{2})?$~', $k) ? $k : strtolower(substr(sitr_langs()[$k]['locale'] ?? $k, 0, 2)); }
/** Language of this request, '' for the original. */
function sitr_lang() { return isset($GLOBALS['sitr_cur']) ? $GLOBALS['sitr_cur'] : ''; }
function sitr_cap() { return (string) apply_filters('sitr_capability', 'manage_options'); }
/** May this person translate? Settings, languages and spending on translation are only for sitr_boss(). */
function sitr_can() { return current_user_can('sitr_translate'); }
function sitr_boss() { return current_user_can(sitr_cap()); }
/** Is this part of the site translated? Everything is, until it is switched off in the settings. */
function sitr_on($part) { return (bool) apply_filters('sitr_on', !in_array($part, (array) get_option('sitr_off', []), true), $part); }
/** While TranslatePress is active, visitors see its translations. */
function sitr_resting() { static $r = null; if ($r === null) $r = in_array('translatepress-multilingual/index.php', array_merge((array) get_option('active_plugins', []), array_keys((array) (is_multisite() ? get_site_option('active_sitewide_plugins', []) : []))), true); return $r; }
/** Can visitors see this language? */
function sitr_public($k) { return !sitr_resting() && !empty(sitr_langs()[$k]['public']); }
add_action('init', function () { load_plugin_textdomain('site-translate', false, dirname(plugin_basename(__FILE__)) . '/languages'); });
function sitr_editing() { return !empty($GLOBALS['sitr_edit']) && sitr_can(); }

/* ---------- Tables ---------- */
function sitr_install() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $c = $wpdb->get_charset_collate();
    dbDelta('CREATE TABLE ' . sitr_tbl() . " (
lang varchar(10) NOT NULL,
hash char(32) NOT NULL,
src longtext NOT NULL,
dst longtext NOT NULL,
st tinyint(3) unsigned NOT NULL DEFAULT 0,
upd datetime NOT NULL,
PRIMARY KEY  (lang,hash),
KEY st (lang,st)
) $c;");
    dbDelta('CREATE TABLE ' . sitr_tbl('pages') . " (
lang varchar(10) NOT NULL,
path varchar(180) NOT NULL,
words int(10) unsigned NOT NULL DEFAULT 0,
done int(10) unsigned NOT NULL DEFAULT 0,
pub tinyint(1) unsigned NOT NULL DEFAULT 0,
idx tinyint(1) unsigned NOT NULL DEFAULT 1,
hashes longtext NOT NULL,
seo varchar(100) NOT NULL DEFAULT '',
upd datetime NOT NULL,
PRIMARY KEY  (lang,path)
) $c;");
    if (in_array(get_option('sitr_db'), ['1', '2'], true)) { /* 1.1.0 and older also remembered what a signed-in administrator saw. Those texts must not go anywhere: untranslated ones are deleted and collected again. */
        $wpdb->query('DELETE FROM ' . sitr_tbl() . " WHERE dst = ''"); update_option('sitr_again', 1, false);
        foreach (array_keys(sitr_langs()) as $k) sitr_mark($k);
    }
    /* to 1.10.0 seven languages had a code that WordPress does not use, so its official language packs were not found */
    $l = get_option('sitr_langs'); $old = ['fi_FI' => 'fi', 'el_GR' => 'el', 'lv_LV' => 'lv', 'et_EE' => 'et', 'uk_UA' => 'uk', 'hr_HR' => 'hr', 'ja_JP' => 'ja'];
    if (is_array($l)) { $was = $l; foreach ($l as $k => $x) if (isset($old[$x['locale'] ?? ''])) $l[$k]['locale'] = $old[$x['locale']]; if ($l !== $was) { update_option('sitr_langs', $l); sitr_langs(true); } }
    if (isset($old[$x = (string) get_option('sitr_source_locale', '')])) update_option('sitr_source_locale', $old[$x]);
    update_option('sitr_db', '6');
}
/** A page opens for visitors when 90 % of its words are translated and stays open while at least half of them are: new sentences are shown in the original until they are translated. */
function sitr_mark($lang) { global $wpdb; $wpdb->query($wpdb->prepare('UPDATE ' . sitr_tbl('pages') . ' SET pub = CASE WHEN words > 0 AND done >= words * %f THEN 1 WHEN done < words * 0.5 THEN 0 ELSE pub END WHERE lang = %s', SITR_READY, $lang)); if (!empty(sitr_langs()[$lang]['keep'])) $wpdb->query($wpdb->prepare('UPDATE ' . sitr_tbl('pages') . ' SET pub = 1 WHERE lang = %s AND words > 0', $lang)); }
register_activation_hook(__FILE__, 'sitr_install');
register_deactivation_hook(__FILE__, function () { wp_clear_scheduled_hook('sitr_twins'); });
add_action('init', function () { if (get_option('sitr_db') !== '6') sitr_install(); }, 1);

/* ---------- Addresses ---------- */
/** On some sites the original has its own part in the address too: /lt/shop/. The option is taken over from TranslatePress; '' when there is no such part. */
function sitr_prefix() { return (string) get_option('sitr_prefix', ''); }
/** An address of this site without that part. */
function sitr_bare($u) { $x = sitr_prefix(); return $x === '' ? $u : preg_replace('~^((?:https?:)?//' . preg_quote((string) wp_parse_url((string) get_option('home'), PHP_URL_HOST), '~') . '(?::\d+)?)?(' . preg_quote(sitr_base(), '~') . ')/' . preg_quote($x, '~') . '(?=[/?#]|$)~i', '$1$2', (string) $u); }
/** The same without the part of any language and with the original address parts: other plugins may have remembered /eng/x/ as the address of a page. */
function sitr_no_lang($u) {
    $v = sitr_bare($u); if ($v !== $u) return $v;
    if (!preg_match('~^((?:https?:)?//' . preg_quote((string) wp_parse_url((string) get_option('home'), PHP_URL_HOST), '~') . '(?::\d+)?)?' . preg_quote(sitr_base(), '~') . '/(' . SITR_CODE . ')(/[^?#]*)?([?#].*)?$~i', (string) $u, $m)) return $u;
    $p = ($m[3] ?? '') !== '' ? $m[3] : '/'; if (!isset(sitr_langs()[$m[2]]) || isset(sitr_own()[sitr_base() . '/' . $m[2] . $p])) return $u;
    return $m[1] . sitr_base() . sitr_slug_path($p, $m[2], true) . ($m[4] ?? '');
}
function sitr_site($path) { $h = rtrim((string) get_option('home'), '/') . $path; return is_ssl() ? set_url_scheme($h, 'https') : $h; }
/** A key or ownership file in the root of the site (IndexNow key, Google, Bing, Yandex, Naver): another plugin compares its address with home_url(), so the address of the site stays without /lt there. */
function sitr_root_file() { static $r = null; if ($r === null) $r = (bool) preg_match('~^' . preg_quote(sitr_base(), '~') . '/(?:(?=[A-Za-z0-9-]*\d)[A-Za-z0-9-]{8,128}\.txt|google[0-9a-f]+\.html|BingSiteAuth\.xml|yandex_[0-9a-f]+\.html|naver[0-9a-f]+\.html)$~', (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)); return $r; }
/* As in TranslatePress: while the original is shown, the address of the site itself ends with /lt, so WordPress finds the pages and makes the links by itself. */
add_filter('home_url', function ($u) {
    $x = sitr_prefix(); if ($x === '' || sitr_lang() !== '' || sitr_resting() || is_admin() && !wp_doing_ajax() || defined('WP_CLI') && WP_CLI || sitr_root_file()) return $u;
    if (!preg_match('~^((?:https?:)?//[^/?#]+)?' . preg_quote(sitr_base(), '~') . '(/[^?#]*)?([?#].*)?$~i', $u, $m)) return $u;
    $p = $m[2] ?? ''; if (preg_match('~^/(?:wp-(?:admin|content|includes)(?:/|$)|wp-[a-z-]+\.php)|\.[a-z0-9]{2,5}$~i', $p) || preg_match('~^/(' . SITR_CODE . ')(/|$)~', $p, $l) && ($l[1] === $x || isset(sitr_langs()[$l[1]]))) return $u;
    return ($m[1] ?? '') . sitr_base() . '/' . $x . $p . ($m[3] ?? '');
}, 1);
/* An address without a language leads to the first language of the site, as it did with TranslatePress. */
add_action('wp_loaded', function () {
    $x = sitr_prefix(); if ($x === '' || sitr_lang() !== '' || sitr_resting() || is_admin() || wp_doing_ajax() || wp_doing_cron() || defined('WP_CLI') && WP_CLI || !in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) return;
    $u = $_SERVER['REQUEST_URI'] ?? '/'; if (sitr_bare($u) !== $u || array_intersect_key($_GET, ['wc-ajax' => 1, 'wc-api' => 1, 'rest_route' => 1, 'preview' => 1, 'customize_changeset_uuid' => 1])) return;
    $p = (string) wp_parse_url($u, PHP_URL_PATH); if (preg_match('~/(?:wp-[a-z-]+(?:/|\.php|$)|wc-api/|wc-auth/|\.well-known/)|\.[a-z0-9]{2,5}$~i', $p) || !apply_filters('sitr_first_redirect', true, $p)) return;
    $p = sitr_path($u); $f = (string) get_option('sitr_first', ''); if (!isset(sitr_langs()[$f]) || !sitr_public($f) || !sitr_is_ready($p, $f)) $f = '';
    $q = (string) wp_parse_url($u, PHP_URL_QUERY); nocache_headers(); wp_safe_redirect(sitr_address($p, $f) . ($q !== '' ? '?' . $q : ''), 302); exit;
}, 1);
function sitr_base() { static $b = null; if ($b === null) $b = rtrim((string) wp_parse_url(get_option('home'), PHP_URL_PATH), '/'); return $b; }
/** Translated address parts: [original => translated]. */
function sitr_slugs($lang, $again = false) { static $m = []; if (!isset($m[$lang]) || $again) { $m[$lang] = get_option('sitr_slugs_' . $lang, []); if (!is_array($m[$lang])) $m[$lang] = []; } return $m[$lang]; }
/** Two pages may have the same translated part: then one of them is kept with the part before it, "product-category/duck" => "canard". */
function sitr_slug_path($path, $lang, $back = false) {
    $s = sitr_slugs($lang);
    if (!$back && (!$s || !sitr_on('slug'))) return $path;
    $free = $near = [];
    if ($back) { foreach ($s as $o => $t) if (($n = strrpos($o, '/')) === false) $free[$t] = (string) $o; else $near[substr($o, 0, $n)][$t] = substr($o, $n + 1); $free += (array) get_option('sitr_slugs_old_' . $lang, []); /* earlier translated addresses still lead to the page */ }
    $prev = ''; $out = [];
    foreach (explode('/', $path) as $x) {
        if ($x === '') { $out[] = $x; continue; }
        $k = rawurldecode($x); $to = $back ? ($near[$prev][$k] ?? $free[$k] ?? $k) : ($s[$prev . '/' . $k] ?? $s[$k] ?? $k);
        $out[] = $to === $k ? $x : rawurlencode($to); $prev = $back ? $to : $k;
    }
    return implode('/', $out);
}
/** The original address part that stands before the part of a post or a term. */
function sitr_slug_before($slug) {
    global $wpdb; $u = [];
    foreach ($wpdb->get_col($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE post_name = %s AND post_status = 'publish' LIMIT 3", $slug)) as $id) $u[] = get_permalink($id);
    foreach ((array) get_terms(['slug' => $slug, 'hide_empty' => false, 'number' => 3]) as $t) if ($t instanceof WP_Term && is_taxonomy_viewable($t->taxonomy)) $u[] = get_term_link($t);
    $o = [];
    foreach ($u as $x) { $p = is_string($x) ? array_map('rawurldecode', explode('/', trim(sitr_path($x), '/'))) : []; $n = count($p); if ($n && $p[$n - 1] === $slug) $o[$n > 1 ? $p[$n - 2] : ''] = 1; }
    return array_map('strval', array_keys($o));
}
/** Pages that the site itself already has under a language address, for example a hand-made page /de/: ['/de/' => 'de']. They stay as they are and take the place of the translation. */
function sitr_own($again = false) {
    static $m = null; if ($m !== null && !$again) return $m;
    $m = $again ? null : get_option('sitr_own'); if (is_array($m) && ($m['for'] ?? null) === array_keys(sitr_langs())) return $m = $m['list'];
    global $wpdb; $o = []; $todo = [];
    foreach (array_keys(sitr_langs()) as $k) foreach ($wpdb->get_results($wpdb->prepare("SELECT ID, post_name, post_status FROM $wpdb->posts WHERE post_type = 'page' AND post_parent = 0 AND post_name = %s AND post_status IN ('publish','draft','private')", $k)) as $p) $todo[] = [$p, '/' . $k . '/', $k];
    while ($todo) { list($p, $path, $k) = array_shift($todo); if ($p->post_status === 'publish') $o[$path] = $k; foreach ($wpdb->get_results($wpdb->prepare("SELECT ID, post_name, post_status FROM $wpdb->posts WHERE post_type = 'page' AND post_parent = %d AND post_status IN ('publish','draft','private')", $p->ID)) as $c) if ($c->post_name !== '') $todo[] = [$c, $path . $c->post_name . '/', $k]; }
    update_option('sitr_own', ['for' => array_keys(sitr_langs()), 'list' => $o]);
    return $m = $o;
}
foreach (['save_post_page', 'deleted_post', 'trashed_post', 'untrashed_post'] as $h) add_action($h, function () { delete_option('sitr_own'); sitr_own(true); }, 5);
/** Language of a hand-made page that is being shown, or ''. */
function sitr_own_lang() { return sitr_lang() === '' ? (sitr_own()[sitr_path()] ?? '') : ''; }
/** Addresses that the owner does not want to translate: one in a line, "/blog/" is that page and everything under it. */
function sitr_skipped($p) {
    static $l = null; if ($l === null) $l = array_filter(array_map('trim', preg_split('/\R/', (string) get_option('sitr_skip', ''))));
    foreach ($l as $x) { $x = sitr_path('/' . ltrim((string) wp_parse_url($x, PHP_URL_PATH), '/')); if ($x === '/' ? $p === '/' : strpos($p, $x) === 0) return true; }
    return false;
}
(function () { /* /de/something/ is served by WordPress as /something/ */
    if (is_admin() || (defined('WP_CLI') && WP_CLI) || empty($_SERVER['REQUEST_URI'])) return;
    $u = $_SERVER['REQUEST_URI']; $b = sitr_base();
    $GLOBALS['sitr_uri'] = $u;
    if (!preg_match('~^' . preg_quote($b, '~') . '/(' . SITR_CODE . ')(/[^?]*)?(\?.*)?$~', $u, $m)) return;
    if (!isset(sitr_langs()[$m[1]])) return;
    $path = isset($m[2]) && $m[2] !== '' ? $m[2] : '/';
    if (preg_match('~^/(?:wp-admin|wp-json|wp-content|wp-includes|wp-login\.php)~', $path)) return;
    if (isset(sitr_own()[sitr_path($b . '/' . $m[1] . $path)]) && !(isset($_GET['sitr_scan'], $_GET['sitr_key']) && is_string($_GET['sitr_key']) && hash_equals((string) get_option('sitr_scan_key', ''), $_GET['sitr_key']) && $_GET['sitr_key'] !== '')) return; /* the site has its own page here; only the scan reads the original behind it */
    $q = isset($m[3]) ? $m[3] : '';
    if (sitr_resting() && !isset($_GET['sitr_edit']) && !isset($_GET['sitr_scan'])) return;
    foreach (['sitr_edit', 'sitr_scan', 'sitr_key'] as $k) if (isset($_GET[$k])) { $GLOBALS[$k] = is_string($_GET[$k]) ? $_GET[$k] : '1'; unset($_GET[$k], $_REQUEST[$k]); }
    if (!empty($GLOBALS['sitr_scan'])) { /* texts are collected exactly as a visitor without an account and without a cart sees them */
        if (!hash_equals((string) get_option('sitr_scan_key', ''), (string) ($GLOBALS['sitr_key'] ?? '')) || empty($GLOBALS['sitr_key'])) unset($GLOBALS['sitr_scan']); else $_COOKIE = [];
    }
    $q = preg_replace('~(?<=[?&])sitr_(?:edit|scan|key)=[^&]*&?~', '', $q); $q = $q === '?' ? '' : rtrim($q, '&');
    $orig = sitr_slug_path($path, $m[1], true);
    $GLOBALS['sitr_cur'] = $m[1]; $GLOBALS['sitr_old'] = sitr_slug_path($orig, $m[1]) !== $path; /* came by the original or an earlier address */
    $GLOBALS['sitr_noslash'] = !isset($m[2]) || $m[2] === '';
    $_SERVER['REQUEST_URI'] = $b . (sitr_resting() && sitr_prefix() !== '' ? '/' . sitr_prefix() : '') . $orig . $q; /* TranslatePress, while it works, shows the original only under its own part: /lt/ */
    if (isset($_SERVER['PATH_INFO'])) $_SERVER['PATH_INFO'] = $orig;
    $_SERVER['QUERY_STRING'] = ltrim($q, '?');
})();
/** Path of this page without the language, original address parts: "/guide/x/". */
function sitr_path($uri = null) {
    $p = (string) wp_parse_url($uri === null ? $_SERVER['REQUEST_URI'] : $uri, PHP_URL_PATH); $b = sitr_base();
    $p = (string) wp_parse_url(sitr_bare($p !== '' ? $p : '/'), PHP_URL_PATH);
    if ($b !== '' && strpos($p, $b . '/') === 0) $p = substr($p, strlen($b));
    /* while TranslatePress works and the original has its own part too, WordPress gives links in its first language: /eng/shop/ */
    if ($uri !== null && sitr_prefix() !== '' && sitr_resting() && preg_match('~^/(' . SITR_CODE . ')(?=/|$)~', $p, $m) && isset(sitr_langs()[$m[1]])) $p = substr($p, strlen($m[0]));
    return '/' . trim($p, '/') . (trim($p, '/') === '' ? '' : '/');
}
/** Paths that are ready in a language: [path => 1]. */
function sitr_ready($lang) {
    static $m = [];
    if (isset($m[$lang])) return $m[$lang];
    global $wpdb; $m[$lang] = [];
    foreach ($wpdb->get_col($wpdb->prepare('SELECT path FROM ' . sitr_tbl('pages') . ' WHERE lang = %s AND pub = 1', $lang)) as $p) $m[$lang][$p] = 1;
    return $m[$lang];
}
/** Pages without a list of their own: /blog/page/2/ goes with /blog/. */
function sitr_first_page($p) { return preg_replace('~/(?:' . preg_quote($GLOBALS['wp_rewrite']->pagination_base ?? 'page', '~') . '/|comment-page-|product-page/)\d+/$|(?<=[^/])/\d{1,3}/$~', '/', $p); }
/** Cart, checkout and account look different for every visitor, so they cannot be counted: they are always open. */
function sitr_always($p) {
    static $a = null;
    if ($a === null) { $a = []; if (function_exists('wc_get_page_id')) foreach (['cart', 'checkout', 'myaccount'] as $x) if (($i = wc_get_page_id($x)) > 0 && ($u = get_permalink($i))) $a[] = sitr_path($u); $a = array_diff((array) apply_filters('sitr_always', $a), ['/']); }
    foreach ($a as $x) if (strpos($p, $x) === 0) return true;
    return false;
}
function sitr_is_ready($p, $lang) { if (!empty(sitr_langs()[$lang]['keep'])) return true; /* taken over from TranslatePress, which showed every page */ $r = sitr_ready($lang); return isset($r[$p]) || isset($r[sitr_first_page($p)]) || sitr_always($p); }
function sitr_address($path, $lang) { if ($lang === '') $lang = sitr_resting() ? '' : sitr_prefix(); else $path = sitr_slug_path($path, $lang); return sitr_site(($lang === '' ? '' : '/' . $lang) . $path); }
/** An address of this site in the current (or given) language; other addresses and pages without a translation stay as they are. */
function sitr_url($u, $lang = null) {
    if ($lang === null) $lang = sitr_lang();
    $own = $lang === '' && !sitr_resting() ? sitr_prefix() : ''; /* the original with its own part in the address */
    if ($lang === '' && $own === '' || $u === '' || $u[0] === '#' || $u[0] === '?') return $u;
    $x = wp_parse_url($u);
    if (!$x || (isset($x['scheme']) && !preg_match('/^https?$/', $x['scheme'])) || !isset($x['path']) && !isset($x['host'])) return $u;
    if (isset($x['host']) && strtolower($x['host']) !== strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST))) return $u;
    $p = isset($x['path']) ? $x['path'] : '/'; $b = sitr_base();
    if ($p[0] !== '/' || ($b !== '' && strpos($p . '/', $b . '/') !== 0)) return $u;
    $p = substr($p, strlen($b)) ?: '/';
    if (preg_match('~^/(?:wp-(?:admin|json|content|includes)(?:/|$)|wp-[a-z-]+\.php|feed/|comments/feed)|\.[a-z0-9]{2,5}$~i', $p)) return $u;
    if (preg_match('~^/(' . SITR_CODE . ')(/|$)~', $p, $m) && ($m[1] === sitr_prefix() || isset(sitr_langs()[$m[1]]))) return $u;
    if ($own === '' && !isset(sitr_own()['/' . $lang . sitr_path($b . $p)]) && !sitr_is_ready(sitr_path($b . $p), $lang)) return sitr_prefix() !== '' ? sitr_url($u, '') : $u;
    $out = apply_filters('sitr_fragment', isset($x['fragment']) ? $x['fragment'] : '', $p, $lang);
    return (isset($x['host']) ? preg_replace('~^((?:https?:)?//[^/]+).*$~i', '$1', $u) : '') . $b . '/' . ($own ?: $lang) . ($own === '' ? sitr_slug_path($p, $lang) : $p) . (isset($x['query']) ? '?' . $x['query'] : '') . ($out !== '' ? '#' . $out : '');
}
/** Another site of the same owner that has the same languages: https://help.example.com/x/ becomes https://help.example.com/de/x/. In the settings one site in a line, and after it the codes of its languages when it does not have all of them. */
function sitr_sisters() {
    static $l = null; if ($l !== null) return $l;
    $l = []; foreach (preg_split('/\R/', (string) get_option('sitr_sisters', '')) as $x) {
        $w = preg_split('/[\s,]+/', trim($x), -1, PREG_SPLIT_NO_EMPTY); if (!$w) continue;
        $u = wp_parse_url(preg_match('~^https?://~i', $w[0]) ? $w[0] : 'https://' . $w[0]); if (empty($u['host'])) continue;
        $l[strtolower($u['host'])] = [rtrim($u['path'] ?? '', '/'), array_map('strtolower', array_slice($w, 1))];
    }
    return $l;
}
function sitr_sister_url($u, $lang) {
    if ($lang === '' || !($l = sitr_sisters()) || !preg_match('~^((?:https?:)?//([^/?#:]+)(?::\d+)?)([^?#]*)(.*)$~i', $u, $m) || !isset($l[strtolower($m[2])])) return $u;
    list($b, $codes) = $l[strtolower($m[2])]; if ($codes && !in_array($lang, $codes, true)) return $u;
    if ($b !== '' && strpos($m[3] . '/', $b . '/') !== 0) return $u;
    $p = substr($m[3], strlen($b)) ?: '/';
    if (preg_match('~^/(?:wp-(?:admin|json|content|includes)(?:/|$)|wp-[a-z-]+\.php)|\.[a-z0-9]{2,5}$~i', $p)) return $u;
    if (preg_match('~^/(' . SITR_CODE . ')(?:/|$)~', $p, $x) && (isset(sitr_langs()[$x[1]]) || in_array($x[1], $codes, true))) return $u;
    return $m[1] . $b . '/' . $lang . $p . $m[4];
}

/* ---------- Dictionary ---------- */
function sitr_norm($s) { return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', (string) $s)); }
function sitr_has_words($s) { return !preg_match('~^\{+[\w.-]+\}+$~', $s) && (bool) preg_match('/\p{L}{2}/u', preg_replace('~\{/?\d+/?\}|https?://\S+|\S+@\S+\.\w+|\b[\w-]+(?:\.[\w-]+)+/\S*|\d\s?(?:cm|mm|km|px)\b~u', ' ', $s)); }
/** Loads translations for [hash => original] into memory. */
function sitr_load(array $need, $lang) {
    global $wpdb; $mem = &$GLOBALS['sitr_mem'][$lang]; if (!is_array($mem)) $mem = [];
    $h = array_keys(array_diff_key($need, $mem));
    foreach (array_chunk($h, 400) as $c) {
        $in = "'" . implode("','", array_map('esc_sql', $c)) . "'";
        foreach ($wpdb->get_results($wpdb->prepare('SELECT hash, dst, st FROM ' . sitr_tbl() . " WHERE lang = %s AND hash IN ($in)", $lang)) as $r) $mem[$r->hash] = [$r->dst, (int) $r->st];
        foreach ($c as $x) if (!isset($mem[$x])) $mem[$x] = null;
    }
    $miss = []; foreach ($h as $x) if (!isset($mem[$x]) || $mem[$x][0] === '') $miss[$x] = $need[$x];
    if ($miss) foreach ((array) apply_filters('sitr_missing', [], $miss, $lang) as $x => $t) if (isset($miss[$x]) && is_string($t) && $t !== '') $mem[$x] = [$t, 1];
}
/**
 * A sentence of a plugin with a number or a name in it: "%s has been added to your basket." is translated once and fits every product.
 * Gives the translation of $src when it was made from $orig, otherwise null. $word translates what stands in the place of %s.
 */
function sitr_fit($src, $orig, $trans, callable $word) {
    static $c = [];
    if (!isset($c[$orig])) {
        $re = '~%(?:(\d+)\$)?[sd]~'; $x = preg_split($re, $orig); preg_match_all($re, $orig, $no); $ok = count($x) > 1 && count($x) < 6 && strlen(implode('', $x)) >= 4 && sitr_has_words(implode(' ', $x));
        $c[$orig] = $ok ? ['~^' . implode('(.{1,200}?)', array_map(function ($y) { return preg_quote($y, '~'); }, $x)) . '$~u', $no[1], ltrim($x[0]) !== '' ? strtok($x[0], ' ') : ''] : [];
    }
    if (!$c[$orig] || strpos($src, '%s') !== false || $c[$orig][2] !== '' && strpos($src, $c[$orig][2]) !== 0 || !preg_match($c[$orig][0], $src, $m)) return null;
    $v = []; foreach ($c[$orig][1] as $i => $n) $v[$n !== '' ? (int) $n : $i + 1] = $word($m[$i + 1]);
    $i = 0; $out = preg_replace_callback('~%(?:(\d+)\$)?[sd]~', function ($z) use (&$i, $v) { $i++; return $v[($z[1] ?? '') !== '' ? (int) $z[1] : $i] ?? $z[0]; }, $trans);
    return sitr_same_tags($src, $out) ? $out : null;
}
/** Remembers texts that were not seen before. Only during the scan: visitors cannot fill the table, and nothing personal of a signed-in person gets into it. */
function sitr_remember(array $need, $lang) {
    global $wpdb; $mem = &$GLOBALS['sitr_mem'][$lang]; $new = [];
    foreach ($need as $h => $s) if (!isset($mem[$h])) $new[$h] = $s;
    foreach (array_chunk($new, 100, true) as $c) {
        $v = [];
        foreach ($c as $h => $s) { $v[] = $wpdb->prepare("(%s,%s,%s,'',0,%s)", $lang, $h, $s, current_time('mysql', true)); $mem[$h] = ['', 0]; }
        $wpdb->query('INSERT IGNORE INTO ' . sitr_tbl() . ' (lang,hash,src,dst,st,upd) VALUES ' . implode(',', $v));
    }
    return count($new);
}
function sitr_get($src, $lang) { $h = md5($src); return isset($GLOBALS['sitr_mem'][$lang][$h]) && $GLOBALS['sitr_mem'][$lang][$h][0] !== '' ? $GLOBALS['sitr_mem'][$lang][$h][0] : null; }
/** One plain text in the current language. For themes and plugins: sitr_t('Next lesson'). */
function sitr_t($s, $lang = null) {
    if ($lang === null) $lang = sitr_lang();
    $n = sitr_norm($s);
    if ($lang === '' || !sitr_has_words($n)) return $s;
    $need = [md5($n) => $n]; sitr_load($need, $lang);
    if (sitr_collecting()) { sitr_remember($need, $lang); $GLOBALS['sitr_extra'][md5($n)] = $n; return $s; } /* the scan sees the original: a translation in the page would be written down as a new text */
    $t = sitr_get($n, $lang);
    return $t === null ? $s : $t;
}
function sitr_collecting() { return !empty($GLOBALS['sitr_collect']); }
/** Saves one translation. $st: 1 - automatic, 2 - checked by a person. An empty text removes it. */
function sitr_save($lang, $src, $dst, $st = 2) {
    global $wpdb; $src = sitr_norm($src); $dst = sitr_norm($dst); $h = md5($src);
    if ($src === '' || !isset(sitr_langs()[$lang])) return 'no language';
    if ($dst !== '' && !sitr_same_tags($src, $dst)) return 'The marks {1} {/1} must be the same as in the original.';
    $wpdb->query($wpdb->prepare('INSERT INTO ' . sitr_tbl() . ' (lang,hash,src,dst,st,upd) VALUES (%s,%s,%s,%s,%d,%s) ON DUPLICATE KEY UPDATE dst = VALUES(dst), st = VALUES(st), upd = VALUES(upd)', $lang, $h, $src, $dst, $dst === '' ? 0 : $st, current_time('mysql', true)));
    unset($GLOBALS['sitr_mem'][$lang][$h]);
    return true;
}
/** Text of a person is never replaced by an automatic one. */
function sitr_is_checked($lang, $src) { global $wpdb; return (int) $wpdb->get_var($wpdb->prepare('SELECT st FROM ' . sitr_tbl() . " WHERE lang = %s AND hash = %s AND dst <> ''", $lang, md5(sitr_norm($src)))) === 2; }
/** Changes translated address parts. The earlier ones are remembered and lead to the new address (301). */
function sitr_set_slugs($lang, array $new) {
    $m = sitr_slugs($lang); $old = (array) get_option('sitr_slugs_old_' . $lang, []);
    $no = [];
    foreach ($new as $a => $b) {
        $a = (string) $a; $b = trim((string) $b); $b = $b === '' ? '' : sitr_slug($b, $lang, 150); if (($m[$a] ?? '') === $b) continue;
        if ($b !== '' && $b !== $a && in_array($b, array_diff_key($m, [$a => 1]), true)) { $no[$a] = $b; continue; } /* taken by another page */
        if (isset($m[$a])) $old[$m[$a]] = $a;
        if ($b === '' || $b === $a) unset($m[$a]); else { $m[$a] = $b; unset($old[$b]); }
    }
    update_option('sitr_slugs_' . $lang, $m); update_option('sitr_slugs_old_' . $lang, $old); sitr_slugs($lang, true);
    return $no;
}
/** {1} is a mark of ours, so braces in a text become ( ). A name such as {vendor_count} stays: a script or a plugin puts a value there. */
function sitr_braces($s) { return strpos($s, '{') === false && strpos($s, '}') === false ? $s : preg_replace_callback('~\{[a-z_][\w.\-]*\}|[{}]~i', function ($m) { return $m[0] === '{' ? '(' : ($m[0] === '}' ? ')' : $m[0]); }, $s); }
function sitr_same_tags($a, $b) {
    preg_match_all('~\{/?\d+/?\}~', $a, $x); preg_match_all('~\{/?\d+/?\}~', $b, $y);
    $p = $x[0]; $q = $y[0]; sort($p); sort($q);
    if ($p !== $q) return false;
    $open = []; /* pairs must be nested correctly */
    foreach ($y[0] as $t) { if (substr($t, -2) === '/}') continue; if ($t[1] === '/') { if (array_pop($open) !== substr($t, 2, -1)) return false; } else $open[] = substr($t, 1, -1); }
    return !$open;
}
/** A sentence with %s or {name} keeps every one of them: a name or a number comes there. */
function sitr_same_places($a, $b) { $re = '~%(?:\d+\$)?[sd](?![\p{L}\d])|\{[a-z_][\w.-]*\}~ui'; if (!preg_match_all($re, $a, $x)) return true; preg_match_all($re, $b, $y); $f = function ($z) { return array_map(function ($i) { return $i[0] === '%' ? substr($i, -1) : $i; }, $z[0]); }; $p = $f($x); $q = $f($y); sort($p); sort($q); return $p === $q; }
/** Every address of the site that can be translated. */
function sitr_paths() {
    $o = ['/' => 1];
    $off = (array) get_option('sitr_types_off', []);
    foreach (get_posts(['post_type' => array_diff(array_keys(array_filter(get_post_types([], 'objects'), 'is_post_type_viewable')), ['attachment', 'elementor_library', 'e-floating-buttons'], $off), 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'has_password' => false]) as $i) $o[sitr_path(get_permalink($i))] = 1;
    foreach (get_taxonomies(['public' => true], 'objects') as $t => $tx) if (array_diff((array) $tx->object_type, $off) && (!in_array($t, ['post_tag', 'category', 'post_format'], true) || get_option('show_on_front') !== 'page')) { $x = get_terms(['taxonomy' => $t, 'hide_empty' => true]); if (!is_wp_error($x)) foreach ($x as $y) $o[sitr_path(get_term_link($y))] = 1; }
    return array_values(array_filter(apply_filters('sitr_paths', array_map('strval', array_keys($o))), function ($p) { return strpos($p, '?') === false && !isset(sitr_own()[$p]) && !sitr_skipped($p); }));
}
/** Forgets pages that no longer exist or have another address, so that they are not in the sitemap. Texts and translations stay. */
function sitr_prune() {
    global $wpdb; $on = array_flip(array_map(function ($p) { return substr($p, 0, 180); }, sitr_paths())); if (count($on) < 2) return 0;
    $n = 0; foreach ($wpdb->get_col('SELECT DISTINCT path FROM ' . sitr_tbl('pages')) as $p) if (!isset($on[$p]) && !isset($on[preg_replace('~page/\d+/$~', '', $p)])) $n += (int) $wpdb->delete(sitr_tbl('pages'), ['path' => $p]);
    return $n;
}
/** The original of a page is the same for every language, so its texts are collected once and copied to the other languages. */
function sitr_spread($from, array $to) {
    global $wpdb; $n = 0;
    foreach ($to as $k) if ($k !== $from) {
        sitr_slug_spread($from, $k);
        $wpdb->query($wpdb->prepare('INSERT IGNORE INTO ' . sitr_tbl() . " (lang,hash,src,dst,st,upd) SELECT %s, hash, src, '', 0, upd FROM " . sitr_tbl() . ' WHERE lang = %s AND st < 9', $k, $from));
        $wpdb->query($wpdb->prepare('INSERT INTO ' . sitr_tbl('pages') . ' (lang,path,words,done,hashes,upd,idx,seo) SELECT %s, path, words, 0, hashes, upd, idx, seo FROM ' . sitr_tbl('pages') . ' AS x WHERE x.lang = %s ON DUPLICATE KEY UPDATE words = VALUES(words), hashes = VALUES(hashes), idx = VALUES(idx), seo = VALUES(seo)', $k, $from)); $n++;
    }
    return $n;
}
/** How much of every page is translated now, from the remembered lists of texts. */
function sitr_recount($lang) {
    sitr_slug_new($lang); global $wpdb; $done = array_flip($wpdb->get_col($wpdb->prepare('SELECT hash FROM ' . sitr_tbl() . " WHERE lang = %s AND dst <> ''", $lang))); $n = 0;
    foreach ($wpdb->get_results($wpdb->prepare('SELECT path, hashes, done FROM ' . sitr_tbl('pages') . ' WHERE lang = %s', $lang)) as $p) {
        $d = 0; foreach ((array) json_decode($p->hashes, true) as $h => $w) if (isset($done[$h])) $d += $w;
        if ($d !== (int) $p->done) { $wpdb->update(sitr_tbl('pages'), ['done' => $d, 'upd' => current_time('mysql', true)], ['lang' => $lang, 'path' => $p->path]); $n++; }
    }
    sitr_mark($lang); do_action('sitr_changed', $lang);
    return $n;
}

require_once SITR_DIR . 'engine.php';
require_once SITR_DIR . 'compat.php';
require_once SITR_DIR . 'front.php';
require_once SITR_DIR . 'forms.php';
require_once SITR_DIR . 'search.php';
require_once SITR_DIR . 'switcher.php';
require_once SITR_DIR . 'help.php';
require_once SITR_DIR . 'auto.php';
require_once SITR_DIR . 'seo.php';
require_once SITR_DIR . 'tools.php';
require_once SITR_DIR . 'translatepress.php';
require_once SITR_DIR . 'move.php';
add_action('plugins_loaded', function () { if (class_exists('WooCommerce')) require_once SITR_DIR . 'woocommerce.php'; });
require_once SITR_DIR . 'admin.php';
require_once SITR_DIR . 'settings.php';
