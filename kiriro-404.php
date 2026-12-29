<?php
/**
 * Plugin Name: Kiriro 404 nukreipimai
 * Description: Neegzistuojantys adresai, kuriuos „Google“ dar lanko, 301 nukreipiami į artimiausią gyvą puslapį: puslapiavimas ir /feed/ – į tą patį sąrašą, pašalintos kalbos – į tą patį puslapį originalo kalba, seni pradžios adresai – į kalbos pradžią, dingusios prekės ir kategorijos – į parduotuvės puslapį ta pačia kalba. Claude (K | 0 VADOVAS) 2026-12-29, t62.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function kiriro_404_run( $early ) {
	if ( ! is_404() || is_admin() ) { return; }
	if ( ! in_array( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '', array( 'GET', 'HEAD' ), true ) ) { return; }
	$uri  = isset( $GLOBALS['sitr_uri'] ) ? (string) $GLOBALS['sitr_uri'] : (string) ( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '' ); // tikrasis lankytojo adresas
	$real = (string) wp_parse_url( $uri, PHP_URL_PATH );
	if ( '' === $real || '/' === $real || preg_match( '~\.[a-z0-9]{2,5}$~i', $real ) || preg_match( '~^/(?:wp-admin|wp-json|wp-content|wp-includes|\.well-known)(?:/|$)~', $real ) ) { return; }
	$has  = function_exists( 'sitr_lang' ) && function_exists( 'sitr_address' ) && function_exists( 'sitr_path' ) && function_exists( 'sitr_langs' );
	$lang = $has ? (string) sitr_lang() : '';
	$orig = $has ? (string) sitr_path() : trailingslashit( $real ); // kelias be kalbos, originalios adreso dalys
	$to   = function ( $path, $l = null ) use ( $has, $lang ) { return $has ? sitr_address( $path, null === $l ? $lang : $l ) : home_url( $path ); };
	$go   = function ( $url ) use ( $real ) {
		$t = (string) wp_parse_url( $url, PHP_URL_PATH );
		if ( '' === $t || untrailingslashit( rawurldecode( $t ) ) === untrailingslashit( rawurldecode( $real ) ) ) { return; }
		wp_safe_redirect( $url, 301, 'Kiriro 404' ); exit;
	};
	$seg = array_values( array_filter( array_map( 'rawurldecode', explode( '/', trim( $orig, '/' ) ) ), 'strlen' ) );

	// 1. Pašalinta kalba: tas pats puslapis originalo kalba.
	if ( $has && '' !== $lang && function_exists( 'sitr_public' ) && ! sitr_public( $lang ) ) { $go( $to( $orig, '' ) ); }
	$gone = array( 'mt', 'ga', 'nn', 'ru', 'no', 'de_at', 'en_gb', 'en_us' );
	if ( $seg && in_array( strtolower( $seg[0] ), $gone, true ) && ( ! $has || ! isset( sitr_langs()[ strtolower( $seg[0] ) ] ) || ! sitr_public( strtolower( $seg[0] ) ) ) ) {
		$rest = array_slice( $seg, 1 ); $go( $to( '/' . ( $rest ? implode( '/', array_map( 'rawurlencode', $rest ) ) . '/' : '' ) ) );
	}

	if ( $early ) { return; }

	$wc = (array) get_option( 'woocommerce_permalinks' ); $cb = trim( ! empty( $wc['category_base'] ) ? $wc['category_base'] : 'product-category', '/' ); $pb = trim( ! empty( $wc['product_base'] ) ? $wc['product_base'] : 'product', '/' ); $tb = trim( ! empty( $wc['tag_base'] ) ? $wc['tag_base'] : 'product-tag', '/' );
	$bases = array( $pb, $cb, $tb, 'product', 'product-category', 'product-tag', 'brand', 'gamintojas' );

	// 2. Puslapiavimas ir /feed/: tas pats sąrašas, pirmas puslapis.
	$n = count( $seg ); $cut = 0;
	if ( $n >= 1 && 'feed' === strtolower( $seg[ $n - 1 ] ) ) { $cut = 1; }
	elseif ( $n >= 2 && 'feed' === strtolower( $seg[ $n - 2 ] ) && preg_match( '/^[a-z0-9-]+$/i', $seg[ $n - 1 ] ) ) { $cut = 2; }
	elseif ( $n >= 2 && preg_match( '/^\d{1,4}$/', $seg[ $n - 1 ] ) && preg_match( '/^[^\d\-_]{2,14}$/u', $seg[ $n - 2 ] ) && ! ( 2 === $n && in_array( $seg[0], $bases, true ) ) ) { $cut = 2; }
	if ( $cut ) { $rest = array_slice( $seg, 0, $n - $cut ); $go( $to( '/' . ( $rest ? implode( '/', array_map( 'rawurlencode', $rest ) ) . '/' : '' ) ) ); }

	// 3. Sena kategorijų bazė /product-category/.
	if ( $n >= 2 && 'product-category' === $seg[0] && 'product-category' !== $cb ) { $go( $to( '/' . $cb . '/' . implode( '/', array_map( 'rawurlencode', array_slice( $seg, 1 ) ) ) . '/' ) ); }

	// 4. Senas išverstas pradžios puslapio adresas (/es/inicio/): kalbos pradžia.
	if ( '' !== $lang && 1 === $n && in_array( $seg[0], (array) get_option( 'kiriro_404_home_slugs', array() ), true ) ) { $go( $to( '/' ) ); }

	// 5. Dingusi prekė, kategorija, žyma ar prekės ženklas: parduotuvės puslapis ta pačia kalba.
	if ( $n >= 2 && in_array( $seg[0], $bases, true ) && function_exists( 'wc_get_page_id' ) ) {
		$shop = wc_get_page_id( 'shop' );
		if ( $shop > 0 && 'publish' === get_post_status( $shop ) ) { $go( $to( '/' . get_page_uri( $shop ) . '/' ) ); }
	}
}
add_action( 'template_redirect', function () { kiriro_404_run( true ); }, 9 );   // pašalintos kalbos – prieš „WordPress“ spėjimą pagal panašų adresą
add_action( 'template_redirect', function () { kiriro_404_run( false ); }, 99 ); // visa kita – po „WordPress“ senų adresų ir kanoninių nukreipimų (10)
