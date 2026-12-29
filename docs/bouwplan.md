# Bouwplan fase 1

Negen stappen, in deze volgorde. Elke stap heeft taken en een klaar-als. De klaar-als is wat je met tests aantoont voordat je doorgaat. De uren zijn een schatting voor een mens en dienen alleen om de verhouding tussen de stappen te zien.

Het Winterspel 2026 is het voorbeeld door het hele plan. Het is een verzonnen stuk; namen, scènes en regels die hier staan, zijn verzonnen.

## Stap 1. Basis (20 tot 30 uur)

Taken

- Laravel-project met Inertia, React, TypeScript, Tailwind, Pest en Vitest.
- De tokens uit `docs/design/tokens.css` als CSS-variabelen, gekoppeld aan Tailwind. Schakelaar licht, donker, systeem; keuze per gebruiker bewaard.
- Inloggen, uitloggen, wachtwoord vergeten, en een inloglink per e-mail.
- Producties aanmaken en wisselen. Leden uitnodigen met een link, rol en afdeling toekennen.
- Policies per rol volgens de tabel 'Rollen en rechten' in de specificatie.
- De schil: zijbalk met navigatie op desktop, tabbalk op mobiel. Alleen items die in fase 1 bestaan.
- Vertaalbestanden in `lang/nl`. Sinds de talen ook in `lang/en`, zie `talen-specificatie.md`.

Klaar als

- Een beheerder maakt een productie aan en nodigt iemand uit met een link.
- Een speler kan geen scherm of route bereiken die voor regie is, ook niet met een directe URL.
- De schil klopt met de ontwerpen in licht en donker.

## Stap 2. Mensen en draaiboek (15 tot 25 uur)

Taken

- Beheer van personages, roepnamen, generaties en bezetting.
- Scènes, delen en muzieknummers, met een draaiboek dat je kunt herschikken.
- Een demoproductie als seed: een kort verzonnen stuk met minstens twee generaties, één scène met delen, één dubbelrol en twee roepnamen. Geen bestaand stuk.

Klaar als

- Vijf personages hebben elk vier spelers in generatie A tot en met D.
- Eén speler heeft drie personages.
- Een scène heeft twee generaties tegelijk.
- 'Cas' is als roepnaam van Cassander vast te leggen en niet tegelijk aan een ander personage te geven.

## Stap 3. Editor (40 tot 65 uur)

Dit is de grootste stap en het grootste risico. Beproef herkenning en plakgedrag vroeg met echte tekst uit het script.

Taken

- Tiptap-editor per scène, in de indeling van het ontwerp: menubalk, werkbalk, draaiboek links, pagina in het midden, paneel rechts.
- Alineasoorten `free`, `dialogue`, `direction`, `heading`, met de keuzelijst in de werkbalk.
- Herkenning tijdens het typen:
  - een regel die begint met een naam of roepnaam en een dubbele punt wordt `dialogue` voor dat personage;
  - cursief wordt `direction`, als hele alinea of als mark binnen een claus;
  - een onbekende naam krijgt een stippellijn en een venster met drie keuzes: roepnaam van, nieuw personage, gewone tekst.
- Dialoog toont als naamkolom plus tekst, zoals in het ontwerp.
- Automatisch opslaan per blok, met een vast `blockId` per alinea.
- Vergrendeling per blok, zichtbaar voor anderen. Wijzigingen van anderen komen binnen zonder verversen (Laravel Reverb of polling; kies wat het eenvoudigst op een eigen server draait en leg de keuze vast).

Klaar als

- Een hele scène is als vrije tekst te typen zonder ooit een soort te kiezen.
- 'Goof: Kijk, daar komt de trein' wordt een claus van Goof.
- 'Cas: Welke trein?' wordt na de keuze 'Roepnaam van Cassander' een claus van Cassander. De zin 'Cas, kijk eens goed' in een andere claus blijft ongewijzigd.
- Elke herkenning is met één keer Ongedaan maken terug.
- Twee gebruikers werken tegelijk in dezelfde scène; geen van beiden verliest tekst.

## Stap 4. Markeren en reageren (20 tot 35 uur)

Taken

- De zeven markeringen als marks, met kleur en vorm uit de tokens.
- Bij een rekwisietmarkering: kiezen uit bestaande rekwisieten of een nieuwe maken.
- Bij op of af: personage en richting.
- De index `annotations`, opnieuw opgebouwd bij opslaan.
- Paneel 'Deze scène' op basis van `SceneSummary`.
- Reacties bij een blok of bij woorden daarin: plaatsen, antwoorden, oplossen, doorsturen naar een afdeling.
- Rechten: een afdeling mag alleen haar eigen soort markering zetten.

