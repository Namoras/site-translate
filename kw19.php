<?php // kw19.php: tik skaito. Lietuviško šaltinio svetainėse (kabinam.lt, pinnpatch.lt) – ženkliukų grupės kategorijos ir žymos: pavadinimas, tikras SEO pavadinimas, lankytojai lietuvių kalba, ar yra žodis „pin“.
error_reporting(E_ERROR); ini_set('memory_limit','1024M'); $D=getenv('HOME').'/irankiai-vertimai'; $code=file_get_contents("$D/kw3.php"); $cut=strpos($code,'$C=[];$B=[]'); eval(str_replace('__DIR__',var_export($D,true),substr($code,5,$cut-5))); // $I,$V,$src,$h
$BRX='/pin.?n.?patch|pin\s*(?:and|&|&amp;)\s*patch|pinnpatch(\.\w+)?|kabinam(\.lt)?/iu'; $hasPin=fn($t)=>preg_match('/\bpin(s|as|ai|u|us|a)?\b/u',kwn(preg_replace($BRX,' ',(string)$t)));
if($src!=='lt') die("$h: šaltinis ne lietuvių kalba\n"); $n=0;
foreach($I as $x){ [$id,$ty,$gr,$t0,$y0]=$x; if($gr!==1||$id[0]==='p') continue; $v=$V["lt|$id"]??0; $n++; echo "$id $ty | lank. $v | ".($hasPin($t0.' '.$y0)?'turi':'NETURI')." | $t0 | $y0\n"; }
echo "$h ženkliukų kategorijų ir žymų: $n\n";
