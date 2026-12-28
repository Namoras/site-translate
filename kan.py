import json
L="eng de fr es it nl pl cs sk da sv fi et lv hu ro bg el sl pt uk hr lt".split()
def m(t): 
    v=[x.strip() for x in t.strip().split('\n')]; assert len(v) in(22,23),len(v); return dict(zip(L,v))
K={}
K['Emalio ženkliukas (pin) tinka kuprinei, džinsinei striukei ar kepurei.']=m('''This enamel pin goes well on a backpack, denim jacket or hat.
Der Emaille-Pin passt auf Rucksack, Jeansjacke oder Mütze.
Ce pin’s émaillé se porte sur un sac à dos, une veste en jean ou une casquette.
Este pin esmaltado queda bien en una mochila, una chaqueta vaquera o una gorra.
Questa spilla smaltata sta bene su uno zaino, una giacca di jeans o un cappello.
Deze emaille pin staat goed op een rugzak, spijkerjasje of pet.
Emaliowana przypinka pasuje do plecaka, kurtki dżinsowej lub czapki.
Smaltovaný odznak se hodí na batoh, džínovou bundu nebo čepici.
Smaltovaný odznak sa hodí na batoh, džínsovú bundu alebo čiapku.
Emaljepinnen passer til rygsækken, denimjakken eller kasketten.
Emaljpinnen passar på ryggsäcken, jeansjackan eller mössan.
Emalipinssi sopii reppuun, farkkutakkiin tai hattuun.
Emailmärk sobib seljakotile, teksajakile või mütsile.
Emaljas nozīmīte piemērota mugursomai, džinsa jakai vai cepurei.
A zománc kitűző jól mutat hátizsákon, farmerdzsekin vagy sapkán.
Insigna emailată se potrivește pe rucsac, pe geaca de blugi sau pe șapcă.
Емайлираната значка подхожда на раница, дънково яке или шапка.
Η σμάλτινη καρφίτσα ταιριάζει σε σακίδιο, τζιν μπουφάν ή καπέλο.
Emajlirana značka se lepo poda na nahrbtnik, džins jakno ali kapo.
Este pin esmaltado fica bem numa mochila, num casaco de ganga ou num boné.
Емалевий значок пасує до рюкзака, джинсової куртки чи шапки.
Emajlirana značka pristaje na ruksak, traper jaknu ili kapu.''')
K['Patikimas „butterfly” užsegimas.']=m('''Secure butterfly clutch.
Sicherer Schmetterlingsverschluss.
Attache papillon fiable.
Cierre de mariposa seguro.
Chiusura a farfalla sicura.
Stevige vlindersluiting.
Solidne zapięcie motylkowe.
Spolehlivé motýlkové zapínání.
Spoľahlivé motýlikové zapínanie.
Sikker sommerfuglelås.
Säkert fjärilslås.
Luotettava perhoslukko.
Kindel liblikkinnitus.
Droša tauriņveida aizdare.
Megbízható pillangózár.
Închizătoare fluture sigură.
Надеждно закопчаване тип „пеперуда“.
Ασφαλές κούμπωμα πεταλούδας.
Zanesljiva metuljčkova zaponka.
Fecho de borboleta seguro.
Надійна застібка-метелик.
Pouzdana leptir-kopča.''')
fr='''Read [this guide] on how to keep your pins looking fresh.
Wie Pins lange schön bleiben, erfährst du in [dieser Quelle].
Pour garder vos pin’s comme neufs, consultez [cette source].
Para que tus pines luzcan siempre como nuevos, consulta [esta fuente].
Per mantenere le spille sempre come nuove, leggi [questa fonte].
Hoe je pins mooi blijven, lees je in [deze bron].
Jak dbać o przypinki, aby zawsze wyglądały jak nowe, przeczytasz w [tym źródle].
Jak o odznaky pečovat, aby vypadaly stále jako nové, se dočtete v [tomto zdroji].
Ako sa o odznaky starať, aby vyzerali stále ako nové, sa dočítate v [tomto zdroji].
Læs i [denne kilde], hvordan du holder dine pins flotte.
Läs i [den här källan] hur du håller dina pins fina.
Lue [tästä lähteestä], miten pinssit pysyvät hyvännäköisinä.
Kuidas märke hooldada, et need näeksid alati välja nagu uued, loe [sellest allikast].
Kā kopt nozīmītes, lai tās vienmēr izskatītos kā jaunas, lasiet [šajā avotā].
[Ebben a forrásban] olvashatsz arról, hogyan maradnak a kitűzők mindig szépek.
Cum să îngrijești insignele ca să arate mereu ca noi afli din [această sursă].
Как да поддържате значките винаги като нови, прочетете в [този източник].
Για να δείχνουν οι καρφίτσες σας πάντα σαν καινούργιες, διαβάστε [αυτή την πηγή].
Kako skrbeti za značke, da bodo vedno kot nove, preberite v [tem viru].
Para manter os pins sempre como novos, consulte [esta fonte].
Як доглядати за значками, щоб вони завжди виглядали як нові, читайте в [цьому джерелі].
Kako održavati značke da uvijek izgledaju kao nove, pročitajte u [ovom izvoru].'''
for g in ['gyvūnų tematikos','teminius']: K['Jeigu norite daugiau sužinoti apie tai, kaip prižiūrėti savo %s pin’us, kad jie visuomet atrodytų fresh, rasite informacijos šaltinyje.'%g]=m(fr)
K['Daugiau segių rasite mūsų smeigtukų kategorijoje.']=m('''Find more pins in our [pins category].
Weitere Anstecker findest du in unserer [Pin-Kategorie].
Retrouvez d’autres pin’s dans notre [catégorie pin’s].
Encontrarás más pines en nuestra [categoría de pines].
Altre spille nella nostra [categoria spille].
Meer pins vind je in onze [categorie pins].
Więcej przypinek znajdziesz w naszej [kategorii przypinek].
Další odznaky najdete v naší [kategorii odznaků].
Ďalšie odznaky nájdete v našej [kategórii odznakov].
Find flere pins i vores [pins-kategori].
Fler pins hittar du i vår [pinskategori].
Lisää pinssejä löydät [pinssikategoriastamme].
Rohkem märke leiad meie [märkide kategooriast].
Vairāk nozīmīšu atradīsiet mūsu [nozīmīšu kategorijā].
További kitűzőket a [kitűzők kategóriában] találsz.
Găsești mai multe insigne în [categoria noastră de insigne].
Още значки ще намерите в нашата [категория значки].
Περισσότερες καρφίτσες θα βρείτε στην [κατηγορία καρφίτσες].
Več značk najdete v naši [kategoriji značk].
Encontre mais pins na nossa [categoria de pins].
Більше значків шукайте в нашій [категорії значків].
Više značaka pronaći ćete u našoj [kategoriji značaka].''')
K['Tracked EU shipping.']=m('''Tracked EU shipping.
EU-weiter Versand mit Sendungsverfolgung.
Livraison suivie dans l’UE.
Envío con seguimiento en la UE.
Spedizione tracciata nell’UE.
Verzending met track & trace binnen de EU.
Wysyłka ze śledzeniem w całej UE.
Doručení po EU se sledováním zásilky.
Doručenie po EÚ so sledovaním zásielky.
Forsendelse med sporing i hele EU.
Spårbar frakt inom EU.
Seurattava toimitus EU-alueella.
Jälgitav saadetis kogu ELis.
Izsekojama piegāde visā ES.
Nyomon követhető szállítás az EU-ban.
Livrare cu urmărire în UE.
Доставка с проследяване в ЕС.
Αποστολή με παρακολούθηση στην ΕΕ.
Sledljiva dostava po EU.
Envio com seguimento na UE.
Доставка по ЄС із відстеженням.
Dostava s praćenjem unutar EU-a.
Siuntimas visoje ES su sekimu.''')
K['Secure butterfly clutch backing.']={k:v for k,v in K['Patikimas „butterfly” užsegimas.'].items()}|{'lt':'Patikimas užsegimas „drugelis“.'}
K['When you choose a gift from our best sellers, you are choosing quality and style.']=m('''When you choose a gift from our [best sellers], you are choosing quality and style.
Mit einem Geschenk aus unseren [Bestsellern] entscheiden Sie sich für Qualität und Stil.
En choisissant un cadeau parmi nos [meilleures ventes], vous misez sur la qualité et le style.
Al elegir un regalo entre nuestros [más vendidos], eliges calidad y estilo.
Scegliendo un regalo tra i nostri [più venduti], scegli qualità e stile.
Met een cadeau uit onze [bestsellers] kies je voor kwaliteit en stijl.
Wybierając prezent spośród naszych [bestsellerów], stawiasz na jakość i styl.
Když vyberete dárek z našich [nejprodávanějších produktů], volíte kvalitu a styl.
Keď si vyberiete darček z našich [najpredávanejších produktov], volíte kvalitu a štýl.
Når du vælger en gave blandt vores [bestsellere], vælger du kvalitet og stil.
När du väljer en present bland våra [bästsäljare] väljer du kvalitet och stil.
Kun valitset lahjan [myydyimmistä tuotteistamme], valitset laatua ja tyyliä.
Valides kingituse meie [enimmüüdud toodete] seast, valid kvaliteedi ja stiili.
Izvēloties dāvanu no mūsu [populārākajām precēm], jūs izvēlaties kvalitāti un stilu.
Ha a [legnépszerűbb termékeink] közül választasz ajándékot, minőséget és stílust választasz.
Alegând un cadou dintre [cele mai vândute produse], alegi calitate și stil.
Когато изберете подарък от нашите [най-продавани продукти], избирате качество и стил.
Επιλέγοντας ένα δώρο από τα [πιο δημοφιλή προϊόντα] μας, επιλέγετε ποιότητα και στιλ.
Ko izberete darilo med našimi [najbolje prodajanimi izdelki], izberete kakovost in slog.
Ao escolher um presente entre os nossos [mais vendidos], está a escolher qualidade e estilo.
Обираючи подарунок серед наших [бестселерів], ви обираєте якість і стиль.
Kad odaberete poklon među našim [najprodavanijim proizvodima], birate kvalitetu i stil.
Rinkdamiesi dovaną iš mūsų [populiariausių prekių], renkatės kokybę ir stilių.''')

