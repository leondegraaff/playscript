# Ontwerpen

De ontwerpen zijn een concept. Indeling, kleuren en de inhoud van de voorbeelden zijn leidend. Exacte maten mogen bij het bouwen wijken.

Deze map bevat de ontwerpen van alle fases en vervangt de eerdere versie in haar geheel. Fase 4 voegt zestien schermen toe. De bestanden in `html/` van eerdere fases zijn op twee punten bijgewerkt: de tool heet nu PlayScript, en in de navigatie heet 'Taken' nu 'Afdelingen'. De schermafbeeldingen 01 tot en met 21 zijn niet opnieuw gemaakt en tonen op die twee punten nog de oude tekst.

## Wat hier staat

| Map of bestand | Inhoud |
| --- | --- |
| `tokens.css` | Kleuren, contouren, radii, lettertypes en maten voor licht, donker en print. Dit is de bron voor de styling. |
| `schermafbeeldingen/` | Zevenentwintig afbeeldingen van alle ontwerpen. 22 tot en met 27 zijn van fase 4. Begin hier. Boven elk scherm staat de naam van het bronbestand. |
| `html/` | De bronbestanden uit het ontwerpprogramma, één per scherm. |
| `aanmelden-rolverdeling/` | Schetsen van het aanmelden via een groepslink en de rolverdeling. Nog een voorstel. |
| `vaste-taken/` | Schetsen van taken die elk jaar terugkomen en de opruimlijst, uitgewerkt in `docs/vaste-taken-specificatie.md`. |
| `inventaris/` | Schetsen van de inventaris: spullen, plekken met contactpersoon, kiezen vanuit Rekwisieten en de telefoon, uitgewerkt in `docs/inventaris-specificatie.md`. Ook labels, scannen en uitlenen (`labels.html`, `scannen.html`, `uitgeleend.html`). |
| `personages/` | Schetsen van het personagedossier en de relaties, uitgewerkt in `docs/personagedossier-specificatie.md`. Begin bij `dossiers.html`. |
| `fase-5/` | Schetsen van het ideeënbord, het scèneplan en het grote scherm. Open de html-bestanden in een browser. Wat je invult, wordt niet bewaard. |

`schermafbeeldingen/` en `html/` staan niet in de repository. Ze tonen andere namen dan de specificaties; daar zijn alle namen verzonnen.

## De stijl

De interface moet er niet uitzien als een standaard webapplicatie. Dit zijn de kenmerken, in volgorde van belang.

1. Een crème achtergrond met beige vlakken. Geen wit op lichtgrijs.
2. Donkere contouren van 1,5 pixel om kaarten, knoppen en invoervelden. Die geven het getekende, tastbare karakter. Scheidingslijnen binnen een kaart zijn licht en dun.
3. Twee kleuren met een vaste rol. Leigrijs is voor wat actief of gekozen is: navigatie, tab, filter, het gekozen deel van een keuzebalk. Groen is voor de hoofdactie van een scherm, voor voortgang en voor een schakelaar die aan staat. Per scherm is er hoogstens één groene knop.
4. De hoofdknop heeft een harde schaduw van 2 pixels eronder, zonder vervaging. Andere knoppen niet.
5. Paginatitels en de naam van de tool staan in een schreefletter (Fraunces, gewicht 600). Al het andere in Figtree.
6. Hoeken zijn strak: 6 pixels. Alleen filters en de knoppen in de werkbalk zijn pilvormig.
7. Rood is voor wat niet kan of niet klopt: kan niet, afgemeld, niet compleet, loopt achter.
8. Kleur in de tekst van het script is voorbehouden aan de markeringen.

Donker is geen omgekeerde versie van licht. De achtergrond is warm bijna-zwart, de tekst crème, en de contouren zijn grijsbeige zodat ze niet gaan gloeien. De waarden staan in `tokens.css`.

Host de lettertypes zelf. De tool draait op een eigen server en moet zonder verzoeken naar een derde partij laden, en later ook offline werken.

## De bestanden in `html/`

Elk `.dc.html`-bestand is één scherm. De opmaak staat als inline `style` op de elementen, met de kleuren uit `tokens.css` als hex-waarden. Lees ze om een afstand, lettergrootte of volgorde op te zoeken.

