<?php $j=json_decode(file_get_contents(ABSPATH.'wp-content/uploads/zz-slg6.json'),true)[0]; foreach($j as $l=>$r){ echo "$l ".count($r).': '.implode(' ; ',array_slice($r,0,$l==='el'?3:12))."\n"; }
