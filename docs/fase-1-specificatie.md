# PlayScript fase 1: overdracht

26 dec 2026 · @Leon

## Samenvatting

Fase 1 levert een webapplicatie op waarin een productie haar script schrijft en waaruit alle versies van dat script komen: voor spelers, techniek, decor en rekwisieten. Het script staat op één plek. Wie iets wijzigt, wijzigt het voor iedereen.

De tool is open source en bedoeld voor toneel en musicals. Een organisatie installeert hem op een eigen server en geeft schrijvers, regie, crew en spelers toegang. De maat waarop we ontwerpen is een productie met ongeveer 30 spelers en 30 tot 40 crewleden.

Als voorbeeld dient door het hele document een verzonnen productie, het Winterspel 2026, ‘Het oude station’: 14 scènes, 27 spelers, vijf vrienden die elk door vier spelers worden gespeeld in vier generaties (A tot en met D).

De schatting voor fase 1 is 150 tot 250 uur bouwtijd.

## Afbakening

Fase 1 gaat over het script en alles wat er rechtstreeks uit volgt. Planning, oefenen met audio en het werk van de afdelingen komen in latere fases.

| Onderdeel | In fase 1 |
| --- | --- |
| Producties, gebruikers, uitnodigen per link of e-mail | Ja |
| Personages, generaties, spelers, dubbelrollen | Ja |
| Scripteditor met drie stadia | Ja |
| Markeringen: op en af, rekwisiet, decor, licht, geluid, muziek, vraag | Ja |
| Reacties in de kantlijn | Ja |
| Draaiboek: volgorde van scènes, delen en muziek | Ja |
| Decorstand per scène, wissels worden afgeleid | Ja |
| Weergave per rol, op scherm en als PDF | Ja |
| Revisies met zichtbare wijzigingen | Ja |
| Plakken uit Word en Google Docs | Ja |
| Lichte en donkere modus | Ja |
| Installatie met Docker Compose | Ja |
| Script lezen op mobiel | Ja |
| Beschikbaarheid, repetities, oproeplijsten | Nee, fase 2 |
| Oefenen met tegenspeler, inspreken, TTS | Nee, fase 3 |
| Looks, grime, taken per afdeling, meldingen | Nee, fase 4 |
| Bestanden delen | Nee, nog niet ingepland |
| Ideeënbord en scèneplan | Nee, fase 5 |
| Standalone op een pc, film en tv | Nee, fase 6 |

Twee dingen horen bewust niet in de tool. WhatsApp blijft het kanaal voor de groep; de tool levert alleen links en een deelknop. En er wordt niet met meerdere mensen tegelijk in dezelfde alinea getypt: een blok dat iemand bewerkt is voor anderen even vergrendeld.

## Uitgangspunten en stack

De server-installatie heeft voorrang. Standalone op een pc komt later, maar de keuzes hieronder houden die weg open.

| Laag | Keuze | Reden |
| --- | --- | --- |
| Backend | Laravel | Bekend terrein, groot ecosysteem, eenvoudig te hosten |
| Database | MySQL of PostgreSQL op de server, SQLite standalone | Geen database-specifieke SQL gebruiken |
| Frontend | React met TypeScript via Inertia | Eén codebase, geen losse API nodig voor de eigen schermen |
| Editor | Tiptap (ProseMirror) | Eigen bloktypes en markeringen, goed plakgedrag |
| Styling | Tailwind met eigen design tokens | Eigen uiterlijk, licht en donker uit dezelfde tokens |
| Componenten | Headless primitives (Radix of React Aria) | Toegankelijk gedrag zonder kant-en-klaar uiterlijk |
| PDF | Server-side renderen van dezelfde HTML als de printweergave | Scherm en papier blijven gelijk |
| Installatie | Docker Compose | Eén commando voor een organisatie |
| Later standalone | NativePHP | Zelfde code als desktop-app |

Filament wordt niet gebruikt voor schermen die gebruikers zien. De interface moet een eigen omgeving zijn en mag niet op een standaard beheerpaneel lijken.

De interface is Nederlands, met alle teksten in vertaalbestanden zodat Engels later kan.

## Rollen en rechten

Rechten gelden per productie. Iemand kan in de ene productie regie zijn en in de andere speler.

