<?php /* fr.php <kalbos|visos> [irasyti] : pagal pasikartojancias lietuviskas formas pastato taisyklingus sakinius */
global $wpdb; $dir=getenv('HOME').'/atsargine-kabinam-lt'; $T=sitr_tbl(); $do=in_array('irasyti',$args); $X=[]; $l='';
foreach(file(getenv('HOME').'/fr.txt',FILE_IGNORE_NEW_LINES) as $z){ if($z==='')continue; if($z[0]==='@'){$l=substr($z,1);continue;} [$k,$v]=explode('=',$z,2); $X[$l][$k]=$v; }
$sp=function($s){return preg_split('~(?<=[.!?:;]|[.!?:;]["“”]|[.!?:;]\{/\d\}|[.!?:;]\{/\d\}["“”])(?<!\{/\d\}:)\s+(?=[\p{Lu}\{„"🔹✅•\d–-])~u',$s);};
$slot='((?:\{\d+\})+)([^{}]*)((?:\{/\d+\})+)';
$slots=function($s)use($slot){preg_match_all("~$slot~u",$s,$m,PREG_SET_ORDER);$o=[];foreach($m as $x){if(substr_count($x[1],'{')!==substr_count($x[3],'{'))return null;$o[]=['o'=>$x[1],'t'=>$x[2],'c'=>$x[3],'n'=>(int)substr($x[1],1)];}return $o;};
$en=array_flip(explode(' ','fun aesthetic aesthetics cute cool statement piece must have kawaii pop culture chill fresh minimalist edgy meme relatable vintage chic anime funny retro vibe vibes boho easy going dark academia foodie cottagecore clean goblincore spooky geek hoodie vaporwave minimal classic pride k festive funky art style soft tote bag plant lover lovers internet gaming squad otaku party gamer hot dog travel coolso elegant bookish steampunk aviator military fast food equality fashion space active smart casual outfit positive attitude teal manga bamboo ultimate passion fantasy playful need coffee fan mood streetwear cozy artistic nature colorful colourful luxury kidcore celestial look dreamy grunge of colour scandinavian royal cartoon graphic gothic witchy summer mediterranean sporty kitsch cinema movie night junk popcorn nigiri japanese core boba romantic rainbow love tattoo activist bold stationery teacher creative school sci fi monochrome cosmic exploration action denial fine puzzle oversized furry high quality hashtag social media glitch splash old cosplay veggie healthy living tropical beach minimalism sunny desert online self irony nerd humor video game level edm playlist daily timeless championship go to wanderlust board makeup outdoor glam low rock’n’roll confident couture j shojo match cuteness no stress slow beanie rockstar 90s modern office wear girl jazz inspired feminine pixel pet ninja martial arts gothic cuteness christmas holiday spirit winter preppy classic elegance adventure design pop rock nostalgia science literary ocean nautical fairycore wizarding world corgi gift goth valentine’s day mom urban business formal diplomatic attire academic gen z team whimsical techwear geek ironic brunch fruit dreamy cat friendship goals contrast mental health awareness attitude cyberpunk perfect green fingers ethnic lifestyle'));
$isen=function($t)use($en){$t=preg_replace('~’(?!n’|s\b)\p{L}+~u','',$t);$w=preg_split('~[\s\-/]+~u',mb_strtolower(trim($t,' .!„“”')),-1,PREG_SPLIT_NO_EMPTY);if(!$w)return null;foreach($w as $x)if(!isset($en[$x]))return null;return $t;};
$lt=[];foreach(explode('|','žaismingai=playful|žaismingas=playful|žaismingumo=playful|žaisminga=playful|kačių mylėtojams=cat lover|kačių mylėtojo=cat lover|kačių mylėtojų=cat lover|kačių gerbėjams=cat lover|gyvūnų mylėtojų=animal lover|gyvūnų mylėtojams=animal lover|gyvūnų=animals|gyvūnų tematikos=animals|švenčių=holiday|humoristinės tematikos=humor|humoro=humor|humorą=humor|juodo humoro=dark humor|juodojo humoro=dark humor|juodą humorą=dark humor|mielas=cute|mielą=cute|mielumo=cute|mielai=cute|mielus gyvūnus=cute animals|minimalistinis=minimalist|minimalistinio=minimalist|minimalizmą=minimalist|minimalistinį dizainą=minimalist|gamtos=nature|gamtos mylėtojų=nature lover|eleganciją=elegant|elegancija=elegant|elegantiškai=elegant|elegantišką=elegant|elegantiškos tematikos=elegant|šventinio=festive|šventiškumo=festive|šventiniam=festive|šventinį=festive|šventinei=festive|šventinės tematikos=festive|Kalėdų=Christmas|Kalėdas=Christmas|kates=cats|pandas=pandas|pandų mylėtojams=panda lover|mistikos=mystic|mistinės tematikos=mystic|judesio=dynamic|dinamišką=dynamic|dinamikos=dynamic|dinamikos tematikos=dynamic|glamūro=glam|šiltą=warm|šunų=dog lover|šunų mylėtojams=dog lover|gėlių=flowers|linksmą=fun|vakarėlių=party|technikos=tech|90-ųjų=90s|spalvingai=colorful|spalvingą=colorful|drąsiai=bold|grakštumo=graceful|grakštų=graceful|medžioklės=hunting|atsipalaidavimo=relax|žavesio=charming|charakterio=character|originalaus=original|originaliai=original|originalų dizainą=original design|klasikinio=classic|klasikinį stilių=classic|keliones=travel|kelionių=travel|Azijos tematikos=Asian|vasaros tematikos=summer|žiemos tematikos=winter|žaismingą stilių=playful|jaukiai=cozy|jaukumo=cozy|jaukus stilius=cozy|stilingai=stylish|subtiliai=subtle|subtilumo=subtle|intelektualiai=smart|švelniai=soft|švelniam=soft|šiuolaikiniam=modern|modernaus=modern|muzikos gerbėjų=music lover|kasdieniam=everyday|kasdienei=everyday|kasdieniai=everyday|kūrybiškai=creative|energingai=energetic|linksmai=cheerful|romantiškai=romantic|aktyviai=active|pasitikinčiai=confident|vaikiškai=kids|kontrasto=contrast|lengvumo=light|unikalumo=unique|unikaliai=unique|išskirtinai=unique|aktyvų=active|patriotizmo=patriotic|patriotizmą=patriotic|patriotizmo tematikos=patriotic|lietuvišką=Lithuanian|Lietuvos=Lithuanian|sarkazmo mylėtojo=sarcasm|detektyvų=detective|detektyvo=detective|žvejybos=fishing|pandos=panda|kultinis=iconic|interaktyvus=interactive|jaukus=cozy|išskirtinis=unique|išskirtinė=unique|stilingas=stylish|įkvepiantis=inspiring|ryškus=bright|oficialus=official|patriotiškas=patriotic|simbolinis=symbolic|simboliškas=symbolic|spalvingas=colorful|nuotaikingas=cheerful|elegantiškas=elegant|subtilus=subtle|svajingas=dreamy|šventinis=festive|detalus=detailed|klasikinis=classic|drąsus=bold|paslaptingas=mysterious|mistiškas=mystical|pozityvus=positive|originalus=original|modernus=modern|romantiškas=romantic|magiškas=magical|kontrastingas=contrasting|geometrinis=geometric|intelektualus=smart|maištingas=rebellious|charakteringas=expressive|linksmas=fun|labai mielas=very cute|itin mielas=very cute|itin jaukus=very cozy|švelnus=soft|sultingas=juicy|šmaikštus=witty|netikėtas=unexpected|estetiškas=aesthetic|nostalgiškas=nostalgic|brangus=dear|gamers=gamer|vakarėliams=party') as $q){[$a1,$b1]=explode('=',$q);$lt[$a1]=$b1;}
$mr=[];foreach(explode("\n",<<<'M'
medžiojan|medžiotoj=>Hunting Cat
bėgan=>Running Cat
gulin=>Lying Cat
minimalistin\S+ kat|auksinėmis akimis=>Minimalist Cat
bezd|juodo humoro emalio=>Farting Cat
didinam|detektyv=>Detective Cat
varlės=>Frog Hat Cat
everything is fine|meme katės=>Everything Is Fine Cat
not today|tingum=>Not Today Cat
letenėl=>Cat Paw
korgi\S+ liepsn=>Corgi on Fire
kat\S+ liepsn=>Cat on Fire
peili=>Knife Cat
žuvele|žuvyte=>Cat in a Glass
grakšč=>Graceful Cat
meškerio|žvejyb=>Fishing Cat
yin yang|yin ir yang|harmonij|filosof=>Yin Yang Cats
keturių akių|mistin\S+ kat=>Four-Eyed Cat
boružėl|rinkin=>Kittens & Ladybugs
miegan\S+ kat=>Sleeping Cat
maišel|juodo katin=>Black Cat in a Bag
vaiduokl\S+[ -]kat=>Ghost Cat
buldog=>French Bulldog
vazon=>Corgi in a Pot
honey bun=>Honey Bun Corgi
korgi=>Corgi
taks=>Dachshund
šun=>Puppy
kostium=>Christmas Tree Panda
kalėdin\S+ pand=>Christmas Panda
šventin\S+ pand=>Festive Panda
miegan\S+ pand=>Sleeping Panda
žaliu krepš=>Green Basket Panda
su krepšiu|explorer|keliautoj=>Travelling Panda
pandos galvut|panda face=>Panda Face
pand=>Panda
burtinink|šluot=>Rabbit on a Broom
suknel=>Rabbit in a Pink Dress
ninja=>Ninja Bunny
juodo triuš=>Black Bunny
triuš=>Bunny
kalėdų senel=>Santa Claus
merry christmas=>Merry Christmas
cool=>Cool Christmas Tree
varpel=>Christmas Bell
eglut=>Christmas Tree
sniego sen=>Snowman
snaig=>Snowflake
kalėd|šventinę=>Christmas
plunksn=>Feather
paukštel=>Bird
pelėd=>Owl
viščiuk=>Chick
bitės=>Bee
dinoza=>T-Rex
bangin=>Whale
narval=>Narwhal
jūros arkl=>Seahorse
lapiuk=>Little Fox
vienarag=>Pixel Unicorn
popcorn|kino=>Popcorn
burger=>Burger
bulvyč=>Fries
picos=>Pizza
sushi=>Sushi
bubble|boba=>Bubble Tea
kiauš=>Fried Egg
pieno|gėrim=>Milk
ananas|tropin=>Pineapple
arbūz=>Watermelon
persik=>Peach
citrin=>Lemon
vyšn=>Cherry
bok choy|veggie|daržov=>Bok Choy
kavos=>Need Coffee
pomidor=>Tomato
pride rainbow\D*širdel=>Pride Rainbow Heart
širdies=>Rainbow Heart
love is love=>Love Is Love
love=>Love Pride
pieštuk=>Rainbow Pencils
europ|es vėl=>EU Flag
lietuv=>Lithuanian Flag
rainbow vėl=>Rainbow Flag
pride=>Pride Rainbow
lanko=>Rainbow Arch
motyvacinis|vaivorykštės segtukas su=>Storms Don’t Last Forever
vaivorykšt\D*debes=>Rainbow & Clouds
vaivorykšt|rainbow=>Rainbow
ant raketos=>Astronaut on a Rocket
raketos pin’as emalio=>Playful Rocket
raket=>Rocket
astronauto ir=>Astronaut & Star
kosmonaut|astronaut=>Astronaut
kosmos=>Space
saulėgr=>Sunflower
gėlyt|daisy=>Daisy
gėlės=>Flower
kaktus|augal=>Cactus
klevo|ruden=>Maple Leaf
lapeli|gamtos=>Leaves
dobil=>Four-Leaf Clover
mėnul=>Moon & Cloud
debesėl=>Happy Cloud
kaln=>Mountains
malūn=>Windmill
baterij=>Battery
banksy=>Banksy
totoro=>Totoro
anime merg|soft dream=>Anime Girl
anime=>Anime
animac|charakter=>Old-School Character
gameboy=>Gameboy
žvaigžd|achievement=>You Did It
stalo tenis=>Table Tennis
futbol=>Football
krepšin=>Basketball
sporto=>Sport
natos|nata |muzik=>Music Note
taur|nothing is|motyv=>Nothing Is Impossible
lūpdaž=>Lipstick
skrybėl=>Vintage Hat
lėktuvėl=>Airplane
lėktuv=>Fighter Plane 588
laikrod=>Pocket Watch
akini=>Glasses
karūn=>Crown
kaspin=>Green Bow
knyg|literat=>I Read Banned Books
šypsen|nirvana|grunge=>Grunge Smiley
croc|memų|batu=>Croc
sombrer=>Sombrero
grybuk=>Super Mario Mushroom
vaiduoklis|vaiduoklio=>Ghost
vaiduokl=>Love Ghost
meme=>Meme
humor=>Dark Humor
chill=>Chill
kelion=>Travel
kat|kač=>Cat
M
) as $q){[$a1,$b1]=explode('=>',$q);$mr[]=['~'.$a1.'~u',$b1];}
$isp=function($t){return preg_match('~seg(?:ė|ę|ės|e$|tu)|pin’|pinas|pinuk|ženkliuk|broš|sagė~iu',$t)&&!preg_match('~kolekcij|asortiment|kategorij|tematik|\\?|pin’ (?:ais|us|ų)|kolekcin|aukštos kokyb|kabinam|Patch|variant|\\*|vaikams~iu',$t)&&!preg_match('~^(?:edgy |gyvūnų )?pin’\\p{L}+$~u',$t);};
$mot=function($t)use($mr){foreach($mr as $q)if(preg_match($q[0],mb_strtolower($t)))return $q[1];return '';};
$Q=['fr'=>['« ',' »'],'es'=>['«','»'],'it'=>['«','»'],'pt'=>['«','»'],'el'=>['«','»'],'uk'=>['«','»'],'sv'=>['”','”'],'fi'=>['”','”'],'da'=>['”','”'],'nl'=>['‘','’'],'pl'=>['„','”']];
$dem=['lv'=>['[Šš]is'=>'šī'],'pl'=>['ten|to|te'=>'ta'],'sk'=>['táto|toto|tieto'=>'tento'],'cs'=>['tato|toto'=>'tento'],'hr'=>['ovaj|ovo'=>'ova'],'sl'=>['to|tisti'=>'ta'],'bg'=>['този|това'=>'тази'],'it'=>['questo'=>'questa'],'ro'=>['acest'=>'această'],'el'=>['αυτό το|αυτός ο|αυτό|αυτή η|αυτή'=>'αυτή η'],'uk'=>['ця|це|цю'=>'цей'],'fr'=>['cette|cet'=>'ce'],'es'=>['esta'=>'este'],'pt'=>['esta'=>'este'],'nl'=>['dit'=>'deze'],'de'=>['diese|dieses'=>'dieser'],'sv'=>['denna|detta|det här'=>'den här'],'da'=>['dette'=>'denne']];
$lk=function($t){ if(preg_match('~straipsn|dovan|smeigtuk|ženkliuk|segtuk|kabinam|siūlom|pin~iu',$t))return null; foreach(['kp'=>'katalog','ka'=>'^(?:vis\\S+ )(?:mūsų )?(?:produkt|asortiment)|visuose produkt','kt'=>'populiariaus','ku'=>'unikal\\S+ (?:raktų )?pakabuk','km'=>'metal\\S+ (?:raktų )?pakabuk','kg'=>'graviruot\\S+ (?:raktų )?pakabuk','kmo'=>'moto\\S* rakt\\S+ pakabuk','kca'=>'automobil\\S+ rakt\\S+ pakabuk','ke'=>'external resource|išorin|^šaltin','here'=>'^čia$'] as $k=>$q)if(preg_match('~'.$q.'~iu',trim($t)))return $k; return null;};
$dic=['aksesuaras'=>'acc','dovanos idėja'=>'gi','emalio broška'=>'ep','emalio sagės'=>'eps','emalio segtuko'=>'epc','emalio segtukas'=>'ep','aukštos kokybės pin’as'=>'hq','šaltinyje'=>'src','čia'=>'here','kačių pin’as'=>'cat','kačių segtukas'=>'cat'];
if(in_array('atstatyti',$args)){$sn=[];$k0=0;foreach(file("$dir/pries-formas.jsonl") as $z){$j=json_decode($z,true);$k1=$j[0].$j[1];if(isset($sn[$k1]))continue;$sn[$k1]=1;$wpdb->update($T,['dst'=>$j[2]],['lang'=>$j[0],'hash'=>$j[1],'st'=>1]);$k0++;}rename("$dir/pries-formas.jsonl","$dir/pries-formas-".time().'.jsonl');echo "atstatyta $k0\n";}
$L=$args[0]==='visos'?array_keys($X):explode(',',$args[0]);
foreach($L as $l){ $Y=$X[$l]; $NE=$NE??[]; $f=$do?fopen("$dir/pries-formas.jsonl",'a'):null; $C=[];$n=0;$neat=0;$ex=[];
 foreach($wpdb->get_results($wpdb->prepare("select hash,src,dst from $T where lang=%s and st=1 and dst<>'' and src like '%%{/%%'",$l)) as $r){ $ss=$slots($r->src); if($ss===null)$ss=[];
  /* 1. angliski zodeliai ir zodynas */
  $d=$r->dst; foreach($ss as $s){ $e=$isen($s['t']); if($e===null&&isset($dic[$s['t']]))$e=$Y[$dic[$s['t']]]; if($e===null&&preg_match('~^pin’(as|us|ais|ų|ai|o|ą|ams|u)$~u',$s['t']))$e=$Y['p_'.strtr($s['t'],['pin’'=>''])]??'pin'; if($e===null)continue; $d=preg_replace('~'.preg_quote($s['o'],'~').'[^{}]*'.preg_quote($s['c'],'~').'~u',$s['o'].str_replace('$','\$',$e).$s['c'],$d);}
  $q2=$Q[$l]??['„','“']; $mq=function($t)use($mot,$q2){$m=$mot($t);return $m===''?'':' '.$q2[0].$m.$q2[1];};
  foreach($ss as $s){ $nk=preg_match('~(Kawaii Food|Pride|Space) Pin .*(?:kolekcij|asortim)~u',$s['t'],$m)?$m[1].' Pin':null; if($nk){$d=preg_replace('~'.preg_quote($s['o'],'~').'[^{}]*'.preg_quote($s['c'],'~').'~u',$s['o'].$nk.$s['c'],$d);continue;} if(!$isp($s['t'])||isset($dic[$s['t']])&&$dic[$s['t']]!=='cat')continue; $o1=preg_quote($s['o'],'~');$c1=preg_quote($s['c'],'~'); $pre=''; if(preg_match('~(^|[.!?:}]\s+)Š(?:is|i) '.$o1.'~u',$r->src)){ $d=preg_replace('~(^|[.!?:}]\s+)[^{}.!?:]{1,22} '.$o1.'[^{}]*'.$c1.'~u','${1}'.$s['o'].$Y['tpn'].$mq($s['t']).$s['c'],$d,1); $d=preg_replace('~'.$o1.'(?!'.preg_quote($Y['tpn'],'~').')[^{}]*'.$c1.'~u',$s['o'].$Y['tpn'].$mq($s['t']).$s['c'],$d); continue; }
   $up=preg_match('~(^|[.!?]\s+)'.$o1.'~u',$r->src); $d=preg_replace('~'.$o1.'[^{}]*'.$c1.'~u',$s['o'].($up?$Y['epc']:$Y['ep']).$mq($s['t']).$s['c'],$d); foreach($dem[$l]??[] as $a1=>$b1)$d=preg_replace('~(?<![\p{L}])(?:'.$a1.') '.$o1.'~u',$b1.' '.$s['o'],$d); }
  /* 2. sakiniu formos */
  $S=$sp($r->src);$D=$sp($d);$eq=count($S)===count($D);$R=[];$all=true;
  $FR2=[]; foreach($S as $i=>$s){ $label='';$dl='';$b=$s; if(preg_match("~^((?:[🔹✅•]\s*)?\{(\d+)\}[^{}]*:\{/\\2\}) (.+)$~us",$s,$m)){ $b=$m[3]; $k=$m[2]; if(preg_match('~(?:[🔹✅•]\s*)?\{'.$k.'\}[^{}]*\{/'.$k.'\}~u',$d,$q))$dl=rtrim($q[0]).' '; else $b=''; }
   $z=$b===''?null:$slots($b); if($z){$nt=0;foreach($z as $q)$nt+=2*substr_count($q['o'],'{');if($nt!==preg_match_all('~\{/?\d+\}~',$b))$z=null;} $o=null;$fr='';
   if($z){ $c=count($z); $cur=[]; foreach($z as $j=>$q){ $cur[$j]=preg_match('~'.preg_quote($q['o'],'~').'([^{}]*)'.preg_quote($q['c'],'~').'~u',$d,$m)?trim($m[1]):$q['t']; }
    $put=function($j,$t=null)use($z,$cur){return $z[$j]['o'].($t??$cur[$j]).$z[$j]['c'];};
    $list=function($a)use($put,$z,$lt){return implode(', ',array_map(function($j)use($put,$z,$lt){return $put($j,$lt[trim($z[$j]['t'])]??$lt[mb_strtolower(trim($z[$j]['t']))]??null);},$a));};
    $t0=$z[0]['t']; $tn=$z[$c-1]['t']; $nm=function($t){return preg_match('~(Kawaii Food|Pride|Space) Pin~u',$t,$m)?$m[0]:null;};
    $only=preg_replace("~$slot~u",'#',$b); $pinw=function($t){return !preg_match('~pakabuk|raktų~u',$t);};
    $ap=function($k,$v)use($Y){return strtr($Y[$k],$v);};
    if(preg_match('~^(?:Idealiai|Puikiai|Tobulai) tinka #(?:(?:,| ir| arba| ar| net) (?:net )?#)*[^#]*\.$~u',$only)&&$c>1){$fr='A';$o=$ap('A',['%L'=>$list(range(0,$c-1))]);}
    elseif($c===1&&$t0==='aukštos kokybės pin’as'&&preg_match('~^(?:Tai|Šis)(?: yra| –)? #(?:,| yra| –)~u',$only)){$fr='C';$o=$ap('C',['%1'=>$put(0)]);}
    elseif($c===1&&$t0==='aukštos kokybės pin’as'&&preg_match('~kad šis #~u',$only)){$fr='L';$o=$ap('L',['%1'=>$put(0,$Y['hqa'])]);}
    elseif(preg_match('~^Jei(?:gu)? norite.*prižiūrėti savo # #(, kad jie visuomet atrodytų #)?, .*#\.$~u',$only,$m)&&$c===(empty($m[1])?3:4)){$fr='D';$o=$ap($c===4?'D1':'D2',['%1'=>$put(0),'%2'=>$put(1,$Y['p_us']),'%3'=>$put(2),'%4'=>$put($c-1,$Y['src'])]);}
    elseif($c>1&&$t0==='emalio segtuko'&&preg_match('~^Šio # dizainas (?:išsiskiria|yra|pasižymi)~u',$only)){$fr='E';$o=$ap('E',['%1'=>$put(0,$Y['epc']),'%L'=>$list(range(1,$c-1))]);}
    elseif($c>2&&preg_match('~^Š(?:is|i) # (?:puikiai|idealiai) (?:tinka|dera)[^#]* kitais.*#[^#]*$~u',$only)&&preg_match('~^pin’(ais|ų)$~u',$tn)){$fr='F';$o=$ap('F',['%1'=>$put(0,$Y['tpn'].$mq($t0)),'%P'=>$put($c-1,$Y['p_ais']),'%L'=>$list(range(1,$c-2))]);}
    elseif(preg_match('~^Užsisakykite ši?(?:į|ą|uos|ą|ą)?\s?#~u',$only)&&$pinw($t0)&&preg_match('~^Užsisakykite~u',$only)){ if($c===1){$fr='G1';$o=$ap('G1',['%1'=>$put(0,$Y['tp'].$mq($t0))]);} elseif($c===2&&$nm($tn)){$fr='G3';$o=$ap('G3',['%1'=>$put(0,$Y['tp'].$mq($t0)),'%2'=>$put(1,$nm($tn))]);} elseif(strpos($only,'įneš')!==false||strpos($only,'suteik')!==false){$fr='G2';$o=$ap('G2',['%1'=>$put(0,$Y['tp'].$mq($t0)),'%L'=>$list(range(1,$c-1))]);} }
    elseif($c>1&&$t0==='emalio broška'&&preg_match('~^(?:Tai|Ji) (?:yra )?ne tik #~u',$only)){$fr='H';$o=$ap('H',['%1'=>$put(0,$Y['ep']),'%L'=>$list(range(1,$c-1))]);}
    elseif($c>3&&$t0==='statement piece'&&$tn==='must-have'){$fr='I';$o=$ap('I',['%1'=>$put(0),'%L'=>$list(range(1,$c-3)),'%P'=>$put($c-2,$Y['tpn'].$mq($z[$c-2]['t'])),'%M'=>$put($c-1)]);}
    elseif($c>1&&$t0==='aksesuaras'&&preg_match('~^(?:Tai|Jis|Ji)(?: yra)? (?:\w+ )?# ~u',$only)){$fr='J';$o=$ap('J',['%1'=>$put(0,$Y['acc']),'%L'=>$list(range(1,$c-1))]);}
    elseif($c>2&&$z[1]['t']==='aksesuaras'&&preg_match('~^Š(?:is|i) # yra (?:\w+ )?# ~u',$only)){$fr='JJ';$o=$ap('JJ',['%P'=>$put(0,$Y['tpn'].$mq($t0)),'%1'=>$put(1,$Y['acc']),'%L'=>$list(range(2,$c-1))]);}
    elseif($c===1&&$t0==='emalio sagės'&&preg_match('~^Mūsų #~u',$only)){$fr='K';$o=$ap(preg_match('~minkšt~u',$only)?'Ks':'Kh',['%1'=>$put(0,$Y['eps'])]);}
    elseif(preg_match('~^Peržiūrėkite visą mūsų #, kur galite rasti daugiau #.*#, ~u',$only)&&$c>2){$fr='N2';$o=$ap('N2',['%1'=>$put(0),'%2'=>$list(range(1,$c-2)),'%3'=>$put($c-1,$Y['p_ų'])]);}
    elseif($c===1&&$nm($t0)&&preg_match('~^(?:Peržiūrėkite|Atraskite|Atraskit)(?: visą| visą mūsų)? #~u',$only)){$fr='AF';$o=$ap('AF',['%1'=>$put(0,$nm($t0))]);}
    elseif($c===1&&preg_match('~^Peržiūrėkite visą(?: mūsų)? #~u',$only)){$fr='N1';$o=$ap('N1',['%1'=>$put(0)]);}
    elseif($c===1&&preg_match('~^Daugiau [^#]*#\.?$~u',$only)&&preg_match('~^(pinnpatch|kabinam)\.lt$~',$t0)){$fr='O';$o=$ap('O',['%1'=>$put(0)]);}
    elseif(preg_match('~^Kaip [^#]*#(?: [^#]*#)* ?[^#]*akcentas\.$~u',$only)){$fr='R';$o=$ap('R',['%L'=>$list(range(0,$c-1))]);}
    elseif(preg_match('~^(?:\W+ )?(?:Puiki|Ideali|Tobula|Nuostabi) Dovana #.*Fanams$~u',$only)){$fr='S';$o=$ap('S',['%L'=>$list(range(0,$c-1))]);}
    elseif($c===1&&$t0==='minkštojo emalio'&&preg_match('~^Pagamint~u',$only)){$fr='M1';$o=$ap('M1',['%1'=>$put(0,$Y['soft'])]);}
    elseif($c===1&&$nm($t0)&&preg_match('~^Š\S+ \S+ priklauso #~u',$only)){$fr='AE';$o=$ap('AE',['%1'=>$put(0,$nm($t0))]).(substr($only,-1)===':'?':':'.');}
    elseif($eq&&preg_match('~^(.*)# (?:.*)$~u',$only)&&($g=array_search('aksesuaras',array_column($z,'t')))!==false&&$g<$c-1&&preg_match('~(?:fan|gerb|mėg|entuz|vertin)[^#]*$~u',$only)&&preg_match('~^(.*) [–-] [^{}]*'.preg_quote($z[$g]['o'],'~').'~us',$D[$i],$m)&&substr_count($m[1],'{/')>=$g){$fr='Q';$o=rtrim(preg_replace('~^'.preg_quote(trim($dl),'~').' ?~u','',$m[1])).' – '.$ap('Q',['%1'=>$put($g,$Y['acc']),'%L'=>$list(range($g+1,$c-1))]);}
    elseif($eq&&$c>1&&$z[1]['t']==='dovanos idėja'&&preg_match('~^(?:Š(?:is|i) )?# (?:yra|–) (?:\w+ )?# (.+)$~u',$only)&&($p=mb_strpos($D[$i],$z[1]['c']))!==false){$fr='AH';$tail=mb_substr($D[$i],$p+mb_strlen($z[1]['c'])); $tail=preg_replace('~^ – ~u',' ',$tail); if($c>2)$tail=': '.$list(range(2,$c-1)).'.'; $nm1=$cur[0]; $o=$ap('AH',['%1'=>$put(0,mb_strtoupper(mb_substr($nm1,0,1)).mb_substr($nm1,1)),'%2'=>$put(1,$Y['gi'])]).$tail; if($dl!==''||substr_count($o,'{/')!==substr_count($b,'{/'))$o=null;}
   }
   if($z&&$o===null){ $sl=true; foreach($z as $q)if($isen($q['t'])===null&&!isset($lt[trim($q['t'])])&&!isset($dic[$q['t']])&&!preg_match('~^pin’~u',$q['t']))$sl=false;
    $lks=array_map(function($q)use($lk){return $lk($q['t']);},$z);
    if(!in_array(null,$lks,true)&&preg_match('~apsilank|peržiūr|peržvelg|rasi|rasite|užsuk|rekomend|domina|domiesi|domitės|sužino|pasidair|susipaž|atrask|išbandy|naršy|informacij|kvieč|ieškai|ieškot|spausk~iu',$only)&&preg_match('~[.!]$~u',$only)){$fr='LN';$o=$ap('N1',['%1'=>implode(', ',array_map(function($j)use($put,$lks,$Y){return $put($j,$Y[$lks[$j]]);},range(0,$c-1)))]);}
    elseif($c===2&&preg_match('~^# ir # emalio pin’as\.$~u',$only)){$fr='EP';$o=$Y['epc'].': '.$list([0,1]).'.';}
    elseif($c===1&&preg_match('~ # į krepšelį jau šiandien!$~u',$only)&&$isp($t0)){$fr='G4';$o=$ap('G1',['%1'=>$put(0,$Y['tp'].$mq($t0))]);}
    elseif($eq&&$c===1&&$t0==='emalio broška'&&preg_match('~^(?:Tai|Ji) (?:yra )?ne tik # –~u',$only)&&preg_match('~'.preg_quote($z[0]['c'],'~').'\\s*[–-]?\\s*(.+)$~us',$D[$i],$m)){$fr='H0';$h=explode('%1',$Y['H'])[0];$o=$h.$put(0,$Y['ep']).' – '.mb_strtolower(mb_substr($m[1],0,1)).mb_substr($m[1],1);}
    elseif($eq&&$c===1&&$t0==='aksesuaras'&&preg_match('~^(?:Tai|Jis|Ji)(?: yra)? (?:\\w+ )?# (?:tiems|vis|kiek|\\p{Ll})~u',$only)&&($p1=mb_strpos($D[$i],$z[0]['c']))!==false){$fr='J1';$h=str_replace('%1',$put(0,$Y['acc']),$Y['aa']);$o=mb_strtoupper(mb_substr($h,0,1)).mb_substr($h,1).mb_substr($D[$i],$p1+mb_strlen($z[0]['c']));}
    elseif($eq&&($g=array_search('aksesuaras',array_column($z,'t')))!==false&&preg_match('~ [–-] \\w+ (?:#|<a>)~u',$only)&&preg_match('~^(.*?) [–-] [^{}–]{1,40}?('.preg_quote($z[$g]['o'],'~').'.*)$~us',$D[$i],$m)&&substr_count($m[1],'{/')===$g){$fr='J2';$h=explode('%1',$Y['aa']);$rest=preg_replace('~^'.preg_quote($z[$g]['o'],'~').'[^{}]*'.preg_quote($z[$g]['c'],'~').'~u',$put($g,$Y['acc']).$h[1],$m[2]);$o=rtrim($m[1]).' – '.$h[0].$rest;if($dl!=='')$o=preg_replace('~^'.preg_quote(trim($dl),'~').' ?~u','',$o);}
    elseif(preg_match('~^(?:Todėl|Dėl to) ši?\S* # tapo [^#]*#[^#]*\.$~u',$only)&&$c===2&&$nm($tn)){$fr='W2';$o=$ap('W2',['%P'=>$put(0,$Y['tpn']),'%1'=>$put(1,$nm($tn))]);}
    elseif($c===1&&preg_match('~^Minkštojo emalio #~u',$only)){$fr='M2';$o=$ap('M2',['%1'=>$put(0,$Y['ep'])]);}
    elseif($c===1&&$t0==='aksesuaras'&&mb_strlen($only)<60&&preg_match('~^\S+(?: \S+)? #~u',$only)){$fr='J0';$o=$ap('J0',['%1'=>$put(0,$Y['acc'])]);}
    elseif($sl&&$c>1&&preg_match('~[.!]$~u',$only)&&!in_array('aksesuaras',array_column($z,'t'))){$fr='Z';$o=$ap('Z',['%L'=>$list(range(0,$c-1))]);} }
   if($z===null&&$b!==''&&preg_match('~^\{(\d)\}[^{}]*((?:\{\d+\}[^{}]*\{/\d+\}[^{}]*)*)pin’as\*?\{/\1\}\*?\.$~u',$b,$m)){ $in=[];foreach($slots($m[2])??[] as $q){ $w1=$isen($q['t'])??$lt[trim($q['t'])]??$q['t']; $in[]=$q['o'].$w1.$q['c'];} $fr='P';$o='{'.$m[1].'}'.$Y['epc'].($in?' – '.implode(', ',$in):'').'{/'.$m[1].'}.'; }
   if($z===null&&$b!==''&&preg_match('~^Peržiūrėkite visą mūsų ((?:\\{\\d+\\})+)([^{}]*)\\{(\\d+)\\}([^{}]*)\\{/\\3\\}[^{}]*(?:kolekcij|asortim)[^{}]*((?:\\{/\\d+\\})+)(.*)$~u',$b,$m)){ $rs=$slots($m[6]); if($rs!==null){ $w=$m[1].$Y['col'].' – {'.$m[3].'}'.($isen($m[4])??$m[4]).'{/'.$m[3].'}'.$m[5]; $c=count($rs); $mk2=function($q)use($isen,$lt,$d){$cu=preg_match('~'.preg_quote($q['o'],'~').'([^{}]*)'.preg_quote($q['c'],'~').'~u',$d,$y)?$y[1]:$q['t'];return $q['o'].($isen($q['t'])??$lt[trim($q['t'])]??$cu).$q['c'];}; $fr='N3'; if($c>=2)$o=strtr($Y['N2'],['%1'=>$w,'%2'=>implode(', ',array_map($mk2,array_slice($rs,0,-1))),'%3'=>$rs[$c-1]['o'].$Y['p_ų'].$rs[$c-1]['c']]); elseif($c===0)$o=strtr($Y['N1'],['%1'=>$w]); } }
   if($o!==null){$C[$fr]=($C[$fr]??0)+1;$R[]=$dl.$o;$FR2[$i]=$dl.$o;} else {$all=false;$R[]=$eq?$D[$i]:null;if($l==='de'&&preg_match('~[^\s{].*\{\d~u',$b))$NE[$b]=[$r->hash,$D[$i]??''];} }
  if(!$eq){ if($all)$new=implode(' ',$R); else { $neat++; $DD=$D; foreach($S as $i=>$s){ if(($FR2[$i]??null)===null)continue; preg_match_all('~\{\d+\}~',$s,$m); $want=$m[0]; $a=null;$b2=null; foreach($DD as $j=>$x)foreach($want as $g)if(strpos($x,$g)!==false){$a=$a??$j;$b2=$j;} if($a===null)continue; preg_match_all('~\{\d+\}~',implode(' ',array_slice($DD,$a,$b2-$a+1)),$m); $h=$m[0];sort($h);$w3=$want;sort($w3); if($h!==$w3)continue; array_splice($DD,$a,$b2-$a+1,[$FR2[$i]]); } $new=implode(' ',$DD);} } else $new=implode(' ',$R);
  $new=preg_replace('~(^|[.!?}]\s+)(\{\d\})'.preg_quote($Y['ep'],'~').'([^{}]*\{/\d\}:)~u','${1}${2}'.$Y['epc'].'$3',$new);
  $new=preg_replace('~(\\d)(\\{\\d\\}[^{}]*\\{/\\d\\}) (\\p{L}+)$~u','$1 $3$2',$new);
  if($new===$r->dst)continue; if(!sitr_same_tags($r->src,$new)){$C['!']=($C['!']??0)+1;$new=$d;if($new===$r->dst||!sitr_same_tags($r->src,$new))continue;}
  $n++; if(mt_rand(0,40)===0&&count($ex)<8)$ex[]=mb_substr($new,0,260);
  if($do){fwrite($f,json_encode([$l,$r->hash,$r->dst],JSON_UNESCAPED_UNICODE)."\n");$wpdb->update($T,['dst'=>$new],['lang'=>$l,'hash'=>$r->hash]);}
 }
 arsort($C); echo "$l pakeista $n nelygiu $neat ".json_encode($C)."\n".(count($L)<3?implode("\n",$ex)."\n":'');
}

if(!empty($NE))file_put_contents('wp-content/uploads/zz-neap-1228.json',json_encode($NE,JSON_UNESCAPED_UNICODE));