Twee dingen om te weten:

- De bestanden openen niet los in een browser. Ze verwijzen naar een `support.js` van het ontwerpprogramma dat hier niet bij zit. Gebruik de schermafbeeldingen om te zien hoe het eruitziet.
- Neem de markup niet over. Het is een tekening in HTML, zonder componenten, zonder toestand en met vaste voorbeeldtekst. Bouw de schermen op uit eigen React-componenten.

De printpagina's (`Print*.dc.html`) zijn getekend in zwart-wit, in Inter; de scripts kregen later de kleuren van de markeringen, zie 'Weergaven en print' in de specificatie van fase 1. Ze hebben de vaste maat van A4 op 96 dpi: 794 bij 1123 pixels.

## Overzicht van de schermen

De laatste kolom is het nummer van de schermafbeelding waarop het scherm staat.

| Bestand | Scherm | Fase | Afbeelding |
| --- | --- | --- | --- |
| `Editor.dc.html` | Desktop, scripteditor met reacties | 1 | 01 |
| `EditorSchets.dc.html` | Editor, stadium schetsen | 1 | 05 |
| `EditorUitschrijven.dc.html` | Editor, stadium uitschrijven, met het venster voor een onbekende spreker | 1 | 05 |
| `EditorVerwerken.dc.html` | Editor, stadium verwerken, met markeringen en het paneel Deze scène | 1 | 06 |
| `Main.dc.html` | Desktop, dashboard voor de regie | 1 voor script en revisie, rest later | 01 |
| `MobielHome.dc.html` | Mobiel, start voor een speler | 1 voor het scriptdeel | 02 |
| `MobielScript.dc.html` | Mobiel, mijn script en oefenen | 1 voor lezen, 3 voor oefenen | 02 |
| `PrintScriptSpeler.dc.html` | Print, spelersscript compact | 1 | 17 |
| `PrintScriptTechniek.dc.html` | Print, techniekversie | 1 | 18 |
| `PrintRekwisieten.dc.html` | Print, rekwisieten uitgebreid, per scène | 1 | 19 |
| `PrintRekwisietenCompact.dc.html` | Print, rekwisieten compact, per scène | 1 | 20 |
| `PrintDecorwissels.dc.html` | Print, decorwissel, per wissel | 1 | 19 |
| `Rooster.dc.html` | Desktop, rooster met alle afspraken | 2 | 09 |
| `Tijdlijn.dc.html` | Desktop, tijdlijn van de productie | 2 | 12 |
| `Planning.dc.html` | Desktop, beschikbaarheid en scènes inplannen | 2 | 11 |
| `Afmelding.dc.html` | Desktop, afmelding met gevolgen | 2 | 10 |
| `AfspraakRepetitie.dc.html` | Desktop, nieuwe afspraak: repetitie | 2 | 12 |
| `AfspraakNieuw.dc.html` | Desktop, nieuwe afspraak: generale (ook voor doorloop en voorstelling) | 2 | 09 |
| `AfspraakBouwdag.dc.html` | Desktop, nieuwe afspraak: bouwdag | 2 | 13 |
| `AfspraakPassen.dc.html` | Desktop, nieuwe afspraak: passen | 2 | 13 |
| `MobielBeschikbaarheid.dc.html` | Mobiel, beschikbaarheid opgeven | 2 | 03 |
| `MobielRooster.dc.html` | Mobiel, mijn rooster | 2 | 10 |
| `MobielIntekenen.dc.html` | Mobiel, intekenen voor een bouwdag | 2 | 10 |
| `MobielPassen.dc.html` | Mobiel, tijdslot kiezen | 2 | 11 |
| `MobielMeldingen.dc.html` | Mobiel, meldingsvoorkeuren | 2 | 11 |
| `PrintOproeplijst.dc.html` | Print, oproeplijst repetitie | 2 | 18 |
| `PrintOproepVoorstelling.dc.html` | Print, oproeplijst voorstelling | 2 | 21 |
| `MobielInspreken.dc.html` | Mobiel, een regel inspreken | 3 | 03 |
| `MobielOefenLuisteren.dc.html` | Mobiel, oefenen: luisteren | 3 | 14 |
| `MobielOefenWachtwoord.dc.html` | Mobiel, oefenen: wachtwoord | 3 | 14 |
| `MobielOefenInstellingen.dc.html` | Mobiel, instellingen voor oefenen | 3 | 14 |
| `MobielInspreekOverzicht.dc.html` | Mobiel, inspreken: overzicht | 3 | 14 |
| `MobielVoortgang.dc.html` | Mobiel, mijn voortgang | 3 | 15 |
| `MobielOffline.dc.html` | Mobiel, offline oefenen | 3 | 15 |
| `Audio.dc.html` | Desktop, opnames beluisteren en afkeuren | 3 | 15 |
| `AudioOefenen.dc.html` | Desktop, wie heeft geoefend | 3 | 16 |
| `AudioMuziek.dc.html` | Desktop, opnames van de band | 3 | 16 |
| `Afdelingen.dc.html` | Desktop, overzicht van de afdelingen | 4 | 22 |
| `Kostuum.dc.html` | Desktop, looks per personage met één look uitgewerkt | 4 | 22 |
| `Kleedwissels.dc.html` | Desktop, kleedwissels met tijd en hulp | 4 | 23 |
| `Grime.dc.html` | Desktop, grimevolgorde voor een voorstelling | 4 | 23 |
| `Rekwisieten.dc.html` | Desktop, rekwisieten met eigenaar, status en kosten | 4 | 24 |
| `Decor.dc.html` | Desktop, decorstukken en de stand per scène | 4 | 24 |
| `Techniek.dc.html` | Desktop, cuelijst voor licht en geluid | 4 | 25 |
| `Taken.dc.html` | Desktop, takenbord met kosten per afdeling | 4 | 25 |
| `MobielTaken.dc.html` | Mobiel, mijn taken | 4 | 26 |
| `MobielLook.dc.html` | Mobiel, één look met onderdelen | 4 | 26 |
| `MobielGrime.dc.html` | Mobiel, grimevolgorde | 4 | 26 |
| `MobielRekwisieten.dc.html` | Mobiel, rekwisieten afvinken | 4 | 26 |
| `MobielLooks.dc.html` | Mobiel, mijn looks als lijst | 4 | 03 |
| `PrintGrimelijst.dc.html` | Print, grime en kleding per speler | 4 | 20 |
| `Bestanden.dc.html`, `MobielBestanden.dc.html` | Bestanden delen | Nog niet ingepland | 04 |
| `DonkerEditor.dc.html` | Donker, scripteditor | 1 | 06 |
| `DonkerDashboard.dc.html` | Donker, dashboard | 1 | 07 |
| `DonkerRooster.dc.html` | Donker, rooster | 2 | 07 |
| `DonkerMobielScript.dc.html` | Donker, mobiel oefenen | 1 voor lezen | 08 |
| `DonkerMobielBeschikbaarheid.dc.html` | Donker, mobiel beschikbaarheid | 2 | 08 |
| `DonkerMobielRooster.dc.html` | Donker, mobiel mijn rooster | 2 | 08 |
| `DonkerMobielLooks.dc.html` | Donker, mobiel mijn looks | 4 | 08 |
| `DonkerGrime.dc.html` | Donker, grimevolgorde | 4 | 27 |
| `DonkerTechniek.dc.html` | Donker, cuelijst | 4 | 27 |
| `DonkerMobielGrime.dc.html` | Donker, mobiel grimevolgorde | 4 | 27 |
| `DonkerMobielRekwisieten.dc.html` | Donker, mobiel rekwisieten afvinken | 4 | 27 |

