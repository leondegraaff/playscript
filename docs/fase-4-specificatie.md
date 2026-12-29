# PlayScript fase 4: afdelingen

27 december 2026 · Leon

## Samenvatting

Fase 4 geeft kostuum en grime, decor, rekwisieten en techniek elk een eigen werkplek. Wat in het script is gemarkeerd, staat daar als werk dat gedaan moet worden: met een eigenaar, een status, een deadline en de kosten.

Elk personage krijgt een look met foto's en onderdelen. Uit het script volgt welke speler zich tussen welke scènes moet omkleden en hoeveel tijd daarvoor is. Voor een voorstelling stelt PlayScript een grimevolgorde voor, die de grime daarna aanpast. De techniek krijgt een cuelijst voor licht en geluid.

De regie ziet op één pagina hoe elke afdeling ervoor staat en wat aandacht vraagt. Een takenbord toont al het werk van alle afdelingen samen, met losse taken ertussen.

De schatting voor fase 4 is 129 tot 207 uur.

## Afbakening

| Onderdeel | In fase 4 |
| --- | --- |
| Werkplek voor kostuum en grime, decor, rekwisieten en techniek | Ja |
| Overzicht van alle afdelingen voor de regie | Ja |
| Looks per personage met foto's, onderdelen, eigenaar en status | Ja |
| Kleedwissels afgeleid uit het script, met tijd en hulp | Ja |
| Grimevolgorde per voorstelling: voorstel, daarna aanpassen | Ja |
| Rekwisieten en decorstukken met eigenaar, status, deadline en kosten | Ja |
| Cuelijst voor licht en geluid, met nummering | Ja |
| Voorstelling volgen: de cuelijst in het donker doorlopen | Ja, op één apparaat |
| Takenbord met losse taken, toewijzen en deadline | Ja |
| Kosten per ding en totaal per afdeling | Ja |
| Rekwisieten afvinken op de telefoon: klaarleggen, tijdens, opruimen | Ja |
| Nieuwe prints: lookbook, wissellijst, grimevolgorde, cuelijst | Ja |
| Budget, bonnetjes, declaraties | Nee |
| Lichtstanden of geluid aansturen | Nee |
| Volgen op meerdere apparaten tegelijk, met een gedeelde positie | Nee |
| Maten van spelers | Nee |
| Bestanden delen | Nee, nog niet ingepland |
| Ideeënbord en scèneplan | Nee, fase 5 |
| Standalone, film en tv | Nee, fase 6 |

## Afdelingen

Fase 1 en 2 kennen vijf afdelingen: techniek, decor, rekwisieten, band, en grime en kleding. Fase 4 geeft de eerste drie en de laatste een werkplek. De band heeft geen werkplek, wel taken.

In de navigatie komt het onderdeel 'Afdelingen' op de plek waar tot nu toe 'Taken' stond. Daaronder staan acht tabs: Overzicht, Kostuum, Kleedwissels, Grime, Rekwisieten, Decor, Techniek en Taken. De regie heeft er ook een tab Opruimen, zie `docs/vaste-taken-specificatie.md`. Op de tab Kleedwissels staat een teller met het aantal wissels dat te krap is.

## Werk: één model voor alles

Een rekwisiet, een decorstuk, een onderdeel van een look en een cue zijn allemaal werk. Ze delen vijf eigenschappen:

- een eigenaar, of niemand
- een status
- een deadline, of geen
- kosten, of geen
- een afdeling

Die eigenschappen staan op het ding zelf. Het takenbord leest ze en schrijft ze terug. Er is geen aparte taak die naar het rekwisiet verwijst en uit de pas kan lopen.

Elke soort heeft eigen statussen. Voor het bord en voor de voortgang vallen ze in drie groepen.

| Soort | Te doen | Bezig | Klaar |
| --- | --- | --- | --- |
| Rekwisiet | gezocht | gevonden, besteld, bezig | ligt klaar |
| Decorstuk | te doen | gevonden, bezig | klaar |
| Onderdeel van een look | gezocht | gevonden, besteld, bezig | gepast, klaar |
| Cue | open | bezig | geprogrammeerd |
| Losse taak | te doen | bezig | klaar |