| Rol | Script lezen | Script bewerken | Markeren | Reageren | Revisie vastleggen | Mensen beheren |
| --- | --- | --- | --- | --- | --- | --- |
| Beheerder | Ja | Ja | Ja | Ja | Ja | Ja |
| Regie | Ja | Ja | Ja | Ja | Ja | Ja |
| Schrijver | Ja | Ja | Ja | Ja | Nee | Nee |
| Afdeling (techniek, decor, rekwisieten) | Ja | Nee | Eigen soort | Ja | Nee | Nee |
| Speler | Ja | Nee | Nee | Ja | Nee | Nee |

Een afdeling mag alleen haar eigen soort markering zetten en aanpassen: techniek licht, geluid en muziek, decor de decormarkeringen, rekwisieten de rekwisieten. De gesproken tekst blijft van de schrijvers.

Elke gebruiker heeft een standaardweergave die bij zijn rol hoort, en kan met ‘Bekijk als’ een andere weergave kiezen. Een speler ziet standaard zijn eigen personage en generatie uitgelicht.

## Datamodel

Het model volgt uit een echt script. Ook het Winterspel heeft vijf vrienden die in vier tijdperken door andere spelers worden gespeeld, scènes die uit delen bestaan, en spelers met meerdere bijrollen. Een eenvoudig model van ‘rol heeft speler’ is daarvoor te krap.

| Entiteit | Wat het is | Belangrijkste velden en relaties |
| --- | --- | --- |
| Productie | Eén voorstelling | naam, titel, jaar; heeft leden, personages, scènes |
| Lid | Gebruiker binnen een productie | gebruiker, rol, afdeling |
| Personage | Wie er in het script spreekt | naam (volledig uitgeschreven), roepnamen, soort (hoofdrol, bijrol, groep) |
| Generatie | Een bezetting van de hoofdrollen in één tijdperk | letter (A tot en met D), jaartal of periode, leeftijd |
| Bezetting | Wie een personage speelt | personage, generatie (leeg bij bijrollen), speler |
| Scène | Eenheid in het draaiboek | nummer, titel, jaartal, generaties (één of meer), status, volgorde |
| Deel | Onderdeel van een scène | titel, volgorde, eigen personages |
| Muzieknummer | Nummer van de band tussen of in scènes | titel, plek in het draaiboek |
| Blok | Eén alinea in de tekst | soort (vrije tekst, dialoog, regie, kop), personage bij dialoog, inhoud, volgorde, vergrendeld door |
| Markering | Gemarkeerd stuk tekst in een blok | soort, begin en einde, verwijzing naar een item |
| Rekwisiet | Voorwerp dat op toneel komt | naam, wie het gebruikt, waar het klaarligt, eigenaar, status, notitie, foto |
| Decorelement | Vast onderdeel van het decor | naam, plek |
| Decorstand | Toestand van een element in een scène | element, scène, stand, wie het wisselt |
| Techniekstand | Licht (met ledstrip) en muziek bij aanvang van een scène | scène, soort, naam van de stand |
| Reactie | Opmerking in de kantlijn | blok of markering, schrijver, tekst, opgelost, doorgestuurd naar afdeling |
| Revisie | Vastgelegde versie van het script | nummer, datum, door wie, samenvatting |

Een paar regels die het model moet afdwingen:

- Een speler kan meerdere personages spelen. In het Winterspel speelt Ruth Aleid, Loes en Annabel.
- Een scène kan meer dan één generatie hebben. Scène 13 heeft generatie A en C tegelijk op toneel.
- Een personage heeft roepnamen: Cas hoort bij Cassander, Snoes bij Aleid. Roepnamen worden alleen gebruikt om een spreker te herkennen. De gesproken tekst wordt nooit aangepast.
- Een wissel wordt niet opgeslagen. Hij is het verschil tussen de decorstand van twee opeenvolgende scènes.
- Een rekwisietenlijst wordt niet apart bijgehouden. Hij is de verzameling rekwisietmarkeringen per scène.

## Editor

De editor moet in het begin minstens zo makkelijk werken als Word. Een schrijver typt een scène uit als gewone tekst en hoeft niet voor elke regel een blok te kiezen. Structuur komt daarna, en half verwerkt is een geldige toestand.

