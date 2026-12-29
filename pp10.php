<?php // pp10.php [go]: t62 F18 – turinyje žadamas „greitas pristatymas“ keičiamas faktu (siunčiame į visas ES šalis; užsakymai išsiunčiami per 2 darbo dienas). Keičiamas šaltinio tekstas ir visi jo vertimai; adresai, pavadinimai, raktažodžiai neliečiami. Be „go“ – tik bandymas.
error_reporting(E_ERROR); ini_set('memory_limit','1024M'); $go=($args[0]??'')==='go'; global $wpdb; $h=parse_url(home_url(),PHP_URL_HOST); $T=function_exists('sitr_tbl')?sitr_tbl():'';
$M=['kabinam.lt'=>[
 ['post',2822,'64ce690acf353c8bd78262f9235b9898','Siūlome greitą pristatymą visoje Lietuvoje ir patogias atsiskaitymo formas.','Siunčiame į visas ES šalis ir siūlome patogias atsiskaitymo formas.',[
  'bg'=>['Предлагаме бърза доставка в цяла Литва и удобни начини на плащане.','Доставяме до всички страни от ЕС и предлагаме удобни начини на плащане.'],
  'cs'=>['Nabízíme rychlé doručení po celé Litvě a pohodlné způsoby platby.','Doručujeme do všech zemí EU a nabízíme pohodlné způsoby platby.'],
  'da'=>['Vi tilbyder hurtig levering i hele Litauen og praktiske betalingsmuligheder.','Vi sender til alle EU-lande og tilbyder praktiske betalingsmuligheder.'],
  'de'=>['Wir bieten eine schnelle Lieferung in ganz Litauen sowie bequeme Zahlungsmöglichkeiten.','Wir liefern in alle EU-Länder und bieten bequeme Zahlungsmöglichkeiten.'],
  'el'=>['Προσφέρουμε γρήγορη παράδοση σε όλη τη Λιθουανία και βολικούς τρόπους πληρωμής.','Αποστέλλουμε σε όλες τις χώρες της ΕΕ και προσφέρουμε βολικούς τρόπους πληρωμής.'],
  'eng'=>['We offer fast delivery throughout Lithuania and convenient payment methods.','We ship to all EU countries and offer convenient payment methods.'],
  'es'=>['Ofrecemos envíos rápidos a toda Lituania y cómodas formas de pago.','Enviamos a todos los países de la UE y ofrecemos cómodas formas de pago.'],
  'et'=>['Pakume kiiret kohaletoimetamist kogu Leedus ja mugavaid makseviise.','Tarnime kõikidesse ELi riikidesse ja pakume mugavaid makseviise.'],
  'fi'=>['Tarjoamme nopean toimituksen koko Liettuan alueelle sekä kätevät maksutavat.','Toimitamme kaikkiin EU-maihin ja tarjoamme kätevät maksutavat.'],
  'fr'=>['Nous proposons une livraison rapide dans toute la Lituanie et des modes de paiement pratiques.',"Nous livrons dans toute l'UE et proposons des modes de paiement pratiques."],
  'hr'=>['Nudimo brzu dostavu diljem Litve i praktične opcije plaćanja.','Dostavljamo u sve zemlje EU-a i nudimo praktične opcije plaćanja.'],
  'hu'=>['Gyors szállítást kínálunk egész Litvániában, valamint kényelmes fizetési módokat.','Az összes EU-országba szállítunk, és kényelmes fizetési módokat kínálunk.'],
  'it'=>['Offriamo consegne rapide in tutta la Lituania e comode modalità di pagamento.',"Spediamo in tutti i paesi dell'UE e offriamo comode modalità di pagamento."],
  'lv'=>['Piedāvājam ātru piegādi visā Lietuvā un ērtus norēķinu veidus.','Piegādājam uz visām ES valstīm un piedāvājam ērtus norēķinu veidus.'],
  'nl'=>['Wij bieden snelle levering in heel Litouwen en handige betaalmethoden.','Wij leveren in alle EU-landen en bieden handige betaalmethoden.'],
  'pl'=>['Oferujemy szybką dostawę na terenie całej Litwy oraz wygodne formy płatności.','Wysyłamy do wszystkich krajów UE i oferujemy wygodne formy płatności.'],
  'pt'=>['Oferecemos entregas rápidas em toda a Lituânia e formas de pagamento convenientes.','Enviamos para todos os países da UE e oferecemos formas de pagamento convenientes.'],
  'ro'=>['Vă oferim livrare rapidă în toată Lituania și modalități convenabile de plată.','Livrăm în toate țările UE și vă oferim modalități convenabile de plată.'],
  'ru'=>['Мы предлагаем быструю доставку по всей Литве и удобные способы оплаты.','Мы доставляем во все страны ЕС и предлагаем удобные способы оплаты.'],
  'sk'=>['Ponúkame rýchle doručenie po celom Litve a pohodlné spôsoby platby.','Doručujeme do všetkých krajín EÚ a ponúkame pohodlné spôsoby platby.'],
  'sl'=>['Ponujamo hitro dostavo po vsej Litvi in udobne načine plačila.','Dostavljamo v vse države EU in ponujamo udobne načine plačila.'],
  'sv'=>['Vi erbjuder snabb leverans i hela Litauen och smidiga betalningsalternativ.','Vi levererar till alla EU-länder och erbjuder smidiga betalningsalternativ.'],
  'uk'=>['Пропонуємо швидку доставку по всій Литві та зручні способи оплати.','Доставляємо в усі країни ЄС і пропонуємо зручні способи оплати.']]],
 ['term',126,'8e887a83d396dd416950ed7c614b7e5c','siūlome draugiškas kainas ir greitą pristatymą visoje Lietuvoje','siūlome draugiškas kainas ir siunčiame į visas ES šalis',[
  'bg'=>['предлагаме изгодни цени и бърза доставка в цяла Литва','предлагаме изгодни цени и доставяме до всички страни от ЕС'],
  'cs'=>['nabízíme příznivé ceny a rychlé doručení po celé Litvě','nabízíme příznivé ceny a doručujeme do všech zemí EU'],
  'da'=>['tilbyder konkurrencedygtige priser og hurtig levering i hele Litauen','tilbyder konkurrencedygtige priser og sender til alle EU-lande'],
  'de'=>['bieten günstige Preise und eine schnelle Lieferung in ganz Litauen','bieten günstige Preise und liefern in alle EU-Länder'],
  'el'=>['προσφέρουμε προσιτές τιμές και γρήγορη παράδοση σε όλη τη Λιθουανία','προσφέρουμε προσιτές τιμές και αποστέλλουμε σε όλες τις χώρες της ΕΕ'],
  'eng'=>['we offer affordable prices and fast shipping throughout Lithuania','we offer affordable prices and ship to all EU countries'],
  'es'=>['ofrecemos precios asequibles y envíos rápidos a toda Lituania','ofrecemos precios asequibles y enviamos a todos los países de la UE'],
  'et'=>['pakume soodsaid hindu ja kiiret kohaletoimetamist kogu Leedus','pakume soodsaid hindu ja tarnime kõikidesse ELi riikidesse'],
  'fi'=>['tarjoamme edulliset hinnat ja nopean toimituksen koko Liettuaan','tarjoamme edulliset hinnat ja toimitamme kaikkiin EU-maihin'],
  'fr'=>['proposons des prix abordables et assurons une livraison rapide dans toute la Lituanie',"proposons des prix abordables et livrons dans toute l'UE"],
  'hr'=>['nudimo konkurentne cijene i brzu dostavu diljem Litve','nudimo konkurentne cijene i dostavljamo u sve zemlje EU-a'],
  'hu'=>['kedvező árakat és gyors szállítást kínálunk egész Litvániában','kedvező árakat kínálunk, és az összes EU-országba szállítunk'],
  'it'=>['offriamo prezzi convenienti e consegne rapide in tutta la Lituania',"offriamo prezzi convenienti e spediamo in tutti i paesi dell'UE"],
  'lv'=>['piedāvājam draudzīgas cenas un ātru piegādi visā Lietuvā','piedāvājam draudzīgas cenas un piegādājam uz visām ES valstīm'],
  'nl'=>['bieden aantrekkelijke prijzen en snelle levering in heel Litouwen','bieden aantrekkelijke prijzen en leveren in alle EU-landen'],
  'pl'=>['oferujemy przystępne ceny i szybką dostawę na terenie całej Litwy','oferujemy przystępne ceny i wysyłamy do wszystkich krajów UE'],
  'pt'=>['oferecemos preços acessíveis e entregas rápidas em toda a Lituânia','oferecemos preços acessíveis e enviamos para todos os países da UE'],
  'ro'=>['oferim prețuri accesibile și livrare rapidă în toată Lituania','oferim prețuri accesibile și livrăm în toate țările UE'],
  'ru'=>['предлагаем доступные цены и быструю доставку по всей Литве','предлагаем доступные цены и доставляем во все страны ЕС'],
  'sk'=>['ponúkame priaznivé ceny a rýchle doručenie po celom Litve','ponúkame priaznivé ceny a doručujeme do všetkých krajín EÚ'],
  'sl'=>['ponujamo ugodne cene in hitro dostavo po vsej Litvi','ponujamo ugodne cene in dostavljamo v vse države EU'],
  'sv'=>['erbjuder konkurrenskraftiga priser och snabb leverans över hela Litauen','erbjuder konkurrenskraftiga priser och levererar till alla EU-länder'],
  'uk'=>['пропонуємо приємні ціни та швидку доставку по всій Литві','пропонуємо приємні ціни та доставляємо в усі країни ЄС']]],
 ['post',5084,'fb1d7b9403de4853f280702335d22d8a','Greitas pristatymas visoje ES arba atsiėmimas Vilniuje.','Pristatymas visoje ES arba atsiėmimas Vilniuje.',[
  'bg'=>['Бърза доставка в цялата ЕС или получаване във Вилнюс.','Доставка в целия ЕС или получаване във Вилнюс.'],
  'cs'=>['Rychlé doručení po celé EU','Doručení po celé EU'],'da'=>['Hurtig levering i hele EU','Levering i hele EU'],'de'=>['Schnelle Lieferung in die gesamte EU','Lieferung in die gesamte EU'],
  'el'=>['Γρήγορη παράδοση σε όλη την ΕΕ','Παράδοση σε όλη την ΕΕ'],'eng'=>['Fast delivery throughout the EU','Delivery throughout the EU'],'es'=>['Entrega rápida en toda la UE','Entrega en toda la UE'],
  'et'=>['Kiire kohaletoimetamine kogu ELis','Kohaletoimetamine kogu ELis'],'fi'=>['Nopea toimitus kaikkialla EU:ssa tai nouto Vilnassa.','Toimitus kaikkialle EU:hun tai nouto Vilnasta.'],
  'fr'=>["Livraison rapide dans toute l'UE","Livraison dans toute l'UE"],'hr'=>['Brza dostava diljem EU ili','Dostava diljem EU-a ili'],'hu'=>['Gyors szállítás az egész EU-ban','Szállítás az egész EU-ban'],
  'it'=>["Consegna rapida in tutta l'UE","Consegna in tutta l'UE"],'lv'=>['Ātra piegāde visā ES','Piegāde visā ES'],'nl'=>['Snelle levering in de hele EU','Levering in de hele EU'],
  'pl'=>['Szybka dostawa na terenie całej UE','Dostawa na terenie całej UE'],'pt'=>['Entrega rápida em toda a UE','Entrega em toda a UE'],'ro'=>['Livrare rapidă în toată UE','Livrare în toată UE'],
  'ru'=>['Быстрая доставка по всей территории ЕС','Доставка по всей территории ЕС'],'sk'=>['Rýchle doručenie po celej EÚ','Doručenie po celej EÚ'],'sl'=>['Hitra dostava po vsej EU','Dostava po vsej EU'],
  'sv'=>['Snabb leverans inom hela EU','Leverans inom hela EU'],'uk'=>['Швидка доставка по всій ЄС','Доставка по всьому ЄС']]],
 ['term',118,'65ff5e036fb430229ba18ba7d4fd1e81','dauguma jų yra paruoštos greitam pristatymui','užsakymus išsiunčiame per 2 darbo dienas',[
  'bg'=>['повечето от тях са готови за бърза доставка','изпращаме поръчките до 2 работни дни'],'cs'=>['většina z nich je připravena k okamžitému doručení','objednávky odesíláme do 2 pracovních dnů'],
  'da'=>['de fleste af dem er klar til hurtig levering','vi afsender ordrer inden for 2 hverdage'],'de'=>['die meisten davon sind sofort versandfertig','wir versenden Bestellungen innerhalb von 2 Werktagen'],
  'el'=>['τα περισσότερα από αυτά είναι έτοιμα για άμεση παράδοση','αποστέλλουμε τις παραγγελίες εντός 2 εργάσιμων ημερών'],'eng'=>['most of them are ready for immediate delivery','we dispatch orders within 2 working days'],
  'es'=>['la mayoría están listos para su entrega inmediata','enviamos los pedidos en un plazo de 2 días laborables'],'et'=>['enamik neist on valmis kiireks kohaletoimetamiseks','saadame tellimused teele 2 tööpäeva jooksul'],
  'fi'=>['suurin osa niistä on valmiina nopeaan toimitukseen','lähetämme tilaukset 2 arkipäivän kuluessa'],'fr'=>["la plupart d'entre eux sont prêts à être livrés rapidement",'nous expédions les commandes sous 2 jours ouvrés'],
  'hr'=>['većina njih je spremna za trenutnu isporuku','narudžbe šaljemo u roku od 2 radna dana'],'hu'=>['többségük azonnali kiszállításra kész','a rendeléseket 2 munkanapon belül feladjuk'],
  'it'=>['la maggior parte di essi è pronta per una consegna rapida','spediamo gli ordini entro 2 giorni lavorativi'],'lv'=>['lielākā daļa no tām ir gatavas ātrai piegādei','pasūtījumus izsūtām 2 darba dienu laikā'],
  'nl'=>['de meeste zijn klaar voor snelle levering','wij verzenden bestellingen binnen 2 werkdagen'],'pl'=>['większość z nich jest gotowa do szybkiej dostawy','zamówienia wysyłamy w ciągu 2 dni roboczych'],
  'pt'=>['a maioria está pronta para entrega rápida','enviamos as encomendas no prazo de 2 dias úteis'],'ro'=>['majoritatea sunt gata pentru livrare rapidă','expediem comenzile în 2 zile lucrătoare'],
  'ru'=>['большинство из них готовы к быстрой доставке','заказы отправляем в течение 2 рабочих дней'],'sk'=>['väčšina z nich je pripravená na rýchle doručenie','objednávky odosielame do 2 pracovných dní'],
  'sl'=>['večina jih je pripravljena za hitro dostavo','naročila odpošljemo v 2 delovnih dneh'],'sv'=>['de flesta av dem är klara för snabb leverans','vi skickar beställningar inom 2 arbetsdagar'],
  'uk'=>['більшість із них готові до швидкої доставки','замовлення відправляємо протягом 2 робочих днів']]]],
 'pinnpatch.lt'=>[['post',4188,'',' Greitas pristatymas garantuotas.','',[]]]];