Bij een rekwisiet, decorstuk of onderdeel hoort ook hoe het er komt: zelf meenemen, lenen, kopen of maken.

Een ding is te laat als de deadline voorbij is en het niet in de groep klaar staat. Te laat is geen status maar een berekening.

### Uit het script

Een markering voor een rekwisiet, een decorstuk, licht, geluid of muziek maakt het bijbehorende ding aan als het nog niet bestaat. Dat deed fase 1 al voor rekwisieten en decorstukken; fase 4 doet het ook voor cues.

Verdwijnt bij een revisie de laatste markering, dan blijft het ding staan en krijgt het de status vervallen. In het ontwerp is dat 'Plaat Zomerhits' in scène 1, waar al € 6,50 aan is uitgegeven. Iemand van de afdeling verwijdert het of koppelt het aan een andere markering. Vervallen dingen tellen niet mee in de voortgang, wel in de kosten.

## Overzicht

Bestand: `Afdelingen.dc.html`.

Vier kaarten, één per afdeling: het hoofd van de afdeling, een voortgangsbalk met 'x van y', de kosten, en de drie dingen die het eerst aan de beurt zijn. Te laat staat bovenaan, daarna op deadline.

Rechts staat 'Vraagt aandacht':

- kleedwissels die te krap zijn
- wat vervallen is in de laatste revisie
- werk zonder eigenaar, als aantal
- werk dat te laat is, als aantal

Wat al eerder is vervallen en nog niet is opgeruimd, blijft staan met het nummer van zijn eigen revisie. Een speler ziet alleen zijn eigen kosten en zijn eigen onderdelen, en geen kleedwissels.

Elke regel leidt naar de plek waar je het oplost. Zonder eigenaar en te laat openen het bord met alleen dat werk. Is er niets, dan staat het blok er niet.

De ondertitel van de pagina telt alles op: '51 van 80 klaar · € 337,15 uitgegeven'.

## Kostuum: looks

Bestand: `Kostuum.dc.html`.

Een look hoort bij één bezetting: een personage, een generatie en een speler. Marilou A van Selma is één look, Marilou B van een andere speler een andere. Een speler met drie rollen heeft drie looks.

Links staat de lijst met per look de voortgang van de onderdelen en een status: te doen, bezig, gepast of te laat. Filters voor generatie, bijrollen en 'niet klaar'.

Rechts staat de gekozen look:

- foto's, zoveel als nodig
- een beschrijving en een regel voor grime en haar
- de scènes waarin de look voorkomt, afgeleid uit het script
- de onderdelen, elk met hoe het er komt, wie het regelt, de status en de kosten

Een look ontstaat vanzelf bij een bezetting. De knop 'Nieuwe look' uit het ontwerp is er daarom niet.

Een look is gepast als alle onderdelen gepast of klaar zijn. Het passen zelf plan je met de afspraak 'passen' uit fase 2.

### Mijn look

Bestanden: `MobielLook.dc.html`, en het bestaande `MobielLooks.dc.html` als lijst.

Een speler ziet per look de foto, de beschrijving en de onderdelen. Bij een onderdeel dat hij zelf regelt staat de knop 'Heb ik'. Die zet het onderdeel op klaar. Onder de onderdelen staat een snelle wissel als die bij deze look hoort, met de tijd en wie er helpt.

Bij zijn eigen look kan een speler een foto toevoegen en die ook weer weghalen. Kostuum kan elke foto verwijderen.

Een speler ziet alleen zijn eigen looks. De looks van zijn tegenspelers kan hij niet openen. Ook in het lookbook en op de print van grime en kleding staan voor hem alleen zijn eigen looks.

## Kleedwissels

Bestand: `Kleedwissels.dc.html`.

Alleen een wissel tussen twee verschillende looks telt; de rij 'Annabel naar Annabel' uit het ontwerp komt er niet.

