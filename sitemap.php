<?php
if (!defined('ABSPATH')) exit;
/** Ready pages of a language, 2000 in a file: [['loc' => address, 'lastmod' => date]]. */
function sitr_sitemap_urls($lang, $page) {
    global $wpdb; $o = []; if (!sitr_public($lang)) return $o;
    foreach ($wpdb->get_results($wpdb->prepare('SELECT path, upd FROM ' . sitr_tbl('pages') . ' WHERE lang = %s AND pub = 1 AND idx = 1 AND path NOT LIKE %s ORDER BY path LIMIT %d, 2000', $lang, '%/page/%', (max(1, $page) - 1) * 2000)) as $p) if (!isset(sitr_own()['/' . $lang . $p->path])) $o[] = ['loc' => sitr_address($p->path, $lang), 'lastmod' => gmdate(DATE_W3C, strtotime($p->upd . ' UTC'))];
    return apply_filters('sitr_sitemap_urls', $o, $lang);
}
function sitr_sitemap_pages($lang) { global $wpdb; return (int) ceil($wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . sitr_tbl('pages') . ' WHERE lang = %s AND pub = 1 AND idx = 1 AND path NOT LIKE %s', $lang, '%/page/%')) / 2000); }
/* Yoast SEO and Rank Math switch off the sitemap of WordPress. Then the languages are added to their list, with files of our own: /site-languages-de-1.xml */
add_action('parse_request', function () {
    if (!preg_match('~^/site-languages-(' . SITR_CODE . ')-(\d+)\.xml$~', rtrim(sitr_path(), '/'), $m) || !sitr_public($m[1])) return;
    $u = sitr_sitemap_urls($m[1], (int) $m[2]); if (!$u) return;
    status_header(200); header('Content-Type: application/xml; charset=UTF-8'); header('X-Robots-Tag: noindex, follow');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($u as $x) echo '<url><loc>' . esc_xml(esc_url($x['loc'])) . '</loc><lastmod>' . esc_xml($x['lastmod']) . '</lastmod></url>' . "\n";
    echo '</urlset>'; exit;
}, 0);
foreach (['wpseo_sitemap_index', 'rank_math/sitemap/index'] as $f) add_filter($f, function ($x) {
    global $wpdb;
    foreach (sitr_langs() as $k => $l) if (sitr_public($k)) {
        $d = $wpdb->get_var($wpdb->prepare('SELECT MAX(upd) FROM ' . sitr_tbl('pages') . ' WHERE lang = %s AND pub = 1 AND idx = 1', $k));
        for ($i = 1, $n = sitr_sitemap_pages($k); $i <= $n; $i++) $x .= '<sitemap><loc>' . esc_xml(esc_url(home_url("/site-languages-$k-$i.xml"))) . '</loc>' . ($d ? '<lastmod>' . gmdate(DATE_W3C, strtotime($d . ' UTC')) . '</lastmod>' : '') . "</sitemap>\n";
    }
    return $x;
});
add_filter('wpseo_sitemap_entry', function ($x) { if (is_array($x) && !empty($x['loc']) && sitr_prefix() !== '' && !sitr_resting()) $x['loc'] = sitr_url(sitr_bare($x['loc']), ''); return $x; });
if (!class_exists('WP_Sitemaps_Provider')) return;
class Sitr_Sitemap extends WP_Sitemaps_Provider {
    public function __construct() { $this->name = 'languages'; $this->object_type = 'languages'; }
    public function get_object_subtypes() { $o = []; foreach (sitr_langs() as $k => $l) if (sitr_public($k)) $o[$k] = (object) ['name' => $k]; return $o; }
    public function get_url_list($page, $lang = '') { return sitr_sitemap_urls($lang, $page); }
    public function get_max_num_pages($lang = '') { return sitr_sitemap_pages($lang); }
}