### Indeling

Het scherm lijkt op een documenteditor. Bovenaan staan de titel, een menubalk (Bestand, Bewerken, Invoegen, Weergave, Versies, Afdrukken), de revisie, ‘Bekijk als’ en Delen. Daaronder een werkbalk. Links het draaiboek als inhoudsopgave, in het midden de tekst als pagina, rechts een paneel met twee tabs: Reacties en Deze scène.

### Drie stadia

De stadia zijn geen standen die je omschakelt. Ze beschrijven hoe ver een scène is, en de editor gedraagt zich in alle drie hetzelfde.

1. Schetsen. Alles is vrije tekst. De schrijver beschrijft wat er gebeurt.
2. Uitschrijven. De schrijver typt dialoog. De editor herkent regels terwijl je typt.
3. Verwerken. Regie en afdelingen markeren wat er in de tekst staat: wie opkomt, welke rekwisieten, welk licht.

### Herkenning tijdens het typen

- Een regel die begint met een naam en een dubbele punt wordt een dialoogblok voor dat personage. ‘Goof: Kijk, daar komt de trein’ wordt een claus van Goof.
- Cursieve tekst wordt regie. Dat geldt voor een hele alinea en voor een stuk binnen een claus.
- Een naam die geen personage en geen roepnaam is, krijgt een stippellijn. Een klein venster biedt drie keuzes: roepnaam van een bestaand personage, nieuw personage, of gewone tekst.
- Elke herkenning is met één keer Ongedaan maken terug te draaien.

Het soort van een alinea staat in de werkbalk (Vrije tekst, Dialoog, Regie, Kop) en is daar ook met de hand te wijzigen.

### Markeringen

Markeren werkt zoals een markeerstift: tekst selecteren, soort kiezen. De soorten en kleuren komen uit de legenda van het huidige technisch script.

| Soort | Wat je markeert | Wat eruit volgt |
| --- | --- | --- |
| Op of af | ‘Marilou en Nadine komen allebei op’ | Wie op toneel staat per scène |
| Rekwisiet | ‘een stapel platen’ | Rekwisietenlijst per scène |
| Decor | Een decorelement of wijziging | Decorstand en wissels |
| Licht | Een lichtmoment | Cue in de techniekversie |
| Geluid | Een geluidseffect | Cue in de techniekversie |
| Muziek | Inzet van de band of een nummer | Cue in de techniekversie, plek in het draaiboek |
| Vraag | Iets wat nog uitgezocht moet worden | Een gesprek bij die woorden, en een open vraag in het paneel en op het dashboard |

Een rekwisietmarkering verwijst naar een rekwisiet. Dezelfde sleutel in scène 1 en scène 4 is één rekwisiet met twee vermeldingen.

### Paneel rechts

De tab Reacties toont opmerkingen bij de tekst. Een reactie kan worden beantwoord, opgelost of doorgestuurd naar een afdeling.

Een vraag staat op dezelfde tab, met de gemarkeerde woorden in de kleur van de markering. Wie woorden als vraag markeert, typt er meteen bij wat de vraag is, of laat dat leeg als de woorden genoeg zeggen. Iedereen kan antwoorden. Een klik op de gemarkeerde woorden opent de vraag. Met Alles en Vragen kies je wat er in de lijst staat. Is een vraag opgelost, dan verdwijnen de kleur en de open vraag, ook op papier; heropenen brengt ze terug.

Reacties zijn in de tekst grijs, omdat elke andere kleur al bij een soort markering hoort.

De tab Deze scène toont wat de markeringen opleveren: wie op toneel staat, rekwisieten, open vragen, licht, geluid, muziek, decor en hoeveel alinea’s nog vrije tekst zijn.

### Samen werken

Er wordt niet tegelijk in dezelfde alinea getypt. Wie een blok bewerkt, vergrendelt het voor anderen tot hij het verlaat of een halve minuut niets doet. Anderen zien wie er bezig is. Wijzigingen van anderen verschijnen zonder de pagina te verversen. Opslaan gaat vanzelf.

## Draaiboek, decorstand en wissels

Het draaiboek is de volgorde van de avond: scènes, delen binnen een scène en de muzieknummers van de band ertussen. Het staat links in de editor en is daar te herschikken. Per scène toont het de generatie en de status (schets, uitgeschreven, verwerkt).

