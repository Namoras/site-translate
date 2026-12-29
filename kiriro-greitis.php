<?php
/**
 * Plugin Name: Kiriro greitis
 * Description: Prekės puslapis telefone: pagrindinė nuotrauka rodoma iš karto (nelaukia JavaScript ir „lazy load“), o galerija nuo pirmo kadro užima tiek vietos, kiek užims paleista karuselė su miniatiūromis. Mažina LCP ir CLS. MB Kiriro, 2026-12-29 (t62 D13).
 */
if (!defined('ABSPATH')) { exit; }

add_action('wp_head', function () {
	if (!function_exists('is_product') || !is_product()) { return; }
	// 1) WooCommerce galeriją paslepia (opacity:0), kol nepasileidžia jos JS – todėl pagrindinė nuotrauka (LCP) vėluoja.
	$css = '.woocommerce-product-gallery{opacity:1!important}';
	$ns  = '';
	$product = function_exists('wc_get_product') ? wc_get_product(get_queried_object_id()) : null;
	$slider  = (bool) apply_filters('woocommerce_single_product_flexslider_enabled', get_theme_support('wc-product-gallery-slider'));
	if ($slider && $product && $product->get_image_id()) {
		$n    = 1 + count(array_filter((array) $product->get_gallery_image_ids()));
		$cols = max(1, (int) apply_filters('woocommerce_product_thumbnails_columns', 4));
		if ($n > 1) {
			$rows = (int) ceil($n / $cols);
			$img  = '.woocommerce-product-gallery__wrapper>.woocommerce-product-gallery__image';
			// 2) Kol karuselė skaidrėms nenustatė savo stiliaus (float), rodoma tik pirma nuotrauka. Kitaip papildomos
			//    nuotraukos užima vietą, o paleidimo metu (karuselė 100 ms laiko skaidres nesurikiuotas 200 % × skaidrių
			//    pločio juostoje) galerija trumpam išsipučia ir visas turinys pašoka (CLS).
			$css .= $img . ':nth-child(n+2):not([style*="float"]){display:none!important}';
			// 3) Tuo pačiu 100 ms tarpu pirma skaidrė turi būti lygiai galerijos pločio.
			$css .= '.flex-viewport>' . $img . ':first-child:not([style*="float"]){width:calc(100% / ' . (2 * $n) . ')!important}';
			// 4) Miniatiūrų eilutėms vieta paliekama iš anksto (eilutės × stulpelio plotis + tarpai .9em, kaip „Astra“),
			//    kol karuselė jų neįterpė – tada aprašymas po galerija nebejuda.
			$css .= '.woocommerce-product-gallery:not(:has(.flex-control-thumbs))::after{content:"";display:block;'
				. 'padding-top:calc(' . $rows . ' * ' . round(100 / $cols, 4) . '% + .9em * (1 + ' . $rows . ' / ' . $cols . '))}';
			// 5) Miniatiūros gauna matmenis tik įsikėlusios – iki tol joms paliekamas kvadratas, kad eilutė nešokinėtų.
			$css .= '.flex-control-thumbs li img{aspect-ratio:auto 1/1}';
			// Be JavaScript – įprastas WooCommerce vaizdas (visos nuotraukos, be paliktos vietos).
			$ns = '<noscript><style>' . $img . ':nth-child(n+2){display:inline-block!important}.woocommerce-product-gallery::after{display:none!important}</style></noscript>';
		}
	}
	// 0) Pagrindinę nuotrauką naršyklė turi pradėti siųstis iškart: HTML didelis (300–400 KiB), o nuotraukos žyma
	//    jame toli – nuoroda „preload“ puslapio pradžioje sutrumpina laukimą (LCP).
	if ($product && $product->get_image_id()) {
		$iid  = (int) $product->get_image_id();
		$size = apply_filters('woocommerce_gallery_image_size', 'woocommerce_single');
		$src  = wp_get_attachment_image_src($iid, $size);
		if ($src && !empty($src[0])) {
			$srcset = wp_get_attachment_image_srcset($iid, $size);
			$sizes  = wp_get_attachment_image_sizes($iid, $size);
			echo '<link rel="preload" as="image" fetchpriority="high" href="' . esc_url($src[0]) . '"'
				. ($srcset && $sizes ? ' imagesrcset="' . esc_attr($srcset) . '" imagesizes="' . esc_attr($sizes) . '"' : '') . '>' . "\n";
		}
	}
	echo '<style id="kiriro-greitis">' . $css . '</style>' . $ns . "\n";
}, 1);

// 6) Pagrindinės prekės nuotraukos (LCP) neatidėti: „LiteSpeed“ lazy load ją praleidžia, kai yra data-no-lazy.
add_filter('woocommerce_gallery_image_html_attachment_image_params', function ($params, $attachment_id = 0, $image_size = '', $main_image = false) {
	if ($main_image && is_array($params)) { $params['data-no-lazy'] = '1'; }
	return $params;
}, 10, 4);

