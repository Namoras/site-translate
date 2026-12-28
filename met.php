<?php // visų prekių meta aprašymų vertimai viena kalba: numeris, vertimas (originalas – tik su „o“)
global $wpdb; $l=$args[0]; $T=sitr_tbl(); $o=[]; $M=[];
foreach($wpdb->get_col("select distinct m.meta_value from {$wpdb->postmeta} m join {$wpdb->posts} p on p.ID=m.post_id where m.meta_key='_yoast_wpseo_metadesc' and p.post_status='publish' and m.meta_value<>'' order by p.ID") as $s) $M[]=$s;
foreach($wpdb->get_col("select distinct m.meta_value from {$wpdb->termmeta} m where m.meta_key='x'")as $s) $M[]=$s;
foreach($M as $i=>$s){ $d=$wpdb->get_var($wpdb->prepare("select dst from $T where lang=%s and src=%s",$l,$s))?:$wpdb->get_var($wpdb->prepare("select dst from $T where lang=%s and src=%s",$l,esc_html($s))); $o[]="$i ".($d?:'--- '.$s); if(($args[1]??'')==='o') $o[]="  = $s"; }
file_put_contents(ABSPATH."wp-content/uploads/zz-met-$l.json",json_encode($o,JSON_UNESCAPED_UNICODE)); echo count($o)."\n";