$items=$M[$h]??[]; if(!$items) die("$h: nėra ką keisti\n"); $bd=getenv('HOME').'/atsargine-'.str_replace('.','-',$h); if($go&&(!is_dir($bd)||!is_writable($bd))) die("nėra kopijų aplanko\n");
$bak=function($a) use($bd){ if(file_put_contents("$bd/pries-pp10.jsonl",json_encode($a,JSON_UNESCAPED_UNICODE)."\n",FILE_APPEND)===false) die("KOPIJA NEĮRAŠYTA – sustota\n"); };
$o=[]; $n=['tekstų'=>0,'vertimų'=>0,'praleista'=>0];
foreach($items as [$kind,$id,$hash,$old,$new,$tr]){ $tag="$kind $id";
 if($kind==='post'){ $cur=(string)$wpdb->get_var($wpdb->prepare("select post_content from {$wpdb->posts} where ID=%d",$id)); } else { $cur=(string)$wpdb->get_var($wpdb->prepare("select description from {$wpdb->term_taxonomy} where term_id=%d and taxonomy='product_cat'",$id)); }
 $c=substr_count($cur,$old); if($c!==1){ $n['praleista']++; $o[]="PRALEISTA $tag: šaltinio frazė turinyje rasta $c kartų"; continue; }
 $i=strpos($cur,$old); $o[]="$tag ŠALTINIS: …".trim(preg_replace('/\s+/u',' ',mb_strcut($cur,max(0,$i-90),90+strlen($old)+60)))."…  =>  „{$new}“";
 $plan=[]; $ok=true;
 if($hash!==''){ $rows=$wpdb->get_results($wpdb->prepare("select lang,src,dst from $T where hash=%s",$hash)); if(!$rows){ $ok=false; $o[]="  NĖRA vertimų eilučių"; }
  foreach($rows as $r){ if(substr_count($r->src,$old)!==1){ $ok=false; $o[]="  {$r->lang}: šaltinio eilutėje frazės nėra"; continue; } if(empty($tr[$r->lang])){ $ok=false; $o[]="  {$r->lang}: NĖRA paruošto vertimo"; continue; } [$a,$b]=$tr[$r->lang]; if(substr_count($r->dst,$a)!==1){ $ok=false; $o[]="  {$r->lang}: sena frazė vertime nerasta: {$r->dst}"; continue; } $plan[]=[$r->lang,$r->src,str_replace($old,$new,$r->src),$r->dst,str_replace($a,$b,$r->dst)]; }
  $pub=[]; foreach(sitr_langs() as $l=>$cf) if(!empty($cf['public'])) $pub[$l]=1; foreach($plan as $p) unset($pub[$p[0]]); if($pub){ $ok=false; $o[]="  trūksta kalbų: ".implode(',',array_keys($pub)); } }
 if(!$ok){ $n['praleista']++; $o[]="  PRALEISTA $tag"; continue; }
 foreach($plan as $p) $o[]="  {$p[0]}: ".$p[4];
 $n['tekstų']++; $n['vertimų']+=count($plan);
 if($go){ $bak([$kind,$id,$cur]); foreach($plan as [$l,$s0,$s1,$d0,$d1]) foreach(array_unique([$s1,wptexturize($s1)]) as $s) sitr_save($l,$s,$d1,2);
  $nc=str_replace($old,$new,$cur); if($kind==='post'){ $wpdb->update($wpdb->posts,['post_content'=>$nc],['ID'=>$id]); clean_post_cache($id); } else { $wpdb->update($wpdb->term_taxonomy,['description'=>$nc],['term_id'=>$id,'taxonomy'=>'product_cat']); clean_term_cache($id,'product_cat'); }
  $o[]="  ĮRAŠYTA $tag"; } }
$sum="$h: ".json_encode($n,JSON_UNESCAPED_UNICODE).($go?' ĮRAŠYTA':' (bandymas)'); $u=ABSPATH.'../../kabinam.lt/public_html/wp-content/uploads/zz-kwp'; @mkdir($u); file_put_contents("$u/pp10-$h.txt",$sum."\n".implode("\n",$o)."\n"); echo $sum."\n";