// 7) „Spectra“ nuotraukų galerijos karuselė (pvz. kabinam.lt pradžios puslapyje): iki paleidimo visos skaidrės
//    sudėtos viena po kitos (paslėptos, bet užima vietą), paleidus lieka viena eilė – viskas žemiau pašoka į viršų.
//    Iki paleidimo skaidrės sudedamos į vieną eilę pagal to paties bloko stulpelių nustatymus.
add_action('wp_head', function () {
	if (!is_singular()) { return; }
	$post = get_queried_object();
	if (!($post instanceof WP_Post) || strpos((string) $post->post_content, 'wp:uagb/image-gallery') === false) { return; }
	$css  = '';
	$walk = function ($blocks) use (&$walk, &$css) {
		foreach ((array) $blocks as $b) {
			if (($b['blockName'] ?? '') === 'uagb/image-gallery') {
				$a = (array) ($b['attrs'] ?? []);
				if (($a['feedLayout'] ?? 'grid') === 'carousel' && !empty($a['block_id'])) {
					$id   = preg_replace('/[^a-z0-9]/i', '', (string) $a['block_id']);
					$d    = max(1, (int) ($a['columnsDesk'] ?? 3));
					$t    = max(1, (int) ($a['columnsTab'] ?? 3));
					$m    = max(1, (int) ($a['columnsMob'] ?? 2));
					$dots = !isset($a['paginateUseDots']) || $a['paginateUseDots'];
					$s    = '.uagb-slick-carousel.uagb-block-' . $id . ':not(.slick-initialized)';
					$w    = function ($n) { $p = round(100 / $n, 4); return 'flex:0 0 ' . $p . '%;max-width:' . $p . '%'; };
					// „Spectra“ bloką slepia (visibility:hidden), kol nepasileidžia jo JS – jei pirma nuotrauka yra
					// didžiausias ekrano elementas, LCP laukia viso JS. Su eilės išdėstymu bloką galima rodyti iškart.
					$css .= '.wp-block-uagb-image-gallery.uagb-block-' . $id . '{visibility:visible!important}';
					$css .= $s . '{display:flex;overflow:hidden' . ($dots ? ';padding-bottom:25px;margin-bottom:30px' : '') . '}'
						. $s . '>*{' . $w($d) . ';min-width:0}'
						. '@media(max-width:1023px){' . $s . '>*{' . $w($t) . '}}'
						. '@media(max-width:766px){' . $s . '>*{' . $w($m) . '}}';
				}
			}
			if (!empty($b['innerBlocks'])) { $walk($b['innerBlocks']); }
		}
	};
	$walk(parse_blocks((string) $post->post_content));
	if ($css !== '') { echo '<style id="kiriro-greitis-karusele">' . $css . '</style>' . "\n"; }
}, 1);

// 8) Slapukų juostos („Complianz“) tekstas – viena ilga pastraipa; telefone ji didesnė už bet kurį tikro turinio
//    elementą, todėl LCP matuojamas pagal juostą, kuri parodoma tik pasileidus visam atidėtam JS (8–9 s lėtame telefone).
//    Pastraipa padalijama į atskirus sakinius (kiekvienas – atskiras <p>), kad didžiausias elementas būtų tikras turinys
//    (antraštė, prekės nuotrauka). Tekstas, mygtukai ir sutikimų logika nekeičiami. Dalijama jau išverstame puslapyje
//    (išvesties kaupiklis pradedamas anksčiau už vertimų įskiepio, todėl suveikia po jo).
add_action('template_redirect', function () {
	if (is_admin() || is_feed() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) { return; }
	ob_start(function ($html) {
		if (!is_string($html) || strpos($html, 'cmplz-message') === false) { return $html; }
		$out = preg_replace_callback('~(<div class="cmplz-message"[^>]*>)\s*(?:<p>)?([^<]{120,})(?:</p>)?\s*(</div>)~u', function ($m) {
			$parts = preg_split('~(?<=[.!?;])\s+(?=[\p{Lu}\p{Lt}])~u', trim($m[2]));
			if (!is_array($parts) || count($parts) < 2) { return $m[0]; }
			return $m[1] . '<p>' . implode('</p><p>', array_map('trim', $parts)) . '</p>' . $m[3];
		}, $html);
		return is_string($out) ? $out : $html;
	});
}, 0);
add_action('wp_head', function () {
	echo '<style id="kiriro-greitis-juosta">.cmplz-cookiebanner .cmplz-message p{margin:0!important}.cmplz-cookiebanner .cmplz-message p+p{margin-top:.3em!important}</style>' . "\n";
}, 1);
