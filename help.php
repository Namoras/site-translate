<?php
/** Explanations in the administration: what every setting does and how it looks on the site. They open when the mouse is over a setting, or by pressing "?". */
if (!defined('ABSPATH')) exit;

/** The "?" beside a setting. */
function sitr_tip($k) { return ' <button type="button" class="sitr-q" data-tip="' . esc_attr($k) . '" aria-label="' . esc_attr__('What is this?', 'site-translate') . '">?</button>'; }

/* Small drawings: parts of a site before and after */
function sitr_p_win($url, $html) { return '<span class="sp-w"><span class="sp-u">' . esc_html($url) . '</span><span class="sp-b">' . $html . '</span></span>'; }
function sitr_p_two($a, $x, $b, $y) { return '<span class="sp-2"><span><b>' . esc_html($a) . '</b>' . $x . '</span><span><b>' . esc_html($b) . '</b>' . $y . '</span></span>'; }
function sitr_p_google($url, $t, $d) { return '<span class="sp-g"><i>' . esc_html($url) . '</i><strong>' . esc_html($t) . '</strong><span>' . esc_html($d) . '</span></span>'; }
function sitr_p_h($t) { return '<strong>' . esc_html($t) . '</strong>'; }
function sitr_p_btn($k, $t) { return '<span class="sp-s">' . $k . esc_html($t) . ' ▾</span>'; }

