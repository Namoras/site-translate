<?php
/** Loaded only by compat.php. */
if (!defined('ABSPATH')) exit;
class TRP_Translate_Press {
    private static $one = null; private $part = [];
    public static function get_trp_instance() { return self::$one ?? self::$one = new self(); }
    public function get_component($name) { return $this->part[$name] ?? $this->part[$name] = new Sitr_Trp_Component($name); }
}
class Sitr_Trp_Component {
    private $name;
    public function __construct($name) { $this->name = $name; }
    public function get_settings() { return sitr_trp_compat_settings(); }
    public function get_setting($k, $default = null) { return sitr_trp_compat_settings()[$k] ?? $default; }
    public function get_url_for_language($locale = null, $url = null, $suffix = '') { return sitr_trp_compat_url($locale, $url) . $suffix; }
    public function get_abs_home() { return rtrim((string) get_option('home'), '/'); }
    /** The old table is still there after TranslatePress is switched off, but new texts are not added to it. */
    public function get_table_name($locale, $from = null) { global $wpdb; return $wpdb->prefix . 'trp_dictionary_' . strtolower($from ?: sitr_trp_compat_settings()['default-language']) . '_' . strtolower($locale); }
    /** Anything else would silently give a wrong result, so it is written in the log instead of a fatal error. */
    public function __call($m, $a) { _doing_it_wrong(esc_html($this->name . '::' . $m), 'Site Translate does not support this call of TranslatePress.', '1.2.0'); return null; }
}
