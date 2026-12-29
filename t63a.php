<?php
// t63: ar „CTX Feed“ nebeplanuoja srauto talpyklos valymo dėl „Spectra“ meta.
// Tik bandymas: abu bandymo meta įrašai iškart ištrinami.
global $wpdb;
$t = $wpdb->prefix . 'actionscheduler_actions';
$q = "SELECT COUNT(*) FROM $t WHERE hook='ctxfeed_flush_product_caches' AND status='pending'";
$pid = (int) $wpdb->get_var("SELECT ID FROM {$wpdb->posts} WHERE post_type='product' AND post_status='publish' ORDER BY ID LIMIT 1");
$b = (int) $wpdb->get_var($q);
add_post_meta($pid, '_uag_t63_bandymas', '1');
delete_post_meta($pid, '_uag_t63_bandymas');
$a = (int) $wpdb->get_var($q);
// Kontrolė: nepaisomų sąraše nesantis raktas turi suplanuoti valymą (jei jo dar nėra eilėje).
add_post_meta($pid, '_t63_kontrole', '1');
delete_post_meta($pid, '_t63_kontrole');
$c = (int) $wpdb->get_var($q);
$left = (int) $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key IN ('_uag_t63_bandymas','_t63_kontrole')",
    $pid
));
echo "preke $pid; laukia pries $b; po Spectra rakto $a; po kontrolinio rakto $c; bandymo meta liko $left\n";
