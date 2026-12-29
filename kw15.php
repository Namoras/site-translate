<?php // kw15.php [go]: siauresni ieškomi raktažodžiai pavadinimuose pagal „Google“ duomenis (2026-12-29): (1) dekoratyviniai smeigtukai = „sagė“ (brooch) 15 kalbų; (2) pavienės prekės ir kategorijos – ieškomas požymis (automobiliui, metalinis, juokingas, vyrui ir pan.). Puslapiai su lankytojais ta kalba neliečiami. Adresai nekeičiami. Be „go“ – tik bandymas.
error_reporting(E_ERROR); ini_set('memory_limit','1024M'); $go=($args[0]??'')==='go'; $D=getenv('HOME').'/irankiai-vertimai'; $code=file_get_contents("$D/kw3.php"); $cut=strpos($code,'$C=[];$B=[]'); eval(str_replace('__DIR__',var_export($D,true),substr($code,5,$cut-5))); // $H,$g,$V,$I,$src,$L,$h
global $wpdb; $T=sitr_tbl(); $k=fn($s)=>md5(sitr_norm(html_entity_decode($s,ENT_QUOTES|ENT_HTML5,'UTF-8')));
$row=function($l,$s) use($wpdb,$T,$k){ foreach(array_unique([$s,wptexturize($s)]) as $c){ $r=$wpdb->get_row($wpdb->prepare("select src,dst from $T where lang=%s and hash=%s and dst<>''",$l,$k($c))); if($r) return $r; } return null; };
$E='(?=$| [|\-–—:] )'; $S='(?= [|\-–—] )'; $K=$h==='kabinam.lt'; $P=$h==='pinnpatch.eu'; $A=[]; $add=function($l,$ids,$re,$to) use(&$A){ foreach((array)$ids as $id) $A[$l][$id][]=[$re,$to]; };
// (1) dekoratyviniai smeigtukai su akmenukais – sagė
$BL=$K?[5488,5482,5476,5467,5461,5456,5450,5445,5440,5433,5424,5417,5410,5396,5392,5384,5375]:($P?[6967,6514,6504,6492,6482,6463,6451,6432,6413,6384,6379]:[]); $BL=array_map(fn($i)=>"p$i",$BL);
$BR=['de'=>['/ – Anstecker \(Pin\)'.$E.'/u',' – Brosche (Anstecker)'],'fr'=>['/ – (pin[\'’]s)'.$E.'/u',' – broche ($1)'],'pl'=>['/ – przypinka \(pin\)'.$E.'/u',' – broszka (przypinka)'],'fi'=>['/ – pinssi'.$E.'/u',' – rintaneula (pinssi)'],
 'da'=>['/ – reversnål \(pin\)'.$E.'/u',' – broche (pin)'],'nl'=>['/ – speldje \(pin\)'.$E.'/u',' – broche (speldje)'],'sv'=>['/ – kavajnål \(pin\)'.$E.'/u',' – brosch (pin)'],'es'=>['/ – pin de solapa'.$E.'/u',' – broche (pin de solapa)'],'pt'=>['/ – pin de lapela'.$E.'/u',' – broche (pin de lapela)'],
 'uk'=>['/ – значок \(пін\)'.$E.'/u',' – брошка (значок)'],'bg'=>['/ – значка'.$E.'/u',' – брошка (значка)'],'cs'=>['/ – odznak \(pin\)'.$E.'/u',' – brož (odznak)'],'hu'=>['/ – kitűző \(pin\)'.$E.'/u',' – bross (kitűző)'],'el'=>['/ – καρφίτσα \(pin\)'.$E.'/u',' – καρφίτσα πέτου (pin)']];
