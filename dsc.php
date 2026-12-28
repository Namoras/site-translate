<?php // ilgų aprašymų eilutės: dsc.php <kalba> ; zz-dsc-<k>.txt hash|kiek prekių|šaltinis|vertimas
$l=$args[0]; $need=[]; $n=[]; $f=[];
foreach (wc_get_products(['limit'=>-1,'status'=>'publish']) as $p) { $h=$p->get_description(); if(trim($h)==='') continue; $x=new Sitr_Page(apply_filters('the_content',$h),$l); foreach($x->need as $k=>$s){$n[$k]=($n[$k]??0)+1; $f[$k]=$f[$k]??$p->get_id();} $need+=$x->need; }
sitr_load($need,$l); $o=''; $nu=0; $su=0; $ln=0; $ls=0; foreach($need as $k=>$s){ $t=(string)sitr_get($s,$l); $o.=substr($k,0,8)."|$n[$k]|$f[$k]|$s|~|$t\n"; $su+=mb_strlen($s); if(strpos($s,'{1}')!==false){$ln++;$ls+=mb_strlen($s);} }
file_put_contents(WP_CONTENT_DIR."/uploads/zz-dsc-$l.txt",$o); echo basename(dirname(ABSPATH))." $l eilučių ".count($need).", ženklų $su; su nuorodomis $ln, ženklų $ls\n";
