<?php // trumpų aprašymų taisymai: trm2.php <kalba> [go]; failas trm-<svetainė>-<kalba>.txt
// hash|naujas tekstas (~n = trys tvirtinimo būdai nuo žymės n) ; T|siuvamas|lyginamas|kibus|arba ; s|sena=>nauja ; r|/regex/u=>nauja
global $wpdb; $l=$args[0]; $go=($args[1]??'')==='go'; $site=basename(dirname(ABSPATH));
$f=__DIR__."/trm-$site-$l.txt"; if(!is_file($f)) exit("nėra $f\n");
$need=[]; foreach (wc_get_products(['limit'=>-1,'status'=>'publish']) as $p) { $h=$p->get_short_description(); if($h==='') continue; $x=new Sitr_Page(apply_filters('woocommerce_short_description',$h),$l); $need+=$x->need; }
sitr_load($need,$l); $cur=[]; $full=[]; foreach($need as $k=>$s){ $cur[$k]=(string)sitr_get($s,$l); $full[substr($k,0,6)][]=$k; } $new=$cur; $T=[]; $S=[]; $R=[]; $rank=0; $hand=[];
$c=[]; foreach($cur as $t) if(preg_match('/[.!?…] \{(\d)\}([^{}]+)\{\/\1\}, \{\d\}([^{}]+)\{\/\d\},? (\S+) \{\d\}([^{}]+)\{\/\d\}\.$/u',$t,$m)){$q="$m[2]|$m[3]|$m[5]|$m[4]";$c[$q]=($c[$q]??0)+1;} arsort($c); $T=explode('|',(string)key($c)); echo implode(' / ',$T).' x'.current($c)."\n";
foreach(file($f,FILE_IGNORE_NEW_LINES) as $x){ if(trim($x)===''||$x[0]==='#') continue; [$a,$b]=explode('|',$x,2);
 if($a==='T'){$T=explode('|',$b);continue;} if($a==='s'){$S[]=explode('=>',$b,2);continue;} if($a==='r'){$R[]=explode('=>',$b,2);continue;}
 if(count($full[$a]??[])!==1){echo "neaiškus $a\n";continue;}
 $b=preg_replace_callback('/~(\d)/',fn($m)=>'{'.$m[1].'}'.$T[0].'{/'.$m[1].'}, {'.($m[1]+1).'}'.$T[1].'{/'.($m[1]+1).'} '.$T[3].' {'.($m[1]+2).'}'.$T[2].'{/'.($m[1]+2).'}.',$b);
 $new[$full[$a][0]]=$b; $hand[$full[$a][0]]=1; $rank++; }
$un=[]; foreach($new as $k=>$t){ if($t==='') continue; foreach($S as $i=>$q) if(strpos($t,$q[0])!==false){$t=str_replace($q[0],$q[1],$t);$un[$i]=1;} foreach($R as $q){$y=preg_replace($q[0],$q[1],$t); if($y===null) echo "BLOGA r $q[0]\n"; else $t=$y;} $new[$k]=$t; }
foreach($S as $i=>$q) if(!isset($un[$i])) echo "nerasta: $q[0]\n";
$n=0; $b=''; $bk=''; foreach($new as $k=>$t) if($t!==$cur[$k]){ if(!sitr_same_tags($need[$k],$t)){echo "ŽYMĖS ".substr($k,0,6)."\n";continue;} $n++; if(!isset($hand[$k])) $b.=substr($k,0,6).'|'.$t."\n"; $bk.=wp_json_encode([$l,$need[$k],$cur[$k]],JSON_UNESCAPED_UNICODE)."\n"; if($go) sitr_save($l,$need[$k],$t,2); }
$b.="\n=== NEKEISTI\n"; foreach($new as $k=>$t) if($t===$cur[$k]&&!isset($hand[$k])) $b.=substr($k,0,6).'|'.$t."\n"; file_put_contents(WP_CONTENT_DIR."/uploads/zz-trm2-$l.txt",$b); if($go&&$bk) file_put_contents(getenv('HOME').'/atsargine-'.str_replace('.','-',$site).'/pries-trm.jsonl',$bk,FILE_APPEND);
echo "$site $l ranka $rank keičiama $n".($go?' ĮRAŠYTA':'')."\n";
