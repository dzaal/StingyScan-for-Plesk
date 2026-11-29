# Language preparation

The interface supports language selection for English (`en`), Dutch (`nl`), German (`de`), French (`fr`), and Spanish (`es`). Automatic selection uses the current Plesk locale, then supported browser languages ordered by their quality value, and finally English. Regional variants such as `nl-NL`, `de_DE` and `fr-CA` use the corresponding base language. The header also allows a language override for the current page.

Translation is local. No usernames, domains, comments, files, API keys or scan results are sent to an external translation service. Only developer-authored interface literals are translated. Input values, event handlers, identifiers and data interpolated into those literals remain unchanged. Translations are escaped when inserted into markup. Dates and numbers use the selected language.

`plib/locales/messages.tsv` is the reviewed translation source. Run `python3 tools/build-locales.py` after editing it. Run `node tools/extract-i18n.cjs` followed by `python3 tools/localize-view.py` to instrument newly reviewed interface literals. The five JSON catalogs must contain the same keys. `VtI18n::text()` is available to PHP code; the interface uses `vtI18n.text()`, `literal()` and `format()` for source text and named placeholders. English is always the fallback for a missing key.

The initial catalogs cover the main controls, settings navigation, security overview, scanner controls, authentication activity and common messages. Longer explanatory text, vendor instructions and background email bodies still use English where no reviewed translation exists. `plib/locales/source.json` tracks source strings for extending coverage; it is a preparation inventory, not a claim that every listed message is translated. New user-facing strings should be added to the reviewed catalog and use the translation helpers.

Checks: `php tests/I18nTest.php`, `node tests/test_i18n.cjs`, and `node tests/test_site_details.cjs`. Render the PHP view in all five languages and check its JavaScript syntax before publishing. Never translate scanner IDs or database content to achieve apparent catalog coverage.
