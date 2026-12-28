<?php // meta aprašymų pradžia: „lt. “ likutis, pasikartojantis bendrinis žodis pradžioje; hr daiktavardžių formos
global $wpdb; $go=($args[0]??'')==='go'; $T=sitr_tbl(); $s=basename(dirname(ABSPATH)); $bk=fopen(getenv('HOME')."/atsargine-".str_replace('.','-',$s)."/pries-ged.jsonl",'a'); $n=[]; $o=[]; $M=[];
$k=fn($x)=>html_entity_decode($x,ENT_QUOTES|ENT_HTML5,'UTF-8');
foreach($wpdb->get_col("select m.meta_value from {$wpdb->postmeta} m join {$wpdb->posts} p on p.ID=m.post_id where m.meta_key='_yoast_wpseo_metadesc' and p.post_status='publish' and m.meta_value<>''") as $x) $M[$k($x)]=1;
$cap=fn($x)=>preg_replace_callback('/^(\P{L}*)(\p{Ll})/u',fn($m)=>$m[1].mb_strtoupper($m[2]),$x);
foreach(sitr_langs() as $l=>$x0){ $l=is_string($l)?$l:$x0; foreach($wpdb->get_results($wpdb->prepare("select src,dst from $T where lang=%s and char_length(dst)>25",$l)) as $r){ $d=$r->dst; $meta=isset($M[$k($r->src)]); $t='';
 if(preg_match('/^lt[.,]?\s+(?=\p{Lu})/u',$d)){ $d=preg_replace('/^lt[.,]?\s+/u','',$d); $t='lt'; }
 if($meta&&preg_match('/^([^.!?:]{4,32})\.\s+(.{45,})$/us',$d,$m)&&!preg_match('/[–—«„"]/u',$m[1])&&preg_match('/^[\p{L}-]{4,}/u',$m[1],$w)){ $q=mb_strtolower(mb_substr($w[0],0,max(4,min(9,mb_strlen($w[0])-1)))); if(mb_strpos(mb_strtolower($m[2]),$q)!==false){ $d=$cap($m[2]); $t.='dubl'; } }
 if($l==='hr'){ $e=preg_replace(['/Ključne privjeske/u','/Prsten(?:ovi|jaci) za ključeve/u','/Prstenjaci(?!\p{L})/u','/prsten(?:ovi|jaci) za ključeve/u'],['Privjesci za ključeve','Privjesci za ključeve','Privjesci','privjesci za ključeve'],$d); $e=preg_replace_callback('/(?<=^|[.!?] )(\p{Lu}\p{L}+n)e ((?:\p{L}+n)e )?privjeske za ključeve/u',fn($m)=>$m[1].'i '.(!empty($m[2])?mb_substr($m[2],0,-2).'i ':'').'privjesci za ključeve',$e); if($e!==$d){ $d=$e; $t.='hr'; } }
 if($d===$r->dst||$d===''||!sitr_same_tags($r->dst,$d)) continue; $n["$l $t"]=($n["$l $t"]??0)+1; if($n["$l $t"]<=3) $o[]="$l $t: {$r->dst}\n  → $d"; if($go){ fwrite($bk,json_encode([$l,$r->src,$r->dst],JSON_UNESCAPED_UNICODE)."\n"); sitr_save($l,$r->src,$d,2); } } }
file_put_contents(ABSPATH.'wp-content/uploads/zz-ged.json',json_encode($o,JSON_UNESCAPED_UNICODE)); echo "$s ".json_encode($n)."\n";
