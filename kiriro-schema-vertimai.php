<?php
/**
 * Plugin Name: Kiriro – struktūrinių duomenų vertimai
 * Description: Prekės aprašymas, variantų pavadinimai, kategorijos ir nuotraukų aprašai JSON-LD duomenyse puslapio kalba (naudoja Site Translate žodyną).
 */
if (!defined('ABSPATH')) exit;
function kiriro_sv_kalba() { return function_exists('sitr_lang') && function_exists('sitr_t') && function_exists('sitr_html') && !(function_exists('sitr_collecting') && sitr_collecting()) ? (string) sitr_lang() : ''; }
function kiriro_sv_zodis($s, $l) { return is_string($s) && $s !== '' ? sitr_t(html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $l) : $s; }
/** Prekės aprašymas: tas pats HTML, kurį mato lankytojas, išverstas ir be žymių. */
function kiriro_sv_aprasymas($p, $l) {
    $h = $p->get_short_description(); if ($h === '') return '';
    $h = apply_filters('woocommerce_short_description', $h); $t = sitr_html($h, $l);
    if ($t === $h) return '';
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(wp_strip_all_tags(preg_replace('~</(p|li|div|h\d)>|<br\s*/?>~i', ' $0', $t)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}
/** „Pavadinimas – Khaki, Hook backing“: pavadinimas ir savybės verčiami atskirai. */
function kiriro_sv_variantas($s, $title, $l) {
    $n = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); $z = fn($x) => str_replace(['–', '—'], '-', $x);
    foreach ([$title, html_entity_decode(wptexturize($title), ENT_QUOTES | ENT_HTML5, 'UTF-8')] as $t) {
        if ($t === '' || strpos($z($n), $z($t)) !== 0) continue;
        $k = preg_replace('/^[\s–-]+/u', '', mb_substr($n, mb_strlen($t))); $v = sitr_t($t, $l); if ($v === $t) $v = sitr_t(html_entity_decode(wptexturize($t), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $l);
        return $k === '' ? $v : $v . ' – ' . implode(', ', array_map(fn($x) => sitr_t(trim($x), $l), explode(', ', $k)));
    }
    return $s;
}
add_filter('woocommerce_structured_data_product', function ($m, $p = null) {
    $l = kiriro_sv_kalba(); if ($l === '' || !is_array($m) || !$p instanceof WC_Product) return $m;
    $title = html_entity_decode($p->get_name(), ENT_QUOTES | ENT_HTML5, 'UTF-8'); $d = kiriro_sv_aprasymas($p, $l);
    $eik = function (&$v) use (&$eik, $title, $d, $l) {
        if (isset($v['description']) && is_string($v['description']) && $d !== '' && !isset($v['reviewBody'])) $v['description'] = $d;
        if (isset($v['category']) && is_string($v['category'])) $v['category'] = implode(' > ', array_map(fn($x) => kiriro_sv_zodis(trim($x), $l), explode('>', html_entity_decode($v['category'], ENT_QUOTES, 'UTF-8'))));
        if (isset($v['name']) && is_string($v['name'])) $v['name'] = kiriro_sv_variantas($v['name'], $title, $l);
        if (!empty($v['hasVariant']) && is_array($v['hasVariant'])) foreach ($v['hasVariant'] as &$x) if (is_array($x)) $eik($x);
    };
    $eik($m); return $m;
}, 99, 2);
add_filter('wpseo_schema_graph', function ($g) {
    $l = kiriro_sv_kalba(); if ($l === '' || !is_array($g)) return $g;
    foreach ($g as &$v) {
        if (!is_array($v)) continue;
        if (isset($v['caption'])) $v['caption'] = kiriro_sv_zodis($v['caption'], $l);
        if (($v['@type'] ?? '') === 'WebSite' && isset($v['description'])) $v['description'] = kiriro_sv_zodis($v['description'], $l);
        if (($v['@type'] ?? '') === 'BreadcrumbList') foreach ((array) ($v['itemListElement'] ?? []) as $i => $e) if (isset($e['name'])) $v['itemListElement'][$i]['name'] = kiriro_sv_zodis($e['name'], $l);
    }
    return $g;
}, 99);
/** Parduotuvės aprašymas „Organization“ duomenyse: žodynas įkeliamas iš anksto, kad jį rastų įskiepis. */
add_action('wp_head', function () { $l = kiriro_sv_kalba(); if ($l !== '') foreach (['Online shop for enamel pins and embroidered patches, shipping from Vilnius, Lithuania to customers across Europe.', 'Online shop for key chains, keyrings and accessories, including engraved and custom-made keyrings, shipping from Vilnius, Lithuania across Europe.'] as $s) sitr_t($s, $l); }, 1);
