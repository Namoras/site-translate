<?php // lankomų puslapių pavadinimų vertimo klaidos (adresai nekeičiami): pv.php [go]; failas pv-<svetainė>.txt: kalba ~ originalo pradžia ~ naujas pavadinimas
global $wpdb; $T=sitr_tbl(); $go=($args[0]??'')==='go'; $site=basename(dirname(ABSPATH)); $nn=0; $c='';
$dec=fn($s)=>html_entity_decode($s,ENT_QUOTES|ENT_HTML5,'UTF-8'); $N=[];
foreach($wpdb->get_col("select post_title from {$wpdb->posts} where post_status='publish' and post_type in('product','page','post')") as $x) $N[$dec($x)]=1;
foreach($wpdb->get_col("select name from {$wpdb->terms}") as $x) $N[$dec($x)]=1; $N=array_keys($N);
foreach(file(__DIR__."/pv-$site.txt",FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $x){ [$l,$p,$t]=array_map('trim',explode('~',$x,3));
 $m=array_values(array_filter($N,fn($n)=>$n===$p)); if(!$m) $m=array_values(array_filter($N,fn($n)=>str_starts_with($n,$p))); if(count($m)!==1){echo "neaišku ".count($m)." $l $p\n";continue;}
 $old=[]; foreach(array_unique([$m[0],$dec(wptexturize($m[0])),wptexturize($m[0]),esc_html($m[0])]) as $s) foreach($wpdb->get_results($wpdb->prepare("select src,dst from $T where lang=%s and src=%s and dst<>''",$l,$s)) as $r){ $old[$r->dst]=1; if($r->dst===$t) continue; $nn++; if($go){ $c.=wp_json_encode([$l,$r->src,$r->dst],JSON_UNESCAPED_UNICODE)."\n"; sitr_save($l,$r->src,$t,2);} }
 if(!$old){echo "nėra vertimo $l $m[0]\n";continue;}
 foreach(array_keys($old) as $o){ if($o===$t||mb_strlen($o)<14) continue; foreach($wpdb->get_results($wpdb->prepare("select src,dst from $T where lang=%s and char_length(src)<320 and dst like %s",$l,'%'.$wpdb->esc_like($o).'%')) as $r){ $d=str_replace($o,$t,$r->dst); if($d===$r->dst||$r->src===$m[0]) continue; $nn++; if($go){ $c.=wp_json_encode([$l,$r->src,$r->dst],JSON_UNESCAPED_UNICODE)."\n"; sitr_save($l,$r->src,$d,2);} } } }
if($c) file_put_contents(getenv('HOME').'/atsargine-'.str_replace('.','-',$site).'/pries-pv.jsonl',$c,FILE_APPEND); echo "$site keičiama $nn".($go?' ĮRAŠYTA':'')."\n";
