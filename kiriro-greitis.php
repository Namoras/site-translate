<?php
/**
 * Plugin Name: Kiriro greitis
 * Description: Prekės puslapio nuotrauka rodoma iš karto (nelaukia JavaScript), o papildomos galerijos nuotraukos neužima vietos, kol karuselė nepasiruošusi. Mažina LCP ir CLS telefone. MB Kiriro, 2026-12-29 (t62 D13).
 */
if (!defined('ABSPATH')) { exit; }

add_action('wp_head', function () {
	if (!function_exists('is_product') || !is_product()) { return; }
	// 1) WooCommerce galeriją paslepia (opacity:0), kol nepasileidžia jos JS – todėl pagrindinė nuotrauka (LCP) vėluoja.
	// 2) Iki karuselės paleidimo visos nuotraukos sudėtos viena po kita ir stumia turinį žemyn (CLS);
	//    paleista karuselė skaidrėms pati nustato display:block (inline), o .flex-viewport taisyklė – atsarginė.
	echo '<style id="kiriro-greitis">'
		. '.woocommerce-product-gallery{opacity:1!important}'
		. '.woocommerce-product-gallery__wrapper>.woocommerce-product-gallery__image:nth-child(n+2){display:none}'
		. '.flex-viewport>.woocommerce-product-gallery__wrapper>.woocommerce-product-gallery__image:nth-child(n+2){display:block}'
		. '</style>' . "\n";
}, 1);
