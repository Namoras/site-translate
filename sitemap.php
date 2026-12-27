<?php
if (!defined('ABSPATH')) exit;
class Sitr_Sitemap extends WP_Sitemaps_Provider {
    public function __construct() { $this->name = 'languages'; $this->object_type = 'languages'; }
    public function get_object_subtypes() { $o = []; foreach (sitr_langs() as $k => $l) if (sitr_public($k)) $o[$k] = (object) ['name' => $k]; return $o; }
    public function get_url_list($page, $lang = '') { global $wpdb; $o = []; if (!sitr_public($lang)) return $o;
        foreach ($wpdb->get_results($wpdb->prepare('SELECT path, upd FROM ' . sitr_tbl('pages') . ' WHERE lang = %s AND words > 0 AND done >= words * %f ORDER BY path LIMIT %d, 2000', $lang, SITR_READY, ($page - 1) * 2000)) as $p) $o[] = ['loc' => sitr_address($p->path, $lang), 'lastmod' => gmdate(DATE_W3C, strtotime($p->upd . ' UTC'))];
        return $o; }
    public function get_max_num_pages($lang = '') { return (int) ceil(count(sitr_ready($lang)) / 2000); }
}
