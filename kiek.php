<?php // kiek.php – kiek raktažodžių naudojama (tik skaitymas)
error_reporting(E_ERROR); $h=parse_url(home_url(),PHP_URL_HOST); $M=function_exists('sitr_tbl'); $f=[]; $n=0; $nf=0;
foreach(get_posts(['post_type'=>['product','page','post'],'numberposts'=>-1,'post_status'=>'publish']) as $p){ $n++; $k=mb_strtolower(trim((string)get_post_meta($p->ID,'_yoast_wpseo_focuskw',true))); if($k!=='') $f[$k]=($f[$k]??0)+1; else $nf++; }
$y=get_option('wpseo_taxonomy_meta',[]); foreach(['product_cat','product_tag','product_brand'] as $tx) foreach((array)get_terms(['taxonomy'=>$tx,'hide_empty'=>true]) as $t){ if(!is_object($t)) continue; $n++; $k=mb_strtolower(trim($y[$tx][$t->term_id]['wpseo_focuskw']??'')); if($k!=='') $f[$k]=($f[$k]??0)+1; else $nf++; }
$L=$M?count(array_filter(array_keys(sitr_langs()),'sitr_public')):0; $dup=array_filter($f,fn($c)=>$c>1); arsort($dup);
echo "$h puslapiu $n, be fokuso $nf, skirtingu fokuso fraziu ".count($f).", kartojasi ".count($dup).", vertimu kalbu $L, puslapiu x kalbu ".($n*($L+1))."\n"; echo implode('; ',array_map(fn($k,$c)=>"$k=$c",array_keys(array_slice($dup,0,12)),array_slice($dup,0,12)))."\n";
