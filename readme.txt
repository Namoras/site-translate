=== Site Translate ===
Tags: translation, multilingual, translate, language, hreflang
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.21.10
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Translates the whole site: click a text to edit it, or translate automatically with Claude, ChatGPT or DeepL and your own key. Free.

== Description ==

Every language has its own addresses (/de/...), texts are edited by clicking on them in the page, and missing texts can be translated automatically. All translations stay in the database of your site. There is no paid version.

* Works with finished pages, so with any theme or page builder that prints its texts in the page
* A new language is hidden until you show it
* A monthly limit for every key, and a glossary for every language
* Titles, descriptions, structured data, hreflang, sitemap and translated addresses for search engines
* WooCommerce cart, checkout and e-mails, Contact Form 7 messages
* Moving from TranslatePress in three steps, with a way back

Make a backup and try it on a copy of your site first.

== External services ==

The plugin sends nothing until you enter a key of one of these services in Translations > Automatic translation. Then, when you press "Translate automatically" or a page with new texts is published, the texts of your pages, your glossary and your description of the site are sent to the service that you chose, together with your key. Orders, addresses and accounts of visitors are not sent.

* Claude, by Anthropic (api.anthropic.com): [terms](https://www.anthropic.com/legal/commercial-terms), [privacy policy](https://www.anthropic.com/legal/privacy)
* ChatGPT, by OpenAI (api.openai.com): [terms](https://openai.com/policies/services-agreement/), [privacy policy](https://openai.com/policies/privacy-policy/)
* DeepL API (api.deepl.com, api-free.deepl.com): [terms](https://www.deepl.com/pro-license), [privacy policy](https://www.deepl.com/privacy)

You pay the service directly, by its own prices.

If you enter an address in “Languages on another site” and WooCommerce is active, the public list of products of that site of yours is read once a day. Nothing is sent to it.

== Installation ==

1. Upload the ZIP in Plugins > Add Plugin > Upload Plugin and activate it.
2. Open Translations, check the language of the site and add a language.
3. Press "Collect texts", then "Translate automatically", or translate by hand.
4. Check the pages and press "Show to everyone".

== Changelog ==

= 1.21.10 =
* Sites where the original has its own part in the address (/lt/): a key or ownership file that another plugin shows in the root of the site (the IndexNow key, Google, Bing, Yandex, Naver) opens again. Before, the address of the site ended with /lt for such a request too, the other plugin did not recognise its own file and the visitor got “page not found”.

= 1.21.9 =
* Korean: lines of text end between words, not in the middle of a word (word-break: keep-all).

= 1.21.8 =
* Structured data (JSON-LD): a description that is not in the visible text of the page is translated too, when its translation exists. Before, for example the description of the site stayed in the original language on all pages except the home page.
* og:locale is written in full (ja_JP, not ja).

= 1.21.7 =
* A language clicked in the menu is remembered for the next visit only when it is a language of the visitor's browser or of the place where he is (time zone). Before, one click on Polish opened the site in Polish for ever.

= 1.21.6 =
* WooCommerce: descriptions of the small pictures in the product gallery, and of the gallery that comes back when a variation is chosen, are in the language of the page.
* Texts of the search page (“Search Results for “%s””, “Nothing found”, “%d results”) are collected with all the others. The word that a visitor looks for is never saved and never translated.

= 1.21.5 =
* Prices in Brazilian Portuguese and Indonesian: the sign stands before the number (€ 1.200, €1.200).

= 1.21.4 =
* New languages in the list: Portuguese (Brazil) /pt-br/, Indonesian, Vietnamese, Thai.

= 1.21.3 =
* Automatic translation: the rule about %1$s in the instructions to the translator was written wrongly and gave a PHP warning.
* More robots are never moved to another language: GoogleOther, Mediapartners-Google, Perplexity-User, ChatGPT-User, facebookexternalhit and others.
* Moving from TranslatePress: a paragraph checked by hand is not replaced by an automatic translation.

= 1.21.2 =
* Moving from TranslatePress: paragraphs that were translated there as one block, together with their links and bold words, are taken too.

= 1.21.1 =
* Moving from TranslatePress: a site with only one language, whose addresses begin with that language (/lt/), can be moved too. All its addresses stay.

= 1.21.0 =
* Languages on another site (example.lt, example.it, example.fr): from a product the menu leads to the same product there. Products are matched by SKU; the list is read once a day from the public WooCommerce list of that site, which does not need the plugin.
* `hreflang` also names the front page and the same product on the other site, when this site does not have that language itself.

= 1.20.0 =
* Statistics: a visitor whom the site opened in his language is counted by the address that he came from (Google, ChatGPT…), not as a visit from the site itself.
* Language menu: “Languages on another site”. A shop with its Lithuanian version at another address has all languages in one menu, on both sites. A site without translations of its own can have the menu too. Filter `sitr_out_url` for leading to the same product.

= 1.19.6 =
* A text that a script completes with an arrow has one arrow in the translated page, not two.

= 1.19.5 =
* Two varieties of one language, such as English and English (US): the American one opens by itself, and is offered in the short menu, only in the time zones of the United States. Browsers all over the world are set to “en-US”.
* Search engine robots are never moved to another language.

= 1.19.4 =
* Complianz: the links of the cookie banner lead to the pages in the language of the visitor.
* Moving from TranslatePress: names of products in the hints of buttons (“Add to cart: …”) are translated also when they have quotation marks or a dash.
* The page of search results has the language menu, and its heading and the number of results are in the language of the visitor. The menu is also on a page that does not exist.

= 1.19.3 =
* WooCommerce: after a change of language the cart in the header no longer keeps the language and the links of the previous page.

= 1.19.2 =
* The language menu shows the owner the same languages as visitors see: a hidden language is no longer in the list.
* Names and flags of Irish, Maltese, Norwegian Nynorsk and Icelandic.

= 1.19.1 =
* Moving from TranslatePress: a link inside a sentence of the shop (“I agree to the terms and conditions”) keeps its translation.
* Moving from TranslatePress: texts with a name in braces, such as {vendor_count}, keep their translation.

= 1.19.0 =
* Filter sitr_typed: other plugins can add texts that a customer typed.
* Search in the language of the visitor: “Katze” on a German page finds what is called “cat” in the original. It can be switched off in Settings.

= 1.18.0 =
* ChatGPT (OpenAI API) as a third translator, with its own key, model and monthly limit.

= 1.17.0 =
* What a customer typed for a product in the cart is never translated, also in labels for screen readers.
* The readme lists the external services and what is sent to them.

= 1.16.3 =
* “Texts written by scripts” never change a part that must stay in the original (notranslate, your own list) or what a customer typed there.

= 1.16.2 =
* The name of a variation in an e-mail and in an invoice: marks such as <span> that a theme puts between the product and its colour are no longer shown as text, and the colour is translated.

= 1.16.1 =
* An e-mail about an order in a language without a language pack of WooCommerce no longer keeps words of the administration.
* The page for logging in stays in the language of WordPress.
* “Shipping to …” in the cart is translated as a whole sentence.

= 1.16.0 =
* Contact Form 7: the messages under the fields and after sending, and the page that opens after it, are in the language of the page.

= 1.15.1 =
* The hint (placeholder) of a large text field in a form is translated.

= 1.15.0 =
* Your other sites with the same languages: links to them lead to the page in the same language (Settings, Your other sites).

= 1.14.0 =
* A page that you made by hand in a language (for example /de/) keeps its own words, and the parts that it shares with other pages - the menu, the footer, forms and links - are now in that language too.

= 1.13.1 =
* A name in braces inside a text, such as {vendor_count} in a cookie banner, stays as it is, so the script finds it and puts the value there.

= 1.13.0 =
* Texts that a script writes into the page (tabs, calculators) are translated: list them in Settings.
* Texts that wait in the code of a tag until a script shows them (data-text, data-label and the like) are translated.
* A mark such as {title}, which another plugin fills in later, is left as it is.

= 1.12.0 =
* The language menu can show only two languages: the original and the language of the visitor (the browser, or the one read last). The footer then has all of them.

= 1.11.9 =
* An invoice of PDF Invoices & Packing Slips opened from the administration is in the language of the order, the same as the one that the customer got. Orders older than the move from TranslatePress keep their language.
* An e-mail about an order in the original language is in that language also when it is sent from an administration in another language. The letter to the shop itself is always in the original.
* A page that does not exist answers 404 in its language, without a redirect to the original first.

= 1.11.8 =
* Better translated addresses in French, Italian and Catalan (“d’Undet” gives “undet”, not “dundet”). An address that would only lose words is not suggested.

= 1.11.7 =
* An old address that the site redirects keeps the language: /de/old/ leads to /de/new/ and no longer to the original page.

= 1.11.6 =
* Names of the fields that other plugins add to a product (“Name on the patch”) are remembered when a customer opens the cart, and collected with the other texts. What the customer types is never remembered.

= 1.11.5 =
* A site whose original language has its own part in the address (/lt/), or is another one than the language of WordPress, moves from TranslatePress correctly: pages are found, buttons and messages stay in the original language, English texts come from the plugins themselves.
* Big dictionaries of TranslatePress no longer fill the memory. Texts of plugins that TranslatePress translated into the original language are kept.
* Canonical, og:url and structured data no longer show an address in another language that Yoast had remembered.
* A page cache (LiteSpeed) no longer answers in place of a scan.
* E-mails: words typed by the customer stay as they are; the name of the shop is put into translated subjects.

= 1.11.4 =
* Long words of a translation are divided on a phone, so that a page is never wider than the screen.
* The floating button does not cover other fixed bars and buttons, also those that appear later.

= 1.11.3 =
* The menu of languages is readable on a dark footer also when the theme gives it its own colour.
* The button “Proceed to Checkout” of the cart block leads to the checkout in the same language.
* Changing the language of the site to English no longer switches off the way of writing prices.

= 1.11.2 =
* Links and prices of the cart and checkout blocks stay in the language.
* The menu of languages never makes the header wider than a phone: it becomes smaller, or a floating button.
* The floating button also goes above a sticky bar.

= 1.11.1 =
* Collecting texts of a shop a second time no longer writes down translations as new texts.
* A translation that lost %s or {name} is not accepted.

= 1.11.0 =
* WooCommerce: a name that the customer typed is never translated; the cart, the checkout and redirects stay in the language; all prices are written in one way; the page “Order received” and the messages can be translated.
* The checkout is read also when every product needs something from the customer.
* Official language packs are found for Finnish, Greek, Latvian, Estonian, Ukrainian, Croatian and Japanese.

= 1.10.1 =
* Moving from TranslatePress: flags, short or no names, the corner on a computer and on a phone, the distance from the edge and the place in the menu of the site are taken over. Going back puts your own menu settings back too.
* The floating button goes above a bar fixed to the bottom of the page, such as "Add to cart" on a phone.
* The distance of the floating button from the side can be a part of the width.
* Header: the menu of languages stays in the same line as the menu of the site, is never put inside the menu button on a phone, and moves by itself when the theme shows another header.

= 1.10.0 =
* Every setting is explained: put the mouse on it or press “?” to read what it does and to see how it looks on the site.
* First steps in five points, with ticks.

= 1.9.0 =
* The menu of languages can be shown in the header, in the footer, in the menu of the site, as a floating button, or in your own place: click a part of the page and save. For a computer and a phone separately.
* Flags, a globe or nothing before the name; only a flag on the button if you like. A flag of your own choice for every language.

= 1.8.0 =
* Every part can be switched off: addresses, titles and descriptions, descriptions of pictures, structured data, e-mails, hreflang, sitemap.
* Editors and other roles may be allowed to translate, without access to keys and settings.
* Tools: a report for help, settings in a file for another site, a fresh start, what happens when the plugin is deleted.

= 1.7.1 =
* Prices and numbers that stand alone are written the way each language does: €1,200 becomes 1.200 € in German.

= 1.7.0 =
* New pages get a translated address by themselves. Long addresses end with a whole word, also in Cyrillic and Greek.
* Check for search engines: titles, descriptions, addresses and numbers of every language in one list.
* Claude keeps titles and descriptions as short as Google shows them.

= 1.6.1 =
* The settings are divided into tabs: languages, language menu, automatic translation, glossary, addresses, all texts, settings.
* Language menu: full names, short names or your own; in the menu of the site or in a corner of the page.
* Addresses of pages can be translated in the administration and filled from translated titles.
* Words that are never translated, formal or informal address, parts of a page that stay in the original, order of languages, use in every month.
* Texts are collected once for all languages.
* American English and British English as languages of their own.

= 1.5.0 =
* Moving from TranslatePress in three steps, with one step back.
* The cart and checkout without blocks, messages, address fields and the windows of payments.
* The original may have its own part in the address.

= 1.4.1 =
* Pages that the site already has under a language address (a hand-made /de/) stay as they are and take the place of the translation.
* New settings: what kinds of content to translate and which addresses to leave in the original language.

= 1.3.1 =
* Sitemap: pages with "noindex" and copies that name another main page (canonical) stay out of it. Deleted and renamed pages leave it.

= 1.3.0 =
* The language switcher is a drop-down menu.
* New setting: open the site in the language of the visitor's browser.
* WooCommerce: customer e-mails in the language of the order.

= 1.2.0 =
* WooCommerce: product variations, mini cart, cart and checkout blocks; after the payment the customer comes back to the same language.
* Optional compatibility for code written for TranslatePress (SITR_TRP_COMPAT).
* Sitemap of the languages for Yoast SEO and Rank Math.
* Texts inside the HTML element "address" are never translated.

= 1.1.1 =
* Privacy: texts are collected only the way a visitor without an account sees the site. Earlier versions could remember personal data that a signed-in administrator saw. Untranslated texts of earlier versions are deleted: press "Collect texts" once more.
* A page that is already open no longer disappears because of a few new texts.
* Pages 2, 3... of blogs, shops and categories open in every language.
* WooCommerce cart, checkout and account pages are not redirected to the original.
* TranslatePress: automatic translations equal to the original are left untranslated; two pages may have the same translated address.

= 1.1.0 =
* First public version.