Een kleedwissel ontstaat als dezelfde speler in het draaiboek na elkaar in twee verschillende looks op het toneel staat. PlayScript rekent de tijd uit tussen het moment dat de speler afgaat in de eerste look en het moment dat hij opkomt in de tweede.

De lijst toont speler, van welke look naar welke, wanneer, de tijd, wat er moet gebeuren en wie er helpt. De krapste staat bovenaan. Een wissel onder de grens is te krap en rood. De grens is in te stellen en staat standaard op één minuut.

'Wat' en 'hulp' vult de afdeling in. De rest is berekend en niet te bewerken.

### Waar de tijd vandaan komt

Er zijn twee bronnen.

1. Gemeten. Bij een doorloop klokt iemand de scènes. De laatst gemeten duur van een scène of scènedeel geldt.
2. Geschat. Zonder meting rekent PlayScript met het aantal woorden en een leestempo, standaard 150 woorden per minuut, plus een vaste tijd per regieaanwijzing en de duur van een muzieknummer als die bekend is.

Een nummer waarvan de duur niet bekend is, telt als nul. De duur vul je in bij het nummer in het draaiboek; een opname vult hem vanzelf in.

De lijst zegt welke bron is gebruikt en wanneer er voor het laatst is gemeten. Binnen een scène telt de plek van de markering 'op' en 'af' mee: de tijd loopt van de afgang tot de opkomst, niet van scène tot scène. Staat er geen 'af', dan blijft iemand op tot het einde van de scène of het deel; staat er geen 'op', dan staat hij er vanaf het begin. Zitten beide looks in hetzelfde deel, dan telt de tijd tussen de laatste en de eerste regel.

Het klokken is een eenvoudig scherm bij een vrijgegeven doorloop, generale of voorstelling: de scène van nu met de lopende tijd, wat hierna komt en één grote knop 'Volgende scène'. Een scène met delen klok je per deel. Pauze telt niet mee. 'Terug' geeft de tijd aan de vorige scène. Je kunt ook halverwege het stuk beginnen. De klok loopt op het apparaat zelf door als de verbinding wegvalt; de tijden gaan bij de volgende scène alsnog mee. Iedereen behalve de spelers kan klokken.

Wijken de schattingen meer dan een kwart af van wat er is gemeten, dan krijgt een geschatte wissel geen rode kleur.

## Grime

Bestanden: `Grime.dc.html`, `MobielGrime.dc.html`, en donker `DonkerGrime.dc.html` en `DonkerMobielGrime.dc.html`.

Per voorstelling, generale of doorloop is er één grimevolgorde. Die heeft een begintijd, een aantal stoelen en een minimale marge tot de aanvang.

### Het voorstel

PlayScript stelt de volgorde zo voor:

1. Neem alle spelers die bij deze afspraak zijn opgeroepen en een look met grimetijd hebben.
2. Sorteer op eerste opkomst in het draaiboek. Wie het eerst opkomt, gaat het eerst. In het ontwerp staan Jurre en Ruth omgekeerd; de regel geldt, dus Jurre zit om 19:00 op stoel 1 en Ruth om 19:05 op stoel 2.
3. Verdeel over de stoelen: elke speler gaat naar de stoel die het eerst vrij is.
4. Reken per speler de marge uit: de tijd tussen klaar zijn en de aanvang. Voor wie pas later opkomt, telt de tijd tot zijn eerste opkomst, en staat er 'ruim' zodra dat meer dan een uur is.

De begintijd is de vroegste tijd waarop een van deze spelers is opgeroepen. Is niemand eerder dan de aanvang opgeroepen, dan is het vijf kwartier voor de aanvang. Wie meer rollen heeft, krijgt de look van zijn eerste opkomst. Zolang niemand iets heeft aangepast, loopt het voorstel mee met het script en de oproepen.

In het ontwerp van dinsdag 22 december begint de grime om 18:15 met twee stoelen en is de aanvang 19:30. Freya is om 19:05 klaar, 25 minuten voor de aanvang. De minimale marge is 30 minuten, dus haar rij is rood en de melding staat in het paneel rechts.

### Aanpassen

