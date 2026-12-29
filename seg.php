<?php // senų prekių ilgi aprašymai: sakiniai su žymėmis, versti gabalais, perrašomi saugiais rėmais. seg.php <kalba> [go]
global $wpdb; $l=$args[0]; $go=($args[1]??'')==='go'; $s0=basename(dirname(ABSPATH)); $LIM=(int)($args[2]??6140);
$FR=[]; foreach(file(__DIR__.'/seg-remai.txt',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $x){$y=explode('|',$x); $FR[array_shift($y)]=$y;} [$SEE,$CART]=$FR[$l]; $B=['s'=>[$FR[$l][2],$FR[$l][3]],'i'=>[$FR[$l][4],$FR[$l][5]],'h'=>[$FR[$l][6],$FR[$l][7]]];
$rp=new ReflectionProperty('Sitr_Page','p'); $rp->setAccessible(true); $need=[]; $K=[]; $first=[];
foreach(wc_get_products(['limit'=>-1,'status'=>'publish']) as $p){ if($p->get_id()>$LIM) continue; $h=$p->get_description(); if(trim($h)==='') continue; $x=new Sitr_Page(apply_filters('the_content',$h),$l);
 foreach($rp->getValue($x) as $w) if(is_array($w)&&$w[0]==='w'&&strpos($x->need[$w[1]]??$w[1],'{1}')!==false){ $k=$w[1]; $need[md5($k)]=$k; foreach($w[2] as $t=>$g) if($t[1]!=='/'){ $u=is_array($g)&&$g[2]==='a'?(string)sitr_attr($g[1],'href'):''; $K[md5($k)][trim($t,'{/}')]=$u; } } }
sitr_load($need,$l);
$name=function($u) use($l){ static $c=[]; if(isset($c[$u])) return $c[$u]; $r=''; if(!preg_match('~^(?:https?:)?//(?:www\.)?([^/]+)(/[^?#]*)?~',$u,$m)) $m=[0,parse_url(home_url(),PHP_URL_HOST),strtok($u,'?#')]; $pt=trim($m[2]??'','/'); if($pt==='') $r=$m[1]; elseif($m[1]===parse_url(home_url(),PHP_URL_HOST)){ $t=get_term_by('slug',basename($pt),'product_cat')?:get_term_by('slug',basename($pt),'product_tag'); if($t){ $q=[md5($t->name)=>$t->name]; sitr_load($q,$l); $r=sitr_get($t->name,$l)??''; } } elseif(strpos($m[1],'kabinam')!==false||strpos($m[1],'pinnpatch')!==false) $r=$m[1]; return $c[$u]=$r; };
$sp=function($t){ $o=[]; $b=''; foreach(preg_split('~(?<=[.!?…])(?<!\d\.)(?:\{/\d+\})?\K\s+(?=[\p{Lu}{"“„«»”¿¡\'‘’0-9])~u',$t) as $q){ $b=$b===''?$q:$b.' '.$q; preg_match_all('~\{\d+\}~',$b,$x); preg_match_all('~\{/\d+\}~',$b,$y); if(count($x[0])===count($y[0])){ $o[]=$b; $b=''; } } if($b!=='') $o[]=$b; return $o; };
$al=function($q){ preg_match_all('~\{(\d+)\}~',$q,$m); return $m[1]; };
$o=''; $n=0; $em=0; $c=''; $bad=0;
foreach($need as $h=>$s){ $t=sitr_get($s,$l); if($t===null||$t===''){ $em++; continue; } $L=$K[$h]??[]; $drop=[]; $out=[]; $bk=[]; $ch=false;
 if(preg_match('~^\{1\}Style:?\{/1\}:? .*\{2\}~',$s)&&preg_match('~^\{1\}(.*?)\{/1\}~',$t,$m0)){ preg_match_all('~\{(\d+)\}([^{}]*)\{/\1\}~u',$t,$m,PREG_SET_ORDER); $a=[]; $z=''; foreach($m as $x){ if($x[1]==='1') continue; if(preg_match('~\{'.$x[1].'\}([\w-]+)\{/~',$s,$y)&&count($m)>3&&$x[1]===end($m)[1]) $z='{'.$x[1].'}{/'.$x[1].'}'; else $a[]=trim($x[0]); } $new='{1}'.$m0[1].'{/1} '.implode(', ',$a).$z; if(!preg_match('~:\{/1\}|:$|: ~u',$new)) $new='{1}'.rtrim($m0[1],': ').':{/1} '.implode(', ',$a).$z; $out=[$new]; $ch=$new!==$t; $t2=$new; }
 else { $S=$sp($s); $T=$sp($t);
  $see='';
  foreach($T as $i=>$q){ if(mb_strpos($q,rtrim($SEE).':')===0||mb_strpos($q,$SEE.':')===0){ if($see===''){ $see=preg_replace('~\.$~u','',$q); continue; } $see.='; '.trim(preg_replace('~^[^:]*:\s*|\.$~u','',$q)); continue; } $tg=$al($q); $fr=preg_replace('~\{(\d+)\}.*?\{/\1\}~u','[]',$q); while(preg_match('~\{/?\d~',$fr)&&($g=preg_replace('~\{(\d+)\}.*?\{/\1\}~u','[]',$fr))!==$fr) $fr=$g; $fr=preg_replace('~\{/?\d+\}~','',$fr);
   if(!$tg){ if(preg_match('~^\p{Ll}~u',$q)&&$i>0){ $ch=true; continue; } $out[]=$q; continue; }
   $c1=substr_count($fr,'[]'); $src0=''; foreach($S as $x) if(array_intersect($al($x),$tg)){ $src0=$x; break; }
   if($c1===1&&preg_match('~^\[\]\.?$~',trim($fr))&&($L[$tg[0]]??'')!==''){ $ch=true; preg_match('~\{(\d+)\}((?:\{\d+\})*)([^{}]*)((?:\{/\d+\})*)\{/\1\}~u',$q,$x); if($x) { $drop[]=[$x[1],$L[$x[1]]??$L[$tg[0]],$x]; continue; } }
   $fragm=$c1===1&&preg_match('~^\[\] (?![–—-])~u',$fr)&&$src0!==''&&!preg_match('~^(?:\w+(?: \w+)? )?\{\d~',$src0)&&!preg_match('~\{\d\}[^{}]*[!?:.]\{/~u',$q);
   if($c1===1&&preg_match('~^\[\]\s*(?:[–—:-]|[:!?.]?\s*$)~u',$fr)) { $out[]=$q; continue; }
   if($c1===1&&preg_match('~^\{1\}[^{}]*[:!?.]\s*\{/1\}~u',$q)) { $out[]=$q; continue; }
   if($c1===1&&!$fragm&&strpos($fr,'[] ')===0&&!preg_match('~^\[\] \p{Lu}~u',$fr)) { $out[]=$q; continue; }
   if(preg_match('~^[^\[\]]{0,60}: ?\[\](?:(?:[,;]|\s\p{L}{1,4})?\s*\[\])*\.?$~u',$fr)||preg_match('~^[^\[]{2,60}: [^\[]{2,30}\[\]; \[\]\.?$~u',$fr)) { $out[]=$q; continue; }
   $src=''; foreach($S as $x) if(array_intersect($al($x),$tg)){ $src=$x; break; }
   $ch=true;
   if(preg_match('~\{1\}.*gift idea\{/2\}~',$src)&&preg_match('~\{1\}(.*?)\{/1\}.*?\{2\}(.*)$~us',$q,$m)){ $out[]='{1}'.$m[1].'{/1} – {2}'.$m[2]; continue; }
   if(preg_match('~^\{1\}[^{}]*\{/1\} from the \{2\}[^{}]*\{/2\} ~',$src)&&preg_match('~^\{1\}(.*?)\{/1\}.*?\{2\}.*?\{/2\}(\s*[–-])?\s+(.*)$~us',$q,$m)&&!preg_match('~\{\d~',$m[3])){ $out[]='{1}'.$m[1].'{/1} '.$m[3]; $drop[]=['2','']; continue; }
   preg_match_all('~\{(\d+)\}((?:\{\d+\})*)([^{}]*)((?:\{/\d+\})*)\{/\1\}~u',$q,$m,PREG_SET_ORDER); $k=0;
   $cart=preg_match('~\b(order|add|put|grab|get)\b.*(today|cart|basket)~i',$src);
   foreach($m as $x){ $id=$x[1]; $lk=$L[$id]??''; if($lk===''&&preg_match('~\{'.$id.'\}\s*(sew-on|iron-on|hook|velcro)~i',$s,$y)){ $bk[strtolower($y[1][0])==='v'?'h':strtolower($y[1][0])]=$id; continue; } preg_match_all('~\{(\d+)\}~',$x[2],$in); foreach($in[1] as $z) if(($L[$z]??'')!=='') $lk=$L[$z];
    if($cart&&$lk===''&&!$k&&mb_strlen($x[3])>5&&!preg_match('~[!?:.]$~u',$x[3])){ $k=1; $out[]=$x[0].' – '.$CART; continue; }
    if($lk===''&&preg_match('~[!?:.]$~u',$x[3])&&strpos($q,$x[0])===0&&$x[3]!==''){ $out[]=$x[0]; continue; }
    $drop[]=[$id,$lk,$x]; }
  }
  if($bk){ $y=[]; foreach(['s','i','h'] as $z) if(isset($bk[$z])){ $w=$B[$z][0]; if($y) $w=$l==='de'?$w:$w; else $w=mb_strtoupper(mb_substr($w,0,1)).mb_substr($w,1); $y[]='{'.$bk[$z].'}'.$w.'{/'.$bk[$z].'} – '.$B[$z][1]; } $out[]=implode('; ',$y).'.'; }
  $ls=[]; $em2=''; foreach($drop as $d){ $x=$d[2]??null; $id=$d[0]; $txt=$x[3]??''; if(($L[$id]??'')!==''&&$d[1]==='') $d[1]=$L[$id]; if($d[1]!==''){ $nm=$name($d[1]); if($nm==='') $nm=mb_strtoupper(mb_substr($txt,0,1)).mb_substr($txt,1); $ls[]='{'.$id.'}'.($x[2]??'').$nm.($x[4]??'').'{/'.$id.'}'; } else $em2.='{'.$id.'}'.($x[2]??'').($x[4]??'').'{/'.$id.'}'; }
  if($see!==''&&$ls){ $out[]=$see.'; '.implode('; ',$ls).'.'; } elseif($see!=='') $out[]=$see.'.'; elseif($ls) $out[]=$SEE.': '.implode('; ',$ls).'.';
  $t2=implode(' ',$out).$em2; $t2=trim(preg_replace('~\s{2,}~u',' ',$t2));
  if(sitr_plain($t2)===''){ preg_match_all('~\{(\d+)\}[^{}]+\{/\1\}~u',$t,$m); $t2=implode(', ',array_unique($m[0])).'.'; }
 }
 if(!$ch||$t2===$t) continue;
 if($t2===''||!sitr_same_tags($s,$t2)){ $bad++; $o.="BLOGA|$s|~|$t|~|$t2\n"; continue; }
 $n++; $o.="$s|~|$t|~|$t2\n"; if($go){ $c.=wp_json_encode([$l,$s,$t],JSON_UNESCAPED_UNICODE)."\n"; sitr_save($l,$s,$t2,2); } }
if($c) file_put_contents(getenv('HOME').'/atsargine-'.str_replace('.','-',$s0).'/pries-seg.jsonl',$c,FILE_APPEND);
file_put_contents(WP_CONTENT_DIR."/uploads/zz-seg-$l.txt",$o); echo "$s0 $l eilučių ".count($need)." keičiama $n, blogų $bad, tuščių $em".($go?' ĮRAŠYTA':'')."\n";
