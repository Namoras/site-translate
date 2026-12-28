<?php // kalba => [antsiuvas, ženkliukas, raktų pakabukas]; be kirčių ir diakritikos
function kwn($s){ $s=mb_strtolower(remove_accents(html_entity_decode(wp_strip_all_tags((string)$s),ENT_QUOTES|ENT_HTML5,'UTF-8'),'xx'),'UTF-8'); return strtr($s,['ά'=>'α','έ'=>'ε','ή'=>'η','ί'=>'ι','ό'=>'ο','ύ'=>'υ','ώ'=>'ω','ϊ'=>'ι','ΐ'=>'ι','ϋ'=>'υ','ς'=>'σ','ґ'=>'г',"’"=>"'"]); }
return ['lt'=>['antsiuv|emblem','zenkliuk|sage|sagi|pin','raktu|raktam|raktin'],'eng'=>['patch','pin|badge','key'],'de'=>['patch|aufna|aufnae|bugel|buegel','pin|ansteck','schluss|schluess'],
'fr'=>['ecusson|patch','pin|badge','porte.?cle'],'es'=>['parche','pin|insignia','llaver'],'it'=>['patch|topp','pin|spill','portachiav'],'nl'=>['patch|emble','pin|speld','sleutel'],
'pl'=>['naszyw','przypin|\bpin','brelo|klucz'],'cs'=>['nasiv','plack|odzna|pin','klic'],'sk'=>['nasiv','odzna|pin','kluc'],'da'=>['maerke|marke|patch','pin','nogle|noegle'],'sv'=>['tygmark|patch','pin','nyckel'],
'fi'=>['kangasmerk|hihamerk','pins|rintam','avaim'],'et'=>['emble','mark|marg|pin','votme'],'lv'=>['uzsuv|aplikac','piespraud|nozimi|pin','atsleg|piekar'],'hu'=>['felvarr','kituz|pin|jelven','kulcstart'],
'ro'=>['petic|patch|emblem|ecuson','insign|pin','breloc'],'bg'=>['нашив|апликац|емблем','знач|пин','ключодърж'],'el'=>['patch|μπαλωμ|σημα','pin|καρφιτσ|κονκαρδ','μπρελοκ'],'hr'=>['zakrp','pin|bedz|znac','privjes'],
'sl'=>['nasit','pin|znac|priponk','obes'],'pt'=>['patch|emblem','pin|cracha','porta.?chave'],'uk'=>['нашив','знач|пін','брел']];