De grime sleept een speler naar een andere plek of een andere stoel. De tijden van die stoel schuiven mee. De duur per speler is per rij aan te passen.

'Nieuw voorstel' vraagt om bevestiging en gooit het handwerk weg. Wordt er na het aanpassen iemand opgeroepen of afgemeld, dan komt die onderaan erbij of verdwijnt hij, en verandert er verder niets.

Na 'Vrijgeven' zien de spelers de volgorde. Zij krijgen een melding met hun tijd. Schuift er daarna iets, dan horen alleen de spelers met een andere tijd dat, vijf minuten na de laatste wijziging. Een andere stoel op dezelfde tijd is geen melding.

Met het toetsenbord en op de telefoon verplaats je iemand uit het menu van zijn rij: eerder, later of naar een andere stoel. Worden er stoelen weggehaald, dan gaan de spelers van die stoel naar het einde van een andere. De marges ziet alleen wie de volgorde maakt; een speler ziet tijden, stoelen en duur.

### Op de telefoon

Een speler ziet de hele volgorde met zijn eigen rij uitgelicht: tijd, stoel en duur. De grime tikt een speler af als hij klaar is. Afgetikte rijen vervagen. De donkere versie is bedoeld voor de kleedkamer en de coulissen.

## Rekwisieten

Bestanden: `Rekwisieten.dc.html`, `MobielRekwisieten.dc.html`, donker `DonkerMobielRekwisieten.dc.html`.

De lijst toont per rekwisiet de scènes, hoe het er komt, wie het regelt, de status, waar het klaarligt en de kosten. Filters: alles, nog te regelen, ligt klaar, zonder eigenaar. Zoeken op naam.

De scènes komen uit de markeringen en zijn niet te bewerken. De plek waar het klaarligt is vrije tekst met suggesties uit wat al is ingevuld: links, rechts, toonbank, bar.

### Afvinken

Op de dag van een voorstelling loopt iemand van rekwisieten de lijst af op zijn telefoon. Alleen vrijgegeven doorlopen, generales en voorstellingen zijn te kiezen. Er zijn drie rondes:

- Klaarleggen: per scène alles wat op zijn plek moet liggen, met de plek erbij
- Tijdens: per scène wat er op of af moet
- Opruimen: alles terug, elk rekwisiet één keer, bij de laatste scène waarin het voorkomt

Afvinken geldt voor die ene afspraak en die ene ronde. Het verandert de status van het rekwisiet niet. Onderaan staat de voortgang van de hele ronde.

## Decor

Bestand: `Decor.dc.html`.

Links de decorstukken met scènes, eigenaar, status en kosten. Rechts 'Stand per scène': per scène de naam van de stand, en bij een wissel het aantal stukken dat verandert en de geschatte duur.

Een scène openen toont de stand van elk decorstuk, wie het wisselt, hoe lang dat duurt en wat er ten opzichte van de vorige scène verandert.

De wissels zelf bestaan sinds fase 1 als verschil tussen twee decorstanden. Fase 4 voegt een duur per wissel toe, in te vullen door de afdeling. Een wissel die langer duurt dan de tijd die het script ervoor laat, is rood. Die tijd is de muziek tussen de twee scènes. Is van die muziek niet bekend hoe lang hij duurt, dan blijft de wissel zonder oordeel. In het ontwerp is dat de wissel naar scène 5: zes stukken in 2:05.

'Bouwdag plannen' opent een nieuwe afspraak van het soort bouwdag uit fase 2. De taken van een bouwdag kunnen voortaan verwijzen naar een decorstuk of een losse taak.

## Techniek

Bestanden: `Techniek.dc.html`, donker `DonkerTechniek.dc.html`.

Een cue is één handeling voor licht of geluid op één moment in het script. De cuelijst toont nummer, soort, scène, het moment, wat er gebeurt en de status.

Het moment komt uit het script: de gemarkeerde woorden, of 'bij aanvang', 'einde scène', 'hele scène' als de markering op de scène zelf staat. Staat de markering in een claus, dan toont de lijst de spreker en de regel: 'Marilou: "Dan nemen we de trein."'

