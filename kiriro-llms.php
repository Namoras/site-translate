<?php
/**
 * Plugin Name: Kiriro llms.txt
 * Description: /llms.txt generuojamas iš tikrų svetainės duomenų (pristatymo ir grąžinimo puslapiai, kategorijos, kainos). Pakeičia automatinį „Yoast“ / „Hostinger“ failą. Claude (K | 0 VADOVAS) 2026-12-29, t62.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function kiriro_llms_cfg() {
	$host = preg_replace( '/^www\./', '', (string) parse_url( home_url(), PHP_URL_HOST ) );
	$c = array(
		'pinnpatch.eu' => array( 'lt' => false, 'prefix' => '', 'ship' => 'shipping', 'ret' => 'returns', 'pages' => array( 'about-us', 'gift-ideas', 'shipping', 'returns', 'terms-conditions-of-sale', 'contact' ), 'email' => 'info@pinnpatch.eu' ),
		'pinnpatch.lt' => array( 'lt' => true, 'prefix' => '/lt', 'ship' => 'pristatymas', 'ret' => 'grazinimas', 'pages' => array( 'apie-mus', 'pristatymas', 'grazinimas', 'pirkimo-taisykles', 'kontaktai' ), 'email' => 'info@pinnpatch.lt' ),
	);
	return isset( $c[ $host ] ) ? $c[ $host ] + array( 'host' => $host ) : null;
}

function kiriro_llms_plain( $html ) {
	return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
}

function kiriro_llms_page_md( $content, $max_p = 99 ) {
	$out = array(); $p = 0;
	if ( ! preg_match_all( '#<(h2|h3|p|li)\b[^>]*>(.*?)</\1>|<table\b.*?</table>#su', (string) $content, $m, PREG_SET_ORDER ) ) { return $out; }
	foreach ( $m as $x ) {
		if ( 0 === stripos( $x[0], '<table' ) ) {
			preg_match_all( '#<th\b[^>]*>(.*?)</th>#su', $x[0], $th );
			$heads = array_map( 'kiriro_llms_plain', $th[1] );
			preg_match_all( '#<tr\b[^>]*>(.*?)</tr>#su', $x[0], $tr );
			foreach ( $tr[1] as $row ) {
				if ( ! preg_match_all( '#<td\b[^>]*>(.*?)</td>#su', $row, $td ) ) { continue; }
				$cells = array_map( 'kiriro_llms_plain', $td[1] ); $parts = array();
				for ( $i = 1; $i < count( $cells ); $i++ ) { $parts[] = ( isset( $heads[ $i ] ) ? $heads[ $i ] . ': ' : '' ) . $cells[ $i ]; }
				$out[] = '- ' . $cells[0] . ' – ' . implode( '; ', $parts );
			}
			$out[] = '';
			continue;
		}
		$t = kiriro_llms_plain( $x[2] ); if ( '' === $t ) { continue; }
		if ( 'h2' === $x[1] ) { continue; }
		if ( 'h3' === $x[1] ) { $out[] = '### ' . $t; $out[] = ''; continue; }
		if ( 'li' === $x[1] ) { $out[] = '- ' . $t; continue; }
		if ( ++$p > $max_p ) { continue; }
		$out[] = $t; $out[] = '';
	}
	return $out;
}

function kiriro_llms_build( $c ) {
	global $wpdb;
	$lt = $c['lt']; $home = home_url( '/' );
	$u = function ( $url ) use ( $c ) { return $c['prefix'] ? preg_replace( '#^(https?://[^/]+)/#', '$1' . $c['prefix'] . '/', $url ) : $url; };
	$name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$pl = $wpdb->prefix . 'wc_product_meta_lookup';
	$min = (float) $wpdb->get_var( "select min(l.min_price) from $pl l join {$wpdb->posts} p on p.ID=l.product_id where p.post_status='publish' and p.post_type='product' and l.min_price>0" );
	$max = (float) $wpdb->get_var( "select max(l.max_price) from $pl l join {$wpdb->posts} p on p.ID=l.product_id where p.post_status='publish' and p.post_type='product'" );
	$n = (int) $wpdb->get_var( "select count(*) from {$wpdb->posts} where post_status='publish' and post_type='product'" );
	$eur = function ( $v ) { return number_format( $v, 2, ',', '' ) . ' €'; };
	$ship = get_page_by_path( $c['ship'] ); $ret = get_page_by_path( $c['ret'] );
	$ship_md = $ship ? kiriro_llms_page_md( $ship->post_content ) : array();
	$countries = array(); foreach ( $ship_md as $ln ) { if ( preg_match( '/^- (.+?) – /u', $ln, $mm ) ) { $countries[ $mm[1] ] = 1; } }
	$o = array();
	if ( $lt ) {
		$o[] = "# $name ({$c['host']})"; $o[] = '';
		$o[] = "> $name – internetinė siuvinėtų antsiuvų ir emalio ženkliukų (pinų) parduotuvė lietuvių kalba. Ją valdo MB Kiriro (Vilnius, Lietuva). Pristatymo šalys ir kainos, grąžinimo sąlygos ir kontaktai – žemiau."; $o[] = '';
		$o[] = '## Greiti faktai'; $o[] = '';
		$o[] = '- Operatorius: MB Kiriro, Vilnius, Lietuva (įmonės kodas 307548550)';
		$o[] = "- Prekės: siuvinėti antsiuvai, emalio ženkliukai (pinai) ir segės; prekių: $n; kainos nuo " . $eur( $min ) . ' iki ' . $eur( $max );
		$o[] = '- Pristatymo šalys: ' . implode( ', ', array_keys( $countries ) );
		$o[] = "- Kontaktai: {$c['email']}, +370 675 37853";
		$o[] = '- Kalba: lietuvių. Kitomis kalbomis ir į kitas ES šalis tas pačias prekes parduoda https://pinnpatch.eu/'; $o[] = '';
		if ( $ship_md ) { $o[] = '## Pristatymas (' . $u( get_permalink( $ship ) ) . ')'; $o[] = ''; $o = array_merge( $o, $ship_md ); }
		if ( $ret ) { $o[] = '## Prekių grąžinimas (' . $u( get_permalink( $ret ) ) . ')'; $o[] = ''; $o = array_merge( $o, kiriro_llms_page_md( $ret->post_content ) ); }
		$hp = '## Pagrindiniai puslapiai'; $hc = '## Prekių kategorijos'; $cnt = ' prek.';
	} else {
		$langs = array( 'English' ); if ( function_exists( 'sitr_langs' ) ) { foreach ( sitr_langs() as $l ) { if ( ! empty( $l['public'] ) ) { $langs[] = $l['name']; } } }
		$o[] = "# $name ({$c['host']})"; $o[] = '';
		$o[] = "> $name is an online shop for enamel pins, brooches and embroidered patches, run by MB Kiriro from Vilnius, Lithuania. Shipping countries and prices, the return policy and contacts are listed below."; $o[] = '';
		$o[] = '## Quick facts'; $o[] = '';
		$o[] = '- Operator: MB Kiriro, Vilnius, Lithuania (company code 307548550)';
		$o[] = "- Products: enamel pins, brooches and embroidered patches (iron-on, sew-on, hook-and-loop); $n products; prices from " . $eur( $min ) . ' to ' . $eur( $max );
		$o[] = '- Ships to ' . count( $countries ) . ' countries: ' . implode( ', ', array_keys( $countries ) );
		$o[] = "- Contact: {$c['email']}, +370 675 37853";
		$o[] = '- Site languages (' . count( $langs ) . '): ' . implode( ', ', $langs ); $o[] = '';
		if ( $ship_md ) { $o[] = '## Shipping (' . $u( get_permalink( $ship ) ) . ')'; $o[] = ''; $o = array_merge( $o, $ship_md ); }
		if ( $ret ) { $o[] = '## Returns (' . $u( get_permalink( $ret ) ) . ')'; $o[] = ''; $o = array_merge( $o, kiriro_llms_page_md( $ret->post_content ) ); }
		$hp = '## Main pages'; $hc = '## Product categories'; $cnt = ' products';
	}
	$o[] = $hp; $o[] = '';
	foreach ( $c['pages'] as $slug ) { $pg = get_page_by_path( $slug ); if ( $pg && 'publish' === $pg->post_status ) { $o[] = '- [' . wp_specialchars_decode( $pg->post_title, ENT_QUOTES ) . '](' . $u( get_permalink( $pg ) ) . ')'; } }
	$o[] = ''; $o[] = $hc; $o[] = '';
	$wc = (array) get_option( 'woocommerce_permalinks' ); $base = trim( isset( $wc['category_base'] ) && $wc['category_base'] ? $wc['category_base'] : 'product-category', '/' );
	$terms = $wpdb->get_results( "select t.term_id,t.name,t.slug,tt.parent,tt.count from {$wpdb->terms} t join {$wpdb->term_taxonomy} tt on tt.term_id=t.term_id where tt.taxonomy='product_cat' order by tt.parent, tt.count desc", OBJECT_K );
	foreach ( $terms as $t ) {
		if ( $t->count < 1 || in_array( $t->slug, array( 'uncategorized', 'be-kategorijos' ), true ) ) { continue; }
		$path = $t->slug; $par = (int) $t->parent; $guard = 0;
		while ( $par && isset( $terms[ $par ] ) && $guard++ < 5 ) { $path = $terms[ $par ]->slug . '/' . $path; $par = (int) $terms[ $par ]->parent; }
		$o[] = '- [' . wp_specialchars_decode( $t->name, ENT_QUOTES ) . '](' . $u( home_url( "/$base/$path/" ) ) . ') – ' . (int) $t->count . $cnt;
	}
	return implode( "\n", $o ) . "\n";
}

add_action( 'init', function () {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? strtok( wp_unslash( $_SERVER['REQUEST_URI'] ), '?' ) : '';
	if ( '/llms.txt' !== $path ) { return; }
	$c = kiriro_llms_cfg(); if ( ! $c ) { return; }
	$txt = get_transient( 'kiriro_llms_txt' );
	if ( ! $txt ) { $txt = kiriro_llms_build( $c ); set_transient( 'kiriro_llms_txt', $txt, 6 * HOUR_IN_SECONDS ); }
	if ( ! headers_sent() ) { status_header( 200 ); header( 'Content-Type: text/plain; charset=utf-8' ); header( 'X-Robots-Tag: noindex' ); }
	echo $txt; // phpcs:ignore
	exit;
}, 0 );
