# Stijlwijziging: van indigo naar warm

Fase 1 en 2 zijn gebouwd in de eerste stijl: lichtgrijs, wit, indigo als accent, Inter. Die stijl vervalt. Dit document beschrijft de nieuwe stijl en hoe je de bestaande code omzet. Het is stap 1 van `docs/fase-3-bouwplan.md` en gaat vóór al het andere werk van fase 3.

Dit document vervangt de sectie 'Look en feel' in `docs/fase-1-specificatie.md`. Vervang die sectie door één regel die hiernaar verwijst.

De indeling van de schermen verandert niet. Het gaat om kleur, contouren, hoeken, lettertypes en de rol van kleur.

## De stijl in acht regels

1. Een crème achtergrond met beige vlakken. Geen wit op lichtgrijs.
2. Donkere contouren van 1,5 pixel om kaarten, knoppen en invoervelden. Scheidingslijnen binnen een kaart blijven licht en 1 pixel.
3. Leigrijs is voor wat actief of gekozen is: navigatie, tab, filter, het gekozen deel van een keuzebalk.
4. Groen is voor de hoofdactie van een scherm, voor voortgang en voor een schakelaar die aan staat. Per scherm hoogstens één groene knop.
5. De hoofdknop heeft een harde schaduw van 2 pixels eronder, zonder vervaging. Andere knoppen niet.
6. Paginatitels en de naam van de tool staan in Fraunces, gewicht 600. Al het andere in Figtree.
7. Hoeken zijn strak: 6 pixels. Alleen filters, soortkeuzes en de knoppen in de werkbalk zijn pilvormig.
8. Rood is voor wat niet kan of niet klopt. Kleur in de tekst van het script blijft voorbehouden aan de markeringen.

Donker is geen omgekeerde versie van licht: warm bijna-zwart, crème tekst, grijsbeige contouren. Alle waarden staan in `docs/design/tokens.css`.

## Tokens: oud naar nieuw

Het bestand `docs/design/tokens.css` is vervangen. De meeste namen zijn gelijk gebleven en hebben alleen een andere waarde. Deze zijn hernoemd, gesplitst of nieuw.

| Oud | Nieuw | Opmerking |
| --- | --- | --- |
| `--color-border` | `--color-line` | Contouren om kaarten, knoppen en velden. Dikte via `--border-width`. |
| `--color-border-strong` | `--color-line` | Vervalt als apart token |
| `--color-soft` | `--color-soft` | Ongewijzigde rol: scheidingslijnen binnen een kaart, lege balken |
| `--color-accent` | `--color-slate` of `--color-green` | Gesplitst, zie de tabel hieronder |
| `--color-on-accent` | `--color-on-slate` of `--color-on-green` | Volgt de keuze hierboven |
| `--color-on-accent-muted` | `--color-on-slate` met 80% dekking | Vervalt als apart token |
| `--color-tint` | `--color-tint` | Was indigo-tint, is nu groen-tint |
| geen | `--color-paper` | De documentpagina in de editor |
| geen | `--color-green-bright` | Voortgang en de rand van een geselecteerde kaart |
| geen | `--color-green-text` | Groene tekst op de tint, zoals het label 'Vrijgegeven' |
| geen | `--color-negative` | Gevuld rood, zoals de gekozen knop 'Niet' |
| geen | `--color-shadow`, `--shadow-button`, `--shadow-page` | Harde schaduwen |
| geen | `--border-width`, `--border-width-selected` | 1,5 en 2 pixels |
| `--font-sans` (Inter) | `--font-sans` (Figtree) | |
| geen | `--font-serif` (Fraunces) | Paginatitels en de naam van de tool |
| `--radius-md` 10px | `--radius-md` 6px | |
| `--radius-lg` 12px | `--radius-lg` 8px | |
| `--radius-sm` 8px | `--radius-sm` 5px | |
| `--radius-page` 2px | `--radius-page` 3px | |

## Waar het accent heen gaat

Dit is het enige deel dat niet met zoeken en vervangen kan. Elke plek waar `--color-accent` stond, krijgt leigrijs of groen op basis van zijn rol.