if($K) $BR['eng']=['/ – pin badge'.$E.'/u',' – brooch (pin badge)'];
foreach($BR as $l=>[$re,$to]) $add($l,$BL,$re,$to);
// (2) pavienės prekės ir kategorijos
if($K){
 $add('de','p2320','/ – Schlüsselanhänger'.$E.'/u',' – Auto-Schlüsselanhänger'); $add('de','p2003','/ – Schlüsselanhänger'.$E.'/u',' – Metall-Schlüsselanhänger'); $add('de','p1772','/ – Schlüsselanhänger'.$E.'/u',' – bestickter Schlüsselanhänger'); $add('de','p2914','/ – Schlüsselanhänger'.$E.'/u',' – Glücksbringer-Schlüsselanhänger');
 $add('fr','p2796','/ – porte-clés brodé'.$E.'/u',' – porte-clés brodé pour homme'); $add('fr','p2798','/ – porte-clés brodé'.$E.'/u',' – porte-clés voiture brodé'); $add('fr',['p1878','p1785'],'/ – porte-clés'.$E.'/u',' – porte-clés voiture'); $add('fr',['p2672','p2264','p2010'],'/ – porte-clés'.$E.'/u',' – porte-clés en métal'); $add('fr','p2815','/ – porte-clés brodé'.$E.'/u',' – porte-clés en tissu brodé'); $add('fr','p2783','/ – porte-clés brodé'.$E.'/u',' – porte-clés rigolo brodé');
 $add('fr','t133','/^Cadeaux rigolos pour les amis'.$S.'/u','Cadeaux et porte-clés rigolos pour les amis');
 $add('it','p3050','/ – portachiavi'.$E.'/u',' – portachiavi auto'); $add('it','p2010','/ – portachiavi'.$E.'/u',' – portachiavi in metallo'); $add('it','p1772','/ – portachiavi'.$E.'/u',' – portachiavi ricamato');
 $add('es',['p3425','p2811','p2783'],'/ – llavero bordado'.$E.'/u',' – llavero bordado divertido'); $add('es','p2798','/ – llavero bordado'.$E.'/u',' – llavero bordado para coche'); $add('es','p2796','/ – llavero bordado'.$E.'/u',' – llavero bordado para hombre'); $add('es',['p2824','p2815','p2809'],'/ – llavero bordado'.$E.'/u',' – llavero de tela bordado'); $add('es','p2003','/ – llavero'.$E.'/u',' – llavero metálico');
 $add('pt','p2796','/ – porta-chaves bordado'.$E.'/u',' – porta-chaves bordado para homem'); $add('pt','p2798','/ – porta-chaves bordado'.$E.'/u',' – porta-chaves bordado para carro'); $add('pt','p1878','/ – porta-chaves'.$E.'/u',' – porta-chaves para carro');
 $add('nl',['p3050','p2672','p2010','p2003'],'/ – sleutelhanger'.$E.'/u',' – metalen sleutelhanger'); $add('nl','p2314','/ – sleutelhanger'.$E.'/u',' – sleutelhanger voor geluk'); $add('nl','p2009','/ – sleutelhanger'.$E.'/u',' – gouden sleutelhanger');
 $add('nl','t133','/^Grappige cadeaus voor vrienden'.$S.'/u','Grappige cadeaus en sleutelhangers voor vrienden'); $add('nl','t135','/^Cadeaus voor kinderen en tieners'.$S.'/u','Cadeaus en sleutelhangers voor kinderen en tieners');
 $add('da',['p3425','p2813','p2811','p2796','p2783'],'/ – broderet nøglering'.$E.'/u',' – sjov broderet nøglering'); $add('da','p2798','/ – broderet nøglering'.$E.'/u',' – broderet bil-nøglering');
 $add('sv',['p2920','p2558','p2539'],'/ – nyckelring'.$E.'/u',' – söt nyckelring'); $add('sv','p2653','/ – nyckelring'.$E.'/u',' – nyckelring med karbinhake'); $add('sv','p2009','/ – nyckelring'.$E.'/u',' – nyckelring i guld');
 $add('sv','t133','/^Roliga presenter till vänner'.$S.'/u','Roliga presenter och nyckelringar till vänner'); $add('sv','t135','/^Presenter till barn och tonåringar'.$S.'/u','Presenter och nyckelringar till barn och tonåringar');
 $add('fi',['p2216','p1878','p1785'],'/ – avaimenperä'.$E.'/u',' – auton avaimenperä'); $add('fi','p2558','/ – avaimenperä'.$E.'/u',' – pupu-avaimenperä');
 $add('hu',['p2320','p2264','p2216','p1785'],'/ – kulcstartó'.$E.'/u',' – autós kulcstartó'); $add('hu',['p2832','p2796'],'/ – hímzett kulcstartó'.$E.'/u',' – hímzett férfi kulcstartó');
 $add('pl',['p2672','p2010','p2003'],'/ – brelok do kluczy'.$E.'/u',' – brelok metalowy do kluczy'); $add('pl',['p2613','p2525','p2343'],'/ – brelok do kluczy'.$E.'/u',' – breloczek do kluczy');
 $add('el','p2894','/ – μπρελόκ μοτοσικλέτας'.$E.'/u',' – μπρελόκ αυτοκινήτου και μοτοσικλέτας');
 $add('ro','t135','/^Cadouri pentru copii și adolescenți'.$S.'/u','Cadouri și brelocuri pentru copii și adolescenți');
 $add('eng',['p3561','p3430','p2963','p2818','p2800','p2780','p2293'],'/ – motorcycle keychain'.$E.'/u',' – motorcycle keychain (keyring)');
}
if($P){
 $add('de',['p5258','p5201'],'/ – Aufnäher \(Patch\)'.$E.'/u',' – lustiger Aufnäher (Patch)'); $add('de','t26','/^Metall-Pins'.$S.'/u','Metall-Pins & Anstecker'); $add('de','t49','/^Reise-Pins'.$S.'/u','Reise-Pins & Anstecker');
 $add('es','p5814','/ – parche bordado'.$E.'/u',' – parche bordado de moto');
 $add('uk',['p6476','p4164'],'/ – емальований значок \(пін\)'.$E.'/u',' – емальований значок собаки (пін)');
}
$by=[]; foreach($I as $x) $by[$x[0]]=$x; $out=[]; $bk=''; $n=0; $np=[]; $sk=[]; $miss=[];
foreach($A as $l=>$ids){ if(!sitr_public($l)||$l===$src){ $out[]="$l: kalba praleista"; continue; } foreach($ids as $id=>$rules){ $x=$by[$id]??null; if(!$x){ $miss[]="$l $id nerasta"; continue; } [, , ,$t0,$y0]=$x; $v=$V["$l|$id"]??0; $did=false; $seen=[];
 foreach(array_unique([$t0,$y0]) as $s){ $r=$row($l,$s); if(!$r||isset($seen[$r->src])) continue; $seen[$r->src]=1; $d=$r->dst; foreach($rules as [$re,$to]) $d=preg_replace($re,$to,$d,1); if($d===$r->dst||$d===null) continue; if($v>0){ $sk["$l|$id"]=1; $out[]="$l $id: lankytojų $v – palikta „{$r->dst}“"; continue; } $did=true; $n++; $out[]="$l $id: {$r->dst}  =>  $d"; if($go){ $bk.=json_encode([$l,$r->src,$r->dst],JSON_UNESCAPED_UNICODE)."\n"; sitr_save($l,$r->src,$d,2); } }
 if($did) $np["$l|$id"]=1; elseif(!isset($sk["$l|$id"])) $miss[]="$l $id nekeista (".sitr_plain((string)($row($l,$t0)->dst??'nėra vertimo')).')'; } }
if($bk) file_put_contents(getenv('HOME').'/atsargine-'.str_replace('.','-',$h).'/pries-kw15.jsonl',$bk,FILE_APPEND);
$sum="$h eilučių $n; puslapių ".count($np).'; palikta dėl lankytojų '.count($sk).'; nekeista/nerasta '.count($miss).($go?' ĮRAŠYTA':' (bandymas)'); @file_put_contents(ABSPATH.'../../kabinam.lt/public_html/wp-content/uploads/zz-kwp/kw15-'.$h.'.txt',$sum."\n".implode("\n",$out)."\n--- nekeista\n".implode("\n",$miss)."\n"); echo $sum."\n";
