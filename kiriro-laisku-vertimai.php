<?php
/* Plugin Name: Kiriro laiškų vertimai
 * Description: Lietuviški ir latviški WooCommerce laiškų tekstai, kurių trūksta oficialiuose vertimuose. Kai atsiranda oficialus vertimas, naudojamas jis. */
defined('ABSPATH')||exit;
add_filter('gettext_woocommerce',function($t,$s){
	if($t!==$s) return $t;
	static $m=null; if($m===null) $m=[
	'Just to let you know &mdash; we’ve received your order, and it is now being processed.'=>['Pranešame, kad gavome jūsų užsakymą ir jau jį ruošiame.','Informējam, ka esam saņēmuši jūsu pasūtījumu un to jau apstrādājam.'],
	'We’ve received your order and it’s currently on hold until we can confirm your payment has been processed.'=>['Gavome jūsų užsakymą. Jį pradėsime ruošti, kai gausime apmokėjimą.','Esam saņēmuši jūsu pasūtījumu. Sāksim to gatavot, tiklīdz būs saņemts maksājums.'],
	'We’re sorry to let you know that your order #%1$s has been cancelled.'=>['Apgailestaujame, bet jūsų užsakymas Nr. %1$s atšauktas.','Diemžēl jūsu pasūtījums Nr. %1$s ir atcelts.'],
	'We’re getting in touch to let you know that your order #%1$s has been cancelled.'=>['Pranešame, kad jūsų užsakymas Nr. %1$s atšauktas.','Informējam, ka jūsu pasūtījums Nr. %1$s ir atcelts.'],
	'Your order details are as follows:'=>['Jūsų užsakymo informacija:','Jūsu pasūtījuma informācija:'],
	'Sorry, your order on %1$s was unsuccessful. Your order details are below, with a link to try your payment again: %2$s'=>['Deja, jūsų užsakymas svetainėje %1$s nepavyko. Žemiau rasite užsakymo informaciją ir nuorodą, kur galite mokėti dar kartą: %2$s','Diemžēl jūsu pasūtījums vietnē %1$s neizdevās. Zemāk ir pasūtījuma informācija un saite, lai mēģinātu maksāt vēlreiz: %2$s'],
	'Thanks for creating an account on %s. Here’s a copy of your user details.'=>['Dėkojame, kad susikūrėte paskyrą svetainėje %s. Štai jūsų prisijungimo informacija.','Paldies, ka izveidojāt kontu vietnē %s. Šeit ir jūsu lietotāja informācija.'],
	'You can access your account area to view orders, change your password, and more via the link below:'=>['Paskyroje galite peržiūrėti užsakymus, pakeisti slaptažodį ir atlikti kitus veiksmus:','Savā kontā varat apskatīt pasūtījumus, mainīt paroli un veikt citas darbības:'],
	'We have received your request to withdraw from the order below.'=>['Gavome jūsų prašymą atsisakyti žemiau nurodyto užsakymo.','Esam saņēmuši jūsu pieprasījumu atteikties no zemāk norādītā pasūtījuma.'],
	'We received your withdrawal request'=>['Gavome jūsų atsisakymo prašymą','Esam saņēmuši jūsu atteikuma pieprasījumu'],
	'We will review your request and contact you about next steps, including any refund due.'=>['Peržiūrėsime prašymą ir parašysime, kas toliau, įskaitant pinigų grąžinimą.','Mēs izskatīsim pieprasījumu un sazināsimies par turpmāko, tostarp naudas atmaksu.'],
	'Your order from %s has been partially refunded.'=>['Dalis pinigų už jūsų užsakymą svetainėje %s grąžinta.','Daļa naudas par jūsu pasūtījumu vietnē %s ir atmaksāta.'],
	'Your order from %s has been refunded.'=>['Pinigai už jūsų užsakymą svetainėje %s grąžinti.','Nauda par jūsu pasūtījumu vietnē %s ir atmaksāta.'],
	'If you didn’t make this request, just ignore this email. If you’d like to proceed, reset your password via the link below:'=>['Jei to neprašėte, nekreipkite dėmesio į šį laišką. Jei norite pakeisti slaptažodį, spauskite nuorodą:','Ja to nepieprasījāt, ignorējiet šo e-pastu. Lai atiestatītu paroli, izmantojiet zemāk esošo saiti:'],
	'Reset your password'=>['Pakeisti slaptažodį','Atiestatīt paroli'],
	'Reset your password for {site_title}'=>['{site_title} slaptažodžio keitimas','{site_title} paroles atiestatīšana'],
	'Confirm email address'=>['Patvirtinti el. pašto adresą','Apstiprināt e-pasta adresi'],
	'Track your shipment'=>['Sekti siuntą','Izsekot sūtījumam'],
	'[{site_title}]: Your order #{order_number} has been cancelled'=>['[{site_title}]: užsakymas Nr. {order_number} atšauktas','[{site_title}]: pasūtījums Nr. {order_number} ir atcelts'],
	'Order Cancelled: #{order_number}'=>['Užsakymas Nr. {order_number} atšauktas','Pasūtījums Nr. {order_number} ir atcelts'],
	'Good things are heading your way!'=>['Jūsų užsakymas jau pakeliui!','Jūsu pasūtījums ir ceļā!'],
	'Thanks again! If you need any help with your order, please contact us at {store_email}.'=>['Dar kartą ačiū! Jei reikės pagalbos dėl užsakymo, rašykite {store_email}.','Vēlreiz paldies! Ja jums nepieciešama palīdzība ar pasūtījumu, rakstiet uz {store_email}.'],
	'If you need any help with your order, please contact us at {store_email}.'=>['Jei reikės pagalbos dėl užsakymo, rašykite {store_email}.','Ja jums nepieciešama palīdzība ar pasūtījumu, rakstiet uz {store_email}.'],
	'Your order at {site_title} was unsuccessful'=>['Jūsų užsakymas svetainėje {site_title} nepavyko','Jūsu pasūtījums vietnē {site_title} neizdevās'],
	'Sorry, your order was unsuccessful'=>['Deja, jūsų užsakymas nepavyko','Diemžēl jūsu pasūtījums neizdevās'],
	'A note has been added to your order from {site_title}'=>['Prie jūsų {site_title} užsakymo pridėta pastaba','Jūsu {site_title} pasūtījumam pievienota piezīme'],
	'Your order from {site_title} is on hold'=>['Jūsų {site_title} užsakymas laukia apmokėjimo','Jūsu {site_title} pasūtījums gaida maksājumu'],
	'Your order is on hold'=>['Jūsų užsakymas laukia apmokėjimo','Jūsu pasūtījums gaida maksājumu'],
	];
	if(!isset($m[$s])) return $t; $l=substr(determine_locale(),0,2);
	return $l==='lt'?$m[$s][0]:($l==='lv'?$m[$s][1]:$t);
},20,2);
