<?php // kw13.php [go]: (A) pavienių puslapių pavadinimų ir adresų taisymai pagal „Google“ paieškų patikrą; (B) žymų SEO pavadinimai papildomi prekių kategorijos pavadinimu. Puslapiai su lankytojais ta kalba neliečiami. Be „go“ – tik bandymas (nieko nerašo į svetainę).
error_reporting(E_ERROR); ini_set('memory_limit','1024M'); $go=($args[0]??'')==='go'; $D=getenv('HOME').'/irankiai-vertimai'; $code=file_get_contents("$D/kw3.php"); $cut=strpos($code,'$C=[];$B=[]'); eval(str_replace('__DIR__',var_export($D,true),substr($code,5,$cut-5))); // $H,$g,$V,$I,$src,$L,$h
global $wpdb; $T=sitr_tbl(); $k=fn($s)=>md5(sitr_norm(html_entity_decode($s,ENT_QUOTES|ENT_HTML5,'UTF-8')));
$row=function($l,$s) use($wpdb,$T,$k){ foreach(array_unique([$s,wptexturize($s)]) as $c){ $r=$wpdb->get_row($wpdb->prepare("select src,dst from $T where lang=%s and hash=%s and dst<>''",$l,$k($c))); if($r) return $r; } return null; };
$E='(?=$| [|\-–—:] )'; $by=[]; foreach($I as $x) $by[$x[0]]=$x; $out=[]; $bk=''; $n=['A'=>0,'adresai'=>0,'B'=>0,'B saltinis'=>0]; $sk=[];
// A: [kalba][id] => [[regex, pakeitimas], ...]; adresams: [kalba][id] => [regex, pakeitimas] (taikoma išverstam adresui)
$A=$h==='kabinam.lt'?[
 'hu'=>['p3787'=>[['/szívecske medál/u','szívecske kitűző'],['/Szívecske medál/u','Szívecske kitűző']]],
 'lv'=>['p3096'=>[['/atslēgas pakari(?= |$)/u','atslēgu piekariņi']],'p2662'=>[['/pakaramais/u','atslēgu piekariņš']],'p2131'=>[['/^Atslēgu gredzeni/u','Atslēgu piekariņi']]],
 'et'=>['p2681'=>[['/^Graveeritud ripats/u','Graveeritud võtmehoidja']],'p2538'=>[['/^Graveeritud ripats/u','Graveeritud võtmehoidja']]],
 'bg'=>['p2300'=>[['/връв за ключове/u','връзка за ключове']]],
 'hr'=>['p5141'=>[['/emajlirani pin'.$E.'/u','emajlirani bedž (pin)']]],
 'nl'=>['p5729'=>[['/^Muzieknoot-pin met/u','Muzieknoot – speldje (pin) met']],'p4659'=>[['/^Verrassingspin \| /u','Emaille pin | ']]],
]:($h==='pinnpatch.eu'?['pt'=>['t62'=>[['/^Patch /u','Patches ']],'t59'=>[['/^Patch /u','Patches ']]],'nl'=>['t62'=>[['/^Pro-Oekraïne-patch(?= )/u','Pro-Oekraïne-patches']],'t59'=>[['/^Oekraïne-patch(?= )/u','Oekraïne-patches']]]]:[]);
$S=$h==='kabinam.lt'?[
 'hu'=>['p3787'=>['/^.*$/','piros-szivecske-kituzo']],
 'lv'=>['p3096'=>['/atslegas-pakari/','atslegu-piekarini'],'p2662'=>['/pakaramais/','atslegu-piekarins'],'p2131'=>['/atslegu-gredzeni/','atslegu-piekarini']],
 'et'=>['p2681'=>['/graveeritud-ripats/','graveeritud-votmehoidja'],'p2538'=>['/graveeritud-ripats/','graveeritud-votmehoidja']],
]:[];
foreach($A as $l=>$ids) foreach($ids as $id=>$rules){ $x=$by[$id]??null; if(!$x||!sitr_public($l)){ $out[]="A $l $id: NERASTA"; continue; } [, , ,$t0,$y0]=$x; $v=$V["$l|$id"]??0; $found=false;
 foreach(array_unique([$t0,$y0]) as $s){ $r=$row($l,$s); if(!$r){ continue; } $found=true; $d=$r->dst; foreach($rules as [$re,$to]) $d=preg_replace($re,$to,$d); if($d===$r->dst||$d===null){ $out[]="A $l $id: nekeista „{$r->dst}“"; continue; } if($v>0){ $sk["$l|$id"]=1; $out[]="A $l $id: lankytojų $v – palikta „{$r->dst}“"; continue; } $n['A']++; $out[]="A $l $id: {$r->dst}  =>  $d"; if($go){ $bk.=json_encode([$l,$r->src,$r->dst],JSON_UNESCAPED_UNICODE)."\n"; sitr_save($l,$r->src,$d,2); } }
 if(!$found) $out[]="A $l $id: vertimo eilutė nerasta (pavadinimas „{$t0}“, SEO „{$y0}“)";
 if(isset($S[$l][$id])&&$id[0]==='p'){ $pn=get_post((int)substr($id,1))->post_name; $m=sitr_slugs($l); $cur=$m[$pn]??($m[rawurldecode($pn)]??''); $key=isset($m[$pn])?$pn:rawurldecode($pn); $new=$cur===''?'':preg_replace($S[$l][$id][0],$S[$l][$id][1],$cur,1); if($cur===''||$new===$cur) $out[]="adresas $l $id: nekeista „{$cur}“ (originalas $pn)"; elseif($v>0) $out[]="adresas $l $id: lankytojų $v – paliktas „{$cur}“"; else { $n['adresai']++; $out[]="adresas $l $id: $cur  =>  $new"; if($go){ $bk.=json_encode(['slug',$l,$key,$cur],JSON_UNESCAPED_UNICODE)."\n"; $no=sitr_set_slugs($l,[$key=>$new]); if($no) $out[]="adresas $l $id: NELEISTA ".json_encode($no,JSON_UNESCAPED_UNICODE); } } } }
