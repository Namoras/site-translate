<?php // rek.php: originalo adreso raktas pakeistas -> vertimų adresai perkeliami prie naujo rakto (leisti atskirai, ne kartu su sitr_set_slugs)
global $wpdb; $a='emalio-segtukas-red-lipstick-su-sirdele'; $b='lipstick-enamel-pin-red-heart'; $n=$q0=0; $o=[];
foreach(array_keys(sitr_langs()) as $l){ $m=get_option('sitr_slugs_'.$l); if(!is_array($m)) continue; if(isset($m[$a])){ $m[$b]=$m[$a]; unset($m[$a]); update_option('sitr_slugs_'.$l,$m); $n++; } $w=get_option('sitr_slugs_old_'.$l); if(!is_array($w)) $w=[]; foreach($w as $q=>$z) if($z===$a){ $w[$q]=$b; $q0++; } if(isset($m[$b])){ $w[$a]=$b; unset($w[$m[$b]]); } update_option('sitr_slugs_old_'.$l,$w); $o[]="$l ".($m[$b]??'NERA'); }
echo "perkelta $n, senų $q0\n".implode(' ; ',$o)."\n";
