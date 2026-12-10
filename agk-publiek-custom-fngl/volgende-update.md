# Audit agk-leden-custom-fngl — bevindingen voor volgende update

Datum audit: 2026-12-10
Bestand geaudit: `agk-custom-fngl.php` (v1.43)

Deze bevindingen zijn **nog niet doorgevoerd**. Dit is een bewaarlijst voor een volgende update-ronde.

## Functionaliteit: README vs. code — grote mismatch

De `README.md` beschrijft 12 functionaliteiten, maar in de huidige code zitten alleen secties **5, 7, 8, 8a en 12**. De punten 1-4, 6, 9, 10 en 11 (login-shortcode, redirects, password-reset verwijderen, login/logout-link in menu, categorieën verbergen, archief-redirects) staan nog wél in de README als actief, maar bestaan niet meer in dit bestand.

- Vermoedelijk bewust (zie git-log: "reduced functionality", "removed more functionality"), maar README is niet bijgewerkt.
- Changelog in README stopt bij versie 1.40, terwijl de plugin-header nu 1.43 is — twee versiesprongen zonder changelog-regel.

**Aanbeveling:** README/changelog laten aansluiten op de werkelijke 5 actieve secties, of in de code-comments expliciet markeren welke nummers bewust "disabled" zijn (zoals al gebeurt bij 6 en 9 met doorstreping).

## Code-kwaliteit — bevindingen op volgorde van belang

### 1. Beveiligingsrisico: `<script>` en `<iframe>` toegestaan in excerpts
`agk-custom-fngl.php:118` — `wpse_allowedtags()` staat `<script>` en `<iframe>` toe in `strip_tags()` voor de excerpt-output. Elke gebruiker die posts mag aanmaken (auteur/contributor-rol) kan daardoor een `<script>`/`<iframe>` in de post-content zetten dat ongefilterd in de excerpt op de front-end terechtkomt — een XSS-vector richting sitebezoekers. Meest risicovolle punt in het bestand. Heroverwegen of alle gebruikersrollen die content mogen plaatsen voldoende vertrouwd zijn; anders deze twee tags schrappen.

### 2. Functionele bug: dubbel `id`-attribuut
`agk-custom-fngl.php:69`
```php
<input type="date" name="lid_tm" id="lid_vanaf" value="<?php echo $lid_tm; ?>" />
```
Het `lid_tm`-veld heeft `id="lid_vanaf"` (copy-paste-foutje) in plaats van `id="lid_tm"`. Gevolg: twee elementen met hetzelfde `id` op de pagina, en het bijbehorende `<label for="lid_tm">` (regel 66) klikt niet door naar dit veld.

### 3. Ontbrekende sanitization vóór opslag
`agk-custom-fngl.php:100-102`
```php
update_user_meta($user_id, 'lid_vanaf', $_POST['lid_vanaf']);
update_user_meta($user_id, 'lid_tm', $_POST['lid_tm']);
update_user_meta($user_id, 'stemsoort', $_POST['stemsoort']);
```
Geen `sanitize_text_field()` (of vergelijkbaar) op de `$_POST`-waarden, en bij het renderen (regel 61, 69) wordt ook niet met `esc_attr()` geëscaped. In combinatie met punt 1 is dit een stored-XSS-pad, al is het risico beperkt omdat alleen gebruikers met `edit_user`-capability (doorgaans admins) dit veld kunnen invullen. Wel een directe WPCS-overtreding; te fixen met `sanitize_text_field( wp_unslash( $_POST['lid_vanaf'] ) )` en `esc_attr()` bij de output.

### 4. Geen `isset()`-check op `$_POST`-velden
`agk-custom-fngl.php:95-103` — `save_custom_user_fields()` hangt aan `user_register`, wat elke gebruikersaanmaak triggert — ook programmatisch (REST API, import-scripts, een eventuele registratieflow van een andere plugin) waarbij deze drie POST-velden niet bestaan. Dat geeft "Undefined array key"-warnings (PHP 8+) en kan foutmeldingen in logs/schermen veroorzaken buiten het admin-gebruikersformulier om.