/** All explanations: [text, drawing]. */
function sitr_tips() {
    $off = __('Off', 'site-translate'); $on = __('On', 'site-translate'); $was = __('Original', 'site-translate'); $will = __('Translation', 'site-translate');
    $fl = function ($c) { return '<img src="' . esc_url(SITR_URL . 'assets/flags/' . $c . '.svg') . '" width="18" height="12" alt="">'; }; $gl = '<span class="dashicons dashicons-admin-site-alt3"></span>';
    $w = 'sitr_p_win'; $h = 'sitr_p_h'; $two = 'sitr_p_two'; $line = '<i class="sp-l"></i><i class="sp-l s"></i>';
    $pic = function ($at) { return sitr_place_pic($at); };
    return [
        /* Languages */
        'order' => [__('The order of the languages in this list and in “Translate all languages”. In the menu of the site the original language is first and the others follow by the alphabet.', 'site-translate'), ''],
        'done' => [__('Texts: how many pieces of text are translated. Pages ready: how many pages visitors can open in this language. A page is ready when at least 90 % of its words are translated; until then a visitor is taken to the original page.', 'site-translate'), $two('50 %', $w('/de/preise/ → /prices/', $h('Prices') . $line), '90 %', $w('/de/preise/', $h('Preise') . $line))],
        'public' => [__('“Only you”: the language exists, but visitors and search engines do not see it. You can check everything calmly. “Everyone”: the language appears in the menu, and its pages go into the sitemap.', 'site-translate'), $two(__('Only you', 'site-translate'), $w('example.com', $h('Prices') . $line), __('Everyone', 'site-translate'), $w('example.com', '<span class="sp-r">' . sitr_p_btn($gl, 'EN') . '</span>' . $h('Prices') . $line))],
        'auto_go' => [__('Collects the texts of all pages and translates those that have no translation yet. Texts corrected by a person are not changed. This costs money at Claude, ChatGPT or DeepL; the monthly limit is in the tab “Automatic translation”. Keep the page open until it ends.', 'site-translate'), ''],
        'scan' => [__('Opens every page once, as a visitor does, and writes down its texts. It translates nothing and costs nothing. Press it after changes in the settings or in the theme.', 'site-translate'), ''],
        'edit' => [__('Opens the site beside a text field: click any text in the page and write its translation.', 'site-translate'), '<span class="sp-w"><span class="sp-u">Preise</span><span class="sp-b sp-e"><span>Prices<i>Preise</i></span><span>' . $h('Preise') . $line . '</span></span></span>'],
        'trp_go' => [__('Copies the translations that TranslatePress has for this language. TranslatePress itself is not changed.', 'site-translate'), ''],
        'remove' => [__('The language disappears from the site at once. Its translations stay in the database: add the language again, and they are back.', 'site-translate'), ''],
        'all_scan' => [__('The same as “Collect texts”, but once for all languages. This is faster, because every page is opened only one time.', 'site-translate'), ''],
        'all_auto' => [__('Translates the languages one after another in the order of the list. Closing the page stops it; what is translated stays, and next time it goes on from there.', 'site-translate'), ''],
        'add' => [__('A new language is seen only by you until you press “Show to everyone”. Its pages get their own addresses, for example /de/.', 'site-translate'), $two($was, $w('/prices/', $h('Prices') . $line), $will, $w('/de/preise/', $h('Preise') . $line))],
        /* Language menu */
        'where' => [__('Where visitors find the menu of languages. Every place is switched on separately, and for a computer and a phone separately.', 'site-translate'), ''],
        'header' => [__('At the top of every page, beside the menu of the site. The place is found automatically. If it does not suit your theme, use “Your own place”.', 'site-translate'), $pic('header')],
        'footer' => [__('In the last line of every page. It takes no space at the top, but visitors have to scroll to find it.', 'site-translate'), $pic('footer')],
        'float' => [__('A button that stays in a corner of the screen while the page is scrolled. Choose a corner where there is no chat or cookie button.', 'site-translate'), $pic('float')],
        'menu' => [__('The last item of a menu made in Appearance > Menus. Choose which menu.', 'site-translate'), $pic('menu')],
        'own' => [__('Your site opens, you click any part of the page, and the menu of languages is put before it, after it or inside it. You see the result before you save it. On a page without this part the floating button is shown.', 'site-translate'), $pic('own')],
        'which' => [__('Two languages are simpler: a German sees only English and Deutsch and changes with one click. It is the language of the browser, or the one that the visitor read last. Who has none of your languages sees nothing here and finds all of them in the footer.', 'site-translate'), sitr_p_btn($gl, 'Deutsch') . '<span class="sp-w"><span class="sp-b"><b>English</b> &nbsp; Deutsch</span></span>'],
        'label' => [__('The text on the button and in the list. On a narrow screen the button shows the short name.', 'site-translate'), sitr_p_btn($gl, 'Deutsch') . sitr_p_btn($gl, 'DE') . sitr_p_btn($gl, '')],
        'icon' => [__('A small picture before the name. A globe is understood everywhere; a flag is noticed faster, but one language can be spoken in many countries.', 'site-translate'), sitr_p_btn($gl, 'Deutsch') . sitr_p_btn($fl('DE'), 'Deutsch') . sitr_p_btn('', 'Deutsch')],
        'names' => [__('Your own text for a language, for example GER in place of Deutsch, and your own flag, for example the British or the American one for English.', 'site-translate'), sitr_p_btn($fl('DE'), 'GER') . sitr_p_btn($fl('GB'), 'English') . sitr_p_btn($fl('US'), 'English')],
        'colours' => [__('Colours of the floating button and of the open list. In the header and the footer the button takes the text colour of your site.', 'site-translate'), '<span class="sp-s" style="background:#0b1f33;color:#fff;border-color:#0b1f33">Deutsch ▾</span><span class="sp-s">Deutsch ▾</span>'],
        /* Automatic translation */
        'key' => [__('The key connects this site with your own account at the translator. You pay the translator directly, by use; this plugin takes nothing. The key is not shown again after saving and is never put into an exported file.', 'site-translate'), ''],
        'limit' => [__('When this much is used in a month, automatic translation stops until the next month. Translations that are ready stay. Empty means no limit, so better write a number.', 'site-translate'), '<span class="sp-m"><i style="width:70%"></i></span><span>7,00 / 10,00 USD</span>'],
        'engine' => [__('The translator that is asked first. Claude and ChatGPT take into account your description, the glossary and the length of titles; DeepL is a classic translator. A language can have its own translator in the tab “Glossary”.', 'site-translate'), ''],
        'fallback' => [__('If the main translator does not answer or its limit is reached, the next one goes on, when its key is entered too. Switch it off if you want all texts from one translator.', 'site-translate'), ''],
        'model' => [__('Sonnet: good quality for most sites. Opus: for difficult texts, about two times more expensive. Haiku: the cheapest, for simple texts.', 'site-translate'), ''],
        'model_gpt' => [__('Sol: good quality for most sites. Astra: the strongest, about four times more expensive. Terra: half the price of Sol. Luna: the cheapest, for simple texts.', 'site-translate'), ''],
        'new' => [__('On: a published or changed page is translated by itself in a few minutes, only its new texts. Off: new texts stay in the original language until you press “Translate automatically”.', 'site-translate'), ''],
        'about' => [__('The translator reads this with every text, so words with several meanings are understood correctly. For example: “Software for land surveyors. Plan means a drawing of a building.”', 'site-translate'), $two(__('Without it', 'site-translate'), $w('Plan', $h('Vorhaben')), __('With it', 'site-translate'), $w('Plan', $h('Grundriss')))],
        'used' => [__('What automatic translation used, month by month, counted by this plugin from the answers of the translator. The exact bill is in your account at the translator.', 'site-translate'), ''],
        /* Glossary */
        'keep' => [__('These words stay as they are in every language. Write names of products, brands and buttons of a program.', 'site-translate'), $two($was, $w('', 'Open <b>Clip Box</b>'), $will, $w('', '<b>Clip Box</b> öffnen'))],
        'formal' => [__('How the site speaks to a visitor. In many languages this decides whether a text sounds polite or friendly.', 'site-translate'), $two(__('Formal', 'site-translate'), $w('', 'Testen <b>Sie</b> es'), __('Informal', 'site-translate'), $w('', 'Teste es'))],
        'terms' => [__('Your own translation of a word, so that it is the same in the whole site. It works for new translations. To use it for old ones, delete the automatic translations in the tab “Tools” and translate again.', 'site-translate'), '<span class="sp-w"><span class="sp-b"><code>point cloud = Punktwolke</code></span></span>'],
        'by' => [__('Another translator only for this language. Leave the main one if you have no reason to change it.', 'site-translate'), ''],
        /* Addresses */
        'slugs' => [__('The last part of the address of a page in this language. Visitors and search engines see it, so short and clear words are best. When you change it, the old address leads to the new one.', 'site-translate'), $two($was, $w('/de/prices/', $h('Preise') . $line), $will, $w('/de/preise/', $h('Preise') . $line))],
        'fill' => [__('Makes addresses from the translated titles for the pages that have none. Nothing changes on the site until you press “Save”.', 'site-translate'), ''],
        /* All texts */
        'show' => [__('Automatic: translated by Claude, ChatGPT or DeepL and not looked at. Checked by a person: written or corrected by hand; automatic translation never changes these.', 'site-translate'), ''],
        'file' => [__('For a translator who works outside the site: download the file, give it to the translator and upload it back. Translations from the file replace the automatic ones; those checked by a person stay.', 'site-translate'), ''],
        /* Search engines */
        'seo_tab' => [__('A list of what is worth correcting so that search engines show the translated pages well. Click a page to correct it. Titles longer than about 60 characters are cut in search results.', 'site-translate'), sitr_p_google('example.com › de › preise', 'Preise und Lizenzen', 'Alle Preise auf einen Blick …')],
        /* Settings */
        'source' => [__('The language in which you write your pages. The plugin translates from it. Change it only if it is recognised wrongly.', 'site-translate'), ''],
        'p_slug' => [__('Translates the last part of the address of a page. A clear address helps readers and search engines.', 'site-translate'), $two($off, $w('/de/prices/', $h('Preise') . $line), $on, $w('/de/preise/', $h('Preise') . $line))],
        'slug_auto' => [__('A new page gets a translated address as soon as its title is translated. Pages that already have an address in this language are not touched, so links do not break.', 'site-translate'), ''],
        'p_seo' => [__('The title and the description that search engines and social networks show.', 'site-translate'), $two($off, sitr_p_google('example.com › de', 'Prices', 'All prices at a glance'), $on, sitr_p_google('example.com › de', 'Preise', 'Alle Preise auf einen Blick'))],
        'p_alt' => [__('The text of a picture for blind visitors and for image search. It is not seen in the page.', 'site-translate'), '<span class="sp-w"><span class="sp-b"><code>alt="House" → alt="Haus"</code></span></span>'],
        'p_data' => [__('Data in the code of a page from which search engines make rich results: questions, reviews, products. Visitors do not see it.', 'site-translate'), sitr_p_google('example.com › de', 'Lizenz', '★★★★★  ·  1.200 €')],
        'p_mail' => [__('A buyer who ordered in German gets the letters about the order in German. Letters to you stay in the language of the site.', 'site-translate'), $two($off, $w('✉', 'Your order'), $on, $w('✉', 'Ihre Bestellung'))],
        'p_hreflang' => [__('Hidden links that tell search engines: this is the same page in another language. With them a German finds the German page and not the English one.', 'site-translate'), '<span class="sp-w"><span class="sp-b"><code>hreflang="de" → /de/preise/</code></span></span>'],
        'p_sitemap' => [__('Adds the ready pages of all public languages to the sitemap of WordPress, so that search engines find them faster.', 'site-translate'), '<span class="sp-w"><span class="sp-u">/wp-sitemap.xml</span><span class="sp-b"><code>/prices/<br>/de/preise/<br>/fr/tarifs/</code></span></span>'],
        'numbers' => [__('For a German 1,200 means one point two. With this setting prices and numbers that stand alone are written the way the reader understands them. The amount and the currency do not change.', 'site-translate'), $two($off, $w('/de/', $h('€1,200')), $on, $w('/de/', $h('1.200 €')))],
        'detect' => [__('A visitor with a German browser who comes from outside to an English page is taken to the German one. Those who move inside the site or have chosen a language are never moved.', 'site-translate'), $two(__('Browser in German', 'site-translate'), $w('/prices/', '→'), $on, $w('/de/preise/', $h('Preise') . $line))],
        'types' => [__('Content without a tick is not translated: it stays only in the original language, and its links lead to the original page.', 'site-translate'), ''],
        'skip' => [__('For pages that must stay in one language, such as legal texts or news. /blog/ means that page and everything under it.', 'site-translate'), '<span class="sp-w"><span class="sp-b"><code>/blog/<br>/privacy-policy/</code></span></span>'],
        'skip_el' => [__('A part of a page that stays in the original everywhere, for example reviews of customers or a list of names. The class or id is seen in the code of the page.', 'site-translate'), $w('/de/', $h('Kundenstimmen') . '<span class="sp-k">“Great tool!”</span>')],
        'js_text' => [__('Tabs, calculators and sliders often write their texts later with a script, and such a text stays in the original language. List it here, and the visitor sees the translation.', 'site-translate'), $two($off, $w('/de/', '<b>Total price</b>'), $on, $w('/de/', '<b>Gesamtpreis</b>'))],
        'out' => [__('For a shop with a separate site for one language. In the menu this language leads to that site, and on that site the same field leads back. The other pages do not change.', 'site-translate'), ''],
        'sisters' => [__('For a second site with this plugin, such as a shop or a help site. A link to it from a German page leads to its German page. A page that has no translation there opens in the original.', 'site-translate'), ''],
        'roles' => [__('Gives users with these roles the tabs “All texts”, “Addresses” and “Check for search engines” and lets them correct texts in the page.', 'site-translate'), ''],
        'own_pages' => [__('Pages that you made yourself under an address of a language, for example /de/. The plugin shows your page and does not put a translation in its place. To see the translation, make your page a draft.', 'site-translate'), ''],
        /* Tools */
        'state' => [__('What the plugin found on this site. Red lines need your attention.', 'site-translate'), ''],
        't_file' => [__('A copy of the settings and glossaries, for another site or before a big change. New languages from the file are added hidden; languages of this site stay as they are.', 'site-translate'), ''],
        't_reset' => [__('Returns the settings to how they were after the installation, with the glossaries. Translations are not touched.', 'site-translate'), ''],
        't_forget' => [__('Deletes what Claude, ChatGPT or DeepL translated into this language, so that you can translate again. Pages of this language are not shown until they are translated, and translating again costs money.', 'site-translate'), ''],
        't_gone' => [__('Decides what happens when you delete the plugin in the list of plugins. Deactivating it never deletes anything.', 'site-translate'), ''],
    ];
}
/** One sentence at the top of every tab. */
function sitr_intro($tab) {
    return ['sitr' => __('The languages of your site: how much is translated and who sees it.', 'site-translate'), 'sitr-switcher' => __('How visitors change the language: where the menu is and how it looks.', 'site-translate'), 'sitr-auto' => __('Translation by Claude, ChatGPT or DeepL with your own key and your own spending limit.', 'site-translate'), 'sitr-glossary' => __('Words that the translator must use, and words that it must leave alone.', 'site-translate'),
        'sitr-texts' => __('Every text of the site and its translation. Find a text, correct it, and it changes on all pages at once.', 'site-translate'), 'sitr-seo' => __('What search engines see in the translated pages and what to correct.', 'site-translate'), 'sitr-settings' => __('What is translated, what is not, and who may translate.', 'site-translate'), 'sitr-tools' => __('State of the plugin, a copy of the settings and a fresh start.', 'site-translate')][$tab] ?? '';
}
/** The first steps, with ticks. Open until a language is shown to everyone. */
function sitr_guide() {
    $l = sitr_langs(); $ready = $pub = false; foreach ($l as $k => $x) { $s = sitr_stats($k); if ($s[3] > 0) $ready = true; if (!empty($x['public'])) $pub = true; }
    $a = function ($p, $t) { return '<a href="' . esc_url(admin_url('admin.php?page=' . $p)) . '">' . esc_html($t) . '</a>'; };
    $s = [[(bool) $l, __('Add a language', 'site-translate'), __('At the bottom of this page. At first only you see it.', 'site-translate'), ''],
        [sitr_key() !== '', __('Enter a key', 'site-translate'), __('From Claude, ChatGPT or DeepL, with a monthly limit. Without a key you can translate by hand.', 'site-translate'), $a('sitr-auto', __('Automatic translation', 'site-translate'))],
        [$ready, __('Translate', 'site-translate'), __('Press “Translate automatically” beside the language and wait.', 'site-translate'), ''],
        [$pub, __('Look through it', 'site-translate'), __('Open the site in the new language and click any text to correct it.', 'site-translate'), $l ? $a('sitr-edit', __('Translate in the page', 'site-translate')) : ''],
        [$pub, __('Show it to everyone', 'site-translate'), __('Choose where the menu of languages is, then press “Show to everyone”.', 'site-translate'), $a('sitr-switcher', __('Language menu', 'site-translate'))]];
    $h = '<details class="sitr-guide"' . ($pub ? '' : ' open') . '><summary>' . esc_html__('How to begin: five steps', 'site-translate') . '</summary><ol>'; $next = false;
    foreach ($s as $i => $x) { $now = !$x[0] && !$next; if ($now) $next = true; $h .= '<li class="' . ($x[0] ? 'ok' : ($now ? 'now' : '')) . '"><span class="n" aria-hidden="true">' . ($x[0] ? '✓' : $i + 1) . '</span><strong>' . esc_html($x[1]) . ($x[0] ? '<span class="screen-reader-text"> – ' . esc_html__('done', 'site-translate') . '</span>' : '') . '</strong><span>' . esc_html($x[2]) . '</span>' . $x[3] . '</li>'; }
    return $h . '</ol></details>';
}
