<?php
/**
 * WooCommerce: the parts of a shop that do not come with the finished page - product variations, the mini cart, and the cart and checkout blocks.
 * Prices, stock, addresses and payment data are never changed.
 */
if (!defined('ABSPATH')) exit;

/** Language of a request made by a script of the page: the page it came from tells it. */
function sitr_from_page() {
    static $r = null; if ($r !== null) return $r;
    $r = ''; $x = wp_parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''));
    if (!$x || strtolower($x['host'] ?? '') !== strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST))) return $r;
    $p = $x['path'] ?? '/'; $b = sitr_base(); if ($b !== '' && strpos($p . '/', $b . '/') === 0) $p = substr($p, strlen($b));
    if (preg_match('~^/(' . SITR_CODE . ')(?:/|$)~', $p, $m) && isset(sitr_langs()[$m[1]]) && (sitr_public($m[1]) || sitr_can())) $r = $m[1];
    return $r;
}
/** A piece of HTML or a plain text in a language. During the scan its texts are collected. */
function sitr_piece($s, $lang) {
    if (!is_string($s) || $lang === '' || trim($s) === '') return $s;
    if (strpos($s, '<') === false) { /* the answer is coded in the same way as the original was, and without a translation nothing changes */
        $plain = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); $t = sitr_t($plain, $lang);
        return $t === $plain ? $s : ($plain !== $s || strpbrk($t, '<>') !== false ? htmlspecialchars($t, ENT_NOQUOTES | ENT_HTML5, 'UTF-8') : $t);
    }
    if (sitr_collecting()) { $p = new Sitr_Page($s, $lang); sitr_load($p->need, $lang); sitr_remember($p->need, $lang); $GLOBALS['sitr_extra'] = $p->need + ($GLOBALS['sitr_extra'] ?? []); }
    return sitr_html($s, $lang);
}

/* ---------- Variations: they are kept in an attribute of the form, or are loaded when there are many ---------- */
add_filter('woocommerce_available_variation', function ($v) {
    $L = sitr_lang() ?: (wp_doing_ajax() || isset($_GET['wc-ajax']) ? sitr_from_page() : '');
    if ($L === '' || !is_array($v)) return $v;
    foreach (['variation_description', 'availability_html'] as $k) if (isset($v[$k])) $v[$k] = sitr_piece($v[$k], $L);
    foreach (['title', 'alt', 'caption'] as $k) if (isset($v['image'][$k])) $v['image'][$k] = sitr_piece($v['image'][$k], $L);
    return $v;
}, 50);

/* ---------- Mini cart ---------- */
add_filter('woocommerce_add_to_cart_fragments', function ($f) {
    $L = sitr_from_page(); if ($L === '' || !is_array($f)) return $f;
    $names = []; /* "Goose patch - Iron-on" is put together from the name of the product and the values of the variation */
    if (function_exists('WC') && WC()->cart) foreach (WC()->cart->get_cart() as $i) if (($p = $i['data'] ?? null) instanceof WC_Product_Variation) {
        $t = sitr_t($p->get_title(), $L); $a = array_map(function ($x) use ($L) { return sitr_t((string) $x, $L); }, array_filter($p->get_variation_attributes()));
        $names[$p->get_name()] = strpos($p->get_name(), ' - ') !== false && $a ? $t . ' - ' . implode(', ', $a) : $t;
    }
    foreach ($f as $k => $h) if (is_string($h)) { $h = sitr_piece($h, $L); foreach ($names as $o => $t) $h = str_replace([$o, esc_html($o)], esc_html($t), $h); $f[$k] = $h; }
    return $f;
}, 99);

/* ---------- Cart and checkout blocks ---------- */
/** Only these fields hold texts of the shop. What the customer typed (addresses, notes) is not touched. */
function sitr_store_walk(&$v, $lang) {
    foreach ($v as $k => &$x) {
        if (in_array($k, ['billing_address', 'shipping_address', 'customer_note', 'destination', 'payment_result', 'coupons', 'extensions'], true)) continue;
        if (is_object($x)) { $o = get_object_vars($x); if ($o) { sitr_store_walk($o, $lang); $x = (object) $o; } continue; }
        if (is_array($x)) { sitr_store_walk($x, $lang); continue; }
        if (!is_string($x) || $x === '') continue;
        if (in_array($k, ['name', 'short_description', 'description', 'attribute', 'value', 'variation', 'alt', 'delivery_time', 'low_stock_text'], true)) $x = sitr_piece($x, $lang);
        elseif ($k === 'permalink') $x = sitr_url($x, $lang);
    }
}
/* Runs for requests of the blocks and also when WooCommerce prints the cart into the page beforehand */
foreach (['rest_request_after_callbacks', 'woocommerce_hydration_request_after_callbacks'] as $f) add_filter($f, function ($r, $h, $q) {
    if (!$r instanceof WP_REST_Response || $r->is_error() || strpos($q->get_route(), '/wc/store/') !== 0) return $r;
    $L = sitr_lang() ?: sitr_from_page(); $d = $r->get_data(); if ($L === '' || !is_array($d)) return $r;
    sitr_store_walk($d, $L); $r->set_data($d);
    return $r;
}, 20, 3);
/* Words of the blocks themselves: the official language pack of WooCommerce, when it is installed (Dashboard > Updates installs it for every language of the site) */
add_filter('load_script_translation_file', function ($f, $handle, $domain) {
    $L = sitr_lang(); if ($L === '' || !is_string($f)) return $f;
    $to = sitr_langs()[$L]['locale']; $base = basename($f); $new = dirname($f) . '/' . preg_replace('~^(' . preg_quote((string) $domain, '~') . '-)?' . preg_quote(determine_locale(), '~') . '-~', '${1}' . $to . '-', $base);
    if (is_readable($new)) return $new;
    $alt = WP_LANG_DIR . '/plugins/' . basename($new); return is_readable($alt) ? $alt : $f;
}, 20, 3);

/* The language in which the order was made */
add_action('woocommerce_checkout_create_order', function ($o) { $L = sitr_lang() ?: sitr_from_page(); if ($L !== '') $o->update_meta_data('_sitr_lang', $L); });
add_action('woocommerce_store_api_checkout_update_order_meta', function ($o) { $L = sitr_from_page(); if ($L !== '') $o->update_meta_data('_sitr_lang', $L); });
/* After the payment the customer comes back to the same language */
foreach (['woocommerce_get_checkout_order_received_url', 'woocommerce_get_return_url', 'woocommerce_get_checkout_payment_url', 'woocommerce_get_cancel_order_url_raw'] as $f) add_filter($f, function ($u, $o = null) {
    $L = $o instanceof WC_Order ? (string) $o->get_meta('_sitr_lang') : '';
    return $L !== '' && is_string($u) && isset(sitr_langs()[$L]) && sitr_public($L) ? sitr_url($u, $L) : $u;
}, 50, 2);
