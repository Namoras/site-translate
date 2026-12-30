<?php
/**
 * Plugin Name: Kiriro – paieškos sistemų patvirtinimo žymos
 * Description: Pradiniame puslapyje įdeda svetainės nuosavybės patvirtinimo žymas („Seznam Webmaster“). Žymos nėra paslaptis: jos matomos puslapio kode. Pašalinti: ištrinti šį failą.
 */
add_action('wp_head', function () {
    if (!is_front_page()) { return; }
    $zymos = array(
        'pinnpatch.eu' => array('seznam-wmt' => 'dtqcnue69oY245cr4W5OtlIKbhGX8pw2'),
    );
    $h = strtolower((string) wp_parse_url((string) get_option('home'), PHP_URL_HOST));
    foreach ((isset($zymos[$h]) ? $zymos[$h] : array()) as $n => $c) {
        echo '<meta name="' . esc_attr($n) . '" content="' . esc_attr($c) . '" />' . "\n";
    }
}, 1);
