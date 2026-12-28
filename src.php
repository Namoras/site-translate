<?php // numeris, prekės pavadinimas, originalus meta, nuotrauka
global $wpdb; $M=[]; $o=[]; foreach($wpdb->get_results("select p.ID,p.post_title t,m.meta_value v from {$wpdb->postmeta} m join {$wpdb->posts} p on p.ID=m.post_id where m.meta_key='_yoast_wpseo_metadesc' and p.post_status='publish' and m.meta_value<>'' order by p.ID") as $r){ if(isset($M[$r->v])) continue; $M[$r->v]=1; $o[]=(count($M)-1)."|{$r->t}|{$r->v}|".get_the_post_thumbnail_url($r->ID,'medium'); }
file_put_contents(ABSPATH.'wp-content/uploads/zz-src.json',json_encode($o,JSON_UNESCAPED_UNICODE)); echo count($o)."\n";