Scène 5 van het Winterspel laat zien waarom delen nodig zijn. ‘Rondje kermis’ bestaat uit drie delen met telkens andere personages: Nadine en Marilou, Percy en Cassander, Jolien en Percy.

Het decor werkt met vaste elementen die per scène een stand hebben. Het huidige technisch script doet dat al zo, met per scène een tabel ‘Wat, Vorige scène, Deze scène, Wie’. De tool slaat alleen de stand per scène op en leidt de wissel af.

| Element | Scène 7 | Scène 8 | Wie |
| --- | --- | --- | --- |
| Bar of kast | Kast | Bar | Stijn |
| Op de bar | Leeg | Biertap | Stijn |
| Boekenkast | Servies | Zijkant | Pien en Ruth |

Hetzelfde geldt voor de techniek bij aanvang van een scène: licht en muziek vooraf hebben per scène een benoemde stand, zoals ‘Twee spots links’. De ledstrip is licht en staat dus bij het licht.

Als een scène verplaatst wordt in het draaiboek, kloppen de wissels vanzelf weer.

## Weergaven en print

Een weergave is een filter op hetzelfde script. Er bestaat geen aparte kopie per rol. Elke weergave is op scherm te bekijken en als PDF te downloaden, op A4.

| Document | Voor wie | Indeling | Fase |
| --- | --- | --- | --- |
| Volledig script | Regie, schrijvers | Hele tekst met alle markeringen, reacties, standen en wissels | 1 |
| Spelersscript, compact | Eén speler | Doorlopende tekst, eigen regels gemarkeerd | 1 |
| Techniekversie | Licht, geluid, band | Tekst met cue-kolom en stand bij aanvang | 1 |
| Rekwisieten, uitgebreid | Rekwisieten, regie | Eén pagina per scène, kaart per rekwisiet met foto | 1 |
| Rekwisieten, compact | Coulisse tijdens de voorstelling | Eén pagina per scène, grote letters, afvinkvak | 1 |
| Decorwissel | Decorploeg en spelers die wisselen | Eén pagina per wissel, foto was en wordt, taken per persoon | 1 |
| Oproeplijst repetitie | Spelers | Avondindeling en wie verwacht wordt | 2 |
| Grime en kleding | Grime, speler | Eén pagina per speler, kaart per rol met foto | 4 |

### Volledig script

De hele tekst met alles wat de afdelingen erin zetten. Elke markering heeft de kleur en vorm van de editor en een nummer; in de marge staat bij dat nummer wat het is, met naam en notitie. Openstaande reacties staan met hun antwoorden onder de alinea waar ze bij horen. Boven elke scène staan muziek, licht, decor, wie op toneel staat en de rekwisieten met plek en notitie. Onder de scène staat de wissel. Dit document gaat altijd over het script van nu, omdat een revisie geen reacties, decor en techniek bewaart.

### Spelersscript

Het papieren script moet net zo compact zijn als het huidige. In het ontwerp staan 27 regels op een pagina, in tekst van 14 pixels (ongeveer 10,5 punt) met een smalle naamkolom. Bovenaan staat groot voor wie het is (‘Marilou A, Selma’) en onderaan op elke pagina nog een keer. Eigen regels zijn vet, met een groen vlak en een groene balk links, zodat het ook in een zwart-witprint werkt. In de tekst staan dezelfde markeringen als bij ‘Bekijk als’ die rol: op of af en rekwisieten. Het script voor iedereen heeft alle markeringen. Een regel die sinds de vorige revisie is gewijzigd, krijgt het revisienummer in de marge.

### Techniekversie

Links een kolom met cues: een gestippeld vak voor standby en een dik omlijnd vak voor GO. Het woord waarop de cue valt is in de tekst gemarkeerd. Het vak heeft de kleur van die markering: licht, geluid of muziek. Boven de scène staan de standen bij aanvang, onderaan de wissel naar de volgende scène.

### Pagina per ding in plaats van een tabel

Rekwisieten, decorwissels en grime staan niet in brede tabellen. Een tabel met vier kolommen wordt onleesbaar zodra er notities bij komen. Elke scène, wissel of speler krijgt een eigen pagina met ruimte voor foto’s en een notitievak.

