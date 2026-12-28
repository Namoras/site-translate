<?php
/**
 * WooCommerce: the parts of a shop that do not come with the finished page - product variations, the mini cart, and the cart and checkout blocks.
 * Prices, stock, addresses and payment data are never changed.
 */
if (!defined('ABSPATH')) exit;

/* ---------- Variations: they are kept in an attribute of the form, or are loaded when there are many ---------- */
add_filter('woocommerce_available_variation', function ($v) {
    $L = sitr_lang() ?: (wp_doing_ajax() || isset($_GET['wc-ajax']) ? sitr_from_page() : '');
    if ($L === '' || !is_array($v)) return $v;
    foreach (['variation_description', 'availability_html', 'price_html'] as $k) if (isset($v[$k])) $v[$k] = sitr_piece($v[$k], $L);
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
    if (isset($v['currency_code'], $v['currency_decimal_separator'], $v['currency_thousand_separator']) && $v['currency_decimal_separator'] === '.' && get_option('sitr_numbers', 1) && sitr_source() === 'en' && ($st = sitr_number_style($lang))) { /* the blocks write the prices themselves */
        $v['currency_decimal_separator'] = ','; $v['currency_thousand_separator'] = $st[0];
        if ($v['currency_code'] === 'EUR' && $st[1] !== 'nl' && ($v['currency_suffix'] ?? '') === '') { $v['currency_suffix'] = "\u{A0}" . trim((string) $v['currency_prefix']); $v['currency_prefix'] = ''; }
    }
    foreach ($v as $k => &$x) {
        if (in_array($k, ['billing_address', 'shipping_address', 'customer_note', 'destination', 'payment_result', 'coupons', 'extensions'], true)) continue;
        if ($k === 'item_data') { $x = json_decode(wp_json_encode($x), true); if (is_array($x)) foreach ($x as &$i) foreach (['name', 'key'] as $n) if (!empty($i[$n]) && is_string($i[$n])) $i[$n] = sitr_piece($i[$n], $lang); unset($i); continue; } /* the value may be typed by the customer: a name on a patch */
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

/* ---------- The cart and the checkout without blocks, and messages ---------- */
/** Language of this request: of the page, or of the page that a script works for. */
function sitr_shop_lang() { return sitr_lang() ?: (wp_doing_ajax() || isset($_GET['wc-ajax']) ? sitr_from_page() : ''); }
/* Sentences with a name or a number in them. They are looked for only where the shop speaks with one customer: other pages are scanned whole. */
add_filter('sitr_missing', function ($o, $miss, $L) {
    static $all = [], $deep = 0;
    if ($deep > 1 || !(wp_doing_ajax() || isset($_GET['wc-ajax']) || !empty($GLOBALS['sitr_notice']) || !empty(end($GLOBALS['sitr_mail'])) || did_action('wp') && (sitr_always(sitr_path()) || is_search()))) return $o;
    if (!isset($all[$L])) { global $wpdb; $all[$L] = $wpdb->get_results($wpdb->prepare('SELECT src, dst FROM ' . sitr_tbl() . " WHERE lang = %s AND dst <> '' AND INSTR(src, %s) > 0", $L, '%')); usort($all[$L], function ($a, $b) { return strlen($b->src) - strlen($a->src); }); /* the most exact one first */ }
    $word = function ($y) use ($L) { if (strpos($y, '{') === false && ($t = sitr_shop_word(trim($y), $L)) !== trim($y)) return str_replace(trim($y), $t, $y); return preg_match('~^([\s"“”„«»\'‘’(]*(?:\{\d+\})?[\s"“”„«»\'‘’(]*)(.+?)([\s"“”„«»\'‘’):*]*(?:\{/\d+\})?[\s"“”„«»\'‘’):*]*)$~u', $y, $m) ? $m[1] . sitr_shop_word($m[2], $L) . $m[3] : $y; };
    $deep++; foreach ($miss as $h => $s) if (sitr_has_words($s)) foreach ($all[$L] as $r) if (($t = sitr_fit($s, $r->src, $r->dst, $word)) !== null) { $o[$h] = $t; break; }
    foreach ($miss as $h => $s) if (!isset($o[$h]) && strpos($s, '{') === false && sitr_has_words($s) && ($t = $word($s)) !== $s) $o[$h] = $t;
    /* "Order notes {1}(optional){/1}": put together from its pieces when they are translated; a short word such as "optional" may be the same in both languages */
    foreach ($miss as $h => $s) if (!isset($o[$h]) && strpos($s, '{') !== false) {
        $t = ''; $yes = $no = 0; foreach (preg_split('~(\{/?\d+/?\})~', $s, -1, PREG_SPLIT_DELIM_CAPTURE) as $x) { if ($x === '' || $x[0] === '{' || !sitr_has_words($x)) { $t .= $x; continue; } $y = $word($x); if ($y === $x && preg_match('~^([\s/›»|·]*)(.*?)([\s/›»|·]*)$~su', $x, $c)) { /* " / Search results for “cat”" in the path of a page */
                $y = $word($c[2]); if ($y === $c[2]) foreach ($all[$L] as $r) if (($q = sitr_fit($c[2], $r->src, $r->dst, $word)) !== null) { $y = $q; break; }
                $y = $c[1] . $y . $c[3];
            }
            if ($y === $x) $no += strlen($x); else $yes += strlen($x); $t .= $y; }
        if ($yes > $no && ($no < 15 || $yes > 4 * $no) && sitr_same_tags($s, $t)) $o[$h] = $t;
    }
    $deep--; return $o;
}, 10, 3);
/** What the customer typed for the products in the cart ("NOAH" on a garland): it is never translated, even when the site has the same word. The values of a variation belong to the shop. */
function sitr_typed() {
    static $l = null; if ($l !== null) return $l;
    if (!function_exists('WC') || !WC()->cart || !did_action('woocommerce_cart_loaded_from_session')) return [];
    $l = []; foreach (WC()->cart->get_cart() as $i) { unset($i['data'], $i['variation'], $i['key'], $i['data_hash']); array_walk_recursive($i, function ($v) use (&$l) { if (is_string($v) && trim($v) !== '' && !is_numeric($v)) $l[trim($v)] = 1; }); }
    return $l = (array) apply_filters('sitr_typed', $l); /* [text => 1]: a plugin that keeps the text in pieces adds the whole one */
}
/** A name inside a sentence; "Goose patch - Iron-on" is the name of the product and of the variation. */
function sitr_shop_word($s, $L) {
    $one = function ($x) use ($L) { if (isset(sitr_typed()[trim($x)])) return $x; $t = sitr_t($x, $L); if ($t !== $x) return $t; $y = html_entity_decode(wptexturize($x), ENT_QUOTES | ENT_HTML5, 'UTF-8'); /* pages show “I’m”, a cart shows "I'm" */ $t = $y !== $x ? sitr_t($y, $L) : $x; return $t !== $y ? $t : $x; };
    $t = $one($s); if ($t !== $s) return $t;
    foreach ([' - ', ' – '] as $d) if (($i = strrpos($s, $d)) !== false && ($a = $one(substr($s, 0, $i))) !== substr($s, 0, $i)) return $a . $d . implode(', ', array_map($one, explode(', ', substr($s, $i + strlen($d)))));
    return $s;
}
foreach (['error', 'success', 'notice'] as $f) add_filter('woocommerce_add_' . $f, function ($x) { $L = sitr_shop_lang(); if ($L === '' || !is_string($x)) return $x; $GLOBALS['sitr_notice'] = 1; $x = sitr_piece($x, $L); unset($GLOBALS['sitr_notice']); return $x; }, 99);
/* The browser keeps the small cart of the header: every language its own, or the Polish page gets the German one with links to the German cart */
foreach (['fragment_name', 'hash_key'] as $f) add_filter('woocommerce_cart_' . $f, function ($x) { $L = sitr_lang(); return $L !== '' ? $x . '_' . $L : $x; });
add_filter('woocommerce_update_order_review_fragments', function ($f) { $L = sitr_shop_lang(); if ($L !== '' && is_array($f)) foreach ($f as $k => $h) $f[$k] = sitr_piece($h, $L); return $f; }, 99);
add_filter('gettext_woocommerce', function ($t, $s) { return $s === 'The following problems were found:' && ($L = sitr_shop_lang()) !== '' ? sitr_t($t, $L) : $t; }, 99, 2);
/* Names of the address fields: a script changes them for every country */
foreach (['', '_default'] as $f) add_filter('woocommerce_get_country_locale' . $f, function ($c) {
    $L = sitr_lang(); if ($L === '' || !is_array($c)) return $c;
    $need = []; array_walk_recursive($c, function ($x, $k) use (&$need) { if (in_array($k, ['label', 'placeholder'], true) && is_string($x) && $x !== '') $need[md5(sitr_norm($x))] = sitr_norm($x); });
    sitr_load($need, $L); if (sitr_collecting()) sitr_remember($need, $L);
    array_walk_recursive($c, function (&$x, $k) use ($L) { if (in_array($k, ['label', 'placeholder'], true) && is_string($x)) $x = sitr_t($x, $L); });
    return $c;
}, 99);
/* Words that the scripts of WooCommerce show by themselves: "Please select some product options" */
add_filter('woocommerce_get_script_data', function ($d) { $L = sitr_lang(); if ($L !== '' && is_array($d)) foreach ($d as $k => $x) if (is_string($x) && strpos((string) $k, 'i18n') === 0) $d[$k] = sitr_piece($x, $L); return $d; }, 99);
/* The window of the bank or of Stripe opens in the language of the page: plugins of payments ask WordPress for it. Everything else goes on in the original language. */
add_filter('locale', function ($l) {
    static $dirs = null, $in = false; if ($in || !function_exists('WC') || !did_action('wp_loaded')) return $l;
    $in = true; $L = sitr_shop_lang() ?: (defined('REST_REQUEST') && REST_REQUEST ? sitr_from_page() : ''); if ($L === '' || !isset(sitr_langs()[$L])) { $in = false; return $l; }
    if ($dirs === null && WC()->payment_gateways) { $dirs = []; foreach (WC()->payment_gateways->payment_gateways as $g) { $f = wp_normalize_path((string) (new ReflectionClass($g))->getFileName()); if (preg_match('~^' . preg_quote(wp_normalize_path(WP_PLUGIN_DIR), '~') . '/([^/]+)/~', $f, $m) && $m[1] !== 'woocommerce') $dirs[$m[1]] = 1; } }
    $in = false; if (!$dirs) return $l;
    foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 12) as $c) {
        if (strpos($c['function'] ?? '', 'textdomain') !== false || in_array($c['function'] ?? '', ['translate', '__', '_x', '_n', 'esc_html__', 'esc_attr__'], true)) return $l;
        if (!empty($c['file']) && preg_match('~/plugins/([^/]+)/~', wp_normalize_path($c['file']), $m) && $m[1] !== 'site-translate' && $m[1] !== basename(untrailingslashit(SITR_DIR))) return isset($dirs[$m[1]]) ? sitr_langs()[$L]['locale'] : $l;
    }
    return $l;
}, 99);
/* An empty cart has few texts, so the scan of the cart and of the checkout puts one product into it. Nothing is saved: it lives only while this page is made. */
add_action('template_redirect', function () {
    if (!sitr_collecting() || !function_exists('is_cart') || !(is_cart() || is_checkout()) || is_wc_endpoint_url() || !WC()->cart || !WC()->cart->is_empty()) return;
    add_filter('woocommerce_set_cookie_enabled', '__return_false', 99); remove_action('shutdown', [WC()->session, 'save_data'], 20);
    foreach (['simple', 'variable'] as $t) foreach (wc_get_products(['type' => $t, 'status' => 'publish', 'stock_status' => 'instock', 'limit' => 5]) as $p) {
        $v = 0; $a = []; if ($t === 'variable') { $c = $p->get_available_variations('objects'); if (!$c) continue; $v = $c[0]->get_id(); $a = $c[0]->get_variation_attributes(); foreach ($a as $n => $x) if ($x === '') { $y = $p->get_variation_attributes(); foreach ($y as $yn => $yv) if ('attribute_' . sanitize_title($yn) === $n) $a[$n] = reset($yv); } }
        elseif (!$p->is_purchasable()) continue;
        try { if (WC()->cart->add_to_cart($p->get_id(), 1, $v, $a)) { wc_clear_notices(); return; } } catch (Throwable $e) {}
        if (!isset($any)) $any = $v ? wc_get_product($v) : $p;
    }
    wc_clear_notices();
    /* Every product needs something from the customer, a name for example: a plain sample stands in the cart in its place */
    if (isset($any) && $any) try { WC()->cart->cart_contents = ['sitr' => ['key' => 'sitr', 'product_id' => $any->get_parent_id() ?: $any->get_id(), 'variation_id' => $any->get_parent_id() ? $any->get_id() : 0, 'variation' => [], 'quantity' => 1, 'data' => $any, 'data_hash' => wc_get_cart_item_data_hash($any)]]; WC()->cart->calculate_totals(); wc_clear_notices(); } catch (Throwable $e) { WC()->cart->cart_contents = []; }
}, 1);
/* Sentences that a visitor sees only after buying or pressing something: the page "Order received" and the messages. The scan of the checkout writes them down. */
function sitr_shop_sentences() {
    $o = []; foreach (['Order received', 'Thank you. Your order has been received.', 'Order number:', 'Date:', 'Total:', 'Email:', 'Payment method:', 'Order details', 'Product', 'Total', 'Subtotal:', 'Subtotal', 'Shipping:', 'Discount:', 'Tax:', 'Note:', 'Billing address', 'Shipping address', 'Order again', 'View cart', 'Checkout', 'Undo?', 'Cart updated.', 'Coupon code applied successfully.', 'Coupon has been removed.', 'Your cart is currently empty.', 'Return to shop', 'Shipping to %s.', 'Remove %s from cart', '%s quantity', 'Please choose product options…',
        '%s removed.', '%s is a required field.', '%s has been added to your cart.', 'Sorry, this product cannot be purchased.', 'You cannot add another "%s" to your cart.', 'Please read and accept the terms and conditions to proceed with your order.', 'Invalid payment method.', 'Unfortunately your order cannot be processed as the originating bank/merchant has declined your transaction. Please attempt your purchase again.', 'Pay'] as $s) $o[] = translate($s, 'woocommerce'); // phpcs:ignore WordPress.WP.I18n
    $o[] = _n('%s has been added to your cart.', '%s have been added to your cart.', 2, 'woocommerce'); foreach (['Billing %s', 'Shipping %s'] as $s) $o[] = _x($s, 'checkout-validation', 'woocommerce'); // phpcs:ignore WordPress.WP.I18n
    if (WC()->payment_gateways()) foreach (WC()->payment_gateways()->payment_gateways() as $g) if ($g->enabled === 'yes' && !empty($g->instructions) && is_string($g->instructions)) $o[] = wp_strip_all_tags($g->instructions);
    return (array) apply_filters('sitr_shop_sentences', array_unique(array_merge($o, (array) get_option('sitr_labels', []))));
}
add_action('template_redirect', function () { if (sitr_collecting() && function_exists('is_checkout') && is_checkout()) foreach (sitr_shop_sentences() as $s) { $n = sitr_norm($s); if (sitr_has_words($n)) $GLOBALS['sitr_extra'][md5($n)] = $n; } }, 2);

/* The way through the shop stays in the language: links that scripts use, and redirects between the cart, the checkout and the account */
foreach (['woocommerce_get_cart_url', 'woocommerce_get_checkout_url'] as $f) add_filter($f, function ($u) { $L = is_admin() && !wp_doing_ajax() ? '' : sitr_shop_lang(); return $L !== '' && is_string($u) && sitr_open($L) ? sitr_url($u, $L) : $u; }, 99);
add_filter('wp_redirect', function ($u) {
    $L = is_admin() && !wp_doing_ajax() || !is_string($u) ? '' : sitr_shop_lang(); if ($L === '' || !sitr_open($L)) return $u;
    $p = (string) wp_parse_url($u, PHP_URL_PATH); $b = sitr_base(); if ($b !== '' && strpos($p, $b . '/') === 0) $p = substr($p, strlen($b));
    return $p !== '' && sitr_always(trailingslashit($p)) ? sitr_url($u, $L) : $u;
}, 99);

/* The same for the cart and checkout blocks: their scripts take the links and the way of writing prices from wcSettings, which is printed with priority 1 */
add_action('wp_print_footer_scripts', function () {
    $L = sitr_lang(); if ($L === '' || !sitr_open($L) || !wp_script_is('wc-settings', 'enqueued')) return;
    $u = $id = []; foreach (['myaccount', 'shop', 'cart', 'checkout', 'privacy', 'terms'] as $k) {
        $p = $k === 'privacy' ? (int) get_option('wp_page_for_privacy_policy') : ($k === 'terms' ? (int) wc_terms_and_conditions_page_id() : (int) wc_get_page_id($k));
        if ($p > 0 && ($x = get_permalink($p))) $u[$k] = $id['page-' . $p] = sitr_url($x, $L);
    }
    $c = null; if (get_option('sitr_numbers', 1) && sitr_source() === 'en' && ($st = sitr_number_style($L)) && wc_get_price_decimal_separator() === '.') $c = [$st[0], $st[1] !== 'nl' && get_woocommerce_currency() === 'EUR' ? 1 : 0];
    wp_add_inline_script('wc-settings', '(function(s,u,i,c){if(!s)return;var k;for(k in u)if(s.storePages&&s.storePages[k]&&s.storePages[k].permalink)s.storePages[k].permalink=u[k];for(k in i)if(s[k])s[k]=i[k];if(c&&s.currency){s.currency.decimalSeparator=",";s.currency.thousandSeparator=c[0];if(c[1]){s.currency.symbolPosition="right_space";s.currency.priceFormat="%2$s\u00a0%1$s"}}})(window.wcSettings,' . wp_json_encode($u, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ',' . wp_json_encode((object) $id, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ',' . wp_json_encode($c) . ');', 'before');
}, 2);

/* The language in which the order was made */
add_action('woocommerce_checkout_create_order', function ($o) { $L = sitr_lang() ?: sitr_from_page(); if ($L !== '') $o->update_meta_data('_sitr_lang', $L); });
add_action('woocommerce_store_api_checkout_update_order_meta', function ($o) { $L = sitr_from_page(); if ($L !== '') $o->update_meta_data('_sitr_lang', $L); });
/* After the payment the customer comes back to the same language */
foreach (['woocommerce_get_checkout_order_received_url', 'woocommerce_get_return_url', 'woocommerce_get_checkout_payment_url', 'woocommerce_get_cancel_order_url_raw'] as $f) add_filter($f, function ($u, $o = null) {
    $L = $o instanceof WC_Order ? (string) $o->get_meta('_sitr_lang') : '';
    return $L !== '' && is_string($u) && isset(sitr_langs()[$L]) && sitr_public($L) ? sitr_url($u, $L) : $u;
}, 50, 2);

/* ---------- Names of the products in an order: on the page of the order and in e-mails ---------- */
/** Language of the e-mail that is being sent now, otherwise of the page. */
function sitr_order_lang() { return $GLOBALS['sitr_mail'] ? end($GLOBALS['sitr_mail']) : sitr_lang(); } /* the letter to the shop itself is in the original, also when the order came from /de/ */
$GLOBALS['sitr_mail'] = [];
add_filter('woocommerce_order_item_name', function ($h, $item) {
    $L = sitr_order_lang(); if ($L === '' || !is_string($h) || !$item instanceof WC_Order_Item_Product) return $h;
    $name = $item->get_name(); $p = $item->get_product(); $t = sitr_t($name, $L);
    if ($t === $name && $p instanceof WC_Product_Variation) { /* "Goose patch - Iron-on" is put together from two texts */
        $title = $p->get_title(); if ($title === '' || strpos($name, $title) !== 0) return $h;
        $rest = substr($name, strlen($title)); $t = sitr_t($title, $L);
        foreach (array_filter($p->get_variation_attributes()) as $k => $a) { /* an attribute of the shop (pa_color) has "white" there and "White" in the name */
            $tax = preg_replace('~^attribute_~', '', (string) $k); if (taxonomy_exists($tax) && ($x = get_term_by('slug', $a, $tax))) $a = $x->name;
            $rest = str_replace((string) $a, sitr_t((string) $a, $L), $rest);
        }
        $t .= $rest;
    }
    if ($t === $name) return $h;
    if (strpos($name, '<') !== false && strpos($h, $name) !== false) return str_replace($name, wp_kses_post($t), $h); /* some themes put "<span> - </span>" between the product and its colour, and WooCommerce shows it as a tag */
    return str_replace([$name, esc_html($name)], esc_html($t), $h);
}, 20, 2);
add_filter('woocommerce_order_item_display_meta_key', function ($x) { $L = sitr_order_lang(); return $L === '' ? $x : sitr_piece($x, $L); }, 20);
/* A value is translated only when the shop wrote it: the values of a variation. Everything else may be typed by the customer, "Rose" on a patch, and stays exactly so. */
add_filter('woocommerce_order_item_display_meta_value', function ($x, $meta = null, $item = null) {
    $L = sitr_order_lang(); if ($L === '' || !is_string($x)) return $x; $k = is_object($meta) ? (string) $meta->key : '';
    $p = $item instanceof WC_Order_Item_Product ? $item->get_product() : null;
    $own = strpos($k, 'pa_') === 0 || $p instanceof WC_Product_Variation && isset($p->get_attributes()[sanitize_title($k)]);
    if (apply_filters('sitr_translate_item_value', $own, $k, $x)) return sitr_piece($x, $L);
    if (end($GLOBALS['sitr_mail'])) foreach (preg_split('~\R~u', wp_strip_all_tags($x)) as $y) if (trim($y) !== '') $GLOBALS['sitr_typed'][trim($y)] = 1; /* templates of e-mails take the mark below away, see sitr_mail_typed() */
    return '<span class="notranslate">' . $x . '</span>';
}, 20, 3);
/** Marks again what the customer typed, "Name: Rose", before the whole e-mail is translated. */
function sitr_mail_typed($h) {
    foreach (array_keys($GLOBALS['sitr_typed'] ?? []) as $x) foreach (array_unique([(string) $x, esc_html((string) $x)]) as $y) $h = preg_replace('~((?::|<br\s*/?>)(?:\s|&nbsp;|<(?!span class="notranslate")[^>]*>)*)' . preg_quote($y, '~') . '(?=\s*<)~u', '$1<span class="notranslate">' . strtr($y, ['\\' => '\\\\', '$' => '\\$']) . '</span>', $h) ?? $h;
    return $h;
}
/** "Name on the patch", "Uploaded file": a field that another plugin adds to a product is seen only in a cart with that product, which a scan does not have. Only the name of the field is remembered, never what the customer typed; it is collected with the next "Collect texts". */
function sitr_field($k, $v) {
    $k = sitr_norm(wp_strip_all_tags($k)); if (!sitr_has_words($k) || mb_strlen($k) > 60 || preg_match('~[\d@{}]|://~', $k) || $k === sitr_norm(wp_strip_all_tags($v))) return;
    $l = (array) get_option('sitr_labels', []); if (in_array($k, $l, true) || count($l) >= 100) return;
    $l[] = $k; update_option('sitr_labels', $l);
}
$sitr_own_values = [];
add_filter('woocommerce_get_item_data', function ($d) use (&$sitr_own_values) { $sitr_own_values = is_array($d) ? $d : []; return $d; }, PHP_INT_MIN);
add_filter('woocommerce_get_item_data', function ($d) use (&$sitr_own_values) {
    if (!is_array($d)) return $d; foreach ($d as $x) if (is_array($x) && !in_array($x, $sitr_own_values, true)) sitr_field((string) ($x['key'] ?? $x['name'] ?? ''), (string) (is_scalar($x['value'] ?? '') ? $x['value'] ?? '' : ''));
    if (sitr_shop_lang() === '') return $d;
    foreach ($d as $i => $x) if (is_array($x) && !in_array($x, $sitr_own_values, true)) { $v = !empty($x['display']) ? $x['display'] : ($x['value'] ?? ''); $k = (string) ($x['key'] ?? $x['name'] ?? ''); if (is_scalar($v) && (string) $v !== '' && !apply_filters('sitr_translate_item_value', false, $k, (string) $v)) $d[$i]['display'] = '<span class="notranslate">' . $v . '</span>'; }
    return $d;
}, PHP_INT_MAX);

add_filter('woocommerce_order_shipping_method', function ($x) { $L = sitr_order_lang(); return $L === '' || !is_string($x) ? $x : implode(', ', array_map(function ($n) use ($L) { return sitr_piece($n, $L); }, explode(', ', $x))); }, 20);

/* ---------- E-mails to the customer, in the language of the order ---------- */
/** The language is needed before WooCommerce gives the order to the e-mail, so it is taken from what trigger() was called with. */
function sitr_mail_lang($email) {
    $o = null; if (!sitr_on('mail')) return '';
    foreach (debug_backtrace(0, 10) as $c) if (($c['function'] ?? '') === 'trigger' && !empty($c['args'])) {
        foreach ($c['args'] as $a) { if (is_array($a)) $a = $a['order_id'] ?? null; if ($a instanceof WC_Order) $o = $a; elseif (!$o && is_numeric($a) && $a > 0) $o = wc_get_order((int) $a) ?: null; }
        break;
    }
    return sitr_lang_of($o);
}
/** The language in which an order was made; orders older than the move have the mark of TranslatePress. */
function sitr_lang_of($o) {
    if ($o instanceof WC_Order_Refund) $o = wc_get_order($o->get_parent_id()); if (!$o instanceof WC_Order) return '';
    $L = (string) $o->get_meta('_sitr_lang'); if ($L === '' && ($x = (string) $o->get_meta('trp_language')) !== '') foreach (sitr_langs() as $k => $l) if ($l['locale'] === $x) $L = $k;
    return isset(sitr_langs()[$L]) && sitr_public($L) ? $L : '';
}
/* An invoice (PDF Invoices & Packing Slips) is made again every time somebody opens it: from the administration it must be the same as the one that the customer got. */
add_action('wpo_wcpdf_before_html', function ($type, $doc = null) {
    $L = !sitr_resting() && sitr_on('mail') && is_object($doc) && !empty($doc->order) ? sitr_lang_of($doc->order) : null; $in = $GLOBALS['sitr_mail'];
    if ($L === null || $in && end($in) === $L || !$in && $L === '' && in_array((string) get_option('sitr_source_locale', ''), ['', get_locale()], true)) { $GLOBALS['sitr_doc'][] = null; return; }
    $GLOBALS['sitr_doc'][] = sitr_speak($L);
}, 1, 2);
add_action('wpo_wcpdf_after_html', function () { $x = array_pop($GLOBALS['sitr_doc']); if ($x) sitr_speak_end($x); }, 99);
/** Everything that is written now is in this language, '' is the original, until sitr_speak_end(). The original may be another language than the one of the administration. Gives what the end needs. */
function sitr_speak($L) {
    $was = $GLOBALS['sitr_mail_site'] ?? null; unset($GLOBALS['sitr_mail_site']);
    /* the words of WooCommerce come from its official language pack; when it is not installed, they stay in the original language */
    $loc = $L === '' ? sitr_source_locale() : sitr_langs()[$L]['locale']; $ok = switch_to_locale($loc);
    if (!$ok && $L !== '' && determine_locale() !== $loc) $ok = switch_to_locale(sitr_source_locale()); /* no language pack: the words of the original are translated afterwards, those of the administration would not be */
    /* before the mark: with it WordPress would think that nothing has to be switched */
    $GLOBALS['sitr_mail'][] = $L; if ($L === '') $GLOBALS['sitr_mail_site'] = 1;
    if ($ok) { add_filter('plugin_locale', 'get_locale'); WC()->load_plugin_textdomain(); }
    return [$ok, $was];
}
function sitr_speak_end($x) {
    array_pop($GLOBALS['sitr_mail']); unset($GLOBALS['sitr_mail_site']);
    if ($x[0]) { restore_previous_locale(); if (!$GLOBALS['sitr_mail']) remove_filter('plugin_locale', 'get_locale'); WC()->load_plugin_textdomain(); }
    if ($x[1] !== null) $GLOBALS['sitr_mail_site'] = $x[1];
}
add_filter('woocommerce_allow_switching_email_locale', function ($on, $email) {
    $L = $on && $email->is_customer_email() ? sitr_mail_lang($email) : '';
    if (!$on || sitr_resting() || $L === '' && in_array((string) get_option('sitr_source_locale', ''), ['', get_locale()], true) && !$GLOBALS['sitr_mail'] && sitr_shop_lang() === '') { $GLOBALS['sitr_mail_set'][] = null; return $on; }
    $GLOBALS['sitr_mail_set'][] = [$email->settings, sitr_speak($L)]; /* WooCommerce keeps the default subject and heading in them after the first use, and the next customer would get them in this language */
    return false;
}, 50, 2);
add_filter('woocommerce_allow_restoring_email_locale', function ($on, $email) {
    $x = array_pop($GLOBALS['sitr_mail_set']); if (!$x) return $on;
    $email->settings = $x[0]; sitr_speak_end($x[1]);
    return false;
}, 50, 2);
/** A text that the shop wrote in the settings of an e-mail. A translation that lost {order_number} or a like mark is not used. */
function sitr_mail_text($s, $lang) {
    if (!is_string($s) || trim($s) === '') return $s;
    $t = sitr_piece($s, $lang); if ($t === $s && strpos($s, '{') !== false) { $x = preg_replace('~\{([a-z_]+)\}~', '($1)', $s); $t = sitr_piece($x, $lang); if ($t === $x) return $s; } /* translations taken from TranslatePress have (order_number) */
    $t = preg_replace('~\(((?:site|store|order)_[a-z_]+)\)~', '{$1}', $t);
    $m = function ($x) { preg_match_all('~\{(?!site_)[a-z_]+\}~', $x, $r); sort($r[0]); return $r[0]; }; /* the name of the shop may be in one language and not in another */
    return $m($s) === $m($t) ? $t : $s;
}
add_filter('woocommerce_email_get_option', function ($v, $email, $x, $key) {
    $L = end($GLOBALS['sitr_mail']);
    return $L && preg_match('~^(subject|heading|additional_content)~', (string) $key) ? sitr_mail_text($v, $L) : $v;
}, 20, 4);
/* The rest of the shop's own texts: ways of delivery and payment, the footer. Addresses are left as they are. */
add_filter('woocommerce_mail_callback_params', function ($p) {
    $L = end($GLOBALS['sitr_mail']);
    if ($L && isset($p[2]) && is_string($p[2]) && strpos($p[2], '<') !== false) $p[2] = sitr_html(sitr_mail_typed($p[2]), $L);
    return $p;
}, 20);
/* Texts from the settings are collected when the scan opens the page of the account, so nothing of a customer is among them */
add_action('template_redirect', function () {
    if (!sitr_collecting() || sitr_lang() === '' || !function_exists('is_account_page') || !is_account_page()) return;
    foreach (WC()->mailer()->get_emails() as $e) if ($e->is_customer_email()) foreach (['subject', 'heading', 'additional_content'] as $k) if (is_string($t = $e->get_option($k)) && trim($t) !== '') sitr_piece($t, sitr_lang());
}, 20);

/* WooCommerce asks search engines not to list these pages, so they are not in the sitemap either */
add_filter('sitr_sitemap_urls', function ($o, $lang) {
    $no = []; foreach (['cart', 'checkout', 'myaccount'] as $x) if (($i = wc_get_page_id($x)) > 0) $no[] = sitr_url(get_permalink($i), $lang);
    return array_values(array_filter($o, function ($x) use ($no) { return !in_array($x['loc'], $no, true); }));
}, 10, 2);
