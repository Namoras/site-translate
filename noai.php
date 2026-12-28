<?php global $wpdb,$argv; $T=sitr_tbl(); $W=in_array('rasyti',$args??[],true); $H=getenv('HOME').'/irankiai-vertimai/'; $n=0;$O=[];
$V=[]; foreach(explode("\n",trim(file_get_contents($H.'vardai.txt'))) as $x){ $p=explode('|',$x); $V[$p[0]]=$p; } $A=[]; foreach(explode("\n",trim(file_get_contents($H.'noai.txt'))) as $x){ $p=explode('|',$x); $A[$p[0]]=$p; }
$Z=explode("\n",trim(file_get_contents($H.'formos.txt'))); $D=[]; for($i=0;$i<count($Z);$i+=3){ [$l,$lead,$no]=explode(';',$Z[$i]); $D[$l]=str_replace('~',$no,explode('|',$Z[$i+2])[8]); }
$uc=fn($s)=>preg_replace_callback('~^([„»«”“‘]?\s?)(\p{Ll})~u',fn($m)=>$m[1].mb_strtoupper($m[2]),$s);
$f=fopen(getenv('HOME').'/atsargine-pinnpatch-eu/pries-noai.jsonl','a'); $R=[]; foreach($wpdb->get_results("select lang,src,dst from $T where dst<>'' and (src like '%No AI patch%' or src like '%No Esc patch%')") as $r) if(isset($V[$r->lang])) $R[$r->lang][$r->src]=$r->dst;
foreach($R as $l=>$S){ $ai=$uc(str_replace('X','No AI',$V[$l][1])); $es=$uc(str_replace('X','No Esc',$V[$l][1])); $ch=[];
 $k='No AI Patch – Anti AI Embroidered Patch'; $old=$S[$k]??''; $new=$ai.' – '.$D[$l]; $k2='No Esc Patch – Keyboard Key'; $old2=$S[$k2]??''; $new2=$old2; if($old2!==''&&strpos($old2,'No Esc')===false&&preg_match('~^(.*?) – (.*)$~u',$old2,$m)) $new2=$es.' – '.$m[2]; if($l==='hu') $new2='„No Esc” felvarró – billentyűs felvarró geekeknek'; if($l==='el') $new2=$es.' – πλήκτρο πληκτρολογίου';
 foreach($S as $s=>$d){ $z=$d; $first=preg_split('~ [–—-] |: ~u',$d)[0];
  if($s==='No AI patch on a grey hoodie') $z="$ai ".$A[$l][1]; elseif($s==='No AI patch on a dark denim jacket pocket') $z="$ai ".$A[$l][2]; elseif($s==='No AI patch on a beige canvas backpack') $z="$ai ".$A[$l][3]; elseif($s==='No Esc Patch: A Keyboard Key in Thread') $z="$es: ".$A[$l][4];
  elseif(strpos($s,'No AI Patch Design')===0){ $p=preg_split('~ [–—] |: ~u',$d); $z=$ai.' – '.end($p); }
  elseif(strpos($s,'No AI patch –')===0&&stripos($first,'No AI')===false) $z=$ai.mb_substr($d,mb_strlen($first));
  elseif($s==='No AI Patch – Anti AI Patch for Creatives | Pin and Patch'&&!preg_match('~No AI|Anti-IA –~',$d)) $z=$new.' | Pin and Patch';
  elseif($l==='hu'&&strpos($s,'No Esc Patch – Keyboard Key Patch for Geeks')===0) $z=$new2.' | Pin and Patch';
  else { if($old!=='') $z=str_replace($old,$new,$z); if($old2!=='') $z=str_replace($old2,$new2,$z); }
  if($z!==$d&&sitr_same_tags($s,$z)){ $O[]="$l: $d → $z"; if($W){ fwrite($f,json_encode(['lang'=>$l,'src'=>$s,'dst'=>$d],JSON_UNESCAPED_UNICODE)."\n"); if(sitr_save($l,$s,$z,2)) $n++; } } } }
file_put_contents(ABSPATH.'wp-content/uploads/zz-lopas.json',json_encode([[],$O],JSON_UNESCAPED_UNICODE)); echo "keista ".count($O)." irasyta $n\n";
