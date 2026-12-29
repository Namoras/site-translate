<?php // kw18.php [go]: ankstesni kw* scenarijai keitė tik pirmą rastą pavadinimo vertimo eilutę (šaltinis su „-“), o puslapio H1 ima kitą to paties pavadinimo eilutę (šaltinis po wptexturize su „–“). Čia kiekvienai pakeistai eilutei iš pries-kw*.jsonl randami to paties šaltinio variantai: jei variante liko senas vertimas – įrašomas dabartinis. Be „go“ – tik bandymas.
error_reporting(E_ERROR); ini_set('memory_limit','1024M'); $go=($args[0]??'')==='go';
global $wpdb; if(!function_exists('sitr_tbl')) die("nėra vertimų įskiepio – nėra ką tikrinti\n");
$T=sitr_tbl(); $h=preg_replace('/^www\./','',parse_url(home_url(),PHP_URL_HOST));
$k=fn($s)=>md5(sitr_norm(html_entity_decode($s,ENT_QUOTES|ENT_HTML5,'UTF-8')));
$bd=getenv('HOME').'/atsargine-'.str_replace('.','-',$h); if(!is_dir($bd)||!is_writable($bd)) die("nėra kopijų aplanko – nieko nekeista\n");
$get=fn($l,$s)=>$wpdb->get_row($wpdb->prepare("select src,dst from $T where lang=%s and hash=%s and dst<>''",$l,$k($s)));
$detex=fn($s)=>strtr(html_entity_decode($s,ENT_QUOTES|ENT_HTML5,'UTF-8'),['–'=>'-','—'=>'-','’'=>"'",'‘'=>"'",'“'=>'"','”'=>'"','…'=>'...']);
$E=[]; $F=[];
foreach(['kw4','kw9','kw12','kw13','kw15','kw17','tit9'] as $f){ $p="$bd/pries-$f.jsonl"; if(!is_file($p)) continue; $c=0;
 foreach(file($p,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $ln){ $a=json_decode($ln,true); if(!is_array($a)||count($a)!==3||!is_string($a[0])||!is_string($a[1])||!is_string($a[2])||$a[0]==='src'||!preg_match('/^[a-z]{2,3}$/',$a[0])||$a[1]===''||$a[2]==='') continue; $E[$a[0]."\0".$a[1]][$a[2]]=$f; $c++; } $F[]="$f $c"; }
$st=['eilučių kopijose'=>count($E),'nebėra eilutės'=>0,'nepakeista'=>0,'be varianto'=>0,'variantas vienodas'=>0,'pasenęs variantas'=>0,'kitoks variantas'=>0]; $out=[]; $n=0; $done=[];
foreach($E as $key=>$olds){ [$l,$s]=explode("\0",$key,2); $r=$get($l,$s); if(!$r){ $st['nebėra eilutės']++; continue; } $cur=$r->dst; if(isset($olds[$cur])){ $st['nepakeista']++; continue; }
 $found=false; foreach(array_unique([wptexturize($s),$detex($s),wptexturize($detex($s))]) as $c){ if($k($c)===$k($s)) continue; $rc=$get($l,$c); if(!$rc||$rc->src===$r->src) continue; $found=true; $dk=$l."\0".$rc->src; if(isset($done[$dk])) continue; $done[$dk]=1;
  if($rc->dst===$cur){ $st['variantas vienodas']++; continue; }
  if(isset($olds[$rc->dst])){ $st['pasenęs variantas']++; $out[]="$l PASENĘS ({$olds[$rc->dst]}): {$rc->src} | {$rc->dst}  =>  $cur";
   if($go){ if(file_put_contents("$bd/pries-kw18.jsonl",json_encode([$l,$rc->src,$rc->dst],JSON_UNESCAPED_UNICODE)."\n",FILE_APPEND)===false) die("KOPIJA NEĮRAŠYTA – sustota, įrašyta $n\n"); sitr_save($l,$rc->src,$cur,2); $n++; } }
  else { $st['kitoks variantas']++; $out[]="$l KITOKS: {$rc->src} | variante „{$rc->dst}“ | pakeistoje „{$cur}“ | buvo „".implode('“ / „',array_keys($olds)).'“'; } }
 if(!$found) $st['be varianto']++; }
$sum="$h kopijos: ".implode(', ',$F)."; ".json_encode($st,JSON_UNESCAPED_UNICODE).($go?" ĮRAŠYTA $n":' (bandymas)'); $u=ABSPATH.'../../kabinam.lt/public_html/wp-content/uploads/zz-kwp'; @mkdir($u); @file_put_contents("$u/kw18-$h.txt",$sum."\n".implode("\n",$out)."\n"); echo $sum."\n";
