<?php global $wpdb,$argv; $T=sitr_tbl(); $W=in_array('rasyti',$args??[],true);
$AK=['round','rectangular black','square black','rectangular','round pink','small','small embroidered','red triangle','cream','olive','oval black','round black','black','square','orange','detailed round','diamond-shaped','black diamond','classic','classic rectangular'];
$al=['black rectangular'=>1,'black square'=>2];
$TK=['soft felt bee','low battery','funny text','funny warning','cat paw','space','Halloween','heart','anti AI','goose meme','minimalist text','funny introvert','funny alien','ghost hunter','rasta','dog harness','double heart','retro music','sarcastic','tricolour heart','tactical','funny','dark humour','quote','funny animal','cat','billiard ball','funny quote','biohazard','gold star','rebel','chemistry','funny cat','funny food','sports','merit badge','minimalist','warning sign','road sign','weird cat','love heart','tricolour','glow in the dark'];
$Z=explode("\n",trim(file_get_contents(getenv('HOME').'/irankiai-vertimai/formos.txt'))); $D=[]; for($i=0;$i<count($Z);$i+=3){ [$l,$lead,$n]=explode(';',$Z[$i]); $D[$l]=[$lead,$n,explode('|',$Z[$i+1]),explode('|',$Z[$i+2])]; }
$c=[];$O=[];$n=0;$bad=[]; $f=fopen(getenv('HOME').'/atsargine-pinnpatch-eu/pries-formos.jsonl','a');
foreach($wpdb->get_results("select lang,src,dst from $T where dst<>'' and src like '%patch%'") as $r){ $l=$r->lang; if(!isset($D[$l])||!preg_match('~\{/1\} is an? ([^{}.]{3,40}) \{2\}([^{}]*) patch\{/2\}~',$r->src,$a)) continue;
 $ai=$al[$a[1]]??array_search($a[1],$AK,true); $ti=array_search($a[2],$TK,true); if($ai===false||$ti===false) continue;
 [$lead,$no,$A,$B]=$D[$l]; $t='{2}'.str_replace('~',$no,$B[$ti]).'{/2}'; $x=$A[$ai]; if(strpos($x,'^')!==false){ [$p,$q]=explode('^',$x); $t=($p===''?'':$p.' ').$t.($q===''?'':' '.$q); } else $t=$x.' '.$t;
 if($l==='it'&&strpos($t,'{2}')===0) $t=$t;
 $d=preg_replace('~\{/1\}[^{}]{0,80} ?\{2\}[^{}]*\{/2\}(?: redond[oa](?: y detallado| e detalhado)?)?~u','{/1}'.$lead.$t,$r->dst,1,$k);
 if(!$k||!sitr_same_tags($r->src,$d)){ $bad[]=$l.': '.mb_substr($r->dst,0,140); continue; } if($d===$r->dst) continue;
 $c[$l]=($c[$l]??0)+1; if($c[$l]%9===1){ $p=mb_strpos($d,'{/1}'); $O[]=$l.': '.mb_substr($d,max(0,$p-45),170); } if($W){ fwrite($f,json_encode($r,JSON_UNESCAPED_UNICODE)."\n"); if(sitr_save($l,$r->src,$d,2)) $n++; } }
file_put_contents(ABSPATH.'wp-content/uploads/zz-lopas.json',json_encode([$c,array_merge($O,['-----'],$bad)],JSON_UNESCAPED_UNICODE)); echo json_encode($c)," irasyta $n nepavyko ".count($bad)."\n";