Het spelersscript, het volledige script en de techniekversie hebben de kleuren en vormen van de markeringen uit de editor, altijd in de tinten voor licht. Door de vormen blijft het verschil ook in een zwart-witprint te zien. De andere printpagina’s zijn zwart-wit.

## Revisies

Tijdens het schrijven wordt alles vanzelf opgeslagen. Een revisie is een moment waarop de regie zegt: dit is nu het script. Het Winterspel staat in de ontwerpen op revisie 4.

- De regie legt een revisie vast met een korte samenvatting.
- Per blok is te zien in welke revisie het voor het laatst is gewijzigd.
- Een speler ziet na een nieuwe revisie welke van zijn eigen regels anders zijn. Op papier is dat het revisienummer in de marge.
- Twee revisies zijn naast elkaar te vergelijken.
- Een oudere revisie is terug te lezen en als PDF te downloaden. Terugzetten van een hele revisie hoort niet in fase 1.
- Is er na de laatste revisie nog geschreven, dan staat op papier ‘Werkversie na revisie 4’.

Een schrijver kan bij een wijziging aangeven dat het een kleine wijziging is, zoals een tikfout. Zo’n wijziging telt niet als gewijzigde regel voor de speler. Dat veld is nu al nodig, omdat fase 3 er ingesproken opnames aan koppelt: bij een kleine wijziging blijft de opname geldig.

## Importeren uit Word en Google Docs

Bestaande scripts komen binnen door te plakken. Een script van meer dan 50 pagina’s moet in één keer geplakt kunnen worden zonder dat het daarna regel voor regel hersteld moet worden.

- Plakken houdt alinea’s, vet, cursief en onderstreept. Lettertypes, kleuren en marges vervallen.
- Na het plakken loopt dezelfde herkenning als bij typen: ‘Naam:’ wordt dialoog, cursief wordt regie.
- Scènekoppen worden herkend aan het patroon ‘Scène’ plus een nummer en splitsen de tekst in scènes.
- Onbekende sprekers worden verzameld in één lijst, zodat de schrijver ze in één keer kan toewijzen in plaats van per regel.
- Wat niet herkend wordt, blijft vrije tekst. Er gaat niets verloren.
- Staan er scènekoppen in de geplakte tekst, dan toont een venster eerst welke scènes het zijn. Pas na ‘Verdelen over scènes’ gebeurt er iets; ‘Alles in deze scène’ plakt gewoon.
- Een scène met hetzelfde nummer die nog leeg is, krijgt de tekst. Een scène waar al iets in staat blijft zoals hij is; er komt dan een nieuwe naast.
- Komt een nummer vaker voor, dan is de scène waar de meeste dialoog staat. De andere is een inhoudsopgave en blijft tekst.

De proef met een volledig script staat in `docs/plakproef.md`.

Een upload van een .docx-bestand is niet nodig in fase 1. Plakken dekt beide bronnen.

## Look en feel

Zie `docs/fase-3-stijl.md`. De vormen van de markeringen staan hieronder.

### Markeringskleuren

De kleuren volgen de legenda van het huidige technisch script. In donker zijn het lichtere tinten van dezelfde kleur.

| Markering | Licht | Donker | Vorm in de tekst |
| --- | --- | --- | --- |
| Regie | #1D4ED8 | #93C5FD | Cursief, gekleurde tekst |
| Op of af | #9F1239 | #FDA4AF | Gestippelde onderstreping |
| Rekwisiet | #A21CAF op #FAE8FF | #F0ABFC op #3B1A47 | Omlijnd vakje |
| Decor | #6D28D9 | #C4B5FD | Dubbele onderstreping, pictogram ervoor |
| Licht | #DC2626 | #FCA5A5 | Dikke onderstreping, pictogram ervoor |
| Geluid | #C2410C | #FDBA74 | Golflijn eronder, pictogram ervoor |
| Muziek | #15803D | #86EFAC | Lijn boven en onder, pictogram ervoor |
| Vraag | #FEF08A | #5B4A00 | Gemarkeerde achtergrond |

Elke markering heeft naast een kleur ook een eigen vorm. Wie kleuren slecht onderscheidt, of een zwart-witprint leest, moet het verschil nog steeds zien.

