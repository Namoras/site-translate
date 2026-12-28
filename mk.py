import re
R='''
=de
1 Warenkorb von Pin and Patch.
137 Emaille-Anstecker mit einer schwarzen Katze in „Brotlaib“-Pose. Robust, glänzend und ein schönes Geschenk für Katzenfreunde.
188 Aufnäher „Sniper on the Roof“ – so stelle ich mir Hilfe von oben vor. Runder taktischer Moral-Patch in Khaki oder Rot.
195 Aufnäher „Bad Example“ – ganz nutzlos bin ich nicht, ich kann immer noch als schlechtes Beispiel dienen. Lustiger, sarkastischer Patch.
197 Aufnäher „An Effort Was Made“ – ein runder goldener Stern für alle, die es wenigstens versucht haben. Lustiger, selbstironischer Patch.
205 Aufnäher „I Am The Danger“ – gelbes, rautenförmiges Warnschild mit fetten schwarzen Buchstaben für Hoodies, Mützen und Taschen.
218 Aufnäher „It's a Beautiful Day to Leave Me Alone“ – weiße und rosa Schrift auf einem quadratischen schwarzen Patch.
222 Katzen-Aufnäher „Not Normal“ – runder cremefarbener Patch mit einer grünen, dreiäugigen Katze und schwarzer Schrift. Seltsam, aber niedlich.
223 Aufnäher „I Have No Idea What I Am Doing“ – lustiges Warnschild mit gelbem Dreieck und fetter schwarzer Schrift.
256 Aufnäher „Do I Look Like I Give A Sh*t“ – schwarzer Patch mit frechem weißem Spruch für alle, denen es längst egal ist.
259 Aufnäher „Weiße Gans“ – eine ruhige Gans im Profil mit orangefarbenem Schnabel auf schwarzem Kreis. Für Rucksäcke, T-Shirts und Hoodies.
262 Radioaktiv-Aufnäher mit gelb-schwarzem Strahlungswarnsymbol für Hoodies, Jacken und Rucksäcke. Zum Aufnähen, Aufbügeln oder mit Klettverschluss.
268 Aufnäher „Sh*t Show Supervisor“ für alle, die das Chaos verwalten. Markante schwarz-weiße Schrift für Hoodies und Taschen.
=fr
1 Panier d'achat de la boutique Pin and Patch.
188 Écusson « Sniper on the Roof » : mon idée de l'aide venue d'en haut. Écusson tactique rond, en kaki ou en rouge.
195 Écusson « Bad Example » : je ne suis pas totalement inutile, je peux servir de mauvais exemple. Un écusson drôle et sarcastique.
197 Écusson « An Effort Was Made » : une étoile dorée ronde pour tous ceux qui ont au moins essayé. Drôle et plein d'autodérision.
201 Écusson « I'm Moving to Mars » avec une planète rouge, une petite fusée et des lettres jaunes. Un écusson spatial amusant.
211 Écusson « Whatever » : un écusson noir rond avec l'inscription en blanc. Un style minimaliste dans l'esprit des années 90.
212 Écusson « Cute But Psycho » : feutrine rose pâle et lettres épaisses couleur prune foncé. Look mignon, attitude effrontée.
218 Écusson « It's a Beautiful Day to Leave Me Alone » : lettres blanches et roses sur un écusson carré noir.
222 Écusson « Not Normal Cat » : un écusson rond crème avec un chat vert à trois yeux et des lettres noires. Bizarre, mais mignon.
223 Écusson « I Have No Idea What I Am Doing » : un panneau d'avertissement amusant avec un triangle jaune et un texte noir en gras.
256 Écusson « Do I Look Like I Give A Sh*t » : un écusson noir avec une phrase sarcastique en blanc, pour ceux qui s'en fichent.
268 Écusson « Sh*t Show Supervisor » pour celui ou celle qui gère tout ce chaos. Lettres noires et blanches pour sweats à capuche et sacs.
=es
1 Cesta de la compra de Pin and Patch.
83 Pin esmaltado de corgi en forma de perrito caliente: un divertido corgi entre llamas, en esmalte blando, para chaquetas y bolsos.
126 Pin esmaltado «Yin Yang cats» con dos gatitos en un espejo de bolsillo. Perfecto para chaquetas, bolsos y gorras.
134 Pin esmaltado «Everything is fine» con gato negro: humor negro para amantes de los gatos que se sienten a gusto en medio del caos.
137 Pin esmaltado de un gato negro acurrucado como una hogaza de pan. Resistente, brillante y perfecto para los amantes de los gatos.
172 Parche «Before You Ask The Answer Is No»: un divertido parche para mochilas tácticas, chaquetas y gorras.
188 Parche «Sniper on the Roof»: así imagino la ayuda desde arriba. Parche táctico redondo en color caqui o rojo.
195 Parche «Bad Example»: no soy del todo inútil, puedo servir de mal ejemplo. Un parche divertido y sarcástico.
197 Parche bordado «An Effort Was Made»: una estrella dorada redonda para quienes al menos lo intentaron. Divertido y autoirónico.
205 Parche «I Am The Danger»: señal de advertencia en forma de rombo amarillo con letras negras, para sudaderas, gorras y bolsos.
211 Parche «Whatever»: un parche redondo negro con letras blancas. Diseño minimalista con un toque de los 90.
218 Parche «It's a Beautiful Day to Leave Me Alone»: letras blancas y rosas sobre un parche cuadrado negro.
222 Parche bordado «Not Normal Cat»: redondo, de color crema, con un gato verde de tres ojos y letras negras. Raro, pero mono.
223 Parche «I Have No Idea What I Am Doing»: divertida señal de advertencia con un triángulo amarillo y texto negro en negrita.
254 Parche «Silly Goose»: un parche redondo muy detallado con un ganso blanco que te acerca su pico naranja.
256 Parche «Do I Look Like I Give A Sh*t»: un parche negro con una frase sarcástica en blanco para quienes ya pasan de todo.
265 Parche «Shenanigans Coordinator» con texto rojo sobre fondo negro. Un cargo divertido para sudaderas, chaquetas y mochilas.
268 Parche bordado «Sh*t Show Supervisor» para quien gestiona todo el caos. Letras en blanco y negro para sudaderas y bolsos.
271 Parche «Rock Taco» para ropa, con letras blancas de estilo «Hard Rock» y un rayo, para chaquetas, delantales y fundas de guitarra.
=it
1 Carrello acquisti del negozio Pin and Patch.
101 Spilla smaltata con un astronauta che saluta e un cuore rosso. Ideale per giacche, borse e cappelli. Spedizione tracciata nell’UE.
130 Spilla smaltata divertente con un gatto nero che fa una puzzetta. Un accessorio originale per giacche, borse e cappelli.
134 Spilla smaltata “Everything is fine” con gatto nero: umorismo nero per gli amanti dei gatti che si trovano bene nel caos.
137 Spilla smaltata con un gatto nero accovacciato come una pagnotta. Resistente, lucida e perfetta per gli amanti dei gatti.
172 Toppa “Before You Ask The Answer Is No” – una toppa divertente per zaini tattici, giacche e cappellini.
187 Toppa “In My Defense I Was Left Unsupervised” – una toppa divertente per zaini, cappellini e magliette.
188 Toppa “Sniper on the Roof” – la mia idea di aiuto dall’alto. Toppa tattica rotonda, di colore kaki o rosso.
195 Toppa “Bad Example” – non sono del tutto inutile, posso servire da cattivo esempio. Una toppa divertente e sarcastica.
197 Toppa “An Effort Was Made” – una stella dorata rotonda per chi almeno ci ha provato. Divertente e autoironica.
201 Toppa “I'm Moving to Mars” con un pianeta rosso, un piccolo razzo e lettere gialle. Una divertente toppa spaziale.
204 Toppa con l'indicatore del carburante e la lancetta su “E” – una toppa divertente per automobilisti stanchi e appassionati di auto.
205 Toppa “I Am The Danger” – segnale di avvertimento a rombo giallo con lettere nere, per felpe, cappellini e borse.
211 Toppa “Whatever” – una toppa rotonda nera con scritta bianca. Stile minimalista anni ’90.
218 Toppa “It's a Beautiful Day to Leave Me Alone” – scritta bianca e rosa su una toppa quadrata nera.
222 Toppa “Not Normal Cat” – una toppa rotonda color crema con un gatto verde a tre occhi e scritte nere. Strana, ma carina.
223 Toppa “I Have No Idea What I Am Doing” – un divertente segnale di avvertimento con triangolo giallo e testo nero in grassetto.
254 Toppa “Silly Goose” – una toppa rotonda e dettagliata con un’oca bianca che allunga il becco arancione verso di te.
256 Toppa “Do I Look Like I Give A Sh*t” – una toppa nera con una frase sarcastica in bianco per chi ormai se ne infischia.
265 Toppa “Shenanigans Coordinator” con scritta rossa su fondo nero. Un ruolo divertente per felpe, giacche e zaini.
268 Toppa “Sh*t Show Supervisor” per chi gestisce tutto il caos. Scritta in bianco e nero per felpe con cappuccio e borse.
269 Toppa ricamata con faccina sorridente kawaii, occhi ovali e bordo rosso, per borse, cappelli e giacche.
270 Toppa termoadesiva per tessuti con il cane del meme tra le fiamme che dice “Estoy bien”, per borse, giacche e custodie per laptop.
271 Toppa per jeans “Rock Taco” con scritta bianca in stile hard rock e un fulmine, per giacche, grembiuli e custodie per chitarra.
=pt
1 Carrinho de compras da loja Pin and Patch.
83 Pin de corgi em forma de cachorro-quente – um corgi engraçado em chamas, em esmalte macio, para casacos e malas. Um presente giro.
101 Pin esmaltado com um astronauta a acenar e um coração vermelho. Um acessório de qualidade para casacos, malas e mochilas.
172 Emblema «Before You Ask The Answer Is No» – um emblema engraçado para mochilas táticas, casacos e bonés.
179 Emblema «I Don't Know How to Act My Age» – não sei agir de acordo com a minha idade, nunca fui tão velho. Divertido para aniversários.
188 Emblema «Sniper on the Roof» – a minha ideia de ajuda do alto. Emblema tático redondo, em cáqui ou vermelho.
195 Emblema «Bad Example» – não sou totalmente inútil, posso servir de mau exemplo. Um emblema engraçado e sarcástico.
197 Emblema «An Effort Was Made» – uma estrela dourada redonda para quem, pelo menos, tentou. Engraçado e autoirónico.
201 Emblema «I'm Moving to Mars» com um planeta vermelho, um pequeno foguetão e letras amarelas. Um emblema espacial divertido.
205 Emblema «I Am The Danger» – sinal de aviso em losango amarelo com letras pretas, para camisolas com capuz, bonés e sacos.
211 Emblema «Whatever» – um emblema redondo preto com letras brancas. Estilo minimalista dos anos 90.
212 Emblema «Cute But Psycho» – feltro rosa suave com letras em tom de ameixa escura. Aspeto fofo, atitude atrevida.
218 Emblema «It's a Beautiful Day to Leave Me Alone» – letras brancas e rosa num emblema quadrado preto.
222 Emblema «Not Normal Cat» – redondo, cor de creme, com um gato verde de três olhos e letras pretas. Estranho, mas giro.
223 Emblema «I Have No Idea What I Am Doing» – um sinal de aviso engraçado com triângulo amarelo e texto preto em negrito.
254 Emblema «Silly Goose» – redondo e detalhado, com um ganso branco a esticar o bico laranja na tua direção.
256 Emblema «Do I Look Like I Give A Sh*t» – um emblema preto com uma frase sarcástica em branco para quem já não quer saber.
259 Patch «White Goose» – um ganso calmo de perfil, com bico laranja, num círculo preto. Para mochilas, t-shirts e camisolas com capuz.
265 Emblema «Shenanigans Coordinator» com texto vermelho em fundo preto. Um cargo engraçado para camisolas, casacos e mochilas.
268 Emblema «Sh*t Show Supervisor» para quem gere todo o caos. Letras em preto e branco para camisolas com capuz e sacos.
271 Patch «Rock Taco» com letras brancas em estilo hard rock e um raio, para casacos, aventais e capas de guitarra.
=nl
1 Winkelwagen van Pin and Patch.
37 Emaille pin van een vrolijk wolkje met een lachend gezichtje en een gouden randje. Zacht emaille, perfect voor jassen en tassen.
101 Emaille pin met een zwaaiende astronaut en een rood hart. Een mooi accessoire voor jassen, tassen en petten.
126 Emaille pin met twee yin-yang-katjes in een zakspiegeltje. Perfect voor jassen, tassen en petten. Verzending met track + trace binnen de EU.
130 Grappige emaille pin met een zwarte kat die een scheet laat. Een eigenzinnig accessoire voor jassen, tassen en petten.
137 Emaille pin van een zwarte kat die als een broodje ligt opgerold. Stevig, glanzend en perfect voor kattenliefhebbers.
172 Patch ‘Before You Ask The Answer Is No’ – een grappige patch voor tactische rugzakken, jassen en petten.
188 Patch ‘Sniper on the Roof’ – zo stel ik me hulp van bovenaf voor. Ronde tactische patch in kaki of rood.
195 Patch ‘Bad Example’ – ik ben niet helemaal nutteloos, ik kan altijd nog als slecht voorbeeld dienen. Grappig en sarcastisch.
197 Patch ‘An Effort Was Made’ – een ronde gouden ster voor iedereen die het tenminste heeft geprobeerd. Grappig en vol zelfspot.
201 Patch ‘I'm Moving to Mars’ met een rode planeet, een klein raketje en gele letters. Een grappige ruimtevaartpatch.
205 Patch ‘I Am The Danger’ – geel ruitvormig waarschuwingsbord met dikke zwarte letters voor hoodies, petten en tassen.
211 Patch ‘Whatever’ – een ronde zwarte patch met witte letters. Minimalistische stijl uit de jaren 90.
212 Patch ‘Cute But Psycho’ – zachtroze vilt met opvallende donkerpaarse letters. Lieve uitstraling, brutale houding.
218 Patch ‘It's a Beautiful Day to Leave Me Alone’ – witte en roze letters op een vierkante zwarte patch.
222 Patch ‘Not Normal Cat’ – ronde crèmekleurige patch met een groene kat met drie ogen en zwarte letters. Vreemd, maar schattig.
223 Patch ‘I Have No Idea What I Am Doing’ – grappig waarschuwingsbord met een gele driehoek en dikke zwarte tekst.
233 Patch ‘That's a Terrible Idea. When Do We Start?’ – zwarte tekstpatch. Opnaaibaar, opstrijkbaar of met klittenband.
256 Patch ‘Do I Look Like I Give A Sh*t’ – een zwarte patch met een sarcastische witte tekst voor wie het niets meer kan schelen.
259 Patch met witte gans – een rustige gans in profiel met oranje snavel op een zwarte cirkel. Voor rugzakken, T-shirts en hoodies.
268 Patch ‘Sh*t Show Supervisor’ voor wie alle chaos in goede banen leidt. Opvallende zwart-witte letters voor hoodies en tassen.
269 Smiley-patch met een schattig kawaii-gezichtje, ovale ogen en een rode rand, voor tassen, petten en jassen.
=pl
1 Koszyk sklepu Pin and Patch.
101 Emaliowana przypinka z machającym astronautą i czerwonym sercem. Idealny dodatek do kurtek, toreb i czapek. Wysyłka ze śledzeniem w całej UE.
172 Naszywka „Before You Ask The Answer Is No” – zabawna naszywka na plecaki taktyczne, kurtki i czapki.
179 Naszywka „I Don't Know How to Act My Age” – nie wiem, jak się zachowywać w swoim wieku, nigdy wcześniej tyle nie miałem. Na urodziny.
188 Naszywka „Sniper on the Roof” – tak wyobrażam sobie pomoc z góry. Okrągła naszywka taktyczna w kolorze khaki lub czerwonym.
195 Naszywka „Bad Example” – nie jestem całkiem bezużyteczny, mogę służyć jako zły przykład. Zabawna, sarkastyczna naszywka.
197 Naszywka „An Effort Was Made” – okrągła złota gwiazda dla każdego, kto przynajmniej spróbował. Z nutką autoironii.
201 Naszywka „I'm Moving to Mars” z czerwoną planetą, małą rakietą i żółtymi literami. Zabawna kosmiczna naszywka.
204 Naszywka ze wskaźnikiem paliwa i wskazówką na „E” – zabawna naszywka dla zmęczonych kierowców i miłośników motoryzacji.
205 Naszywka „I Am The Danger” – żółty romb ostrzegawczy z wyrazistymi czarnymi literami, na bluzy z kapturem, czapki i torby.
218 Naszywka „It's a Beautiful Day to Leave Me Alone” – biało-różowy napis na kwadratowej czarnej naszywce.
222 Naszywka „Not Normal Cat” – okrągła, kremowa, z zielonym trójokim kotem i czarnym napisem. Dziwna, ale urocza.
223 Naszywka „I Have No Idea What I Am Doing” – zabawny znak ostrzegawczy z żółtym trójkątem i pogrubionym czarnym tekstem.
254 Naszywka „Silly Goose” – szczegółowa okrągła naszywka z białą gęsią, która wyciąga pomarańczowy dziób prosto w Twoją stronę.
256 Naszywka „Do I Look Like I Give A Sh*t” – czarna naszywka z sarkastycznym białym napisem dla tych, którym jest już wszystko jedno.
268 Naszywka „Sh*t Show Supervisor” dla osoby, która ogarnia cały ten chaos. Wyrazisty czarno-biały napis na bluzy i torby.
=cs
1 Nákupní košík obchodu Pin and Patch.
2 Vyšívané nášivky na suchý zip, nažehlovací i přišívací, a smaltované odznaky na bundy a batohy. Doprava se sledováním po celé EU.
37 Smaltovaný odznak ve tvaru veselého obláčku s roztomilým úsměvem a zlatým lemem. Kvalitní měkký smalt na bundy a tašky.
53 Roztomilé černobílé smaltované odznaky s kočkami a červenými beruškami pro štěstí.
61 Smaltovaný odznak se smajlíkem ve stylu grunge – žlutý smajlík z 90. let pro fanoušky rocku a sběratele odznaků.
68 Roztomilý kawaii odznak s bílým kočičím duchem ze smaltu – strašidelný doplněk na bundy, tašky a čepice.
90 Smaltovaný odznak ve tvaru kočičí tlapky – bílý smalt, růžové polštářky a zlaté pokovení. Pro milovníky koček.
101 Smaltovaný odznak s mávajícím astronautem a červeným srdcem. Doplněk na bundy, tašky a čepice.
114 Smaltovaný odznak s modrou notou ve stylu kawaii. Ideální pro hudebníky, studenty a milovníky hudby. Odolný smalt.
125 Smaltovaný odznak s černobílým štěnětem ší-tzu. Kvalitní zlaté pokovení a odolný smalt.
126 Smaltovaný odznak s kočkami jin a jang – dvě koťátka v kapesním zrcátku. Na bundy, tašky a čepice.
130 Vtipný smaltovaný odznak s černou kočkou, která si prdla. Originální doplněk na bundy, tašky a čepice.
134 Odznak „Everything is fine“ s černou kočkou – smaltovaný odznak s černým humorem pro milovníky koček, kterým chaos svědčí.
137 Smaltovaný odznak s černou kočkou schoulenou jako bochník chleba. Odolný, lesklý a ideální pro milovníky koček.
140 Smaltovaný odznak s kočkou ve stylu kawaii – tmavá minimalistická kočka s velkýma žlutýma očima, náš bestseller.
145 Smaltovaný odznak s pandou ve vánoční krabici – roztomilý sváteční dárek na bundy a tašky.
172 Nášivka „Before You Ask The Answer Is No“ – vtipná nášivka na taktické batohy, bundy a čepice.
179 Nášivka „I Don't Know How to Act My Age“ – nevím, jak se chovat na svůj věk, takhle starý jsem ještě nebyl. Vtipná narozeninová nášivka.
187 Nášivka „In My Defense I Was Left Unsupervised“ – vtipná nášivka na batohy, čepice a trička.
188 Nášivka „Sniper on the Roof“ – tak si představuji pomoc shora. Kulatá taktická nášivka v barvě khaki nebo červené.
189 Nášivka „If You Think I Hate You“ – nejspíš máš pravdu. Sarkastická vyšívaná nášivka na mikiny, bundy a tašky.
195 Nášivka „Bad Example“ – nejsem úplně k ničemu, můžu sloužit jako špatný příklad. Vtipná sarkastická nášivka.
196 Vyšívaná nášivka „Achievement in Adulting“ – kulatá nášivka s padající hvězdou za každodenní úspěchy v dospělosti.
197 Nášivka „An Effort Was Made“ – kulatá zlatá hvězda pro každého, kdo to alespoň zkusil. Vtipná nášivka se špetkou sebeironie.
199 Nášivka s periodickou tabulkou a prvkem Um – Confusion (zmatek). Vtipná chemická nášivka pro učitele a žáky.
201 Vyšívaná nášivka „I'm Moving to Mars“ s červenou planetou, malou raketou a žlutými písmeny. Vtipná vesmírná nášivka.
205 Nášivka „I Am The Danger“ – žlutá výstražná značka ve tvaru kosočtverce s černými písmeny, na mikiny, čepice a tašky.
211 Nášivka „Whatever“ – kulatá černá nášivka s bílým nápisem. Minimalistický styl 90. let.
212 Nášivka „Cute But Psycho“ – jemně růžový filc s výrazným švestkovým nápisem. Roztomilý vzhled, drzá povaha.
217 Nášivka „What Goes Around Comes Around“ – karma v bílých písmenech na čtvercové černé nášivce se šipkami.
218 Nášivka „It's a Beautiful Day to Leave Me Alone“ – bílý a růžový nápis na čtvercové černé nášivce.
219 Nášivka „Mouth Operates Faster Than Brain“ – výstražná nášivka s červeným oválem na černém podkladu. Vtipný dárek.
220 Nášivka „I'm Not Lazy I'm On Energy Saving Mode“ – bílý nápis na černém podkladu s ikonou vybité baterie. Vtipný dárek.
222 Nášivka „Not Normal Cat“ – kulatá krémová nášivka se zelenou tříokou kočkou a černým nápisem. Zvláštní, ale roztomilá.
223 Nášivka „I Have No Idea What I Am Doing“ – vtipná výstražná nášivka se žlutým trojúhelníkem a tučným černým textem.
225 Nášivka „Current Mood“ – čtvercová černá nášivka s bílým nápisem a ikonou načítání. Vtipný dárek.
226 Nášivka „Freedom“ – černá nášivka se stříbrným nápisem a vypínačem přepnutým z Off na On.
232 Nášivka „Humans Scare Me“ – kulatá černá nášivka se zelenou mimozemskou kočkou a nápisem, který svítí ve tmě.
233 Nášivka „That's a Terrible Idea. When Do We Start?“ – černá textová nášivka. K přišití, nažehlení nebo na suchý zip.
236 Nášivka „Grumpy Panda“ – kulatá vyšívaná nášivka s otrávenou pandou a červenými slunečními paprsky.
241 Nášivka „Cool Cat“ – kulatá krémová nášivka s černou kresbou kočky ve slunečních brýlích.
242 Nášivka „C'est la vie“ – kulatá černá nášivka s bílým psacím písmem ve francouzském stylu.
254 Nášivka „Silly Goose“ – detailní kulatá nášivka s bílou husou, která na vás vystrkuje oranžový zobák.
255 Nášivka „Dead End“ – černá nášivka ve tvaru kosočtverce s výrazným žlutým nápisem, přesně jako dopravní značka.
256 Nášivka „Do I Look Like I Give A Sh*t“ – černá nášivka s bílým sarkastickým nápisem pro všechny, kterým už je to jedno.
265 Nášivka „Shenanigans Coordinator“ s červeným textem na černém podkladu. Vtipný pracovní titul na mikiny, bundy a batohy.
266 Nášivka „Don't Follow Me, I'm Lost Too“ na černé dopravní značce ve tvaru kosočtverce. Na mikiny, batohy a bundy.
267 Nášivka „Forgive and Forget, But Keep a List of the Names“. Bílý text na černém podkladu, vhodná na mikiny a tašky.
270 Nášivka s memovým psem v plamenech, který říká „Estoy bien“. Na tašky, bundy a obaly na notebooky.
279 Smaltovaný odznak ve tvaru peříčka s ptačím spárem – vintage kovový odznak v bronzovém odstínu na obleky, klobouky a bundy.
290 Smaltovaný odznak s ptáčkem na větvi – minimalistický, matně černý, na kabáty, svetry a tašky. Milý dárek pro milovníky přírody.
=da
1 Indkøbskurv hos Pin and Patch.
37 Emalje-pin med en glad sky, et sødt smilende ansigt og guldkant. Blød emalje i høj kvalitet til jakker og tasker.
101 Emalje-pin med en vinkende astronaut og et rødt hjerte. Perfekt til jakker, tasker og kasketter.
130 Sjov emalje-pin med en sort kat, der slår en prut. Et skævt tilbehør til jakker, tasker og hatte.
134 »Everything is fine«-pin med sort kat – en emalje-pin med sort humor til katteelskere, der trives i kaos.
137 Emalje-pin med en sort kat, der ligger sammenrullet som et brød. Holdbar, blank og perfekt til katteelskere.
179 »I Don't Know How to Act My Age«-mærke – jeg har aldrig været så gammel før. Et sjovt stofmærke til fødselsdagen.
188 »Sniper on the Roof«-mærke – min idé om hjælp fra oven. Et rundt taktisk stofmærke i khaki eller rødt.
195 »Bad Example«-patch – jeg er ikke helt ubrugelig, jeg kan bruges som et dårligt eksempel. Et sjovt, sarkastisk mærke.
197 »An Effort Was Made«-mærke – en rund guldstjerne til alle, der i det mindste forsøgte. Sjovt og med et stænk selvironi.
201 »I'm Moving to Mars«-mærke med en rød planet, en lille raket og gule bogstaver. Et sjovt rummærke til jakker og tasker.
204 Broderet mærke (patch) med brændstofmåler og nålen på E – et sjovt mærke til trætte bilister og bilentusiaster.
205 »I Am The Danger«-mærke – et gult, ruderformet advarselsskilt med tykke sorte bogstaver til hættetrøjer, kasketter og tasker.
211 »Whatever«-mærke – et rundt, sort stofmærke med hvid tekst. Minimalistisk 90'er-stil.
212 »Cute But Psycho«-patch – lyserød filt med markante bogstaver i mørk blomme. Sødt look, fræk attitude.
218 »It's a Beautiful Day to Leave Me Alone«-mærke – hvid og lyserød tekst på et firkantet sort stofmærke.
220 »I'm Not Lazy I'm On Energy Saving Mode«-patch – hvide bogstaver på sort med et ikon for lavt batteri. En sjov gave.
222 »Not Normal Cat«-mærke – et rundt, cremefarvet mærke med en grøn kat med tre øjne og sort skrift. Mærkeligt, men sødt.
223 »I Have No Idea What I Am Doing«-mærke – et sjovt advarselsskilt med gul trekant og fed sort tekst. Til at sy eller stryge på.
233 »That's a Terrible Idea. When Do We Start?«-patch – sort tekstmærke til at sy på, stryge på eller med burrebånd.
256 Strygemærke »Do I Look Like I Give A Sh*t« – sort mærke med sarkastisk hvid tekst til dem, der er holdt op med at gå op i det.
265 »Shenanigans Coordinator«-mærke med fed rød tekst på sort. En sjov jobtitel til hættetrøjer, jakker og rygsække.
268 Velcromærke »Sh*t Show Supervisor« med markant sort-hvid skrift til hættetrøjer og tasker. Forsendelse med sporing i hele EU.
271 Broderet mærke til tøj – Rock Taco med hvid hard rock-skrift og et lyn, til jakker, forklæder og guitartasker.
=sv
1 Varukorg hos Pin and Patch.
101 Emaljpin med en vinkande astronaut och ett rött hjärta. Ett fint tillbehör till jackor, väskor och mössor.
137 Emaljpin med en svart katt som ligger hopkurad som en limpa. Slitstark, glansig och perfekt för kattälskare.
172 Broderat tygmärke ”Before You Ask The Answer Is No” – ett roligt märke för taktiska ryggsäckar, jackor och kepsar.
179 Broderat tygmärke ”I Don't Know How to Act My Age” – jag har aldrig varit så här gammal förut. Rolig present till födelsedagen.
187 Broderat tygmärke ”In My Defense I Was Left Unsupervised” – ett roligt märke för ryggsäckar, kepsar och t-tröjor.
188 Broderat tygmärke ”Sniper on the Roof” – så föreställer jag mig hjälp från ovan. Runt taktiskt märke i khaki eller rött.
195 Tygmärke ”Bad Example” – jag är inte helt värdelös, jag kan tjäna som dåligt exempel. En rolig, sarkastisk patch.
197 Tygmärke ”An Effort Was Made” – en rund guldstjärna till alla som åtminstone försökte. Rolig patch med självironi.
199 Broderat tygmärke med periodiska systemet och grundämnet Um – Confusion. Ett roligt kemimärke för lärare och elever.
201 Broderat tygmärke ”I'm Moving to Mars” med en röd planet, en liten raket och gula bokstäver. Ett roligt rymdmärke.
205 Tygmärke ”I Am The Danger” – en gul rombformad varningsskylt med tydliga svarta bokstäver för hoodies, kepsar och väskor.
209 Broderat tygmärke ”Zombie Outbreak Response Team” med grön symbol för biologisk fara och dödskalle. För skräck- och airsoftfans.
211 Tygmärke ”Whatever” – en rund svart patch med vit text. Minimalistisk 90-talsstil.
212 Tygmärke ”Cute But Psycho” – mjukrosa filt med tydlig text i mörk plommonfärg. Söt look, kaxig attityd.
218 Broderat tygmärke ”It's a Beautiful Day to Leave Me Alone” – vit och rosa text på en fyrkantig svart patch.
222 Tygmärke ”Not Normal Cat” – rund, krämfärgad patch med en grön katt med tre ögon och svart text. Konstig men gullig.
223 Tygmärke ”I Have No Idea What I Am Doing” – en rolig varningsskylt med gul triangel och fet svart text.
233 Broderat tygmärke ”That's a Terrible Idea. When Do We Start?” – svart textmärke. Sys fast, stryks på eller fästs med kardborre.
254 Broderat tygmärke ”Silly Goose” – ett detaljerat runt märke med en vit gås som sträcker sin orange näbb rakt mot dig.
256 Tygmärke ”Do I Look Like I Give A Sh*t” – en svart patch med sarkastisk vit text för alla som slutat bry sig.
259 Broderat tygmärke med en vit gås i profil med orange näbb på en svart cirkel. För ryggsäckar, t-tröjor och hoodies.
261 Broderat tygmärke ”Some Need Therapy, I Have My Motorcycle”. Röd text på svart för skinnvästar, huvtröjor och ryggsäckar.
262 Broderat tygmärke med gul och svart varningssymbol för strålning, för huvtröjor, jackor och ryggsäckar.
263 Tygmärke med en sengångare och texten ”Naps Are My Cardio” – en rolig patch för hoodies, t-shirts och ryggsäckar.
265 Broderat tygmärke ”Shenanigans Coordinator” med fet röd text på svart. En rolig jobbtitel för hoodies, jackor och ryggsäckar.
268 Broderat tygmärke ”Sh*t Show Supervisor” för den som hanterar allt kaos. Svartvit text för hoodies och väskor.
269 Broderat tygmärke med en smiley i kawaii-stil, ovala ögon och röd kant – för väskor, mössor och jackor.
271 Broderat tygmärke ”Rock Taco” med vit hard rock-text och en blixt, för jackor, förkläden och gitarrfodral.
=fi
1 Pin and Patch -verkkokaupan ostoskori.
37 Emalipinssi, jossa on iloinen hymyilevä pilvi ja kultaiset reunat. Laadukas pehmeä emali sopii takkeihin ja laukkuihin.
101 Emalipinssi, jossa on vilkuttava astronautti ja punainen sydän. Kiva lisä takkeihin, laukkuihin ja hattuihin.
130 Hauska emalipinssi, jossa musta kissa päästää pierun. Omaperäinen asuste takkeihin, laukkuihin ja hattuihin.
137 Emalipinssi, jossa musta kissa on kerällä kuin leipälimppu. Kestävä, kiiltävä ja täydellinen kissojen ystäville.
172 Brodeerattu kangasmerkki ”Before You Ask The Answer Is No” – hauska merkki taktisiin reppuihin, takkeihin ja lippalakkeihin.
179 Brodeerattu kangasmerkki ”I Don't Know How to Act My Age” – en ole koskaan ennen ollut näin vanha. Hauska syntymäpäivälahja.
187 Brodeerattu kangasmerkki ”In My Defense I Was Left Unsupervised” – hauska merkki reppuihin, lippalakkeihin ja t-paitoihin.
188 Brodeerattu kangasmerkki ”Sniper on the Roof” – tällaista on minun apuni ylhäältä. Pyöreä taktinen merkki, khaki tai punainen.
195 Brodeerattu kangasmerkki ”Bad Example” – en ole ihan hyödytön, kelpaan huonoksi esimerkiksi. Hauska ja sarkastinen.
197 Brodeerattu kangasmerkki ”An Effort Was Made” – pyöreä kultatähti kaikille, jotka ainakin yrittivät. Hauska ja itseironinen.
199 Brodeerattu kangasmerkki, jossa on jaksollisen järjestelmän alkuaine Um – Confusion. Hauska merkki opettajille ja oppilaille.
201 Brodeerattu kangasmerkki ”I'm Moving to Mars” – punainen planeetta, pieni raketti ja keltaiset kirjaimet.
205 Brodeerattu kangasmerkki ”I Am The Danger” – keltainen vinoneliön muotoinen varoitusmerkki huppareihin, lippiksiin ja laukkuihin.
209 Brodeerattu kangasmerkki ”Zombie Outbreak Response Team” – vihreä biovaaran symboli ja pääkallo. Kauhun ja airsoftin ystäville.
211 Brodeerattu kangasmerkki ”Whatever” – pyöreä musta merkki valkoisella tekstillä. Minimalistinen 90-luvun tyyli.
212 Brodeerattu kangasmerkki ”Cute But Psycho” – vaaleanpunaista huopaa, luumunvärinen teksti. Suloinen ulkonäkö, uhmakas asenne.
218 Brodeerattu kangasmerkki ”It's a Beautiful Day to Leave Me Alone” – valkoinen ja vaaleanpunainen teksti mustalla neliöllä.
222 Brodeerattu kangasmerkki ”Not Normal Cat” – pyöreä kermanvärinen merkki, jossa on vihreä kolmisilmäinen kissa. Outo mutta söpö.
223 Brodeerattu kangasmerkki ”I Have No Idea What I Am Doing” – hauska varoitusmerkki, keltainen kolmio ja lihavoitu musta teksti.
233 Brodeerattu kangasmerkki ”That's a Terrible Idea. When Do We Start?” – musta tekstimerkki takkeihin, laukkuihin ja reppuihin.
254 Brodeerattu kangasmerkki ”Silly Goose” – pyöreä merkki, jossa valkoinen hanhi ojentaa oranssia nokkaansa suoraan sinua kohti.
256 Musta kangasmerkki ”Do I Look Like I Give A Sh*t” – sarkastinen valkoinen teksti kaikille, joita ei enää kiinnosta.
258 Silitettävä kangasmerkki – vaaleanpunainen flamingo mustalla ympyrällä. T-paitoihin, kangaskasseihin ja huppareihin.
261 Brodeerattu kangasmerkki ”Some Need Therapy, I Have My Motorcycle”. Punainen teksti mustalla nahkaliiveihin ja huppareihin.
263 Silitettävä kangasmerkki, jossa on laiskiainen ja teksti ”Naps Are My Cardio”. Huppareihin, t-paitoihin ja reppuihin.
265 Brodeerattu kangasmerkki ”Shenanigans Coordinator” – punainen teksti mustalla. Hauska työnimike huppareihin ja reppuihin.
268 Brodeerattu kangasmerkki ”Sh*t Show Supervisor” – näyttävät mustavalkoiset kirjaimet huppareihin ja laukkuihin.
269 Brodeerattu kangasmerkki, jossa on suloinen kawaii-hymynaama, soikeat silmät ja punainen reuna. Laukkuihin ja hattuihin.
270 Brodeerattu kangasmerkki, jossa liekeissä istuva meemikoira sanoo ”Estoy bien”. Laukkuihin, takkeihin ja läppärikoteloihin.
=hu
1 A Pin and Patch bolt bevásárlókosara.
101 Zománc kitűző integető űrhajóssal és piros szívvel. Szép kiegészítő dzsekire, táskára és sapkára.
134 „Everything is fine” fekete macskás zománc kitűző – fekete humor azoknak a macskabarátoknak, akik a káoszban érzik jól magukat.
137 Zománc kitűző egy cipóként összegömbölyödött fekete macskával. Tartós, fényes, és tökéletes a macskabarátoknak.
172 „Before You Ask The Answer Is No” felvarró – vicces felvarró taktikai hátizsákokra, dzsekikre és sapkákra.
179 „I Don't Know How to Act My Age” felvarró – még soha nem voltam ilyen öreg. Vicces születésnapi felvarró.
188 „Sniper on the Roof” felvarró – így képzelem a segítséget felülről. Kerek taktikai felvarró khaki vagy piros színben.
195 „Bad Example” felvarró – nem vagyok teljesen haszontalan, rossz példának még jó vagyok. Vicces, szarkasztikus felvarró.
197 „An Effort Was Made” felvarró – kerek arany csillag mindenkinek, aki legalább megpróbálta. Vicces és önironikus.
199 Periódusos rendszeres felvarró az Um – Confusion elemmel. Vicces kémiai felvarró tanároknak és diákoknak.
201 „I'm Moving to Mars” felvarró vörös bolygóval, apró rakétával és sárga betűkkel. Vicces űrfelvarró.
204 Üzemanyagszint-jelzős felvarró, a mutató az „E” jelzésnél áll – vicces felvarró fáradt sofőröknek és autórajongóknak.
205 „I Am The Danger” felvarró – sárga, rombusz alakú figyelmeztető tábla vastag fekete betűkkel, pulóverre, sapkára és táskára.
211 „Whatever” felvarró – kerek fekete felvarró fehér felirattal. Minimalista, a 90-es évek stílusában.
212 „Cute But Psycho” felvarró – puha rózsaszín filc, sötét szilvaszínű felirattal. Édes külső, pimasz stílus.
218 „It's a Beautiful Day to Leave Me Alone” felvarró – fehér és rózsaszín felirat négyzet alakú fekete felvarrón.
222 „Not Normal Cat” felvarró – kerek, krémszínű, zöld háromszemű macskával és fekete felirattal. Furcsa, de aranyos.
223 „I Have No Idea What I Am Doing” felvarró – vicces figyelmeztető tábla sárga háromszöggel és vastag fekete szöveggel.
233 „That's a Terrible Idea. When Do We Start?” felvarró – fekete szöveges felvarró. Felvarrható, felvasalható vagy tépőzáras.
254 „Silly Goose” felvarró – részletes, kerek felvarró egy fehér libával, amely egyenesen feléd nyújtja narancssárga csőrét.
256 „Do I Look Like I Give A Sh*t” felvarró – fekete felvarró szarkasztikus fehér felirattal azoknak, akiket már semmi sem érdekel.
261 Motoros felvarró: „Some Need Therapy, I Have My Motorcycle”. Piros szöveg fekete alapon bőrmellényre, pulóverre és hátizsákra.
265 „Shenanigans Coordinator” felvarró élénkpiros felirattal, fekete alapon. Vicces beosztás pulóverre, dzsekire és hátizsákra.
268 „Sh*t Show Supervisor” felvarró annak, aki az egész káoszt irányítja. Fekete-fehér betűk pulóverre és táskára.
270 Felvarró a lángok között ülő mémkutyával, amely azt mondja: „Estoy bien”. Táskára, kabátra és laptoptokra.
271 „Rock Taco” felvarró fehér hard rock stílusú felirattal és villámmal, kabátra, kötényre és gitártokra.
=ro
1 Coșul de cumpărături al magazinului Pin and Patch.
83 Insignă emailată cu un corgi hot dog – un corgi amuzant în flăcări, din email moale, pentru jachete și genți. Un cadou drăguț.
101 Insignă emailată cu un astronaut care face cu mâna și o inimă roșie. Un accesoriu frumos pentru jachete, genți și șepci.
134 Insignă emailată „Everything is fine” cu pisică neagră – umor negru pentru iubitorii de pisici care se simt bine în haos.
137 Insignă emailată cu o pisică neagră ghemuită ca o pâine. Rezistentă, lucioasă și perfectă pentru iubitorii de pisici.
172 Emblemă brodată (patch) „Before You Ask The Answer Is No” – un petic amuzant pentru rucsacuri tactice, jachete și șepci.
179 Emblemă brodată (patch) „I Don't Know How to Act My Age” – n-am mai fost niciodată atât de bătrân. Amuzantă pentru zile de naștere.
187 Emblemă brodată (patch) „In My Defense I Was Left Unsupervised” – amuzantă, pentru rucsacuri, șepci și tricouri.
188 Emblemă „Sniper on the Roof” – așa îmi imaginez ajutorul de sus. Emblemă tactică rotundă, kaki sau roșie.
195 Emblemă „Bad Example” – nu sunt chiar inutil, pot servi drept exemplu prost. O emblemă amuzantă și sarcastică.
197 Emblemă brodată (patch) „An Effort Was Made” – o stea aurie rotundă pentru toți cei care măcar au încercat. Plină de autoironie.
199 Emblemă brodată (patch) cu tabelul periodic și elementul Um – Confusion. Amuzantă, pentru profesori și elevi.
201 Emblemă brodată (patch) „I'm Moving to Mars” cu o planetă roșie, o rachetă mică și litere galbene.
204 Emblemă cu indicatorul de combustibil și acul pe „E” – amuzantă, pentru șoferi obosiți și pasionați de mașini.
205 Emblemă „I Am The Danger” – semn de avertizare în formă de romb galben, cu litere negre, pentru hanorace, șepci și genți.
209 Emblemă brodată (patch) „Zombie Outbreak Response Team” cu simbol verde de risc biologic și craniu.
211 Emblemă brodată (patch) „Whatever” – rotundă, neagră, cu litere albe. Stil minimalist din anii ’90.
212 Emblemă „Cute But Psycho” – pâslă roz pal, cu litere de culoarea prunei închise. Aspect dulce, atitudine îndrăzneață.
218 Emblemă „It's a Beautiful Day to Leave Me Alone” – litere albe și roz pe o emblemă pătrată neagră.
222 Emblemă brodată (patch) „Not Normal Cat” – rotundă, crem, cu o pisică verde cu trei ochi. Ciudată, dar drăguță.
223 Emblemă „I Have No Idea What I Am Doing” – semn de avertizare amuzant cu triunghi galben și text negru îngroșat.
233 Emblemă „That's a Terrible Idea. When Do We Start?” – emblemă neagră cu text. De cusut, de călcat sau cu scai.
254 Emblemă „Silly Goose” – rotundă, detaliată, cu o gâscă albă care își întinde ciocul portocaliu spre tine.
256 Emblemă „Do I Look Like I Give A Sh*t” – neagră, cu un text alb sarcastic pentru cei cărora nu le mai pasă.
261 Emblemă pentru motocicliști „Some Need Therapy, I Have My Motorcycle”. Text roșu pe negru, pentru veste de piele și rucsacuri.
263 Embleme de aplicat pe haine – leneș cu textul „Naps Are My Cardio”. De cusut, de călcat sau cu scai.
265 Emblemă „Shenanigans Coordinator” cu text roșu pe negru. O funcție amuzantă pentru hanorace, jachete și rucsacuri.
270 Emblemă cu câinele din meme în flăcări care spune „Estoy bien”, pentru genți, jachete și huse de laptop.
=bg
1 Кошница за покупки в магазин Pin and Patch.
83 Емайлирана значка „Хот-дог корги“ – забавно корги в пламъци от мек емайл, за якета и чанти. Сладък малък подарък.
101 Емайлирана значка с астронавт, който маха с ръка, и червено сърце. Чудесен аксесоар за якета, чанти и шапки.
134 Емайлирана значка „Everything is fine“ с черна котка – черен хумор за любителите на котките, които се чувстват добре в хаоса.
137 Емайлирана значка с черна котка, свита като самун хляб. Здрава, лъскава и идеална за любителите на котките.
172 Нашивка „Before You Ask The Answer Is No“ – забавна нашивка за тактически раници, якета и шапки.
179 Нашивка „I Don't Know How to Act My Age“ – никога досега не съм бил толкова стар. Забавна нашивка за рожден ден.
187 Нашивка „In My Defense I Was Left Unsupervised“ – забавна нашивка за раници, шапки и тениски.
188 Нашивка „Sniper on the Roof“ – така си представям помощта отгоре. Кръгла тактическа нашивка в цвят каки или червено.
195 Нашивка „Bad Example“ – не съм напълно безполезен, мога да служа за лош пример. Забавна, саркастична нашивка.
201 Нашивка „I'm Moving to Mars“ с червена планета, малка ракета и жълти букви. Забавна космическа нашивка.
204 Нашивка с индикатор за гориво и стрелка на „E“ – забавна нашивка за уморени шофьори и любители на автомобилите.
205 Бродирана нашивка „I Am The Danger“ – жълт ромбовиден предупредителен знак с черни букви за суичъри, шапки и чанти.
209 Нашивка „Zombie Outbreak Response Team“ със зелен символ за биологична опасност и череп. За фенове на хоръра и еърсофта.
211 Нашивка „Whatever“ – кръгла черна нашивка с бял надпис. Минималистичен стил от 90-те години.
212 Нашивка „Cute But Psycho“ – мек розов филц с надпис в тъмносливово. Сладък вид, дръзко излъчване.
218 Нашивка „It's a Beautiful Day to Leave Me Alone“ – бял и розов надпис върху квадратна черна нашивка.
220 Нашивка „I'm Not Lazy I'm On Energy Saving Mode“ – бели букви на черен фон с икона за изтощена батерия. Забавен подарък.
222 Нашивка „Not Normal Cat“ – кръгла кремава нашивка със зелена котка с три очи и черен надпис. Странна, но симпатична.
223 Нашивка „I Have No Idea What I Am Doing“ – забавен предупредителен знак с жълт триъгълник и удебелен черен текст.
254 Нашивка „Silly Goose“ – детайлна кръгла нашивка с бяла гъска, която протяга оранжевия си клюн право към теб.
256 Нашивка „Do I Look Like I Give A Sh*t“ – черна нашивка със саркастичен бял надпис за всеки, на когото вече не му пука.
261 Нашивка „Some Need Therapy, I Have My Motorcycle“ – червен текст на черен фон за кожени елеци, суичъри и раници.
263 Нашивка с ленивец и надпис „Naps Are My Cardio“ за суичъри, тениски и раници. За зашиване, с ютия или с велкро.
265 Нашивка „Shenanigans Coordinator“ с червен надпис на черен фон. Забавна длъжност за суичъри, якета и раници.
268 Нашивка „Sh*t Show Supervisor“ за този, който управлява целия хаос. Черно-бели букви за суичъри и чанти.
269 Нашивка с усмихнато личице в стил kawaii, овални очи и червен кант за чанти, шапки и якета. За зашиване или с ютия.
=el
1 Καλάθι αγορών του καταστήματος Pin and Patch.
83 Εμαγιέ καρφίτσα με κόργκι χοτ ντογκ – ένα αστείο κόργκι στις φλόγες, από μαλακό σμάλτο, για μπουφάν και τσάντες.
101 Εμαγιέ καρφίτσα με έναν αστροναύτη που χαιρετά και μια κόκκινη καρδιά. Ωραίο αξεσουάρ για μπουφάν, τσάντες και καπέλα.
130 Αστεία εμαγιέ καρφίτσα με μια μαύρη γάτα που αφήνει αέρια. Πρωτότυπο αξεσουάρ για μπουφάν, τσάντες και καπέλα.
134 Εμαγιέ καρφίτσα «Everything is fine» με μαύρη γάτα – μαύρο χιούμορ για γατόφιλους που νιώθουν άνετα μέσα στο χάος.
137 Εμαγιέ καρφίτσα με μια μαύρη γάτα κουλουριασμένη σαν φραντζόλα ψωμί. Ανθεκτική, γυαλιστερή και ιδανική για γατόφιλους.
172 Κεντημένο patch «Before You Ask The Answer Is No» – ένα αστείο ραφτό σήμα για σακίδια τακτικής, μπουφάν και καπέλα.
179 Ραφτό σήμα «I Don't Know How to Act My Age» – δεν έχω ξαναβρεθεί σε αυτή την ηλικία. Αστείο δώρο γενεθλίων.
188 Κεντημένο patch «Sniper on the Roof» – έτσι φαντάζομαι τη βοήθεια από ψηλά. Στρογγυλό σήμα τακτικής σε χακί ή κόκκινο.
195 Ραφτό σήμα «Bad Example» – δεν είμαι εντελώς άχρηστος, μπορώ να χρησιμεύσω ως κακό παράδειγμα. Αστείο και σαρκαστικό.
197 Κεντημένο patch «An Effort Was Made» – ένα στρογγυλό χρυσό αστέρι για όσους τουλάχιστον προσπάθησαν. Με αυτοσαρκασμό.
199 Κεντημένο patch με τον περιοδικό πίνακα και το στοιχείο Um – Confusion. Αστείο σήμα χημείας για καθηγητές και μαθητές.
201 Κεντημένο patch «I'm Moving to Mars» με κόκκινο πλανήτη, μικρό πύραυλο και κίτρινα γράμματα. Αστείο διαστημικό σήμα.
204 Κεντημένο patch με δείκτη καυσίμου στο «E» – ένα αστείο σήμα για κουρασμένους οδηγούς και λάτρεις των αυτοκινήτων.
205 Patch «I Am The Danger» – κίτρινη προειδοποιητική πινακίδα σε σχήμα ρόμβου με μαύρα γράμματα, για φούτερ, καπέλα και τσάντες.
209 Κεντημένο patch «Zombie Outbreak Response Team» με πράσινο σύμβολο βιολογικού κινδύνου και νεκροκεφαλή.
211 Κεντημένο patch «Whatever» – στρογγυλό μαύρο σήμα με λευκά γράμματα. Μινιμαλιστικό στυλ της δεκαετίας του ’90.
212 Patch «Cute But Psycho» – απαλή ροζ τσόχα με γράμματα σε σκούρο δαμασκηνί. Γλυκιά εμφάνιση, τολμηρή διάθεση.
218 Ραφτό σήμα «It's a Beautiful Day to Leave Me Alone» – λευκά και ροζ γράμματα σε τετράγωνο μαύρο σήμα.
220 Ραφτό σήμα «I'm Not Lazy I'm On Energy Saving Mode» – λευκά γράμματα σε μαύρο φόντο με εικονίδιο χαμηλής μπαταρίας.
222 Patch «Not Normal Cat» – στρογγυλό κρεμ σήμα με μια πράσινη τριμάτη γάτα και μαύρα γράμματα. Παράξενο, αλλά χαριτωμένο.
223 Patch «I Have No Idea What I Am Doing» – αστεία προειδοποιητική πινακίδα με κίτρινο τρίγωνο και έντονο μαύρο κείμενο.
233 Patch «That's a Terrible Idea. When Do We Start?» – μαύρο σήμα με κείμενο. Για ράψιμο, σιδέρωμα ή με βέλκρο.
254 Κεντημένο patch «Silly Goose» – ένα λεπτομερές στρογγυλό σήμα με μια λευκή χήνα που απλώνει το πορτοκαλί ράμφος της προς εσένα.
256 Patch «Do I Look Like I Give A Sh*t» – μαύρο σήμα με σαρκαστική λευκή φράση για όσους έχουν πάψει να νοιάζονται.
259 Κεντημένο patch με μια ήρεμη λευκή χήνα σε προφίλ, με πορτοκαλί ράμφος, σε μαύρο κύκλο. Για σακίδια, μπλουζάκια και φούτερ.
260 Κεντημένο patch με δύο πατούσες γάτας που δίνουν ένα χαριτωμένο «high five» σε ροζ κύκλο. Για φούτερ και τσάντες.
261 Κεντημένο patch «Some Need Therapy, I Have My Motorcycle» – κόκκινο κείμενο σε μαύρο φόντο, για δερμάτινα γιλέκα και σακίδια.
263 Θερμοκολλητικό patch με βραδύποδα και το σύνθημα «Naps Are My Cardio». Για φούτερ, μπλουζάκια και σακίδια.
268 Θερμοκολλητικό patch «Sh*t Show Supervisor» για όποιον διαχειρίζεται όλο το χάος. Ασπρόμαυρα γράμματα για φούτερ και τσάντες.
270 Patch με το σκυλάκι του meme στις φλόγες που λέει «Estoy bien», για τσάντες, μπουφάν και θήκες φορητών υπολογιστών.
271 Κεντημένο patch «Rock Taco» με λευκά γράμματα σε στυλ hard rock και έναν κεραυνό, για μπουφάν, ποδιές και θήκες κιθάρας.
=uk
1 Кошик для покупок магазину Pin and Patch.
37 Емальований значок у вигляді веселої хмаринки з усмішкою та золотою облямівкою. Якісна м’яка емаль для курток і сумок.
83 Емальований значок «Хот-дог-коргі» — кумедний коргі в полум’ї з м’якої емалі для курток і сумок. Милий подарунок.
101 Емальований значок із космонавтом, що махає рукою, та червоним серцем. Чудовий аксесуар для курток, сумок і шапок.
126 Емальований значок «Коти Інь-Ян» із двома кошенятами в кишеньковому дзеркальці. Чудовий аксесуар для курток, сумок і шапок.
130 Кумедний емальований значок із чорним котом, який пускає гази. Оригінальний аксесуар для курток, сумок і шапок.
134 Емальований значок «Everything is fine» із чорним котом — чорний гумор для любителів котів, які добре почуваються в хаосі.
137 Емальований значок із чорним котом, що згорнувся, як буханець хліба. Міцний, глянцевий, для любителів котів.
172 Нашивка «Before You Ask The Answer Is No» — кумедна нашивка на тактичні рюкзаки, куртки та кепки.
179 Нашивка «I Don't Know How to Act My Age» — я ще ніколи не був таким старим. Кумедна нашивка до дня народження.
187 Нашивка «In My Defense I Was Left Unsupervised» — кумедна нашивка на рюкзаки, кепки та футболки.
188 Нашивка «Sniper on the Roof» — так я уявляю допомогу згори. Кругла тактична нашивка кольору хакі або червона.
195 Нашивка «Bad Example» — я не зовсім марний, можу слугувати поганим прикладом. Кумедна саркастична нашивка.
197 Нашивка «An Effort Was Made» — кругла золота зірка для всіх, хто хоча б спробував. Кумедна нашивка з ноткою самоіронії.
201 Нашивка «I'm Moving to Mars» із червоною планетою, маленькою ракетою та жовтими літерами. Кумедна космічна нашивка.
205 Нашивка «I Am The Danger» — жовтий ромбоподібний попереджувальний знак із чорними літерами для худі, кепок та сумок.
211 Нашивка «Whatever» — кругла чорна нашивка з білим написом. Мінімалістичний стиль 90-х.
212 Нашивка «Cute But Psycho» — м’який рожевий фетр із темно-сливовим написом. Милий вигляд, зухвалий характер.
218 Нашивка «It's a Beautiful Day to Leave Me Alone» — біло-рожевий напис на квадратній чорній нашивці.
222 Нашивка «Not Normal Cat» — кругла кремова нашивка із зеленим триоким котом і чорним написом. Дивна, але мила.
223 Нашивка «I Have No Idea What I Am Doing» — кумедний попереджувальний знак із жовтим трикутником і жирним чорним текстом.
254 Нашивка «Silly Goose» — деталізована кругла нашивка з білою гускою, яка тягне помаранчевий дзьоб прямо до вас.
256 Нашивка «Do I Look Like I Give A Sh*t» — чорна нашивка із саркастичним білим написом для тих, кому вже байдуже.
265 Нашивка «Shenanigans Coordinator» із червоним написом на чорному тлі. Кумедна посада для худі, курток та рюкзаків.
268 Нашивка «Sh*t Show Supervisor» для того, хто керує всім цим хаосом. Чорно-білий напис для худі та сумок.
270 Нашивка з мемовим собакою в полум’ї, який каже «Estoy bien», для сумок, курток та чохлів для ноутбуків.
271 Нашивка «Rock Taco» з білим написом у стилі hard rock і блискавкою для курток, фартухів та чохлів для гітар.
'''
for b in R.strip().split('\n=' ):
    l,*q=b.lstrip('=').split('\n'); 
    for x in q:
        t=x.split(' ',1)[1]
        if len(t)>160: print(l,len(t),x)
    open(f'metai-pinnpatch.eu-{l}.txt','w').write('\n'.join(q)+'\n'); print(l,len(q),end='; ')
