<?php // vertimai, kur svetainės vardas „Kabinam“ išverstas; kbn.php [go] pataiso SEO pavadinimus: vertinys = prekės pavadinimo vertimas + „ | Kabinam“
global $wpdb; $T=sitr_tbl(); $go=($args[0]??'')==='go'; $n=0; $c=''; $o='';
foreach($wpdb->get_results("select lang,src,dst from $T where src like binary '%Kabinam%' and dst<>'' and dst not like '%kabinam%' and char_length(src)<400") as $r){
 $q=''; if(preg_match('/^(.+?) \| Kabinam$/u',$r->src,$m)){ $t=sitr_get($m[1],$r->lang); if($t===null){ $need=[md5(sitr_norm($m[1]))=>$m[1]]; sitr_load($need,$r->lang); $t=sitr_get($m[1],$r->lang);} if($t) $q=$t.' | Kabinam'; }
 $n++; $o.="$r->lang|$r->src|$r->dst|$q\n"; if($go&&$q!==''){ $c.=wp_json_encode([$r->lang,$r->src,$r->dst],JSON_UNESCAPED_UNICODE)."\n"; sitr_save($r->lang,$r->src,$q,2);} }
if($c) file_put_contents(getenv('HOME').'/atsargine-kabinam-lt/pries-trm.jsonl',$c,FILE_APPEND);
file_put_contents(WP_CONTENT_DIR.'/uploads/zz-kbn.txt',$o); echo "viso $n ".($go?'ĮRAŠYTA':'')."\n";
