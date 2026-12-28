<?php global $wpdb; $K=require __DIR__.'/kwz.php'; $T=sitr_tbl(); $h=parse_url(home_url(),PHP_URL_HOST); $L=sitr_langs(); $V=[]; $by=[]; foreach($L as $k=>$x) $by[$x['locale']]=$k;
foreach($wpdb->get_results("select obj,lang,sum(n) n from {$wpdb->prefix}kiriro_stat where src<>'Vidinis' and t='p' group by obj,lang") as $r) $V[($by[$r->lang]??$r->lang).'|'.$r->obj]=(int)$r->n;
$tr=[]; foreach($wpdb->get_results("select lang,hash,dst from $T where dst<>'' and char_length(src)<700") as $r) $tr[$r->lang][$r->hash]=$r->dst;
$g=function($l,$s) use(&$tr){ foreach([$s,wptexturize($s)] as $c){ $t=$tr[$l][md5(sitr_norm(html_entity_decode($c,ENT_QUOTES|ENT_HTML5,'UTF-8')))]??''; if($t!=='') return sitr_plain($t); } return ''; };
$O=[]; $C=[]; $GR=[]; $S=[];
foreach(get_posts(['post_type'=>'product','numberposts'=>-1,'post_status'=>'publish']) as $p){ $c=implode(' ',wp_get_post_terms($p->ID,'product_cat',['fields'=>'slugs'])); $n=kwn($p->post_title.' '.$c.' '.$p->post_name);
 $gr = strpos($h,'pinnpatch')!==false ? ((strpos($c,'patch')!==false && strpos($c,'pin')===false) || preg_match('/patch/',kwn($p->post_title)) ? 0:1) : (preg_match('/smeigtukai-pins|pinnpatch/',$c)&&!preg_match('/raktu-pakabukai/',$c)?1:(preg_match('/raktu-pakabukai/',$c)&&!preg_match('/smeigtukai/',$c)?2:(preg_match('/rakt|pakabuk/',kwn($p->post_title))?2:1)));
 $GR[$p->ID]=[$gr,$p->post_title,$c]; $y=wpseo_replace_vars((string)get_post_meta($p->ID,'_yoast_wpseo_title',true)?:'%%title%%',$p); $d=wpseo_replace_vars((string)get_post_meta($p->ID,'_yoast_wpseo_metadesc',true),$p);
 $sl=rawurldecode($p->post_name); $S[$p->ID]=[$sl,$y,$d];
 foreach($L as $l=>$_){ if(!sitr_public($l)||!isset($K[$l])) continue; $re='/'.$K[$l][$gr].'/u'; $t=$g($l,$p->post_title); $yt=$g($l,$y); $dt=$g($l,$d); $s=sitr_slugs($l)[$sl]??''; $v=$V["$l|$p->ID"]??0;
  $f=''; foreach(['T'=>$t,'Y'=>$yt,'D'=>$dt,'S'=>$s] as $k=>$x){ if($x==='') $f.=strtolower($k); elseif(!preg_match($re,kwn($x))) $f.=$k; }
  @$C[$l]['viso']++; if($v) @$C[$l]['lank']++; else foreach(str_split($f?:'-') as $q) @$C[$l][$q]++;
  if($f!=='') $O[$l][$p->ID]=[$f,$v,$t,$yt,$dt,$s]; } }
file_put_contents(ABSPATH.'wp-content/uploads/zz-kw.json',json_encode(['O'=>$O,'C'=>$C,'G'=>$GR,'S'=>$S],JSON_UNESCAPED_UNICODE)); echo "$h ".count($GR).' '.json_encode(array_count_values(array_column($GR,0)))."\n";
