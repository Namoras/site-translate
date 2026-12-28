<?php global $wpdb,$argv; $T=sitr_tbl(); $W=in_array('rasyti',$args??[],true);
$no='~post through|needle|\biron|display board|push the pin|standard pin|drugel|smaigal|spaustuk|Saugus tvirtinimas|pencil|pieštuk|kompas|compass|notebook|užrašin|apsiuvim|toy|Fuel|plugin|įskiep~ui';
$F=[ // frazės
'el'=>['καρφίτσες, καρφίτσες ή πινέζες'=>'κονκάρδες, καρφίτσες ή pins','στο πινέζα'=>'στην καρφίτσα','πινέζου'=>'pin','πινέζια'=>'pins','Μεταλλικός πείρος'=>'Μεταλλική καρφίτσα','ακίδα διαστήματος'=>'διαστημικό pin'],
'es'=>['esta {2}pasador espaciador'=>'este {2}pin espacial','Pasadores espaciadores'=>'Pines espaciales','pasador espaciador'=>'pin espacial'],
'hr'=>['ovaj pribadača'=>'ova značka','ukrasni pribadač'=>'ukrasna značka','drski pribadače'=>'drske značke','Metalni pribadače'=>'Metalne značke','takav čavlić'=>'takvu značku','Prostorni čavlići'=>'Svemirske značke','Priključak za svemir'=>'svemirska značka','Bedž za iglu'=>'Bedž'],
'hu'=>['kitűzők, csapok vagy tűk'=>'jelvények, kitűzők vagy pinek'],
'it'=>['i puntine'=>'i pin'],
'lt'=>['paauksuotos smeigtukės'=>'paauksuoti ženkliukai','smeigtukinis baneris'=>'ženkliukų vimpelas','Metalinis kaištis'=>'Metalinis ženkliukas','Tarpinių kaištelių'=>'Kosmoso ženkliukai','su smeigtuku ciferblato vaizdas'=>'formos ženkliuko ciferblato vaizdas'],
'pl'=>['Metalowe kołki'=>'Metalowe przypinki'],
'ro'=>['ac cu cap de floare de lotus'=>'pin cu floare de lotus'],
'sl'=>['novim priponkom'=>'novo priponko','enem priponku'=>'eni priponki','Motivacijski priponki'=>'Motivacijske priponke','Glasbeni priponki'=>'Glasbene priponke','ta priponko'=>'to priponko'],
'sv'=>['pins och stift'=>'pins och märken'],
'uk'=>['Космічна брошка'=>'космічний значок'],
'et'=>['muna-nõela'=>'muna-märgi']];
$M=['bg'=>['игла'=>'значка','иглата'=>'значката','щифт'=>'бадж','щифтът'=>'баджът','щифтове'=>'баджове'],'cs'=>['kolík'=>'odznak','kolíky'=>'odznaky','špendlících'=>'odznacích'],'sk'=>['kolík'=>'odznak','kolíky'=>'odznaky'],'da'=>['stift'=>'pin','stiften'=>'pinnen'],'de'=>['stift'=>'Pin','stifte'=>'Pins','stiften'=>'Pins','bolzen'=>'Pin','stecknadel'=>'Anstecknadel','stecknadeln'=>'Anstecknadeln'],'el'=>['πινέζα'=>'καρφίτσα','πινέζες'=>'καρφίτσες'],'es'=>['pasador'=>'pin','pasadores'=>'pines'],'et'=>['nööpnõel'=>'rinnamärk','nööpnõela'=>'rinnamärgi','nõelakesi'=>'märgikesi','nõelad'=>'märgid','nööpnõeltel'=>'rinnamärkidel','tihvtid'=>'märgid'],
'fi'=>['neula'=>'pinssi','neulan'=>'pinssin','neulat'=>'pinssit','neulaa'=>'pinssiä','neulaan'=>'pinssiin','neulasta'=>'pinssistä','neulassa'=>'pinssissä','neulasi'=>'pinssisi','neulalle'=>'pinssille','neulalla'=>'pinssillä','neulamme'=>'pinssimme','neulakokoelmaan'=>'pinssikokoelmaan','neulakokoelmaasi'=>'pinssikokoelmaasi','nasta'=>'pinssi','nastan'=>'pinssin','nastat'=>'pinssit','nastojen'=>'pinssien','nastoja'=>'pinssejä','nastojaan'=>'pinssejään','nastoissa'=>'pinsseissä','nuppineula'=>'pinssi'],
'hr'=>['igla'=>'značka','iglu'=>'značku','igle'=>'značke','iglom'=>'značkom','igli'=>'znački','pribadač'=>'bedž','pribadača'=>'značka','pribadače'=>'značke','pribadači'=>'znački'],'hu'=>['csap'=>'kitűző','csapok'=>'kitűzők','tű'=>'kitűző','gombostű'=>'kitűző','gombostűk'=>'kitűzők','gombostűt'=>'kitűzőt'],'it'=>['spilli'=>'pin','spillo'=>'pin','perno'=>'pin','perni'=>'pin'],
'lt'=>['smeigtukas'=>'ženkliukas','smeigtuką'=>'ženkliuką','smeigtukus'=>'ženkliukus','smeigtukų'=>'ženkliukų','smeigtukais'=>'ženkliukais','smeigtuku'=>'ženkliuku','kaištis'=>'ženkliukas'],'lv'=>['tapa'=>'nozīmīte','adatas'=>'nozīmītes','spraudīte'=>'nozīmīte','spraudītes'=>'nozīmītes'],'pl'=>['pinezce'=>'przypince','szpilce'=>'przypince'],'pt'=>['pino'=>'pin','pinos'=>'pins'],'ro'=>['ac'=>'pin','știft'=>'pin','știfturi'=>'pinuri'],'sl'=>['zatič'=>'pin','zatiči'=>'pini','zatičev'=>'pinov','zatiču'=>'pinu','žebljički'=>''],'sv'=>['stift'=>'märke','stiftet'=>'märket'],'uk'=>['штифт'=>'значок','штифти'=>'значки','шпилька'=>'брошка']];
unset($M['sl']['žebljički']);
$lt=parse_url(home_url(),PHP_URL_HOST)==='kabinam.lt'; $n=0;$bad=0;$O=[];$c=[]; $f=fopen(getenv('HOME').'/atsargine-'.($lt?'kabinam-lt':'pinnpatch-eu').'/pries-pinai.jsonl','a');
foreach($wpdb->get_results("select lang,src,dst from $T where dst<>''") as $r){ if(!isset($M[$r->lang])) continue; $d=$r->dst;
 if(strpos($r->src,'Need Coffee battery pin')!==false) $d=preg_replace('~\{1\}[^{}]*\{/1\}~u','{1}„Need Coffee“{/1}',$d,1);
 if(!preg_match($no,$r->src)){ if(isset($F[$r->lang])) $d=strtr($d,$F[$r->lang]);
  if(preg_match('~pin|badge|brooch|seg[ėetų]|sag|ženkl|smeigt~ui',$r->src)) $d=preg_replace_callback('~(?<!\p{L})('.implode('|',array_map('preg_quote',array_keys($M[$r->lang]))).')(?!\p{L})~ui',function($m)use($r,$M){ $w=$M[$r->lang][mb_strtolower($m[1])]; return mb_strtoupper(mb_substr($m[1],0,1))===mb_substr($m[1],0,1)?mb_strtoupper(mb_substr($w,0,1)).mb_substr($w,1):$w; },$d); }
 if($d===null||$d===$r->dst) continue; if(!sitr_same_tags($r->src,$d)){ $bad++; continue; }
 $c[$r->lang]=($c[$r->lang]??0)+1; $p=0; $L=min(mb_strlen($d),mb_strlen($r->dst)); $a=preg_split('//u',$d,-1,1); $b=preg_split('//u',$r->dst,-1,1); while($p<$L&&$a[$p]===$b[$p]) $p++; if($c[$r->lang]<=16) $O[]=$r->lang.': '.mb_substr($d,max(0,$p-32),70);
 if($W){ fwrite($f,json_encode($r,JSON_UNESCAPED_UNICODE)."\n"); if(sitr_save($r->lang,$r->src,$d,2)) $n++; } }
file_put_contents(ABSPATH.'wp-content/uploads/zz-lopas.json',json_encode([$c,$O],JSON_UNESCAPED_UNICODE)); echo json_encode($c)," zymos $bad irasyta $n\n";