Een muzieknummer in het draaiboek geeft een geluidscue voor de start: aan het einde van de scène ervoor, of bij aanvang als er geen scène voor staat.

Wat er gebeurt komt uit de notitie bij de markering. De techniek kan er eigen woorden voor invullen. Een cue die niet in het script staat, is met de hand toe te voegen met een scène en een moment. Onder de cuelijst staat per scène hoe licht en muziek staan bij aanvang; dat stond tot en met fase 3 bij het decor.

### Nummering

Licht en geluid tellen apart: L1, L2, G1, G2. Nieuwe cues krijgen het volgende vrije nummer. Komt er later een cue tussen L2 en L3, dan heet hij L2a. 'Hernummer' zet alles op volgorde van het script en vraagt om bevestiging, omdat nummers die al in de lichttafel staan dan niet meer kloppen.

### Voorstelling volgen

'Voorstelling volgen' opent de cuelijst in het donker, met grote regels en de huidige cue uitgelicht. Volgende en vorige met een knop of de pijltjestoetsen. Wie alleen licht of alleen geluid doet, ziet alleen die cues. De positie is van dat ene apparaat en wordt niet gedeeld. De techniek stuurt er niets mee aan.

## Taken

Bestanden: `Taken.dc.html`, `MobielTaken.dc.html`.

Het bord heeft drie kolommen: te doen, bezig, klaar. Elke kaart is een rekwisiet, decorstuk, onderdeel, cue of losse taak. Op de kaart staan de titel, de afdeling, de scène als het uit het script komt, de eigenaar, de deadline en de kosten.

Een kaart verslepen zet de status op de eerste status van die groep. Wie preciezer wil zijn, opent de kaart.

Een losse taak heeft een titel, een afdeling, en optioneel een eigenaar, een deadline, kosten en een notitie. 'Nieuwe taak' staat rechtsboven.

Groepen, periodes, de uitleg bij een taak en de lijst naast het bord staan in `docs/vaste-taken-specificatie.md`.

Boven het bord staan de kosten per afdeling en het totaal. Filters voor afdeling, groep en 'mijn taken'. De kolom klaar toont de laatste twintig; de teller toont het echte aantal. Wat vervallen is staat niet op het bord, wel bij de kosten en op de tab van zijn afdeling.

Een losse taak opent op het bord. Een rekwisiet, decorstuk, onderdeel of cue opent in het paneel op zijn eigen tab. Met het toetsenbord en op de telefoon verplaats je een kaart uit zijn menu. Op het bord van een speler ontbreken de onderdelen van andermans looks.

Is een reactie doorgestuurd naar een afdeling, dan kan wie bij die afdeling hoort er een taak van maken. De eerste regel wordt de titel, de hele reactie met de scène erbij de notitie.

### Mijn taken

Op de telefoon ziet iedereen zijn eigen werk: alles waar hij eigenaar van is, te laat bovenaan. Afvinken zet het op klaar. Wat klaar is, zakt naar onderen en is doorgestreept. Een speler kan zelf een losse taak toevoegen, die dan van hem is en bij geen afdeling hoort. Een lid van een afdeling voegt taken toe voor zijn eigen afdeling.

## Kosten

Kosten zijn een bedrag in euro's bij een rekwisiet, decorstuk, onderdeel of losse taak. Een cue heeft geen kosten. Het bedrag is wat er is uitgegeven of gaat worden; er is geen onderscheid tussen begroot en betaald.

Het totaal per afdeling en het totaal van de productie staan op het overzicht en boven het takenbord. Er is geen budget, geen waarschuwing en geen export in deze fase.

Wie kosten ziet: de regie en afdelingshoofden alles, leden van een afdeling hun eigen afdeling, een speler alleen zijn eigen onderdelen en taken.

## Aansluiten op eerdere fases

