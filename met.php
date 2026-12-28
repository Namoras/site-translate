<?php // visų meta aprašymų vertimai nurodytomis kalbomis (numeris = originalo eilės nr.)
global $wpdb; $T=sitr_tbl(); $M=[];
foreach($wpdb->get_col("select m.meta_value from {$wpdb->postmeta} m join {$wpdb->posts} p on p.ID=m.post_id where m.meta_key='_yoast_wpseo_metadesc' and p.post_status='publish' and m.meta_value<>'' order by p.ID") as $s) $M[$s]=1; $M=array_keys($M);
foreach(explode(',',$args[0]) as $l){ $D=[]; foreach($wpdb->get_results($wpdb->prepare("select src,dst from $T where lang=%s and char_length(src)<400",$l)) as $r) $D[html_entity_decode($r->src,ENT_QUOTES|ENT_HTML5,'UTF-8')]=$r->dst;
$o=[]; foreach($M as $i=>$s) $o[]="$i ".($D[html_entity_decode($s,ENT_QUOTES|ENT_HTML5,'UTF-8')]??'---'.$s); file_put_contents(ABSPATH."wp-content/uploads/zz-met-$l.json",json_encode($o,JSON_UNESCAPED_UNICODE)); echo "$l ".count($o)." be vertimo ".count(preg_grep('/^\d+ ---/',$o))."\n"; }
