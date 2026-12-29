# PlayScript: groot scherm

28 december 2026 · Leon · uitbreiding op fase 5

## Samenvatting

Een schrijversgroep zit samen in een zaal met een groot scherm. Daarop staan het ideeënbord en het scèneplan. Iedereen voert kaartjes in op de eigen telefoon en ziet ze even later groot in beeld.

Het scherm wordt gekoppeld met een QR-code. Daarna is de telefoon van iedere schrijver ook de afstandsbediening: wisselen, bladeren, een kaart uitlichten en het beeld verbergen.

Op het scherm logt niemand in. Het toont één productie en kan aan het bord en het plan niets veranderen.

De handleiding staat in de [wiki](https://github.com/leondegraaff/playscript/wiki/Groot-scherm). De klikbare schets staat in `docs/design/fase-5/groot-scherm.html`.

## Afbakening

| Onderdeel | In deze uitbreiding |
| --- | --- |
| Ideeën, scèneplan en personages per scène op een groot scherm | Ja |
| Koppelen met een QR-code of een korte code | Ja |
| De telefoon als afstandsbediening, voor elke schrijver | Ja |
| Een kaart schermvullend uitlichten | Ja |
| Een laptop die aan het scherm hangt, zonder te koppelen | Ja |
| Meer schermen tegelijk | Ja |
| Kaarten verslepen op een touchscreen | Nee, later |
| Meedoen zonder account | Nee |
| Het script tonen tijdens een lezing | Nee, later |
| Het scherm voor spelers of afdelingen, zoals een rooster in de foyer | Nee |

## Koppelen

Op het scherm open je `/scherm`. Dat adres is voor iedereen gelijk en te bewaren als startpagina. Er staan een QR-code en een code van vier tekens. In de code zitten geen tekens die op elkaar lijken, zoals 0 en O. De code geldt tien minuten. Daarna staat er vanzelf een nieuwe.

1. De schrijver scant de QR-code.
2. De telefoon toont dezelfde code, de productie en de knop 'Toon op dit scherm'. Wie bij meer producties schrijft, kiest er een. De laatst gebruikte staat voor.
3. Het scherm springt naar het ideeënbord en de telefoon naar de afstandsbediening.

Wie nog niet is ingelogd, logt eerst in en komt daarna op dezelfde plek uit. Alleen openen koppelt nog niets, daar is de knop voor nodig.

### Zonder QR-code

Op een iPhone deelt PlayScript als app op het beginscherm zijn inlog niet met de browser. Wie met de camera scant, moet dan opnieuw inloggen. Daarom is de code ook in te typen in PlayScript zelf, onder 'Groot scherm'.

Op een laptop is koppelen niet nodig. 'Toon in dit venster' opent het scherm in een nieuw venster, meteen gekoppeld aan de productie waarin je werkt. Een telefoon kan het daarna overnemen.

### Waar het staat

Bij Ideeën en Scèneplan staat een knop 'Groot scherm'. Die opent de afstandsbediening als er een scherm is gekoppeld. Is dat er niet, dan staan er het veld voor de code en 'Toon in dit venster'.

## Op het scherm

Er zijn drie weergaven: Ideeën, Scèneplan en Personages. Bovenaan staan de titel van het stuk, de naam van de weergave en, als er meer bladen zijn, het blad.

Het scherm heeft geen menu en geen scrollbalk. De inhoud wordt ingedeeld op een vast vlak van 1920 bij 1080 en als geheel vergroot of verkleind. Zo is de indeling op elk scherm gelijk. De kleinste letter is op dat vlak 24 pixels hoog. Een scherm met een andere verhouding krijgt randen.

| Weergave | Wat er op een blad past |
| --- | --- |
| Ideeën | Vier kolommen. Een stapel die niet past, loopt door in de volgende kolom: 'Nieuw (vervolg)'. |
| Scèneplan | Acht kaarten, in de volgorde van het stuk, met titel, kern, plek, personages en duur. Geplande scènes hebben een gestreepte rand. |
| Personages | De tabel uit het scèneplan, met negen scènes en tien personages. De namen blijven op elk blad staan. |

Verder geldt:

- 'Niet nu' komt nooit op het scherm.
- Een lege stapel staat er wel, zodat de groep ziet dat hij er is.
- Een kaartje met veel tekst wordt op het bord na acht regels afgekapt. Op een scènekaart geldt dat na vier regels van de kern, of drie als er muziek onder staat. Uitgelicht is het helemaal te lezen.
- Bij het scèneplan staat bovenaan de verwachte duur van het stuk. Een muzieknummer staat als regel onder de scène waar het na komt.
- Een nieuw kaartje heeft vijf seconden een groene rand. Het scherm bladert er niet uit zichzelf naartoe.
- Het scherm valt niet in slaap zolang het gekoppeld is, als de browser dat toestaat.
- Valt de verbinding weg, dan blijft het laatste beeld staan en verschijnt 'Geen verbinding'.

### Bediening aan het scherm zelf

Voor een laptop zonder telefoon in de buurt werken de pijltjestoetsen om te bladeren en 1, 2 en 3 voor de weergaven. Bij het bewegen van de muis verschijnt één knop: 'Volledig scherm'.

## Op de telefoon

- **Weergave** kiezen: Ideeën, Scèneplan of Personages.
- **Bladeren**, als er meer dan één blad is.
- **Nieuw idee** typen, met een knop voor een foto. Dit is hetzelfde veld als op het bord.
- **Uitlichten**: tik op een kaart in de lijst en hij staat schermvullend in beeld. Bij een idee staan de foto en de reacties erbij. Bij een scène staan er de kern, plek, personages en duur. Past het niet op één blad, dan blader je erdoorheen. Nog een keer tikken, of 'Terug naar overzicht', brengt het blad terug.
- **Donker** of licht, los van de instelling van de telefoon.
- **Verbergen**: het scherm wordt zwart tot iemand het weer aanzet.
- **Stoppen**: staat onderaan, bij de naam van het scherm. De koppeling vervalt en het scherm toont weer een QR-code.

Elke schrijver, de regie en de beheerder kunnen het scherm bedienen. Doen twee mensen dat tegelijk, dan geldt de laatste. Ieders telefoon laat zien wat er op het scherm staat.

Het gewone bord en plan werken intussen door. Wie een kaartje versleept op de laptop, ziet dat ook op het grote scherm.

Is een uitgelichte kaart verwijderd of naar 'Niet nu' verplaatst, dan gaat het scherm terug naar het overzicht.

### Meer schermen

Elk scherm heeft zijn eigen koppeling en zijn eigen stand. Zijn er twee of meer, dan staat de code klein in de hoek van elk scherm en kies je op de telefoon welke je bedient. Bij elk scherm staat wie het koppelde en wanneer.

## Rechten en veiligheid

| Handeling | Beheerder | Regie | Schrijver | Afdeling | Speler |
| --- | --- | --- | --- | --- | --- |
| Scherm koppelen, bedienen, stoppen | Ja | Ja | Ja | Nee | Nee |

Dit volgt het bestaande recht om het plan te zien. Bij een afgesloten productie werkt het scherm nog, maar is het veld voor een nieuw idee weg.

- **Het scherm heeft geen account.** Het krijgt een eigen sleutel in een cookie die scripts niet kunnen lezen. Met die sleutel is alleen de getoonde inhoud op te vragen en de stand van dat ene scherm te wijzigen. In de database staat alleen een hash.
- **De code geeft geen toegang.** Wie hem afleest of raadt, kan hooguit zijn eigen productie op dat scherm zetten.
- **Een koppeling is tijdelijk.** Hij eindigt na twaalf uur, bij Stoppen, en zodra degene die koppelde geen schrijver meer is of de productie verlaat. Dat wordt bij elk verzoek nagegaan.
- **Uitloggen op de telefoon stopt het scherm niet.** Anders valt het beeld weg als één iemand eerder naar huis gaat. Stoppen kan iedere schrijver.
- **Verborgen is ook echt weg.** De server stuurt dan geen inhoud naar het scherm. Aan het scherm zelf is het niet weer aan te zetten.
- **Foto's blijven afgeschermd.** Het scherm krijgt een eigen adres voor foto's. Dat werkt alleen met de sleutel, voor een idee van deze productie dat op het bord ligt, en niet als het scherm is verborgen.
- **Het scherm bewaart niets.** De antwoorden mogen niet in de cache en gaan niet mee in het offline-pakket.
- **De pagina van het scherm bevat geen gegevens van een gebruiker,** ook niet als iemand in die browser is ingelogd.

Eén risico blijft: iemand kan een schrijver een QR-code sturen van een scherm dat ergens anders staat. Daarom staan de code en de productie op de telefoon voordat er iets gekoppeld wordt, en ziet elke schrijver onder 'Groot scherm' welke schermen meekijken.

## Regels

Deze staan als regel 41 en 42 in `CLAUDE.md`:

1. **Een scherm is geen gebruiker.** Het heeft een eigen sleutel, ziet alleen het bord en het plan van één productie, en wijzigt alleen zijn eigen stand.
2. **Wie het plan niet mag zien, kan het ook niet laten zien.** Een koppeling leunt bij elk verzoek op het recht van degene die koppelde.

## Datamodel

Eén nieuwe tabel. Bestaande tabellen veranderen niet.

| Tabel | Kolommen |
| --- | --- |
| `displays` | `production_id`, `linked_by` (lid), `token_hash` (uniek), `code`, `view` (`ideas`, `plan`, `cast`), `page`, `focus_id` (nullable), `focus_page`, `page_count`, `is_dark`, `hidden_at` (nullable), `expires_at` |

- Verdwijnt de productie of het lid, dan verdwijnt de koppeling mee.
- Een scherm dat nog wacht, staat niet in de database. De code staat tien minuten in de cache, net als een inloglink. Zo laat een bezoek aan `/scherm` geen rijen achter.
- De code blijft na het koppelen bewaard als naam van het scherm. Als sleutel telt hij dan niet meer.
- `focus_id` is een idee of een scène, afhankelijk van de weergave. `focus_page` telt apart, zodat het overzicht na het uitlichten op hetzelfde blad staat.
- `page_count` meldt het scherm zelf, want alleen daar is te meten wat er op een blad past.
- Verlopen koppelingen worden dagelijks opgeruimd. Tot die tijd werken ze ook niet meer.

### Inhoud

De inhoud komt uit `IdeaBoard` en `ScenePlan`, zodat scherm en app nooit iets anders tonen. `IdeaBoard` krijgt een vorm zonder lid erbij: zonder rechten, zonder 'Niet nu'.

### Verversen

Het scherm vraagt elke twee seconden zijn stand op. Dat is één kleine rij. Bij een andere stand haalt het meteen de inhoud. Verandert er niets, dan haalt het de ideeën elke vijf seconden op en het plan elke tien, want dat rekent zwaarder. Een server voor websockets is daarmee niet nodig, en de installatie blijft zoals hij is.

### QR-code

De server tekent de QR-code als SVG met `bacon/bacon-qr-code`. Dat pakket zit al in PlayScript, voor het inloggen in twee stappen, en komt nu ook zelf in `composer.json`. Het adres komt uit `APP_URL`. De code is altijd zwart op wit, ook in donker.

### Namen

| Nederlands | In code |
| --- | --- |
| groot scherm | `Display` |
| koppelen | link |
| afstandsbediening | remote |
| uitlichten | `focus` |
| verbergen | `hidden_at` |
| blad | page |

## Welke schermen

PlayScript gebruikt opmaak die een recente browser vraagt: Chrome 111, Safari 16.4 of Firefox 128, of nieuwer. De ingebouwde browser van een tv is vaak ouder, ook bij tv's van een paar jaar oud. Zo'n browser krijgt op `/scherm` de melding 'Deze browser is te oud' in plaats van een kapotte pagina.

Een laptop, mini-pc of een ander kastje met een gewone, actuele browser aan de hdmi-ingang werkt altijd. Dat staat in de handleiding en niet in de interface.

## Bouwstappen

| Stap | Wat | Klaar als |
| --- | --- | --- |
| 1 | Koppelen: `/scherm`, QR-code, code intypen, bevestigen, verlopen, stoppen | Een telefoon koppelt een scherm, en zonder koppeling geeft het scherm niets prijs |
| 2 | Ideeën op het scherm, met de afstandsbediening: weergave, bladeren, nieuw idee | Een idee van een andere telefoon staat binnen acht seconden in beeld |
| 3 | Scèneplan en Personages op het scherm, met bladen | Een stuk van twintig scènes en vijftien personages is helemaal door te bladeren |
| 4 | Uitlichten, donker, verbergen, toetsen, 'Toon in dit venster' en meer schermen | Na Verbergen staat er niets van het plan meer in het antwoord van de server |
| 5 | Oude browsers, documentatie en een proef op het echte scherm | De proef in de vergaderzaal is gedaan |

## Acceptatiecriteria

- [x] Scannen, bevestigen en het bord in beeld lukt zonder iets te typen, als je op de telefoon bent ingelogd.
- [x] Hetzelfde lukt met de code, vanuit de app op het beginscherm van een iPhone.
- [x] Een verlopen code koppelt niets, en het scherm toont dan al een nieuwe.
- [x] Een speler en een afdelingshoofd kunnen geen scherm koppelen of bedienen, ook niet met een directe URL.
- [x] Een idee van een andere telefoon staat binnen acht seconden in beeld, met een groene rand.
- [x] Wisselen en bladeren op de telefoon is binnen drie seconden op het scherm te zien.
- [x] Een kaartje in 'Niet nu' komt niet op het scherm en niet in het antwoord van de server.
- [x] Na Verbergen bevat het antwoord van de server geen inhoud, en geeft het adres van een foto 'niet gevonden'.
- [x] Verliest degene die koppelde zijn schrijfrecht, dan toont het scherm binnen drie seconden weer een QR-code.
- [x] Met de sleutel van het scherm is geen enkele andere pagina van de productie te openen.
- [x] Twee schermen tonen tegelijk iets anders.
- [x] Geen kaart valt buiten het blad, ook niet met een idee van vijfduizend tekens of een lange titel.
- [x] De afstandsbediening werkt met het toetsenbord en op een scherm van 375 pixels breed, in licht en donker.
- [x] De letters zijn achter in de zaal te lezen.

## Open vragen

| Vraag | Voorstel |
| --- | --- |
| Welk scherm hangt er in de vergaderzaal, en hangt er een computer aan? | Nog te beantwoorden. Het bepaalt alleen de proef in stap 5, bouwen kan eerder. |
| Hoe lang geldt een koppeling? | Twaalf uur. Dat dekt een schrijfdag en is de volgende ochtend voorbij. |
| Mag een afdelingshoofd meekijken op het scherm? | Wie in de zaal zit, ziet het scherm. Koppelen kan een afdelingshoofd niet. |
| Moet het scherm vanzelf naar een nieuw idee bladeren? | Nee. Dat stoort als de groep net iets bespreekt. |
