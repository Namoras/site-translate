<?php /* fr.php <kalbos|visos> [irasyti] : pagal pasikartojancias lietuviskas formas pastato taisyklingus sakinius */
global $wpdb; $dir=getenv('HOME').'/atsargine-kabinam-lt'; $T=sitr_tbl(); $do=in_array('irasyti',$args); $X=[]; $l='';
foreach(file(getenv('HOME').'/fr.txt',FILE_IGNORE_NEW_LINES) as $z){ if($z==='')continue; if($z[0]==='@'){$l=substr($z,1);continue;} [$k,$v]=explode('=',$z,2); $X[$l][$k]=$v; }
$sp=function($s){return preg_split('~(?<=[.!?:;]|[.!?:;]["“”]|[.!?:;]\{/\d\}|[.!?:;]\{/\d\}["“”])(?<!\{/\d\}:)\s+(?=[\p{Lu}\{„"🔹✅•\d–-])~u',$s);};
$slot='((?:\{\d+\})+)([^{}]*)((?:\{/\d+\})+)';
$slots=function($s)use($slot){preg_match_all("~$slot~u",$s,$m,PREG_SET_ORDER);$o=[];foreach($m as $x){if(substr_count($x[1],'{')!==substr_count($x[3],'{'))return null;$o[]=['o'=>$x[1],'t'=>$x[2],'c'=>$x[3],'n'=>(int)substr($x[1],1)];}return $o;};
$en=array_flip(explode(' ','fun aesthetic aesthetics cute cool statement piece must have kawaii pop culture chill fresh minimalist edgy meme relatable vintage chic anime funny retro vibe vibes boho easy going dark academia foodie cottagecore clean goblincore spooky geek hoodie vaporwave minimal classic pride k festive funky art style soft tote bag plant lover lovers internet gaming squad otaku party gamer hot dog travel coolso elegant bookish steampunk aviator military fast food equality fashion space active smart casual outfit positive attitude teal manga bamboo ultimate passion fantasy playful need coffee fan mood streetwear cozy artistic nature colorful colourful luxury kidcore celestial look dreamy grunge of colour scandinavian royal cartoon graphic gothic witchy summer mediterranean sporty kitsch cinema movie night junk popcorn nigiri japanese core boba romantic rainbow love tattoo activist bold stationery teacher creative school sci fi monochrome cosmic exploration action denial fine puzzle oversized furry high quality hashtag social media glitch splash old cosplay veggie healthy living tropical beach minimalism sunny desert online self irony nerd humor video game level edm playlist daily timeless championship go to wanderlust board makeup outdoor glam low rock’n’roll confident couture j shojo match cuteness no stress slow beanie rockstar 90s modern office wear girl jazz inspired feminine pixel pet ninja martial arts gothic cuteness christmas holiday spirit winter preppy classic elegance adventure design pop rock nostalgia science literary ocean nautical fairycore wizarding world corgi gift goth valentine’s day mom urban business formal diplomatic attire academic gen z team whimsical techwear geek ironic brunch fruit dreamy cat friendship goals contrast mental health awareness attitude cyberpunk perfect green fingers ethnic lifestyle'));
$isen=function($t)use($en){$t=preg_replace('~’(?!n’|s\b)\p{L}+~u','',$t);$w=preg_split('~[\s\-/]+~u',mb_strtolower(trim($t,' .!„“”')),-1,PREG_SPLIT_NO_EMPTY);if(!$w)return null;foreach($w as $x)if(!isset($en[$x]))return null;return $t;};
$dic=['aksesuaras'=>'acc','dovanos idėja'=>'gi','emalio broška'=>'ep','emalio sagės'=>'eps','emalio segtuko'=>'epc','emalio segtukas'=>'ep','aukštos kokybės pin’as'=>'hq','šaltinyje'=>'src','čia'=>'here','kačių pin’as'=>'cat','kačių segtukas'=>'cat'];
$L=$args[0]==='visos'?array_keys($X):explode(',',$args[0]);
foreach($L as $l){ $Y=$X[$l]; $f=$do?fopen("$dir/pries-formas.jsonl",'a'):null; $C=[];$n=0;$neat=0;$ex=[];
 foreach($wpdb->get_results($wpdb->prepare("select hash,src,dst from $T where lang=%s and st=1 and dst<>'' and src like '%%{/%%'",$l)) as $r){ $ss=$slots($r->src); if($ss===null)$ss=[];
  /* 1. angliski zodeliai ir zodynas */
  $d=$r->dst; foreach($ss as $s){ $e=$isen($s['t']); if($e===null&&isset($dic[$s['t']]))$e=$Y[$dic[$s['t']]]; if($e===null&&preg_match('~^pin’(as|us|ais|ų|ai|o|ą|ams|u)$~u',$s['t']))$e=$Y['p_'.strtr($s['t'],['pin’'=>''])]??'pin'; if($e===null)continue; $d=preg_replace('~'.preg_quote($s['o'],'~').'[^{}]*'.preg_quote($s['c'],'~').'~u',$s['o'].str_replace('$','\$',$e).$s['c'],$d);}
  /* 2. sakiniu formos */
  $S=$sp($r->src);$D=$sp($d);$eq=count($S)===count($D);$R=[];$all=true;
  foreach($S as $i=>$s){ $label='';$dl='';$b=$s; if(preg_match("~^((?:[🔹✅•]\s*)?\{(\d+)\}[^{}]*:\{/\\2\}) (.+)$~us",$s,$m)){ $b=$m[3]; $k=$m[2]; if(preg_match('~(?:[🔹✅•]\s*)?\{'.$k.'\}[^{}]*\{/'.$k.'\}~u',$d,$q))$dl=rtrim($q[0]).' '; else $b=''; }
   $z=$b===''?null:$slots($b); $o=null;$fr='';
   if($z){ $c=count($z); $cur=[]; foreach($z as $j=>$q){ $cur[$j]=preg_match('~'.preg_quote($q['o'],'~').'([^{}]*)'.preg_quote($q['c'],'~').'~u',$d,$m)?trim($m[1]):$q['t']; }
    $put=function($j,$t=null)use($z,$cur){return $z[$j]['o'].($t??$cur[$j]).$z[$j]['c'];};
    $list=function($a)use($put){return implode(', ',array_map($put,$a));};
    $t0=$z[0]['t']; $tn=$z[$c-1]['t']; $nm=function($t){return preg_match('~(Kawaii Food|Pride|Space) Pin~u',$t,$m)?$m[0]:null;};
    $only=preg_replace("~$slot~u",'#',$b); $pinw=function($t){return !preg_match('~pakabuk|raktų~u',$t);};
    $ap=function($k,$v)use($Y){return strtr($Y[$k],$v);};
    if(preg_match('~^(?:Idealiai|Puikiai|Tobulai) tinka #(?:(?:,| ir| arba| ar| net) (?:net )?#)*[^#]*\.$~u',$only)&&$c>1){$fr='A';$o=$ap('A',['%L'=>$list(range(0,$c-1))]);}
    elseif($c===1&&$t0==='aukštos kokybės pin’as'&&preg_match('~^(?:Tai|Šis)(?: yra| –)? #(?:,| yra| –)~u',$only)){$fr='C';$o=$ap('C',['%1'=>$put(0)]);}
    elseif($c===1&&$t0==='aukštos kokybės pin’as'&&preg_match('~kad šis #~u',$only)){$fr='L';$o=$ap('L',['%1'=>$put(0,$Y['hqa'])]);}
    elseif(preg_match('~^Jei(?:gu)? norite.*prižiūrėti savo # #(, kad jie visuomet atrodytų #)?, .*#\.$~u',$only,$m)&&$c===(empty($m[1])?3:4)){$fr='D';$o=$ap($c===4?'D1':'D2',['%1'=>$put(0),'%2'=>$put(1,$Y['p_us']),'%3'=>$put(2),'%4'=>$put($c-1,$Y['src'])]);}
    elseif($c>1&&$t0==='emalio segtuko'&&preg_match('~^Šio # dizainas (?:išsiskiria|yra|pasižymi)~u',$only)){$fr='E';$o=$ap('E',['%1'=>$put(0,$Y['epc']),'%L'=>$list(range(1,$c-1))]);}
    elseif($c>2&&preg_match('~^Š(?:is|i) # (?:puikiai|idealiai) (?:tinka|dera)[^#]* kitais.*#[^#]*$~u',$only)&&preg_match('~^pin’(ais|ų)$~u',$tn)){$fr='F';$o=$ap('F',['%1'=>$put(0,$Y['tpn']),'%P'=>$put($c-1,$Y['p_ais']),'%L'=>$list(range(1,$c-2))]);}
    elseif(preg_match('~^Užsisakykite ši?(?:į|ą|uos|ą|ą)?\s?#~u',$only)&&$pinw($t0)&&preg_match('~^Užsisakykite~u',$only)){ if($c===1){$fr='G1';$o=$ap('G1',['%1'=>$put(0,$Y['tp'])]);} elseif($c===2&&$nm($tn)){$fr='G3';$o=$ap('G3',['%1'=>$put(0,$Y['tp']),'%2'=>$put(1,$nm($tn))]);} elseif(strpos($only,'įneš')!==false||strpos($only,'suteik')!==false){$fr='G2';$o=$ap('G2',['%1'=>$put(0,$Y['tp']),'%L'=>$list(range(1,$c-1))]);} }
    elseif($c>1&&$t0==='emalio broška'&&preg_match('~^(?:Tai|Ji) (?:yra )?ne tik #~u',$only)){$fr='H';$o=$ap('H',['%1'=>$put(0,$Y['ep']),'%L'=>$list(range(1,$c-1))]);}
    elseif($c>3&&$t0==='statement piece'&&$tn==='must-have'){$fr='I';$o=$ap('I',['%1'=>$put(0),'%L'=>$list(range(1,$c-3)),'%P'=>$put($c-2,$Y['tpn']),'%M'=>$put($c-1)]);}
    elseif($c>1&&$t0==='aksesuaras'&&preg_match('~^(?:Tai|Jis|Ji)(?: yra)? (?:\w+ )?# ~u',$only)){$fr='J';$o=$ap('J',['%1'=>$put(0,$Y['acc']),'%L'=>$list(range(1,$c-1))]);}
    elseif($c>2&&$z[1]['t']==='aksesuaras'&&preg_match('~^Š(?:is|i) # yra (?:\w+ )?# ~u',$only)){$fr='JJ';$o=$ap('JJ',['%P'=>$put(0,$Y['tpn']),'%1'=>$put(1,$Y['acc']),'%L'=>$list(range(2,$c-1))]);}
    elseif($c===1&&$t0==='emalio sagės'&&preg_match('~^Mūsų #~u',$only)){$fr='K';$o=$ap(preg_match('~minkšt~u',$only)?'Ks':'Kh',['%1'=>$put(0,$Y['eps'])]);}
    elseif(preg_match('~^Peržiūrėkite visą mūsų #, kur galite rasti daugiau # ir [^#]*#, ~u',$only)&&$c===3){$fr='N2';$o=$ap('N2',['%1'=>$put(0),'%2'=>$put(1),'%3'=>$put(2,$Y['p_ų'])]);}
    elseif($c===1&&$nm($t0)&&preg_match('~^(?:Peržiūrėkite|Atraskite)(?: visą| visą mūsų)? #~u',$only)){$fr='AF';$o=$ap('AF',['%1'=>$put(0,$nm($t0))]);}
    elseif($c===1&&preg_match('~^Peržiūrėkite visą(?: mūsų)? #~u',$only)){$fr='N1';$o=$ap('N1',['%1'=>$put(0)]);}
    elseif($c===1&&preg_match('~^Daugiau [^#]*#\.?$~u',$only)&&preg_match('~^(pinnpatch|kabinam)\.lt$~',$t0)){$fr='O';$o=$ap('O',['%1'=>$put(0)]);}
    elseif(preg_match('~^Kaip [^#]*#(?: [^#]*#)* ?[^#]*akcentas\.$~u',$only)){$fr='R';$o=$ap('R',['%L'=>$list(range(0,$c-1))]);}
    elseif(preg_match('~^(?:\W+ )?(?:Puiki|Ideali|Tobula|Nuostabi) Dovana #.*Fanams$~u',$only)){$fr='S';$o=$ap('S',['%L'=>$list(range(0,$c-1))]);}
    elseif($c===1&&$t0==='minkštojo emalio'&&preg_match('~^Pagamint~u',$only)){$fr='M1';$o=$ap('M1',['%1'=>$put(0,$Y['soft'])]);}
    elseif($c===1&&$nm($t0)&&preg_match('~^Š\S+ \S+ priklauso #~u',$only)){$fr='AE';$o=$ap('AE',['%1'=>$put(0,$nm($t0))]).(substr($only,-1)===':'?':':'.');}
    elseif($eq&&preg_match('~^(.*)# (?:.*)$~u',$only)&&($g=array_search('aksesuaras',array_column($z,'t')))!==false&&$g<$c-1&&preg_match('~stiliaus (?:fan|gerb|mėg|entuz)[^#]*$~u',$only)&&preg_match('~^(.*) [–-] [^{}]*'.preg_quote($z[$g]['o'],'~').'~us',$D[$i],$m)&&substr_count($m[1],'{/')>=$g){$fr='Q';$o=rtrim(preg_replace('~^'.preg_quote(trim($dl),'~').' ?~u','',$m[1])).' – '.$ap('Q',['%1'=>$put($g,$Y['acc']),'%L'=>$list(range($g+1,$c-1))]);}
    elseif($eq&&$c>1&&$z[1]['t']==='dovanos idėja'&&preg_match('~^(?:Š(?:is|i) )?# (?:yra|–) (?:\w+ )?# (.+)$~u',$only)&&($p=mb_strpos($D[$i],$z[1]['c']))!==false){$fr='AH';$tail=mb_substr($D[$i],$p+mb_strlen($z[1]['c'])); $tail=preg_replace('~^ – ~u',' ',$tail); $nm1=$cur[0]; $o=$ap('AH',['%1'=>$put(0,mb_strtoupper(mb_substr($nm1,0,1)).mb_substr($nm1,1)),'%2'=>$put(1,$Y['gi'])]).$tail; if($dl!==''||substr_count($o,'{/')!==substr_count($b,'{/'))$o=null;}
   }
   if($o!==null){$C[$fr]=($C[$fr]??0)+1;$R[]=$dl.$o;} else {$all=false;$R[]=$eq?$D[$i]:null;} }
  if(!$eq){ if($all)$new=implode(' ',$R); else {$new=$d;$neat++;} } else $new=implode(' ',$R);
  if($new===$r->dst)continue; if(!sitr_same_tags($r->src,$new)){$C['!']=($C['!']??0)+1;$new=$d;if($new===$r->dst||!sitr_same_tags($r->src,$new))continue;}
  $n++; if(mt_rand(0,40)===0&&count($ex)<8)$ex[]=mb_substr($new,0,260);
  if($do){fwrite($f,json_encode([$l,$r->hash,$r->dst],JSON_UNESCAPED_UNICODE)."\n");$wpdb->update($T,['dst'=>$new],['lang'=>$l,'hash'=>$r->hash]);}
 }
 arsort($C); echo "$l pakeista $n nelygiu $neat ".json_encode($C)."\n".(count($L)<3?implode("\n",$ex)."\n":'');
}
