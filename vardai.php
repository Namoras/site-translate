<?php global $wpdb,$argv; $T=sitr_tbl(); $W=in_array('rasyti',$args??[],true); $n=0;$c=0;$O=[];
$ok='~нашив|емблем|значк|nášiv|odznak|mærk|patch|aufnäher|abzeichen|σήμα|έμβλημα|parche|insignia|embleem|lapp|märk|merkk|écusson|insigne|našiv|bedž|značk|prišiv|felvarró|toppa|toppe|antsiuv|emblem|uzšuv|naszyw|emblema|petic|ecuson|insign|našit|патч|badge~ui';
$f=fopen(getenv('HOME').'/atsargine-pinnpatch-eu/pries-the.jsonl','a');
foreach($wpdb->get_results("select lang,src,dst from $T where dst<>'' and lang not in('nn','ga','mt')") as $r){ $d=$r->dst;
 $d=preg_replace('~(^|[.!?…]\s+)The (\{\d\})~u','$1$2',$d); if($d!==$r->dst){ $d=preg_replace_callback('~(^|[.!?…]\s+)(\{\d\})(\p{Ll})~u',fn($m)=>$m[1].$m[2].mb_strtoupper($m[3]),$d); if(sitr_same_tags($r->src,$d)){ $c++; if($W){ fwrite($f,json_encode($r,JSON_UNESCAPED_UNICODE)."\n"); if(sitr_save($r->lang,$r->src,$d,2)) $n++; } } }
 if(preg_match_all('~\{(\d)\}([^{}]*\bpatch(?:es)?)\{/\1\}~i',$r->src,$m,PREG_SET_ORDER)) foreach($m as $x) if(preg_match('~\{'.$x[1].'\}([^{}]*)\{/'.$x[1].'\}~u',$d,$y)&&(!preg_match($ok,$y[1])||preg_match('~, ?patch|patchi|update|opdater|uppdater|päivity|ενημέρ|atnaujin|lapp?um?~ui',$y[1]))){ $k=$r->lang.' ['.$x[2].'] '.$y[1]; $O[$k]=($O[$k]??0)+1; } }
$o=[]; foreach($O as $k=>$v) $o[]=$k.($v>1?" ×$v":''); sort($o);
file_put_contents(ABSPATH.'wp-content/uploads/zz-lopas.json',json_encode([[],$o],JSON_UNESCAPED_UNICODE)); echo "The: $c irasyta $n vardai ".count($o)."\n";