| Element | Nieuw | Voorbeeld |
| --- | --- | --- |
| Actief item in de zijbalk | Leigrijs | 'Planning' |
| Streep boven of onder de actieve tab | Leigrijs | Tabbalk op mobiel, tabs onder Planning |
| Gekozen filter of soortkeuze (pil) | Leigrijs | 'Generatie A', 'Generale' |
| Gekozen deel van een keuzebalk | Leigrijs | 'Tegenspeler', 'Deze scène', tempo |
| Actieve knop in de werkbalk van de editor | Leigrijs | 'Rekwisiet' terwijl tekst is geselecteerd |
| Gekozen kolomkop in een tabel | Leigrijs | 'Di 10 nov' in het beschikbaarheidsoverzicht |
| Uitgelichte kaart met eigen achtergrond | Leigrijs | 'Volgende repetitie' op mobiel |
| Profielrondjes | Leigrijs | Wie er in de editor zit |
| Ronde afspeelknop in een lijst | Leigrijs | Stemmen beluisteren, opnames van de regie |
| Hoofdknop van het scherm | Groen, met contour en schaduw | 'Delen', 'Vrijgeven', 'Bevestig mijn beschikbaarheid' |
| Grote ronde knop op het oefenscherm | Groen, met contour en schaduw | Pauze en afspelen |
| Gekozen antwoord 'Kan' | Groen | Beschikbaarheid |
| Gekozen antwoord 'Misschien' | Leigrijs | Beschikbaarheid |
| Gekozen antwoord 'Niet' | `--color-negative` | Beschikbaarheid |
| Voortgangsbalk, gevuld deel | `--color-green-bright` | Dashboard, tijdlijn, inspreken |
| Schakelaar die aan staat | `--color-green-bright` | Meldingen |
| Rand van een geselecteerde of actieve kaart | `--color-green-bright`, 2 pixels | De regel die nu speelt, het eigen tijdslot |
| Geluidsgolf bij een opname | `--color-green-bright` | Inspreken |
| Eigen regel, actieve regel in het draaiboek | `--color-tint` | Ongewijzigde rol, nieuwe kleur |
| Positief label | `--color-tint` met `--color-green-text` | 'Vrijgegeven', 'Compleet', 'Op schema' |
| Gekozen groep bij 'wie mag intekenen' | `--color-tint`, rand `--color-green-bright`, tekst `--color-green-text` | Nieuwe afspraak: bouwdag |

Bij het omzetten gekozen:

- Het vlak van de hoofdknop (`--color-green`) is donkerder dan in het ontwerp: `#0B7F60` in licht en `#0C8364` in donker. Met de groene kleur van de balken haalt de tekst op de knop geen 4,5:1.
- Een gekozen antwoord 'Kan' is een keuze en telt niet als hoofdknop. Datzelfde geldt voor 'Ik kom' op de eigen afspraak.
- Een onbekende spreker heeft een gestippelde lijn in de tekstkleur.
- Op het scherm Muziek is 'Uploaden' een gewone knop met een contour, omdat er meer onder elkaar staan.
- Een geselecteerde kaart met een groene rand houdt ook in een lijst zijn eigen vlak; de tint is voor eigen regels en de actieve regel.

Twijfel je over een plek die hier niet staat, gebruik dan deze vraag: laat het zien waar je bent of wat je hebt gekozen, dan is het leigrijs. Zet het iets in gang of toont het voortgang, dan is het groen.

Als een scherm na het omzetten twee groene knoppen heeft, is één ervan geen hoofdactie. Maak die een gewone knop met een contour.

## Logo

Boven het menu en op de inlogschermen staan het icoon (`public/favicon.svg`) en de naam van de installatie. Een naam van twee aaneengeschreven woorden krijgt de twee kleuren van het logo: het eerste deel in Fraunces, het tweede in Figtree en `--color-green-text`. De naam is tekst en geen afbeelding, omdat hij uit `APP_NAME` komt en ook in donker leesbaar moet zijn. De iconen voor het beginscherm staan op de crème achtergrond.

## Lettertypes

Lever Figtree (400, 500, 600, 700) en Fraunces (600) mee in de repository als woff2 en laad ze met `@font-face`. Er gaat geen verzoek naar Google Fonts of een andere derde partij. Beide lettertypes vallen onder de SIL Open Font License; neem de licentietekst op naast de bestanden.

Printpagina's blijven in Inter en zwart-wit; alleen de drie scripts hebben de kleuren van de markeringen (`--print-mark-*`). Lever Inter daarvoor mee als dat nog niet zo is.

## Controleren

Na het omzetten moet dit kloppen. Gebruik de schermafbeeldingen in `docs/design/schermafbeeldingen/` als vergelijking.

- Nergens in de code staat nog een hex-kleur uit de oude set: `#4F46E5`, `#F5F6F8`, `#DCDFE5`, `#565B66`, `#15171C`, `#E7E8FC`, `#C7D2FE`.
- Nergens staat nog `--color-accent`, `--color-border` of `--color-on-accent`.
- Geen scherm heeft meer dan één groene knop.
- Elk scherm van fase 1 en 2 is in licht en in donker bekeken.
- Tekst haalt 4,5:1 contrast in beide modi. Let in donker op kleine labels en op de schakelaar die uit staat.
- De printpagina's zijn ongewijzigd.
- Alle bestaande tests zijn groen. De omzetting verandert geen gedrag.
