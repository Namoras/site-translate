<?php
/**
 * Plugin Name: Kiriro greitis
 * Description: Prekės puslapis telefone: pagrindinė nuotrauka rodoma iš karto (nelaukia JavaScript ir „lazy load“), papildomos galerijos nuotraukos neužima vietos, kol karuselė nepasiruošusi, o miniatiūroms vieta paliekama iš anksto. Mažina LCP ir CLS. MB Kiriro, 2026-12-29 (t62 D13).
 */
if (!defined('ABSPATH')) { exit; }

add_action('wp_head', function () {
	if (!function_exists('is_product') || !is_product()) { return; }
	// 1) WooCommerce galeriją paslepia (opacity:0), kol nepasileidžia jos JS – todėl pagrindinė nuotrauka (LCP) vėluoja.
	// 2) Iki karuselės paleidimo visos nuotraukos sudėtos viena po kita ir stumia turinį žemyn (CLS);
	//    paleista karuselė skaidrėms pati nustato display:block (inline), o .flex-viewport taisyklė – atsarginė.
	$css = '.woocommerce-product-gallery{opacity:1!important}'
		. '.woocommerce-product-gallery__wrapper>.woocommerce-product-gallery__image:nth-child(n+2){display:none}'
		. '.flex-viewport>.woocommerce-product-gallery__wrapper>.woocommerce-product-gallery__image:nth-child(n+2){display:block}';
	// 3) Miniatiūrų eilutes karuselė įterpia vėliau ir nustumia aprašymą žemyn – vieta paliekama iš anksto
	//    (eilučių skaičius × stulpelio plotis + tarpai .9em, kaip „Astra“ temoje), kol miniatiūrų dar nėra.
	$product = function_exists('wc_get_product') ? wc_get_product(get_queried_object_id()) : null;
	if ($product && $product->get_image_id()) {
		$n    = 1 + count(array_filter((array) $product->get_gallery_image_ids()));
		$cols = max(1, (int) apply_filters('woocommerce_product_thumbnails_columns', 4));
		if ($n > 1) {
			$rows = (int) ceil($n / $cols);
			$css .= '.woocommerce-product-gallery:not(:has(.flex-control-thumbs))::after{content:"";display:block;'
				. 'padding-top:calc(' . $rows . ' * ' . round(100 / $cols, 4) . '% + .9em * (1 + ' . $rows . ' / ' . $cols . '))}';
		}
	}
	echo '<style id="kiriro-greitis">' . $css . '</style>' . "\n";
}, 1);

// 4) Pagrindinės prekės nuotraukos (LCP) neatidėti: „LiteSpeed“ lazy load ją praleidžia, kai yra data-no-lazy.
add_filter('woocommerce_gallery_image_html_attachment_image_params', function ($params, $attachment_id = 0, $image_size = '', $main_image = false) {
	if ($main_image && is_array($params)) { $params['data-no-lazy'] = '1'; }
	return $params;
}, 10, 4);