Klaar als

- 'een stapel platen' markeren als rekwisiet zet het in het paneel onder Rekwisieten.
- Dezelfde sleutel markeren in scène 1 en scène 4 geeft één rekwisiet met twee vermeldingen.
- Iemand van techniek kan licht markeren en geen rekwisiet.
- Een open vraag in de tekst telt mee in het paneel.

## Stap 5. Decor en techniek (10 tot 20 uur)

Taken

- Decorelementen beheren en per scène een stand vastleggen.
- `ChangeoverCalculator` en een overzicht van alle wissels.
- Techniekstanden per scène: licht (met ledstrip) en muziek.

Klaar als

- Met de standen uit de specificatie (bar of kast, op de bar, boekenkast) geeft de wissel van scène 7 naar 8 precies die drie regels.
- Een scène verplaatsen in het draaiboek verandert de wissels ervoor en erna, zonder dat er iets is opgeslagen.
- Een element zonder stand in een scène neemt de stand van de vorige scène over en levert geen wissel op.

## Stap 6. Weergaven en pdf (25 tot 40 uur)

Taken

- 'Bekijk als': alles, speler (met keuze van personage en generatie), techniek, decor, rekwisieten.
- Leesweergave op mobiel voor een speler, met eigen regels uitgelicht.
- Zes printdocumenten als HTML-weergave op A4 en als pdf: volledig script met alle notities, spelersscript compact, techniekversie, rekwisieten uitgebreid, rekwisieten compact, decorwissel.
- Pdf's maken uit dezelfde HTML als de printweergave. Zie de open vraag over de techniek.

Klaar als

- Het spelersscript van scène 1 voor Marilou A past met 27 regels op één A4 en toont bovenaan en onderaan voor wie het is.
- Eigen regels zijn ook in zwart-wit te onderscheiden.
- De printpagina's komen overeen met `docs/design/schermafbeeldingen/` 17 tot en met 20 in indeling en inhoud.
- Een rekwisietenpagina heeft één scène per pagina, in beide varianten.

## Stap 7. Revisies (10 tot 20 uur)

Taken

- Revisie vastleggen met samenvatting; momentopname in `revision_blocks`.
- Per blok bijhouden in welke revisie het voor het laatst wijzigde, met het veld kleine wijziging.
- Gewijzigde regels tonen aan een speler, op scherm en als revisienummer in de marge van het spelersscript.
- Twee revisies vergelijken per scène.
- Een oude revisie teruglezen en als pdf downloaden.

Klaar als

- Na revisie 4 ziet Selma dat twee van haar regels in scène 1 zijn gewijzigd.
- Een tikfout herstellen als kleine wijziging levert geen gewijzigde regel op.
- Terugzetten van een hele revisie bestaat niet.

## Stap 8. Plakken (5 tot 10 uur)

Taken

- Plakken uit Word en Google Docs: alinea's, vet, cursief en onderstreept blijven; de rest vervalt.
- Na plakken dezelfde herkenning als bij typen.
- Scènekoppen herkennen ('Scène' plus nummer) en de tekst in scènes splitsen.
- Eén lijst met onbekende sprekers om in één keer toe te wijzen.

Klaar als

- De tekst van een volledig avondvullend script is in één keer te plakken en levert 14 scènes op.
- Wat niet herkend wordt, staat er als vrije tekst. Er is geen tekst verdwenen: het aantal woorden voor en na is gelijk.
- Leg in `docs/` vast welk deel van de sprekers en regieaanwijzingen zonder handwerk goed terechtkwam.

Doe deze proef lokaal met de pdf uit `voorbeelden/`. Commit de tekst niet.

## Stap 9. Opleveren (5 uur)

Taken

- Docker Compose met applicatie, database en queue-worker; `.env.example`.
- Commando voor de eerste beheerder.
- README: installeren, bijwerken, back-up maken.
- De demoproductie als seed.
- Loop alle acceptatiecriteria uit de specificatie na.

Klaar als

- Een lege server met Docker heeft na `docker compose up -d` en één commando een werkende installatie met een beheerder.
- Alle vinkjes onder 'Acceptatiecriteria' in de specificatie zijn aangetoond met een test of een beschreven handmatige proef.

## Wat je niet bouwt

Beschikbaarheid, repetities, oproeplijsten, oefenen met audio, inspreken, looks en grime, taken per afdeling, meldingen, bestanden delen, een desktop-app. De ontwerpen tonen daar schermen van; die zijn er voor de samenhang.
