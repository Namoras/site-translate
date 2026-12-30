<?php
/**
 * Plugin Name: Kiriro – paieškos sistemų patvirtinimo žymos
 * Description: Pradiniame puslapyje įdeda svetainės nuosavybės patvirtinimo žymas („Seznam Webmaster“, „Pinterest“). Žymos nėra paslaptis: jos matomos puslapio kode. Pašalinti: ištrinti šį failą.
 */
add_action('wp_head', function () {
    if (!is_front_page()) { return; }
    $zymos = array(
        'pinnpatch.eu' => array('seznam-wmt' => 'dtqcnue69oY245cr4W5OtlIKbhGX8pw2'),
        'kabinam.lt' => array('seznam-wmt' => '1BhcV0pslE88s5FrEeUOXdpZp9q7DROJ', 'p:domain_verify' => 'd0428ac0fe45080b878a62e0e7ec1ca6'),
        'pinnpatch.lt' => array('seznam-wmt' => '4wFwHm3niUvTmjEHQ6IWbX8ydjB8n8ZI'),
    );
    $h = strtolower((string) wp_parse_url((string) get_option('home'), PHP_URL_HOST));
    foreach ((isset($zymos[$h]) ? $zymos[$h] : array()) as $n => $c) {
        echo '<meta name="' . esc_attr($n) . '" content="' . esc_attr($c) . '" />' . "\n";
    }
}, 1);
