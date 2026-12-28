<?php // dažniausi sakiniai vertimuose (meta ir aprašymai) su originalu
global $wpdb; $T=sitr_tbl(); $L=explode(',',$args[0]); $min=(int)($args[1]??5); $out=[];
$sp=fn($s)=>preg_split('/(?<=[.!?…])\s+/u',trim(preg_replace('/\{\/?\d+\/?\}/','',html_entity_decode($s,ENT_QUOTES|ENT_HTML5,'UTF-8'))));
foreach($L as $l){ $c=[]; foreach($wpdb->get_results($wpdb->prepare("select src,dst from $T where lang=%s and char_length(src)>40",$l)) as $r){ $a=$sp($r->src); $b=$sp($r->dst); if(count($a)!==count($b)) continue; foreach($a as $i=>$x){ if(mb_strlen($x)<12) continue; $k=$x."\t".$b[$i]; $c[$k]=($c[$k]??0)+1; } } arsort($c); foreach($c as $k=>$n) if($n>=$min) $out[]="$l $n\t$k"; }
file_put_contents(ABSPATH.'wp-content/uploads/zz-sak.json',json_encode($out,JSON_UNESCAPED_UNICODE)); echo count($out)."\n";
