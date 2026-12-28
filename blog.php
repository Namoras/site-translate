<?php global $wpdb; $T=sitr_tbl(); $o=[]; $c=[]; foreach($wpdb->get_results("select lang,hash,src,dst from $T where dst<>'' and lang not in('ru','nn','ga','mt') and src like '%{1}%'") as $r){ $f=[]; $d=trim($r->dst); $s=trim($r->src);
if(preg_match('~:$~',$d)&&!preg_match('~:$~',$s)) $f[]='galas:';
if(preg_match('~: \{\d\}[^{}]{2,30}\{/\d\}(, \{\d\}[^{}]{2,30}\{/\d\})*\.(?: |$)~u',$d)&&!preg_match('~: \{\d\}[^{}]{2,30}\{/\d\}(, |\.)~u',$s)) $f[]='sarasas';
if(preg_match_all('~\{(\d)\}([^{}]*)\{/\1\}~u',$d,$m)&&count($m[2])>2&&count(array_unique(array_map('mb_strtolower',$m[2])))<count($m[2])&&preg_match_all('~\{(\d)\}([^{}]*)\{/\1\}~u',$s,$q)&&count(array_unique(array_map('mb_strtolower',$q[2])))==count($q[2])) $f[]='kartojasi';
if(preg_match('~\p{L}\.\.\. \{~u',$d)&&strpos($s,'...')===false) $f[]='daugtaskis';
if($f){ $c[$r->lang]=($c[$r->lang]??0)+1; $o[$r->hash]['s']=$s; $o[$r->hash]['f'][$r->lang]=implode('+',$f); if(in_array($r->lang,['de','eng','lt'])) $o[$r->hash]['d'][$r->lang]=$d; } }
file_put_contents(ABSPATH.'wp-content/uploads/zz-blog.json',json_encode(array_values($o),JSON_UNESCAPED_UNICODE)); echo count($o),' ',json_encode($c),"\n";
