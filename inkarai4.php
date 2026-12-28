<?php global $wpdb; $T=sitr_tbl(); $n=[]; $x=0; $f=fopen(getenv('HOME').'/atsargine-kabinam-lt/pries-inkarai.jsonl','a');
$P=['fi'=>['~(\{/\d\}) \.\.\. (\{\d\}(?:Pride Pin|Kawaii Food Pin|Space Pin|[^{]*Pin)\{)~u'=>'$1 mallistosta $2'],
'hu'=>['~(\{/\d\}) -b[óő]l (\{(\d)\}[^{]*Pin\{/\3\})~u'=>'$1 a(z) $2 kollekcióból'],
'et'=>['~(\{/\d\}) alates (\{\d\}[^{]*Pin\{)~u'=>'$1 kollektsioonist $2'],
'hr'=>['~(\{/\d\}) od (\{\d\}[^{]*Pin\{)~u'=>'$1 iz kolekcije $2','~\bCrni (\{\d\})mačka~u'=>'Crna $1mačka','~\bcrni (\{\d\})mačka~u'=>'crna $1mačka'],
'pl'=>['~\bCzarny (\{\d\})kotka~u'=>'Czarna $1kotka','~Czarno-białe (\{\d\})kotka~u'=>'Czarno-biała $1kotka'],
'bg'=>['~\bЧерно (\{\d\})котка~u'=>'Черна $1котка','~\bтози (\{\d\})висококачествена значка~u'=>'тази $1висококачествена значка'],
'el'=>['~Μαύρο (\{\d\})γάτα~u'=>'Μαύρη $1γάτα','~αυτό το (\{\d\})καρφίτσα~u'=>'αυτή η $1καρφίτσα'],
'lv'=>['~\bMelna (\{\d\})kaķis~u'=>'Melns $1kaķis'],
'uk'=>['~\bЧорний (\{\d\})кішка~u'=>'Чорна $1кішка','~Чорно-біле (\{\d\})кішка~u'=>'Чорно-біла $1кішка'],
'sk'=>['~ al (?=\p{L}|\{)~u'=>' alebo ']];
$P['hu']['~ a\(z\) (\{\d\})(Pride|Kawaii|Space)~u']=' a $1$2'; $S=[];
foreach($P as $l=>$p) foreach($wpdb->get_results($wpdb->prepare("select lang,src,dst from $T where lang=%s and dst<>''",$l)) as $r){ $d=preg_replace(array_keys($p),array_values($p),$r->dst); if($d===null||$d===$r->dst) continue; if(!sitr_same_tags($r->src,$d)){ $x++; continue; } fwrite($f,json_encode($r,JSON_UNESCAPED_UNICODE)."\n"); if(sitr_save($l,$r->src,$d,2)) $n[$l]=($n[$l]??0)+1; if(count($S[$l]??[])<2) $S[$l][]=mb_substr($d,0,150); }
echo json_encode($n)." $x\n"; file_put_contents(ABSPATH.'wp-content/uploads/zz-ilgiai.json',json_encode($S,JSON_UNESCAPED_UNICODE));