In fase 1 toont het dashboard alleen wat fase 1 kent: de revisie, de status van scènes, open vragen en onbekende sprekers. Laat kaarten voor repetities, beschikbaarheid en taken per afdeling weg in plaats van ze leeg te tonen.

Elf schermen zijn ook in donker getekend. De andere volgen uit de tokens.

## Wat de ontwerpen vastleggen

- De editor lijkt op een documenteditor: menubalk en werkbalk boven, draaiboek links, de tekst als pagina in het midden, een paneel rechts met de tabs Reacties en Deze scène. De pagina is lichter dan de achtergrond en heeft een harde schaduw.
- Elke markering heeft naast een kleur een eigen vorm: decor een dubbele onderstreping, licht een dikke, geluid een golflijn, muziek een lijn boven en onder, alle vier met een pictogram ervoor.
- Dialoog staat in twee kolommen: een smalle kolom met de naam, daarnaast de tekst.
- De actieve keuze in de navigatie is een gevuld vlak in leigrijs.
- Op mobiel staat de navigatie onderaan als tabbalk, met een streep in leigrijs boven de actieve tab. Voor spelers staat daar vanaf stap 4 van fase 3 'Oefenen'; 'Personages' staat dan onder 'Meer'.
- Bij beschikbaarheid is de gekozen knop groen voor kan, leigrijs voor misschien en donkerrood voor niet.
- De vier planningsschermen op desktop delen een rij tabs onder de paginatitel: Rooster, Tijdlijn, Beschikbaarheid, Afmeldingen. Open afmeldingen staan als teller op de tab.
- Statuslabels zijn kleine vlakken. Vrijgegeven, compleet en op schema: de groene tint met groene tekst. Concept en nog niet gestart: alleen een contour. Afmelding, niet compleet, kan niet en loopt achter: de negatieve kleuren. Het soort afspraak is een neutraal label met een contour.
- 'Nieuwe afspraak' heeft bovenaan zes pillen voor het soort. Links het formulier, rechts een paneel met wie er op die datum kan.
- De tijdlijn heeft een vaste kolom met namen links en een kolom met de status rechts. Een balk is de groene tint met het gevulde deel in groen. Mijlpalen zijn een stippellijn over alle rijen, vandaag is een doorgetrokken lijn.
- Printpagina's voor rekwisieten, decorwissels en grime zijn één pagina per scène, wissel of speler, met ruimte voor foto's en notities. Geen brede tabellen.
- De acht schermen van Afdelingen delen een rij tabs onder de paginatitel. De paginatitel blijft 'Afdelingen'; de ondertitel hoort bij de tab.
- Een scherm met een lijst en een detail heeft de lijst links en het gekozen ding rechts in een kaart. De gekozen rij heeft de groene tint.
- Statussen van werk zijn dezelfde kleine vlakken als bij de planning. Klaar, gepast, ligt klaar en geprogrammeerd: de groene tint. Bezig, gevonden en besteld: een contour. Gezocht, te doen en open: een contour in gedempte tekst. Te laat en vervallen: de negatieve kleuren.
- Een tijd is een vlak: rood als hij te krap is, een contour als hij net past, de groene tint als hij ruim is.
- Het takenbord heeft drie kolommen op een iets donkerder vlak, met kaarten die dezelfde contour hebben als elke andere kaart.
- De greep om te slepen is drie korte streepjes links in de rij.
- Op mobiel is een vinkje een vierkant van 28 pixels: leeg met een contour, of gevuld in leigrijs met een vink. Wat is afgevinkt, is doorgestreept en gedempt.
- De eigen rij in de grimevolgorde is een gevuld vlak in leigrijs.

## Wat nog niet ontworpen is

- Schermen voor beheer: personages, generaties, bezetting, decorelementen, leden, rondes en klaargezette data, periodes en mijlpalen. Volg de stijl van het dashboard en de bestandenlijst.
- Revisies vergelijken.
- De leesweergave op mobiel zonder de oefenknoppen.
- 'Nieuwe afspraak' voor doorloop en voorstelling. Gebruik de indeling van de generale.
- De e-mails.
- Het klokken van scènes bij een doorloop.
- Het paneel om een rekwisiet, decorstuk, cue of losse taak te bewerken. Volg het paneel van de look op `Kostuum.dc.html`.
- Voorstelling volgen. Ga uit van `DonkerTechniek.dc.html` met grotere regels en de huidige cue als gevuld vlak.
- De prints lookbook, wissellijst, grimevolgorde en cuelijst.
- De kaart voor afdelingen op het dashboard.
- Lege toestanden en foutmeldingen.

In geen enkel scherm staat uitlegtekst. Houd dat zo.
