<?php
/** Requests that a script of the page makes: their answers are in the language of that page. Contact Form 7 is here, WooCommerce has a file of its own. */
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
    if (sitr_collecting()) { $p = new Sitr_Page($s, $lang); sitr_load($p->need, $lang); sitr_remember($p->need, $lang); $GLOBALS['sitr_extra'] = $p->need + ($GLOBALS['sitr_extra'] ?? []); return $s; }
    return sitr_html($s, $lang);
}

/* ---------- Contact Form 7: "The field is required.", "Thank you for your message." and the page that opens after it ---------- */
add_filter('wpcf7_form_hidden_fields', function ($h) { /* the scan writes down the messages of every form that it sees */
    if (sitr_collecting() && class_exists('WPCF7_ContactForm') && ($f = WPCF7_ContactForm::get_current())) foreach ((array) $f->prop('messages') as $m) if (is_string($m) && sitr_has_words($m)) { $n = sitr_norm($m); $GLOBALS['sitr_extra'][md5($n)] = $n; }
    return $h;
});
add_filter('rest_request_after_callbacks', function ($r, $handler, $q) {
    if (!($r instanceof WP_REST_Response) || !preg_match('~^/contact-form-7/v1/contact-forms/\d+/feedback(?:/schema)?$~', $q->get_route()) || ($L = sitr_from_page()) === '') return $r;
    $walk = function (&$v, $k) use (&$walk, $L) {
        if (is_array($v)) { foreach ($v as $a => &$b) $walk($b, is_int($a) ? $k : (string) $a); return; }
        if (!is_string($v)) return;
        if ($k === 'message' || $k === 'error') $v = sitr_piece($v, $L); elseif ($k === 'redirect_url') $v = sitr_url($v, $L);
    };
    $d = $r->get_data(); if (!is_array($d)) return $r;
    $walk($d, ''); $r->set_data($d); $r->header('Cache-Control', 'no-store'); return $r; /* the address is the same in every language */
}, 20, 3);
