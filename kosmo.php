<?php global $wpdb,$argv; $T=sitr_tbl(); $W=in_array('rasyti',$args??[],true);
$P=['bg'=>['Колчета за пространство'=>'Космически значки','Този кръг {1}емайлова'=>'Тази кръгла {1}емайлова','от нашия {2}Космическа значка'=>'от нашата {2}Колекция космически значки'],
'cs'=>['Toto kolo {1}smaltovaný odznak{/1}'=>'Tento kulatý {1}smaltovaný odznak{/1}','z našeho {2}Vesmírná placka{/2}'=>'z naší {2}kolekce vesmírných odznaků{/2}'],
'da'=>['Afstandsstifter'=>'Rum-pins','Rumstifter'=>'Rum-pins'],
'de'=>['Diese Runde {1}'=>'Diese runde {1}','Abstandsstifte'=>'Weltraum-Pins','aus unserem {2}Space-Pin{/2}'=>'aus unserer {2}Space-Pin-Kollektion{/2}'],
'el'=>['Σε αυτόν τον γύρο {1}καρφίτσα'=>'Αυτή η στρογγυλή {1}καρφίτσα','Καρφίτσες διαστήματος'=>'Διαστημικές καρφίτσες','με πύρακα'=>'με πύραυλο','ρουκέτα'=>'πύραυλος'],
'es'=>['Esta ronda {1}pin'=>'Este {1}pin'],'et'=>['See voor {1}emalipinn'=>'See ümmargune {1}emailmärk','Tühikukinnitid'=>'Kosmosemärgid'],
'fi'=>['Tämä kierros {1}emalipinssi'=>'Tämä pyöreä {1}emalipinssi','Avaruustapit'=>'Avaruuspinssit','Tähtitappien'=>'Avaruuspinssit'],
'fr'=>['Ce tour {1}'=>'Ce {1}','Broches « espace »'=>'Broches spatiales','tiré de notre {2}Épinglette'=>'tirées de notre {2}Épinglette'],
'hr'=>['Ovaj krug {1}emajlirana značka{/1} – stavlja'=>'Ova okrugla {1}emajlirana značka{/1} stavlja','Ovaj krug {1}emajlirana'=>'Ova okrugla {1}emajlirana','Razmaknuti čepovi'=>'Svemirske značke','od naših {2}svemirska značka{/2}'=>'iz naše {2}kolekcije svemirskih značaka{/2}'],
'hu'=>['Ez a forduló {1}'=>'Ez a kerek {1}','Űrcsapok'=>'Űrkitűzők','Űrcsap'=>'Űrkitűző','Tércsapok'=>'Űrkitűzők'],
'it'=>['In questa tornata {1}spilla smaltata'=>'Questa {1}spilla smaltata rotonda'],'lt'=>['Šis raundas {1}emalinė sagė{/1} nedidelėje erdvėje sutelkta'=>'Šioje apvalioje {1}emalio segėje{/1} nedideliame plote sutelkta','Kosminiai kaiščiai'=>'Kosminiai ženkliukai','iš mūsų {2}Kosminis ženkliukas{/2}'=>'iš mūsų {2}kosminių ženkliukų kolekcijos{/2}'],
'lv'=>['Šajā kārtā {1}emaljas piespraude'=>'Šī apaļā {1}emaljas piespraude','Kosmosa tapas'=>'Kosmosa nozīmītes'],
'nl'=>['Ruimtepinnen'=>'Ruimtepins','Ruimtepennen'=>'Ruimtepins'],'pl'=>['W tej rundzie {1}przypinka'=>'Ta okrągła {1}przypinka','z naszego {2}Przypinka kosmiczna{/2}'=>'z naszej {2}kolekcji kosmicznych przypinek{/2}'],
'pt'=>['Esta ronda {1}pin'=>'Este {1}pin'],'ro'=>['În această rundă {1}insignă'=>'Această {1}insignă','din partea noastră {2}Insignă spațială{/2}'=>'din {2}colecția noastră de insigne spațiale{/2}'],
'sk'=>['Toto kolo {1}smaltovaný odznak{/1} na malom'=>'Tento okrúhly {1}smaltovaný odznak{/1} na malom','Príčky'=>'Vesmírne odznaky','z nášho {2}Vesmírna brošňa{/2}'=>'z našej {2}kolekcie vesmírnych odznakov{/2}'],
'sl'=>['Ta krog {1}emajlirana'=>'Ta okrogla {1}emajlirana','iz naše {2}Vesoljski pin{/2}'=>'iz naše {2}kolekcije vesoljskih pinov{/2}'],
'sv'=>['Den här omgången {1}emaljpin'=>'Den här runda {1}emaljpin','Mellanslagstift'=>'Rymdpins'],'uk'=>['Цей раунд {1}емалевий'=>'Цей круглий {1}емалевий','з нашого {2}космічних значків{/2}'=>'з нашої {2}колекції космічних значків{/2}']];
$n=0;$c=[];$O=[]; $f=fopen(getenv('HOME').'/atsargine-pinnpatch-eu/pries-kosmo.jsonl','a');
foreach($wpdb->get_results("select lang,src,dst from $T where dst<>''") as $r){ if(isset($P[$r->lang])&&preg_match('~space|round|rocket~i',$r->src)){ $d=strtr($r->dst,$P[$r->lang]); if($d!==$r->dst&&sitr_same_tags($r->src,$d)){ $c[$r->lang]=($c[$r->lang]??0)+1; if($W){ fwrite($f,json_encode($r,JSON_UNESCAPED_UNICODE)."\n"); if(sitr_save($r->lang,$r->src,$d,2)) $n++; } $r->dst=$d; } }
 if(preg_match('~round (\{\d\}|(?:enamel|patch|pin|badge)\b)~i',$r->src)&&preg_match('~krog |krug |kolo |forduló|kārtā|raund|voor \{|kierros|tornata|rund[aăz]|ronda|omgång|ce tour|раунд|γύρο|Runde |кръг [а-я{]|okrążeni|runden ~ui',$r->dst,$m)){ $p=mb_strpos($r->dst,$m[0]); $O[]=$r->lang.' ['.mb_substr($r->src,max(0,mb_stripos($r->src,'round ')-10),40).']: '.mb_substr($r->dst,max(0,$p-15),75); } }
file_put_contents(ABSPATH.'wp-content/uploads/zz-lopas.json',json_encode([$c,$O],JSON_UNESCAPED_UNICODE)); echo json_encode($c)," irasyta $n liko ".count($O)."\n";