- **Tijdlijn.** De werkstromen kostuum en grime, decor, rekwisieten en techniek halen hun voortgang uit het werk van de afdeling. De bron 'rekwisieten klaar' uit fase 2 gaat op in een bron 'werk van afdeling'.
- **Dashboard.** De kaart voor afdelingen, die in fase 1 is weggelaten, komt erbij: vier voortgangsbalken en het aantal dat aandacht vraagt. Werk dat te laat is en geen eigenaar heeft, telt daarin één keer.
- **Print.** De pagina's voor rekwisieten, decorwissels en grime per speler uit fase 1 halen eigenaar, status, plek en foto's uit de gegevens van fase 4.
- **Reacties.** Een reactie die naar een afdeling is doorgestuurd, is om te zetten in een losse taak.
- **Afspraken.** Passen en bouwdag blijven afspraken. Een onderdeel of decorstuk verwijst er niet naar; de koppeling loopt via de taken van een bouwdag.

## Nieuwe prints

Vier pagina's, in de stijl van de bestaande prints: zwart-wit, Inter, A4. Ze zijn niet ontworpen.

| Print | Voor wie | Indeling |
| --- | --- | --- |
| Lookbook | Kostuum, regie | Eén pagina per look: foto's, beschrijving, onderdelen |
| Wissellijst | Kostuum, coulissen | Eén regel per wissel, op volgorde van de voorstelling, te krappe wissels gemarkeerd |
| Grimevolgorde | Kleedkamer | Per stoel een kolom met tijd, speler en rol |
| Cuelijst | Techniek | Per scène de cues op volgorde, met ruimte voor notities |

## Meldingen

Drie nieuwe soorten, via de kanalen en voorkeuren van fase 2.

| Soort | Aan wie | Wanneer |
| --- | --- | --- |
| Werk toegewezen | De nieuwe eigenaar | Zodra er vijf minuten niets bij is gekomen, zodat tien toewijzingen achter elkaar één bericht zijn. Niet als hij het zichzelf toewijst. |
| Deadline | De eigenaar | Een dag vooraf en op de dag dat het te laat wordt, samen in één bericht per dag |
| Grimevolgorde | Opgeroepen spelers | Bij vrijgeven, en bij een wijziging van hun tijd daarna |

## Rechten

| Wie | Kan |
| --- | --- |
| Regie, beheerder | Alles zien en bewerken |
| Afdelingshoofd | Eigen afdeling bewerken, andere afdelingen lezen, kosten van alles zien |
| Lid van een afdeling | Werk van de eigen afdeling toevoegen en bijwerken, andere afdelingen lezen zonder kosten |
| Speler | Eigen looks zien, eigen onderdelen en taken bijwerken, de grimevolgorde en de rekwisietenlijst lezen |
| Schrijver | Rekwisieten, decor en techniek bewerken zoals in fase 1, zonder kosten te zien. De rest lezen. |

Wie een rekwisiet, decorstuk of cue regelt zonder bij de afdeling te horen, werkt alleen de status bij. Een losse taak past de eigenaar helemaal aan. Wie de kosten van een afdeling niet ziet, kan ze ook niet invullen. Een losse taak zonder afdeling is van de regie en van wie hem doet.

## Ontwerpen

De ontwerpen staan in `docs/design/`. Het overzicht in `docs/design/README.md` zegt welk bestand bij welk scherm hoort.

| Scherm | Bestand | Afbeelding |
| --- | --- | --- |
| Overzicht | `Afdelingen.dc.html` | 22 |
| Kostuum | `Kostuum.dc.html` | 22 |
| Kleedwissels | `Kleedwissels.dc.html` | 23 |
| Grime | `Grime.dc.html` | 23 |
| Rekwisieten | `Rekwisieten.dc.html` | 24 |
| Decor | `Decor.dc.html` | 24 |
| Techniek | `Techniek.dc.html` | 25 |
| Taken | `Taken.dc.html` | 25 |
| Mobiel: mijn taken, mijn look, grime, rekwisieten | `MobielTaken`, `MobielLook`, `MobielGrime`, `MobielRekwisieten` | 26 |
| Donker: grime, cuelijst, mobiel grime en rekwisieten | `DonkerGrime`, `DonkerTechniek`, `DonkerMobielGrime`, `DonkerMobielRekwisieten` | 27 |

## Acceptatiecriteria