K['Sew-on, iron-on or hook backing.']=m("""Sew-on, iron-on or hook backing.
Zum Aufnähen, Aufbügeln oder mit Klettverschluss.
À coudre, thermocollant ou à fixer par velcro.
Para coser, para planchar o con cierre autoadherente.
Da cucire, termoadesiva o con chiusura a strappo.
Opnaaibaar, opstrijkbaar of met klittenband.
Do przyszycia, do naprasowania lub z rzepem.
K našití, nažehlení nebo se suchým zipem.
Na prišitie, nažehlenie alebo so suchým zipsom.
Til påsyning, påstrygning eller med burrebånd.
Att sy fast, stryka på eller fästa med kardborre.
Ommeltava, silitettävä tai tarranauhalla kiinnitettävä.
Õmmeldav, triigitav või takjakinnitusega.
Piešūšanai, uzgludināšanai vai ar līplenti.
Felvarrható, felvasalható vagy tépőzáras.
De cusut, de călcat sau cu scai.
За зашиване, за залепване с ютия или с велкро.
Για ράψιμο, σιδέρωμα ή με βέλκρο.
Za prišitje, za likanje ali z ježkom.
Para coser, passar a ferro ou com fecho de contacto.
Пришивна, термоклейова або на липучці.
Za prišivanje, za glačanje ili s čičkom.
Prisiuvamas, prilyginamas arba su lipuku.""")
K['3 backing options.']=m("""3 backing options.
3 Befestigungsarten.
3 types de fixation.
3 opciones de fijación.
3 tipi di fissaggio.
3 bevestigingsopties.
3 rodzaje mocowania.
3 způsoby upevnění.
3 spôsoby upevnenia.
3 fastgørelsesmuligheder.
3 fästalternativ.
3 kiinnitysvaihtoehtoa.
3 kinnitusviisi.
3 stiprinājuma veidi.
3 rögzítési mód.
3 variante de prindere.
3 начина на закрепване.
3 τρόποι στερέωσης.
3 načini pritrditve.
3 opções de fixação.
3 варіанти кріплення.
3 načina pričvršćivanja.
3 tvirtinimo būdai.""")
K['Perfect for jackets, bags and hats.']=m("""Perfect for jackets, bags and hats.
Perfekt für Jacken, Taschen und Mützen.
Parfait pour vestes, sacs et casquettes.
Perfecto para chaquetas, bolsos y gorras.
Ideale per giacche, borse e cappelli.
Perfect voor jassen, tassen en petten.
Idealny dodatek do kurtek, toreb i czapek.
Skvělý doplněk na bundy, tašky a čepice.
Skvelý doplnok na bundy, tašky a čiapky.
Perfekt til jakker, tasker og kasketter.
Perfekt för jackor, väskor och mössor.
Sopii takkeihin, laukkuihin ja hattuihin.
Sobib jakile, kotile ja mütsile.
Lielisks aksesuārs jakām, somām un cepurēm.
Tökéletes dzsekire, táskára és sapkára.
Arată grozav pe jachete, genți și șepci.
Чудесен аксесоар за якета, чанти и шапки.
Ιδανικό αξεσουάρ για μπουφάν, τσάντες και καπέλα.
Odličen dodatek za jakne, torbe in kape.
Ideal para casacos, malas e chapéus.
Чудовий аксесуар для курток, сумок і шапок.
Savršen dodatak za jakne, torbe i kape.
Puikiai tinka prie striukės, rankinės ar kepurės.""")
K['A cute small gift.']=m("""A cute small gift.
Ein süßes kleines Geschenk.
Un joli petit cadeau.
Un regalito encantador.
Un piccolo regalo carino.
Een leuk klein cadeautje.
Uroczy mały prezent.
Roztomilý malý dárek.
Roztomilý malý darček.
En sød lille gave.
En söt liten present.
Suloinen pieni lahja.
Armas väike kingitus.
Mīļa, neliela dāvana.
Aranyos kis ajándék.
Un cadou mic și drăguț.
Сладък малък подарък.
Ένα χαριτωμένο μικρό δώρο.
Prikupno majhno darilo.
Um presentinho giro.
Милий маленький подарунок.
Simpatičan mali poklon.
Miela maža dovana.""")
json.dump(K,open('kan.json','w'),ensure_ascii=False)