## Ontwerpen

Alle schermen en printpagina’s staan in één ontwerpbestand: [Scripttool UI-concept](https://claude.ai/artifact/5jK8gpwdP6DGTHzLxFRY9E). Het heeft vier pagina’s. De ontwerpen tonen ook schermen uit latere fases, zodat de navigatie en de stijl nu al kloppen.

| Pagina | Scherm | Fase |
| --- | --- | --- |
| [Schermen](https://claude.ai/artifact/5jK8gpwdP6DGTHzLxFRY9E#page-schermen) | Desktop: scripteditor | 1 |
| Schermen | Desktop: dashboard voor de regie | 1 voor script en revisie, rest later |
| Schermen | Desktop: planning | 2 |
| Schermen | Desktop: bestanden | Nog niet ingepland |
| Schermen | Mobiel: start | 1 voor het scriptdeel |
| Schermen | Mobiel: mijn script en oefenen | 1 voor lezen, 3 voor oefenen |
| Schermen | Mobiel: inspreken | 3 |
| Schermen | Mobiel: beschikbaarheid | 2 |
| Schermen | Mobiel: mijn looks | 4 |
| Schermen | Mobiel: bestanden | Nog niet ingepland |
| [Editor in drie stadia](https://claude.ai/artifact/5jK8gpwdP6DGTHzLxFRY9E#page-editor) | Schetsen, uitschrijven, verwerken | 1 |
| [Print](https://claude.ai/artifact/5jK8gpwdP6DGTHzLxFRY9E#page-print) | Spelersscript, techniekversie, rekwisieten (twee varianten), decorwissel | 1 |
| Print | Oproeplijst repetitie | 2 |
| Print | Grime en kleding per speler | 4 |
| [Donkere modus](https://claude.ai/artifact/5jK8gpwdP6DGTHzLxFRY9E#page-look) | Scripteditor, mobiel script, mobiel looks | 1 |

De ontwerpen zijn een concept en geen pixelvoorschrift. Indeling, kleuren en de inhoud van de voorbeelden zijn leidend; exacte maten mogen bij het bouwen wijken.

In de ontwerpen staat nergens uitlegtekst in de interface, en dat blijft zo. Geen ‘zo werkt dit’-vakken of hints onder knoppen. Uitleg hoort in documentatie.

De tool heet PlayScript. In de ontwerpen staat nog ‘\[NAAM TOOL\]’.

## Voorbeeldmateriaal

Vier documenten van een echte productie horen bij deze overdracht. Ze staan niet in de repository. Ze laten zien welke informatie een productie nu bijhoudt. De vorm waarin dat gebeurt is geen voorschrift: de tool mag het anders en beter doen.

| Document | Omvang | Wat het is | Wat eruit volgt voor de tool |
| --- | --- | --- | --- |
| Script | 56 pagina’s | Het volledige script | Generaties, delen binnen scènes, gemengde bezetting in scène 13, regie binnen een claus, roepnamen, open vragen in de tekst |
| Technisch script | Alleen de eerste 20 pagina’s zijn verwerkt | Script met kleurlegenda en per scène een tabel met decorstanden | De soorten markeringen en hun kleuren, benoemde standen voor licht en ledstrip, decor als elementen met een stand per scène |
| Decorscript voor spelers | 15 pagina’s | Wat spelers zelf wisselen, per scène | Wissels per persoon, de pagina per wissel |
| Lookbook | 16 pagina’s | Bezetting, kleuren en haar per personage en generatie, outfits per bijrolspeler, grime | Bezettingstabel, dubbelrollen en snelle wissels per speler, de pagina per speler |

Het technisch script is helemaal nagelopen. Na scène 5 komen geen nieuwe soorten cues voor. Wel wisselen licht en ledstrip daar vaker midden in een scène (‘Lamp L’, ‘Spot volgen’) en heeft een cue vaak een eigen naam. Een markering heeft daarom een optionele naam voor de cue.

Er zit een verschil tussen twee bronnen: het lookbook zet een personage in andere scènes dan het script. De ontwerpen volgen het script. Dit soort verschillen is precies wat verdwijnt als de lijsten uit het script worden afgeleid.

Het script is een goede testset voor de import: plak het in zijn geheel en kijk hoeveel sprekers, regieaanwijzingen en scènekoppen zonder handwerk goed terechtkomen.

## Installatie en beheer

Een organisatie moet de tool zonder ontwikkelaar kunnen neerzetten. De repository bevat een Docker Compose-bestand met de applicatie, de database en een queue-worker, plus een voorbeeld van het .env-bestand.

- Eerste start: migraties draaien vanzelf en een commando maakt de eerste beheerder aan.
- E-mail gaat via SMTP-instellingen in .env. Zonder e-mail werkt uitnodigen met een link die de beheerder zelf deelt.
- Uploads (foto’s van rekwisieten en decor) staan op een volume, met S3-compatibele opslag als optie.
- Bijwerken is een nieuwe image ophalen en opnieuw starten. Migraties lopen dan mee.
- Een back-up is de database plus het uploadvolume. [De wiki](https://github.com/leondegraaff/playscript/wiki/Bijwerken-en-backup#back-up) beschrijft hoe.

De repository bevat een demoproductie als seed, zodat een nieuwe installatie niet leeg begint. Een script van een echte productie is eigendom van de schrijvers en hoort daar niet in.

De licentie is AGPL-3.0.

## Bouwvolgorde en uren

De stappen staan in de volgorde waarin ze gebouwd worden. Elke stap levert iets op dat te gebruiken en te testen is. Samen komen ze uit op 150 tot 250 uur.

| Stap | Wat er staat als de stap klaar is | Uren |
| --- | --- | --- |
| 1. Basis | Inloggen, producties, leden uitnodigen, rechten, de schil met navigatie in licht en donker | 20 tot 30 |
| 2. Mensen en draaiboek | Personages, roepnamen, generaties, bezetting, scènes, delen en muziek in volgorde | 15 tot 25 |
| 3. Editor | Vrij typen, alineasoorten, herkenning van sprekers en regie, automatisch opslaan, vergrendeling per blok | 40 tot 65 |
| 4. Markeren en reageren | De zeven markeringen, het paneel Deze scène, reacties in de kantlijn | 20 tot 35 |
| 5. Decor en techniek | Elementen met een stand per scène, afgeleide wissels, standen voor licht en ledstrip | 10 tot 20 |
| 6. Weergaven en PDF | ‘Bekijk als’, lezen op mobiel, de vijf printdocumenten van fase 1 | 25 tot 40 |
| 7. Revisies | Vastleggen, gewijzigde regels tonen, twee revisies vergelijken | 10 tot 20 |
| 8. Plakken | Import uit Word en Google Docs met de lijst onbekende sprekers | 5 tot 10 |
| 9. Opleveren | Docker Compose, demoproductie, README, proef met een volledig script | 5 |

De editor is het grootste risico. Als stap 3 uitloopt, komt dat door de herkenning tijdens het typen en het plakgedrag. Het loont om die twee vroeg te beproeven met het echte script, vóór de markeringen erop gebouwd worden.

Na stap 4 is de tool bruikbaar voor schrijvers. Na stap 6 is hij bruikbaar voor een hele productie.

## Acceptatiecriteria

Fase 1 is klaar als een volledig script er van begin tot eind in gezet kan worden en de vijf printdocumenten eruit komen.

- [x] Een beheerder zet de tool met Docker Compose neer en maakt een productie aan zonder hulp van een ontwikkelaar.
- [x] Het volledige script van 56 pagina’s is in één keer te plakken. Scènes worden gesplitst en sprekers herkend.
- [x] Een schrijver typt een nieuwe scène als vrije tekst zonder ooit een bloksoort te hoeven kiezen.
- [x] ‘Cas:’ wordt als roepnaam aan Cassander gekoppeld. De gesproken tekst waarin ‘Cas’ voorkomt blijft ongewijzigd.
- [x] Vijf personages hebben elk vier spelers in generatie A tot en met D. Scène 13 heeft generatie A en C tegelijk.
- [x] Eén speler heeft drie personages en ziet ze alle drie in zijn eigen weergave.
- [x] Een gemarkeerd rekwisiet verschijnt zonder extra handeling op de rekwisietenpagina van die scène.
- [x] Een scène verplaatsen in het draaiboek past de wissels ervoor en erna aan.
- [x] Het spelersscript van scène 1 voor Marilou A past met 27 regels op één A4 en toont de eigen regels gemarkeerd.
- [x] Na een nieuwe revisie ziet een speler welke eigen regels gewijzigd zijn.
- [x] Twee mensen kunnen tegelijk in dezelfde scène werken zonder elkaars tekst te overschrijven.
- [x] Een speler kan zijn script lezen op een telefoon, in licht en donker.
- [x] Een speler kan de tekst niet wijzigen. Iemand van techniek kan alleen licht, geluid en muziek markeren.
- [x] Alle schermen zijn met het toetsenbord te bedienen en tekst heeft voldoende contrast in beide modi.

Waarmee elk punt is aangetoond, staat in `docs/acceptatie.md`.

## Besluiten

Besloten tijdens de bouw:

- De tool heet PlayScript en krijgt de licentie AGPL-3.0.
- De demoproductie is een verzonnen kort stuk. Scripts van echte producties zitten niet in de repository.
- Op een breed scherm staan de zeven markeringen als losse knoppen in de werkbalk, op een smal scherm in één keuzelijst ‘Markeer als’.
- De ledstrip hoort bij licht, bij aanvang en als cue in de tekst.
- Pdf’s komen uit een headless browser op de server. Filament wordt niet gebruikt. Bestanden staan in de tool zelf.
- ‘Bekijk als’ staat boven de tekst en verandert alleen wat uitgelicht en zichtbaar is. Reageren en markeren blijft in elke weergave mogelijk. De keuze blijft bewaard in de browser.
- In het spelersscript begint elke scène op een nieuwe pagina, met de naam erboven. Standaard staan de scènes erin waarin de rol spreekt, opkomt of afgaat.
- De techniekversie zet de standby bij de alinea vóór de cue. Een cue heet naar zijn eigen naam, het nummer uit het draaiboek of de gemarkeerde woorden.
- Foto’s op de printpagina’s houden hun kleur, en de scripts hebben de kleuren van de editor. De rest is zwart-wit.
- Een reactie hangt aan een alinea, of aan woorden daarin. Een vraag hangt aan zijn markering. Iedereen in de productie leest, beantwoordt en sluit reacties en vragen. Reageren verandert het script niet.
- Regie en schrijvers beheren alle lijsten. Een afdeling beheert de lijst van haar eigen vak: rekwisieten, decor, of licht en muziek bij aanvang.
- Inloggen kan met een wachtwoord en met een inloglink per e-mail. Zestig mensen met elk een wachtwoord levert veel resetverzoeken op.
- Er is geen open registratie. Een account ontstaat via een uitnodigingslink of via het beheerdercommando.
- Producties aanmaken is een recht op het account. Het beheerdercommando geeft dat recht; wie uitgenodigd is, heeft het niet.
- Personages, roepnamen, generaties en het draaiboek horen bij 'Script bewerken'. De bezetting hoort bij 'Mensen beheren'. Iedereen in de productie kan ze lezen.

## Latere fases

Fase 1 moet deze fases niet bouwen, maar ook niet in de weg zitten. Per fase staat erbij waar fase 1 rekening mee houdt.

| Fase | Inhoud | Waar fase 1 rekening mee houdt |
| --- | --- | --- |
| 2. Repetities en planning | Regie zet data klaar, spelers vinken uitzonderingen aan, regie plant met suggesties welke scènes samen kunnen, oproeplijsten, agenda-feed | Per scène is bekend welke spelers erin staan |
| 3. Oefenen met audio | Tegenspeler-, luister- en wachtwoordmodus, inspreken door spelers, terugval op TTS van de server en daarna de browserstem | Elke claus is een eigen blok met een spreker en een revisie; kleine wijziging is een veld |
| 4. Afdelingen | Looks en grime per speler, taken per afdeling, meldingen | Reacties kunnen naar een afdeling; rekwisieten hebben eigenaar en status |
| 5. Standalone en tv | Desktop-app met NativePHP, formaten voor film en tv | Geen database-specifieke SQL; bloksoorten zijn uitbreidbaar |

In fase 3 worden geen stemmen gekloond. Opnames zijn te horen voor cast en regie van de productie.