### 5. Tekstdomein-chaos — vertalingen werken niet
- Regel 54: `_e("Extra gebruikers info", "blank")` — tekstdomein `"blank"`, een restant uit een tutorial/template.
- Regel 58, 66, 74: `_e(...)` zonder domein-argument → valt terug op het core-domein `default`.
- Regel 162, 193: tekstdomein `'wpse'`, overgenomen uit de geciteerde StackExchange-bron.
- Nergens in het bestand wordt `load_plugin_textdomain()` aangeroepen voor het eigen domein `agk-leden-custom-fngl`, en er is ook geen `languages/`-map in deze plugin (in tegenstelling tot `AGK-user-listing`, die er wél een heeft).

Resultaat: ondanks de `Text Domain:`/`Domain Path:`-header in de plugin-info wordt er feitelijk nooit vertaald via dit domein. Als vertaling niet nodig is, kan de header-metadata en `_e()`-gebruik vereenvoudigd worden naar platte strings; anders moet domein + `load_plugin_textdomain()` consistent gemaakt worden.

### 6. Dode/ongebruikte code
`agk-custom-fngl.php:191-194` — `wpse_custom_excerpts()` (sectie 8a) is gedefinieerd maar wordt nergens in dit bestand aangeroepen of aan een hook gekoppeld. Mogelijk wordt die functie direct vanuit een thema-template aangeroepen (als template-tag) — niet te verifiëren vanuit deze repo. Vermeldenswaardig dat dit een losse, niet-aangesloten functie is.

### 7. Verward restant in `sprintf`
`agk-custom-fngl.php:162`
```php
sprintf(__('[lees verder]', 'wpse'), get_the_title())
```
De string `'[lees verder]'` heeft geen `%s`-placeholder, dus `get_the_title()` wordt nooit gebruikt — waarschijnlijk een restant van de originele WPSE-snippet waar de string ooit een placeholder had. Functioneel onschadelijk, maar verwarrend; `sprintf()` kan hier weg.

### 8. Geen directe-toegang-guard
In tegenstelling tot de templates in `AGK-user-listing` (`if (!defined('ABSPATH')) exit;`) heeft dit hoofdbestand geen zo'n guard. Standaardpraktijk bij WP-plugins, laag risico op de meeste hosting-configuraties, maar makkelijk toe te voegen.

### 9. Stijl/WPCS-nits (laag prioriteit)
- Afsluitende `?>` op regel 206 — WPCS raadt aan die weg te laten in pure-PHP-bestanden.
- Niet-vertaalde string `"-Keuze stemsoort-"` (regel 78) terwijl omliggende labels wel via `_e()` lopen — inconsistent, al is het toch al kapot door punt 5.
- `dontchecknotify_register_form()` (regel 29-37) injecteert een inline `<script>` via string-concatenatie (`'<scr' . 'ipt>'`) om minifiers/filters te omzeilen — werkt, maar is een ongebruikelijke en nu overbodige truc: de e-mailnotificatie is al volledig uitgeschakeld door de `wp_new_user_notification()`-override erboven, dus deze checkbox-UI-aanpassing is cosmetisch geworden, geen functionele noodzaak meer.

## Samenvatting / prioriteit
1. **#1** (XSS via toegestane `<script>`/`<iframe>` in excerpts) — bewuste beslissing nodig, geen stille fix.
2. **#2** (dubbel id) — kleine, veilige fix.
3. **#3/#4** (sanitization/isset) — nette WPCS-verbeteringen, beperkt praktijkrisico gezien de capability-check.
4. **#5** (tekstdomeinen) — opruimvraag: wel of niet echt i18n willen ondersteunen.
5. **#6-#9** — lage prioriteit, cosmetisch/style.
