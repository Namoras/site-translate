<?php // trumpi prekių aprašymai: trm.php <kalba> → zz-trm-<kalba>.txt (hash|vertimas), be pasikartojimų; src → zz-trm-src.txt
global $wpdb; $l=$args[0]; $out=[]; $n=0; $be=0; $src=[];
foreach (wc_get_products(['limit'=>-1,'status'=>'publish','orderby'=>'ID','order'=>'ASC']) as $p) {
  $h=$p->get_short_description(); if($h==='') continue; $n++;
  $h=apply_filters('woocommerce_short_description',$h);
  $x=new Sitr_Page($h,$l); sitr_load($x->need,$l);
  foreach($x->need as $k=>$s){ $t=sitr_get($s,$l); if($t===null){$be++; $t='###NĖRA### '.$s;} $out[$k]=$t; $src[$k]=$s; }
}
$i=0; $a=''; $b=''; foreach($out as $k=>$t){ $a.=substr($k,0,6).'|'.$t."\n"; $b.=substr($k,0,6).'|'.$src[$k]."\n"; }
$d=WP_CONTENT_DIR.'/uploads/'; file_put_contents($d."zz-trm-$l.txt",$a); file_put_contents($d.'zz-trm-src.txt',$b);
echo basename(dirname(ABSPATH))." $l prekių $n eilučių ".count($out)." be vertimo $be ženklų ".mb_strlen($a)."\n";