// B: žymos – SEO pavadinimas „Žyma – kategorija | svetainė“
$tags=$h==='pinnpatch.eu'?['t60','t61']:($h==='kabinam.lt'?['t129']:[]); $all=fn($l)=>'/'.implode('|',$H[$l]).'/u'; $BRX='/pin.?n.?patch|pin\s*(?:and|&|&amp;)\s*patch|pinnpatch(\.\w+)?|kabinam(\.lt)?/iu'; $has=fn($l,$t)=>preg_match($all($l),kwn(preg_replace($BRX,' ',$t))); $cut2=function($t) use($BRX){ if(preg_match('/^(.*?)(\s+[|\-–—]\s+[^|\-–—]*)$/u',$t,$m)&&preg_match($BRX,$m[2])) return [$m[1],$m[2]]; return [$t,'']; };
foreach($tags as $id){ $x=$by[$id]??null; if(!$x){ $out[]="B $id: NERASTA"; continue; } [, $tx, ,$t0,$y0]=$x; $tid=(int)substr($id,1);
 $pids=get_posts(['post_type'=>'product','numberposts'=>-1,'post_status'=>'publish','fields'=>'ids','tax_query'=>[['taxonomy'=>$tx,'terms'=>$tid]]]); $cnt=[];
 foreach($pids as $pid) foreach(wp_get_post_terms($pid,'product_cat') as $c){ $cx=$by['t'.$c->term_id]??null; if(!$cx||$cx[1]!=='product_cat'||$cx[2]<0) continue; $cnt[$c->term_id]=($cnt[$c->term_id]??0)+1; }
 foreach(array_keys($cnt) as $c) if(!$has($src,$by['t'.$c][3])) unset($cnt[$c]); $top=array_keys($cnt); if(!$top){ $out[]="B $id: žymos prekės neturi prekių kategorijos su prekės žodžiu"; continue; }
 $tw=array_filter(explode(' ',kwn($t0)),fn($w)=>mb_strlen($w)>=5); $pick=null; foreach($top as $c){ $cnm=kwn($by['t'.$c][3]); foreach($tw as $w) if(mb_strpos($cnm,mb_substr($w,0,5))!==false){ $pick=$c; break 2; } }
 if($pick===null){ usort($top,fn($a,$b)=>get_term($a)->count<=>get_term($b)->count); $pick=$top[0]; } $cats=[$pick];
 $cn=array_map(fn($c)=>trim(preg_replace('/\s*\([^)]*\)/u','',$by['t'.$c][3])),$cats); $out[]="B $id „{$t0}“ | SEO „{$y0}“ | prekių ".count($pids).' | parinkta: '.implode(', ',$cn).' | iš: '.implode(', ',array_map(fn($c)=>$by['t'.$c][3],$top));
 [, $suf0]=$cut2($y0); $ynew=$t0.' – '.implode(', ',$cn).$suf0; $vs=$V["$src|$id"]??0; $srcOk=$has($src,$y0); $plan=[]; $block=false;
 foreach($L as $l){ if($l===$src) continue; $tl=$g($l,$t0)?:$t0; $cur=$g($l,$y0); $cl=[]; foreach($cats as $c){ $q=trim(preg_replace('/\s*\([^)]*\)/u','',$g($l,$by['t'.$c][3]))); if($q!=='') $cl[]=$q; } $v=$V["$l|$id"]??0;
  if($cur!==''&&$has($l,$cur)){ $plan[$l]=[$cur,$cur,'jau yra']; continue; }
  if(!$cl){ $out[]="B $l $id: nėra kategorijos vertimo – praleista"; if($v>0&&$cur==='') $block=true; $plan[$l]=[$cur,$cur,'nėra']; continue; }
  if($cur!==''){ [$base,$suf]=$cut2($cur); if($suf==='') $suf=$suf0; } else { $base=$tl; $suf=$suf0; }
  $new=$base.' – '.implode(', ',$cl).$suf; if(!$has($l,$new)){ $out[]="B $l $id: sudarytame pavadinime nėra prekės žodžio „{$new}“ – praleista"; $plan[$l]=[$cur,$cur,'nėra']; continue; }
  if($v>0){ $sk["$l|$id"]=1; if($cur==='') $block=true; $plan[$l]=[$cur,$cur,"lankytojų $v"]; $out[]="B $l $id: lankytojų $v – palikta „{$cur}“"; continue; }
  $plan[$l]=[$cur,$new,'keisti']; $n['B']++; $out[]="B $l $id: ".($cur?:'(nėra)')."  =>  $new"; if($go){ $bk.=json_encode([$l,$y0,$cur],JSON_UNESCAPED_UNICODE)."\n"; sitr_save($l,$y0,$new,2); } }
 // šaltinio kalba: keičiama tik jei be lankytojų ir nė vienas lankomas vertimas neliktų be pavadinimo
 if($srcOk) $out[]="B $src $id: šaltinio pavadinime prekės žodis jau yra"; elseif($vs>0) $out[]="B $src $id: lankytojų $vs – paliktas „{$y0}“"; elseif($block) $out[]="B $src $id: šaltinis nekeičiamas (lankoma kalba be vertimo)"; elseif(!$has($src,$ynew)) $out[]="B $src $id: sudarytame pavadinime nėra prekės žodžio „{$ynew}“";
 else { $n['B saltinis']++; $out[]="B $src $id: $y0  =>  $ynew"; if($go){ $yt=get_option('wpseo_taxonomy_meta',[]); $bk.=json_encode(['termmeta',$tx,$tid,$yt[$tx][$tid]['wpseo_title']??''],JSON_UNESCAPED_UNICODE)."\n"; foreach($plan as $l=>[$cur,$new]) if($new!=='') sitr_save($l,$ynew,$new,2); WPSEO_Taxonomy_Meta::set_values($tid,$tx,['wpseo_title'=>$ynew]);
   try{ $ind=YoastSEO()->classes->get(\Yoast\WP\SEO\Repositories\Indexable_Repository::class)->find_by_id_and_type($tid,'term'); YoastSEO()->classes->get(\Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type($tid,'term',$ind); }catch(\Throwable $e){ $out[]='Yoast indeksas: '.$e->getMessage(); } } } }
if($bk) file_put_contents(getenv('HOME').'/atsargine-'.str_replace('.','-',$h).'/pries-kw13.jsonl',$bk,FILE_APPEND);
$sum="$h ".json_encode($n,JSON_UNESCAPED_UNICODE).'; palikta dėl lankytojų '.count($sk).($go?' ĮRAŠYTA':' (bandymas)'); @file_put_contents(ABSPATH.'../../kabinam.lt/public_html/wp-content/uploads/zz-kwp/kw13-'.$h.'.txt',$sum."\n".implode("\n",$out)."\n"); echo $sum."\n";
