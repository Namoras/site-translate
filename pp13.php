<?php // pp13.php: tik skaito. Iš pp10.php sąrašo padaro laukiamų (naujų) ir senų frazių failą gyvai patikrai.
$c=file_get_contents(getenv('HOME').'/irankiai-vertimai/pp10.php'); $a=strpos($c,'$M=['); $b=strpos($c,'$items='); eval(substr($c,$a,$b-$a)); $o=[];
foreach($M['kabinam.lt'] as [$k,$id,$h,$old,$new,$tr]){ $e=['lt'=>[trim($old),trim($new)]]; foreach($tr as $l=>$p) if($l!=='ru') $e[$l]=$p; $o[($k==='post'?'p':'t').$id]=$e; }
$u=ABSPATH.'../../kabinam.lt/public_html/wp-content/uploads/zz-kwp'; file_put_contents("$u/pp13-exp.json",json_encode($o,JSON_UNESCAPED_UNICODE)); echo count($o).' '.implode(',',array_map('count',$o))."\n";
