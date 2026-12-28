<?php // visų pakeistų adresų patikra: senas -> naujas, be dublikatų
$h=parse_url(home_url(),PHP_URL_HOST); $b=json_decode(file_get_contents(getenv('HOME').'/atsargine-'.str_replace('.','-',$h).'/slugai-pries.json'),true); $ok=$bad=$ch=$dup=0; $ex=[];
foreach($b as $l=>[$was,$old0]){ if(!sitr_public($l)) continue; $m=sitr_slugs($l); $old=(array)get_option('sitr_slugs_old_'.$l,[]); $c=array_count_values($m); foreach($c as $s=>$n) if($n>1){ $dup+=$n-1; $ex[]="$l dubl $s"; }
 foreach((array)$was as $o=>$s){ $now=$m[$o]??$o; if($now===$s) continue; $ch++; if(($old[$s]??null)===$o||$s===$o) $ok++; else { $bad++; $ex[]="$l $s>$now"; } } foreach((array)$old0 as $s=>$o) if(($old[$s]??null)!==$o&&!in_array($s,$m,true)){ $bad++; $ex[]="$l senas $s"; } }
echo "$h pakeista $ch, 301 yra $ok, truksta $bad, dublikatu $dup ".implode('; ',array_slice(array_filter($ex,fn($x)=>!preg_match("~ senas 0$~",$x)),0,8))."\n";
