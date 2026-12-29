<?php // skaitymui: kept.php <kalba> [id riba] – unikalūs sakiniai su žymėmis be šabloninių; zz-kept-<k>.txt
$l=$args[0]; $LIM=(int)($args[1]??6140); $R=[]; foreach(file(__DIR__.'/seg-remai.txt',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $x){$y=explode('|',$x); if($y[0]===$l) $R=$y;}
$low=fn($s)=>mb_strtolower($s); $skip=array_map($low,array_filter([$R[1]??'',$R[2]??'',$R[3]??'',$R[4]??'',$R[5]??'',$R[6]??'']));
$U=[]; foreach(file(WP_CONTENT_DIR."/uploads/zz-dsc-$l.txt",FILE_IGNORE_NEW_LINES) as $x){ $p=explode('|',$x,4); if(count($p)<4||(int)$p[2]>$LIM) continue; [$s,$t]=array_pad(explode('|~|',$p[3],2),2,''); if(strpos($s,'{1}')===false||preg_match('~^\{1\}Style~',$s)) continue;
 $t=preg_replace(['~\{\d+\}~','~\{/\d+\}~'],['[',']'],$t); $t=str_replace('[]','',$t);
 foreach(preg_split('~(?<=[.!?…])\]*\K\s+(?=[\p{Lu}\[“„«"¿¡])~u',$t) as $q){ if(strpos($q,'[')===false) continue; $z=$low($q); foreach($skip as $w) if(mb_strpos($z,$w)!==false) continue 2; if(preg_match('~^\[[^\]]*\][.!?]?$~u',$q)) continue; $U[$q]=1; } }
file_put_contents(WP_CONTENT_DIR."/uploads/zz-kept-$l.txt","\xEF\xBB\xBF".implode("\n",array_keys($U))."\n"); echo "$l ".count($U)."\n";
