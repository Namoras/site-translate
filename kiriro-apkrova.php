<?php
/**
 * Plugin Name: Kiriro apkrova
 * Description: Mažina nereikalingus foninius darbus (t63, 2026-12-30).
 */
if (!defined('ABSPATH')) {
    exit;
}

// „CTX Feed“ po kiekvieno prekės meta pridėjimo ar trynimo planuoja srauto talpyklos valymą
// (ctxfeed_flush_product_caches). „Spectra“ savo puslapio resursų meta (_uag_page_assets,
// _uagb_previous_block_counts) perrašo rodant puslapį – tai ne prekės pakeitimas, todėl šių
// raktų nepaisome. Raktas su žvaigždute gale reiškia priešdėlį.
add_filter('ctxfeed_cache_invalidation_ignored_meta_keys', function ($keys) {
    $keys = is_array($keys) ? $keys : array();
    foreach (array('_uag_*', '_uagb_*') as $k) {
        if (!in_array($k, $keys, true)) {
            $keys[] = $k;
        }
    }
    return $keys;
});
