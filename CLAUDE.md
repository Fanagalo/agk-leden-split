# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overzicht van de repository

Deze repo bevat twee onafhankelijke, los van elkaar staande WordPress-plugins voor de "AGK leden"-site, ontwikkeld door Marco van Rijn & Jaap Wiering. Ze zijn niet samen gebouwd en delen geen code of build-stap — behandel elke plugin als een los project.

- **`agk-custom-fngl/`** — verzameling site-specifieke aanpassingen (`agk-custom-fngl.php`). Elke functionaliteit is een genummerd, onafhankelijk uit te schakelen blok van hooks (comment-headers zoals `5. no notification mail for new users`, `7. custom fields for users`). De nummering is historisch: functionaliteiten zijn in de loop van de tijd toegevoegd/verwijderd en gaten in de reeks zijn normaal (zie de doorgestreepte "disabled"-items in de README). Volg bij het toevoegen van een functionaliteit hetzelfde patroon — een genummerd comment-blok met `add_action`/`add_filter`-aanroepen — in plaats van een andere structuur te introduceren.
- **`AGK-user-listing/`** — fork van de third-party plugin "Simple User Listing" (oorspronkelijk van Kathy Darling / helgatheviking), zwaar aangepast voor deze site. De hoofdklasse `Simple_User_Listing` in `simple-user-listing.php` registreert de `[userlist]`-shortcode en rendert een sorteerbare HTML-tabel van leden (foto, voornaam, achternaam, email, stemsoort) met `sorttable.js`. `readme.txt` is grotendeels nog de originele upstream-documentatie van de generieke functionaliteiten/filters van de plugin (`sul_user_query_args`, `pre_user_query`, template-overrides, enz.) — nuttig om de beschikbare hooks te begrijpen, maar niet alles weerspiegelt het huidige gedrag, omdat de shortcode-output hard-coded is gemaakt in een eigen tabel in plaats van via de bestanden in `templates/` voor de hoofd-loop.

Beide plugins zijn gekoppeld aan custom user-meta-velden die door `agk-custom-fngl` worden toegevoegd: `lid_vanaf`, `lid_tm` (start/einddatum lidmaatschap) en `stemsoort` (Sopraan/Alt/Tenor/Bas), te bewerken via het WP-gebruikersprofielscherm.

## Werkafspraken

- **Alleen minimale, gerichte wijzigingen.** Deze codebase heeft een geschiedenis van functionaliteit die op verzoek wordt toegevoegd en verwijderd; refactor of "ruim op" geen ongerelateerde code bij het doorvoeren van een fix. Behoud de bestaande structuur, nummering en stijl, ook waar die inconsistent is (gemengde quote-stijlen, inline HTML/PHP, uitgecommentarieerde legacy-code).
- Uitgecommentarieerde code (bijv. transient-caching in `AGK-user-listing`, oude template-aanroepen in `shortcode_callback`) is vaak bewust uitgeschakeld, geen dode code om te verwijderen — laat staan, tenzij expliciet gevraagd om te verwijderen.
- Nederlands wordt gebruikt in user-facing strings en sommige veldlabels (`lid_vanaf`, `stemsoort`, "Zoek leden", enz.) — sluit hierop aan bij het toevoegen van nieuwe user-facing tekst.

## agk-custom-fngl: build/test-tooling

Deze plugin heeft standaard `wp-cli scaffold plugin`-boilerplate voor i18n en testen, maar er zijn geen echte tests geschreven (`tests/test-sample.php` is het ongewijzigde sample-bestand en wordt uitgesloten in `phpunit.xml.dist`).

```bash
cd agk-custom-fngl
npm install            # installeert Grunt + grunt-wp-i18n, grunt-wp-readme-to-markdown
npm start               # grunt default: regenereert .pot (i18n) + README.md vanuit readme.txt
npm run i18n             # voegt text-domain comments toe + regenereert languages/agk-custom-fngl.pot
npm run readme           # regenereert README.md vanuit readme.txt (let op: repo heeft momenteel README.md maar geen readme.txt)

# PHPUnit (vereist een lokale WP-testinstallatie; zie bin/install-wp-tests.sh)
bash bin/install-wp-tests.sh <db-name> <db-user> <db-pass> [db-host] [wp-version]
phpunit
```

Verhoog de `Version:`-header in `agk-custom-fngl.php` en voeg een changelog-item toe in `README.md` bij het uitbrengen van een wijziging — dit project onderhoudt beide handmatig.

## AGK-user-listing

Geen build-stap, geen testsuite, geen package.json — het is een gewone WordPress-plugin-directory. Bewerk `simple-user-listing.php` direct; `templates/*.php` bieden door het thema overschrijfbare partials voor search/navigation/no-results (kopieer naar `yourtheme/simple-user-listing/` om aan te passen), al wordt de hoofd-loop van de gebruikerslijst in `shortcode_callback()` nu inline gerenderd in plaats van via `sul_get_template_part()`.

Verhoog de `Version:`-header in `simple-user-listing.php` bij het uitbrengen van een wijziging.