- [x] Een nieuwe markering voor een rekwisiet in scène 4 geeft een rekwisiet met status gezocht en zonder eigenaar. Het staat op de tab Rekwisieten en in de kolom te doen van het takenbord.
- [x] De status van dat rekwisiet wijzigen op de tab Rekwisieten verplaatst de kaart op het bord, en andersom. Er is in de database geen tweede rij die de status bijhoudt.
- [x] Na een revisie waarin 'Plaat Zomerhits' niet meer voorkomt, staat het rekwisiet op vervallen, met zijn kosten, en staat het onder 'Vraagt aandacht'.
- [x] Ruth heeft drie looks. Bij Annabel staan vier onderdelen; 'Heb ik' bij de pruik zet dat onderdeel op klaar en de look van te laat naar bezig.
- [x] Een speler kan de look van een andere speler niet opvragen, ook niet met een directe URL naar een foto.
- [x] De wissel van Ruth in scène 8, deel 2 staat bovenaan met 0:40 en is rood. Met de grens op 0:30 is hij niet meer rood.
- [x] Zonder gemeten duur toont de lijst dat de tijden geschat zijn. Na het klokken van een doorloop gebruiken de wissels de gemeten duur.
- [x] Het voorstel voor dinsdag 22 december zet negen spelers op twee stoelen vanaf 18:15, op volgorde van eerste opkomst, en markeert Freya met 25 minuten.
- [x] Een speler verslepen in de grimevolgorde schuift de tijden van die stoel mee. Na een afmelding verdwijnt alleen die speler; de rest blijft staan.
- [x] Na vrijgeven ziet Ruth op haar telefoon 19:05, stoel 2, 25 minuten, en krijgt ze een melding.
- [x] Een markering voor licht in scène 4 geeft een cue met het volgende vrije nummer. Een cue ertussen krijgt een letter. Hernummeren vraagt om bevestiging.
- [x] 'Voorstelling volgen' loopt met de pijltjestoetsen door de cues en werkt zonder verbinding als de pagina eenmaal geladen is.
- [x] Bij klaarleggen vinkt iemand drie van de vier rekwisieten van scène 1 af. De voortgang toont 3 van 20 en de status van de rekwisieten is niet veranderd.
- [x] Het overzicht toont '51 van 80 klaar · € 337,15' en de vier afdelingen tellen daar samen op uit.
- [x] Een lid van decor ziet geen kosten van kostuum. Een speler ziet alleen de € 24,95 van zijn eigen pruik.
- [x] De balk 'Rekwisieten' op de tijdlijn toont 12 van 20 en volgt de statussen.
- [x] De print van de grime per speler uit fase 1 toont de foto's en onderdelen uit de looks.
- [x] Alle nieuwe schermen werken in licht en donker en volgen `docs/fase-3-stijl.md`.

## Open vragen

| Vraag | Voorstel |
| --- | --- |
| Hoe wordt een doorloop geklokt? | Voorgelegd en gebouwd: een scherm bij de afspraak met één grote knop 'Volgende scène'. |
| Is de schatting op leestempo bruikbaar? | Vergelijk na de eerste geklokte doorloop schatting en meting per scène. Wijkt het meer dan een kwart af, toon geschatte wissels dan zonder kleur. |
| Heeft één speler binnen één rol meer dan één look? | Nee in deze fase. Een verandering binnen een rol staat in de beschrijving. Komt het vaak voor, dan krijgt een look later varianten per scène. |
| Hoe lang duurt de grime van een speler? | Een duur per look, standaard tien minuten. De grime past hem aan per rij in de volgorde. |
| Telt de band mee in de grimevolgorde? | Alleen wie een look met grimetijd heeft. |
| Wat gebeurt er met kosten van iets dat vervalt? | Ze blijven meetellen tot het ding is verwijderd. |
| Moet volgen gedeeld worden tussen licht en geluid? | Niet in deze fase. Elk apparaat heeft zijn eigen positie. |
| Mag een speler zelf een foto bij zijn look zetten? | Ja, bij zijn eigen look. Kostuum kan hem verwijderen. |
