<?php
/**
 * For sites that move from TranslatePress and have their own code that talks to it.
 * Off by default. Turn it on in wp-config.php: define('SITR_TRP_COMPAT', true);
 * Does nothing while TranslatePress is active. It answers only the calls below; it is not a copy of TranslatePress.
 */
if (!defined('ABSPATH')) exit;
if (!defined('SITR_TRP_COMPAT') || !SITR_TRP_COMPAT || sitr_resting()) return;

/** Locale of this request, as TranslatePress gives it. */
$GLOBALS['TRP_LANGUAGE'] = sitr_lang() !== '' ? sitr_langs()[sitr_lang()]['locale'] : sitr_source_locale();

/* Requests of the page's scripts (cart, checkout) speak the language of that page */
function sitr_compat_lang() { return sitr_lang() ?: ((wp_doing_ajax() || isset($_GET['wc-ajax']) || defined('REST_REQUEST') && REST_REQUEST) && function_exists('sitr_from_page') ? sitr_from_page() : ''); }
add_action('init', function () { if (($L = sitr_compat_lang()) !== '') $GLOBALS['TRP_LANGUAGE'] = sitr_langs()[$L]['locale']; }, PHP_INT_MIN);
function sitr_trp_compat_settings() {
    $src = sitr_source_locale(); $all = [$src]; $pub = [$src]; $slug = [$src => sitr_prefix() ?: sitr_source()];
    foreach (sitr_langs() as $k => $l) { $all[] = $l['locale']; $slug[$l['locale']] = $k; if (sitr_public($k)) $pub[] = $l['locale']; }
    $s = get_option('trp_settings', []); /* the languages are ours, everything else as it was */
    return array_merge(is_array($s) ? $s : [], ['default-language' => $src, 'translation-languages' => $all, 'publish-languages' => $pub, 'url-slugs' => $slug]);
}
/** Address of a page in a language given by its locale. A page that visitors cannot see in that language keeps the original address. */
function sitr_trp_compat_url($locale = null, $url = null) {
    if (!$locale) $locale = $GLOBALS['TRP_LANGUAGE'];
    if (!$url) $url = sitr_address(sitr_path(), '') . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
    $x = wp_parse_url($url); $home = wp_parse_url(home_url());
    if (!$x || isset($x['host']) && strtolower($x['host']) !== strtolower($home['host'] ?? '')) return $url;
    $p = $x['path'] ?? '/'; $b = sitr_base();
    if ($b !== '' && strpos($p . '/', $b . '/') === 0) $p = substr($p, strlen($b));
    $p = sitr_bare($b . $p); if ($b !== '') $p = substr($p, strlen($b));
    if ($p === '') $p = '/';
    if ($p[0] === '/' && preg_match('~^/(' . SITR_CODE . ')(/.*)?$~', $p, $m) && isset(sitr_langs()[$m[1]])) $p = sitr_slug_path(($m[2] ?? '') !== '' ? $m[2] : '/', $m[1], true);
    $orig = sitr_address($p, '') . (isset($x['query']) ? '?' . $x['query'] : '') . (isset($x['fragment']) ? '#' . $x['fragment'] : '');
    foreach (sitr_langs() as $k => $l) if ($l['locale'] === $locale) return sitr_url(sitr_bare($orig), $k);
    return $orig;
}

/* With TranslatePress get_locale() gave the language of the page. Here it stays the original one, because plugins must go on speaking the language that is translated.
   Only the site's own code (snippets, the theme's functions, mu-plugins) gets the language of the page when it asks. */
add_filter('locale', function ($l) {
    if (!did_action('init') || ($L = sitr_compat_lang()) === '') return $l;
    foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 8) as $c) {
        $n = $c['function'] ?? ''; $f = wp_normalize_path($c['file'] ?? '');
        if (strpos($n, 'textdomain') !== false || in_array($n, ['translate', 'number_format_i18n'], true)) return $l;
        if ($f === '' || strpos($f, '/wp-includes/') !== false || strpos($f, wp_normalize_path(SITR_DIR)) === 0) continue;
        return strpos($f, "eval()'d code") !== false || preg_match('~/(?:themes/[^/]+/functions\.php|mu-plugins/)~', $f) ? sitr_langs()[$L]['locale'] : $l;
    }
    return $l;
}, 98);

/* The address as the visitor typed it, /de/..., was seen on "init" with TranslatePress, and redirects from old addresses often work there. */
add_action('init', function () { if (sitr_lang() !== '' && empty($GLOBALS['sitr_scan']) && isset($GLOBALS['sitr_uri'])) { $GLOBALS['sitr_uri_ours'] = $_SERVER['REQUEST_URI']; $_SERVER['REQUEST_URI'] = $GLOBALS['sitr_uri']; } }, PHP_INT_MIN);
add_action('init', function () { if (isset($GLOBALS['sitr_uri_ours'])) { $_SERVER['REQUEST_URI'] = $GLOBALS['sitr_uri_ours']; unset($GLOBALS['sitr_uri_ours']); } }, PHP_INT_MAX);

/* The class appears only when some code asks for it. On the Plugins screen and in WP-CLI it never does, so that TranslatePress can be activated again. */
if (!(defined('WP_CLI') && WP_CLI) && !(is_admin() && in_array($GLOBALS['pagenow'] ?? '', ['plugins.php', 'plugin-install.php', 'update.php'], true)) && !wp_doing_ajax()) {
    spl_autoload_register(function ($c) { if (strcasecmp($c, 'TRP_Translate_Press') === 0) require_once SITR_DIR . 'compat-class.php'; });
}

/* Code that corrects the finished page. This buffer is outside of ours, so it gets the translated page. */
add_action('template_redirect', function () {
    if (is_feed() || is_robots() || is_embed()) return;
    ob_start(function ($html) { return apply_filters('trp_translated_html', $html, $GLOBALS['TRP_LANGUAGE'], $GLOBALS['TRP_LANGUAGE'], false); });
}, -1);
