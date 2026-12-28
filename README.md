# Site Translate

A free WordPress plugin that translates the whole site. Every language has its own addresses (`/de/...`), texts are edited by clicking on them in the page, and missing texts can be translated automatically with Claude, ChatGPT or DeepL.

There is no paid version. You pay only the translation service, with your own key. All translations stay in your database.

> **Early version.** Used on three live sites so far. Automatic translation was tested with real keys of Claude and DeepL; ChatGPT was not tested with a real key yet. Make a backup and try it on a copy of your site first.

## What it does

- Translates finished pages, so it works with any theme or page builder that prints its texts in the page.
- **Translate in the page**: click a text and change its translation at the side.
- **Claude, ChatGPT (OpenAI API) and DeepL** (API Free and API Pro). One is the main translator, the next one with a key takes over when the first cannot work. You can choose a translator for each language.
- A monthly limit for each key, and a glossary for each language.
- When a key has no credit or there is an error, the text stays untranslated and is tried again later. The original is never saved as a translation because of an error.
- A translation checked by a person is never replaced by an automatic one.
- New and changed pages are translated in the background, not while a visitor waits.
- A new language is hidden until you show it. A page is shown in a language only when at least 90 % of its text is translated; until then visitors get the original. A page that is already open stays open while at least half of it is translated; new sentences are shown in the original until they are translated.
- Can open the site in the language of the visitor's browser (off by default). Visitors can always choose another language, and search engines see every page.
- Search engines: translated title, description, Open Graph, picture descriptions and structured data, canonical, `hreflang` with `x-default`, translated addresses with 301 redirects from the earlier ones, and a sitemap of the languages in the sitemap of WordPress, Yoast SEO or Rank Math (the last two are not tested with the real plugins yet).
- **Moving from TranslatePress**: takes over its languages, addresses and translations, and remembers which were checked by a person. The tables of TranslatePress are only read. While TranslatePress is active, your visitors go on seeing it.

## Requirements

WordPress 6.0 or later, PHP 7.4 or later, pretty permalinks.

## Installation

1. Download the ZIP of the latest release and upload it in **Plugins → Add Plugin → Upload Plugin**.
2. Open **Translations**, check the language of the site and add a language.
3. Press **Collect texts**.
4. Enter a Claude, ChatGPT or DeepL key and press **Translate automatically**, or translate by hand.
5. Check the pages and press **Show to everyone**.

Language switcher (a drop-down menu, also fit for twenty languages): choose the place in the tab “Language menu” – header, footer, menu of the site, floating button, or your own place by clicking in the page – with names, flags or a globe. Or use the shortcode `[site_languages]`, or `<?php echo sitr_switcher(); ?>` in a theme.

Keys can also be set in `wp-config.php`:

```php
define('SITR_CLAUDE_KEY', '...');
define('SITR_OPENAI_KEY', '...');
define('SITR_DEEPL_KEY', '...');
```

## What is not translated

Addresses (the HTML element `address`) and anything inside an element with `translate="no"`, `data-no-translation` or the class `notranslate`.

## Switches and tools

*Translations > Settings*: every part can be switched off separately - addresses, titles and descriptions, descriptions of pictures, structured data, e-mails to customers, hreflang, sitemap. Nothing is deleted: when addresses are switched off, the translated ones lead to the original ones (302). In code: `add_filter('sitr_on', fn($on, $part) => $part === 'alt' ? false : $on, 10, 2);`

**Who may translate**: give editors or other roles the right to change texts and addresses. Languages, keys, settings and paid translation stay with administrators.

*Translations > Tools*: a report for a support question (no keys in it), settings and glossaries in a file for another site, reset, and whether translations are deleted together with the plugin (by default they stay).

## Search engines

*Translations > Check for search engines* (or `wp sitr-seo --lang=de --show=all`) lists titles and descriptions that are missing, too long or the same on several pages, addresses in the original language or cut in the middle of a word, and numbers that differ from the original. It reads saved data, so nothing is crawled. After an update press *Collect texts* once.

New pages get a translated address as soon as their name is translated; addresses that search engines already know do not change by themselves. If another page has the same address, the original one stays and nothing like `-2` is added. Letters such as Cyrillic and Greek are kept.

## Moving from TranslatePress

*Translations > Moving from TranslatePress*, or the command line. Visitors see TranslatePress until the third step.

1. **Prepare** reads every page once and takes over languages, addresses and translations, also the texts of the cart, the checkout and messages: `wp sitr-move prepare --pause=1`
2. **Check** compares pages: `wp sitr-move check --n=5`. More exact, because your own snippets then run as they will after the switch: `wp sitr-move snap --n=12` before the switch and `wp sitr-move compare --show=1` after it.
3. **Switch**: `wp sitr-move go`. All languages change at once. If a language does not open, TranslatePress is switched on again by itself. One click or `wp sitr-move back` brings TranslatePress back. Do not delete it for some weeks.

A site whose original language has its own part in the address (`/lt/shop/`) keeps it. `wp sitr-move missing --lang=de` tells which texts TranslatePress had not translated. On a shared server start long commands with `setsid`, because a web terminal may close. Try it on a copy of the site first.

## Own code that talks to TranslatePress

If your site has snippets that use TranslatePress, turn on the compatibility layer in `wp-config.php`:

```php
define('SITR_TRP_COMPAT', true);
```

It provides `$TRP_LANGUAGE`, the filter `trp_translated_html` and `TRP_Translate_Press::get_trp_instance()` with `settings` (`get_settings`), `url_converter` (`get_url_for_language`, `get_abs_home`) and `query` (`get_table_name`). `get_locale()` gives the language of the page to snippets, the theme's `functions.php` and mu-plugins, also in requests of the cart and checkout, and redirects on `init` see the whole address (`/de/...`). Nothing else of TranslatePress is provided, and it does nothing while TranslatePress is active.

## Not supported yet

- WooCommerce: product variations, the mini cart, the cart and checkout blocks and customer e-mails work. Payment gateways, the classic checkout and the official language packs are not tested. Try it on a copy of your shop first.
- Language packs of WordPress and plugins are not switched on for the translated pages.
- Texts that a page loads later with JavaScript, except those that you list in *Settings > Texts written by scripts*.
- Forms: Contact Form 7 answers in the language of the page; other form plugins are not tested.
- Adding a language prefix for the original language (for example `/en/`). A site that comes from TranslatePress with such a prefix keeps it.

## Privacy

Texts are collected only the way a visitor without an account sees your site. What a signed-in person sees (orders, addresses, the account) is not collected.

Without a key nothing leaves your site. With a key, the texts of your pages, the glossary and the description of the site are sent to the service you chose (Anthropic, OpenAI or DeepL).

## For developers

| Hook | Use |
| --- | --- |
| `sitr_capability` | who may translate, `manage_options` by default |
| `sitr_paths` | the list of addresses that are collected |
| `sitr_js` | texts of your scripts, they arrive in `window.SITR.t` |
| `sitr_data_attributes` | names of `data-` attributes with texts for people (`text`, `label`…) |
| `sitr_fragment` | the part of a link after `#` |
| `sitr_always` | paths that are always open in every language, such as the WooCommerce cart, checkout and account |
| `sitr_sitemap_urls` | addresses in the sitemap of a language |
| `sitr_changed` | runs when the translations of a language changed |

## License

GPL-2.0-or-later. Not connected with WordPress, Anthropic, OpenAI, DeepL or TranslatePress.
