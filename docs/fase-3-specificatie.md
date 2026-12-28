# PlayScript fase 3: stijl en oefenen met audio

27 december 2026 · Leon

## Samenvatting

Fase 3 heeft twee delen. Eerst krijgt alles wat in fase 1 en 2 is gebouwd de nieuwe stijl. Daarna komt oefenen met audio: een speler oefent zijn tekst met de stemmen van zijn tegenspelers.

Spelers spreken hun eigen regels in. Wie oefent, hoort de opname van de speler uit zijn eigen generatie. Is er geen opname, dan klinkt een stem van de server, en als ook die ontbreekt de stem van de browser. Na een revisie valt een gewijzigde regel terug op de computerstem tot hij opnieuw is ingesproken.

De regie ziet wie heeft ingesproken, kan opnames beluisteren en afkeuren, en ziet per scène hoe vaak iemand heeft geoefend. De band kan opnames van nummers toevoegen, die meespelen bij het oefenen. Een scène is vooraf te downloaden om zonder internet te oefenen.

De schatting voor fase 3 is 125 tot 205 uur, waarvan 15 tot 25 voor de stijl.

## Afbakening

| Onderdeel | In fase 3 |
| --- | --- |
| Nieuwe stijl voor alle schermen van fase 1 en 2 | Ja, als eerste |
| Vier modi: lezen, luisteren, tegenspeler, wachtwoord | Ja |
| Inspreken door spelers, met overzicht van wat nog moet | Ja |
| Stem van de server als terugval, stem van de browser daarna | Ja |
| Terugval en verzoek om opnieuw in te spreken na een revisie | Ja |
| Regie: beluisteren, afkeuren, notitie | Ja |
| Regie: wie heeft ingesproken, wie heeft geoefend | Ja |
| Opnames van de band bij muzieknummers | Ja |
| Offline oefenen per scène | Ja |
| Opnames verwijderen na afloop van de productie | Ja |
| Stemmen klonen of een stem namaken | Nee, nooit |
| Geluidseffecten afspelen | Nee |
| Spraakherkenning die controleert of de tekst klopt | Nee |
| Opnames delen buiten de productie | Nee |
| Taken, looks en grime | Nee, fase 4 |

## De stijl

Alles wat gebouwd is, gaat over van de eerste stijl naar de nieuwe: crème, donkere contouren, leigrijs voor wat actief is, groen voor de hoofdactie, een schreefletter voor titels. De indeling van de schermen blijft gelijk en er verandert geen gedrag.

De regels, de vertaling van oude naar nieuwe tokens en de controlelijst staan in `docs/fase-3-stijl.md`. De schermen van fase 3 zijn alleen in de nieuwe stijl ontworpen.

## Oefenen

Het oefenscherm toont een scène als een reeks kaarten, één per claus. Bovenaan kies je de modus.

| Modus | Wat je hoort | Wat je ziet | Jouw regel |
| --- | --- | --- | --- |
| Lezen | Niets | De hele tekst, eigen regels uitgelicht | Zichtbaar |
| Luisteren | Alles, ook je eigen regels | De hele tekst, de regel die speelt is omlijnd | Wordt afgespeeld met je eigen opname |
| Tegenspeler | De anderen | De tekst van de anderen | Verborgen tot je tikt; de tool wacht |
| Wachtwoord | De laatste woorden vóór jouw regel | Alleen die laatste woorden | Verborgen tot je tikt |

Lezen bestaat sinds fase 1. De andere drie zijn nieuw.

Bij tegenspeler en wachtwoord wacht de tool op jouw regel tot je tikt. Wie dat wil, zet 'vanzelf doorgaan' aan: dan gaat het verder na vier seconden stilte. In de wachtwoordmodus geef je na het tonen aan of je de regel wist. Dat blijft op het toestel en gaat niet naar de server.

Onder de tekst staan de bediening en de voortgang: vorige, pauze, volgende, tempo, herhaal de laatste regel en instellingen. Het wachtwoord is de laatste zin van de vorige claus, met een maximum van twaalf woorden.

### Instellingen

| Instelling | Standaard | Toelichting |
| --- | --- | --- |
| Regie voorlezen | Uit | Uit: regie staat in beeld. Aan: regie wordt ook voorgelezen, met een andere stem dan de dialoog. |
| Muziek meespelen | Aan | Speelt de opname van de band op de plek van het nummer. Zonder opname gaat het oefenen door. |
| Vanzelf doorgaan | Uit | Na vier seconden stilte |
| Tempo | 1× | 0,8×, 1× of 1,2× |
| Begin bij | Regel 1 | Een scène oefenen vanaf een gekozen regel |

De instellingen gelden per gebruiker en worden bewaard.

Op hetzelfde scherm staat per personage in de scène welke stem je hoort, met een knop om hem te beluisteren.

'Regie voorlezen' leest losse regie-alinea's. Vrije tekst en regie binnen een claus worden getoond en niet voorgelezen. In de modus lezen klinkt niets en telt niets.

De stem van de server maakt acht stemmen uit twee: de gekozen mannen- en vrouwenstem, elk op vier hoogtes. Regie heeft een negende stem, die geen personage kan krijgen. Een personage krijgt vanzelf de stem die in zijn scènes het minst klinkt; bij meer dan acht personages in een scène klinken er twee gelijk. De tool weet niet of een personage een man of een vrouw is. Beheerder en regie kiezen daarom per personage een stem op het scherm Personages, met een knop om hem te horen.

Is een regel nog niet gemaakt, dan klinkt zolang de stem van de browser. Het oefenscherm neemt nieuwe regels over terwijl het open staat.

De stem van de browser is een Nederlandse stem van het apparaat zelf. Personages krijgen om en om een andere stem of toonhoogte. Heeft het apparaat er zelf geen, maar de browser wel een via internet, dan klinkt die; de tekst van de regel gaat dan naar de maker van de browser. Is er helemaal geen Nederlandse stem, dan spreekt de standaardstem van het apparaat. Kan het apparaat niet spreken, dan loopt de scène in stilte door, zo lang als de regel ongeveer duurt.

Laadt een opname niet, dan klinkt voor die regel de computerstem en staat dat op de kaart.

### Als het scherm uitgaat

Tijdens het afspelen houdt de tool het scherm aan, als de browser dat toestaat. Gaat het scherm toch uit, of gaat de speler naar een andere app, dan pauzeert het oefenen. Daarna gaat het met de afspeelknop verder bij het begin van dezelfde regel. Doorspelen met het scherm uit kan niet: een telefoon stopt dan de stem van de browser.

## Welke stem klinkt

Voor elke claus van een ander kiest de tool een bron, in deze volgorde.

1. De opname van de speler die dit personage speelt in de generatie van de scène. Alleen als de opname goed is: niet vervallen, niet afgekeurd.
2. De stem van de server voor dit personage.
3. De stem van de browser.

Een speler hoort de spelers van zijn eigen generatie. Selma speelt Marilou in generatie A en hoort in scène 1 Greet als Nadine. Ontbreekt de opname van Greet, dan klinkt de computerstem. De opname van Nadine uit generatie B wordt niet gebruikt.

Bijrollen hebben geen generatie. Daar klinkt de opname van de ene speler die de rol heeft.

Op elke kaart staat welke bron klinkt: 'Opname van Greet' of 'Computerstem'. Mist er binnen één personage een enkele regel, dan klinkt alleen die regel met de computerstem.

## Inspreken

Een speler spreekt zijn eigen regels in, regel voor regel. Het scherm toont de regel groot, de laatste woorden van de vorige claus erboven, en een geluidsgolf tijdens de opname. Na de opname kan hij terugluisteren, opnieuw doen of opslaan en naar de volgende regel gaan. Een regel overslaan kan.

Het overzicht toont hoeveel regels er nog te doen zijn, per scène, en een schatting van de tijd. Regels vallen in vier groepen: klaar, nog niet ingesproken, opnieuw na een revisie en afgekeurd. Een notitie van de regie staat bovenaan.

Bij de eerste opname ziet de speler één keer wie de opname kan horen en wanneer hij wordt verwijderd, en geeft hij toestemming. Zonder toestemming kan hij niet inspreken, maar wel oefenen.

De server maakt van elke opname één formaat, haalt stilte aan begin en eind weg en trekt het volume gelijk, zodat opnames van verschillende telefoons even hard klinken.

## Na een revisie

Als de regie een revisie vastlegt, vervalt de opname van elke regel die inhoudelijk is gewijzigd. De opname blijft bewaard maar wordt niet meer afgespeeld. De regel valt terug op de computerstem, en de speler ziet hem in zijn overzicht onder 'opnieuw'.

Een wijziging die als kleine wijziging is gemarkeerd, zoals een tikfout, laat de opname geldig. Dat veld bestaat sinds fase 1.

Het gaat om de gesproken woorden. Wie de nieuwe tekst al had ingesproken voor de revisie, houdt zijn opname. Is alleen een regieaanwijzing in de regel anders, dan blijft de opname ook geldig.

Wie regels opnieuw moet doen, krijgt één bericht met het aantal per scène. Dat bericht noemt ook de revisie en komt in plaats van 'Script bijgewerkt'.

Wie oefent, ziet bij zo'n regel dat hij is gewijzigd en dat er een nieuwe opname volgt.

## De regie beoordeelt

Het scherm Audio heeft drie tabs.

Opnames toont per speler hoeveel regels zijn ingesproken, hoeveel opnieuw moeten en hoeveel zijn afgekeurd. Het is te filteren op generatie en bijrollen. Wie een speler kiest, ziet diens opnames per scène en kan ze afspelen. De regie kan een opname afkeuren met een notitie. De speler krijgt dan een melding en ziet de notitie bij het inspreken. Een afgekeurde opname wordt niet meer afgespeeld. 'Toch goedkeuren' draait dat terug. Alleen een goede of afgekeurde opname is te beoordelen, geen vervallen opname.

Een melding over afgekeurde opnames gaat tien minuten na de eerste afkeuring weg, met alles wat er in die tijd is afgekeurd. De notitie staat in de e-mail en niet in de pushmelding.

Oefenen toont per speler en scène hoe vaak er is geoefend en op welke dag voor het laatst, geteld vanaf de laatste revisie. Er zijn geen tijden, geen duur en geen overzicht per sessie.

Muziek toont de muzieknummers uit het draaiboek. Per nummer kan de band of de regie een opname uploaden of vervangen en kiezen of die meespeelt bij het oefenen. Een opname is ook weer te verwijderen. Tot een nieuwe opname klaar is, blijft de oude klinken. De band ziet onder Audio alleen deze tab.

Een nummer hoort bij de scène ervoor en klinkt na de laatste regel; staat er geen scène voor, dan klinkt het voor de eerste regel van de scène erna. Is het nummer als muziek gemarkeerd in de tekst van de scène ervoor of erna, dan klinkt het na die alinea.

Muziek klinkt in de modi luisteren en tegenspeler, altijd op gewoon tempo. In de wachtwoordmodus klinken alleen wachtwoorden. Staat er na de laatste regel nog muziek, dan telt de scène al als geoefend bij die muziek. Een nummer zonder opname, of met 'speelt mee' uit, staat niet in het oefenscherm.

De regie kan met één knop iedereen herinneren die nog regels moet inspreken. Dat gaat via de meldingen van fase 2. De knop toont eerst hoeveel spelers een bericht krijgen.

| Melding | Standaard e-mail | Standaard push |
| --- | --- | --- |
| Opname afgekeurd | Aan | Aan |
| Nog of opnieuw inspreken: na een revisie en bij een herinnering | Aan | Aan |

Deze twee staan alleen in de voorkeuren van wie een rol heeft.

## Wat de speler van zichzelf ziet

Het scherm 'Mijn voortgang' toont de speler dezelfde aantallen die de regie ziet: hoe vaak per scène en wanneer voor het laatst. Er staat bij dat de regie deze aantallen ook ziet.

De tool houdt niet meer bij dan dat. Er is geen tabel met losse oefensessies.

## Offline

Een scène is te downloaden met de tekst en alle stemmen die bij het oefenen zouden klinken, en de muziek als die meespeelt. Daarna werkt oefenen in alle modi zonder internet.

| Toestand | Wat de speler ziet |
| --- | --- |
| Niet gedownload | Grootte en een knop om te downloaden |
| Op dit toestel | Een label en de grootte |
| Bijgewerkt sinds de download | Een knop om bij te werken |

De speler kan kiezen om alleen via wifi te downloaden en om een nieuwe revisie vanzelf op te halen. Hij ziet hoeveel ruimte de downloads innemen en kan alles wissen.

Inspreken werkt niet offline. Het aantal keren oefenen wordt offline bijgehouden en verstuurd zodra er weer verbinding is.

Offline bouwt voort op de installatie op het beginscherm uit fase 2.

Hoe het werkt:

- Zolang er verbinding is, antwoordt de server. Pas als die niet bereikbaar is, komt de scène van het toestel. Zo bepaalt de server wie wat mag openen.
- Downloads horen bij één persoon. Uitloggen wist alles, en inloggen als een ander lid ook. Een verlopen sessie wist niets: dezelfde persoon kan offline verder. Wie het toestel dan in handen heeft, kan de scènes openen tot iemand uitlogt of alles wist.
- Een scène is bijgewerkt na een nieuwe revisie, en ook als de tekst, een opname, een stem of de muziek verandert. Bij het bijwerken worden alleen gewijzigde geluiden opgehaald.
- Is een opname verwijderd, afgekeurd of vervallen, dan verdwijnt hij bij de eerstvolgende verbinding ook van het toestel. Tot de scène is bijgewerkt klinkt daar de computerstem.
- Opent iemand de tool zonder verbinding, dan komt hij op 'Offline oefenen'.
- Offline gekozen instellingen worden later verstuurd. Van het oefenen bewaart het toestel per scène het aantal en de laatste dag. Oefenen met de tekst van een vorige revisie telt niet mee voor de nieuwe.
- Een iPhone en een computer vertellen niet of ze op wifi zitten. Daar staat 'Alleen via wifi' niet op het scherm, en staat 'Nieuwe revisie vanzelf ophalen' eerst uit.
- Zonder stem van de server klinkt de stem van het toestel. Heeft dat zelf geen Nederlandse stem, dan blijft het offline stil bij regels zonder opname.

## Bewaren en verwijderen

Opnames zijn te horen voor de spelers en de regie van de productie, en voor niemand anders. Ze zijn niet te downloaden als los bestand.

Een speler kan zijn eigen opnames altijd verwijderen, per regel of allemaal.

Opnames verdwijnen niet vanzelf na een productie, ook niet als de regie haar afsluit. Afsluiten stopt het inspreken en is terug te draaien. Opnames van spelers blijven tot de speler ze verwijdert, opnames van de band tot iemand ze weghaalt.

Er worden geen stemmen gekloond en opnames worden niet gebruikt om een stem na te maken, ook niet voor de computerstem.

## Rechten

| Handeling | Beheerder en regie | Speler | Band | Overige crew |
| --- | --- | --- | --- | --- |
| Oefenen in alle modi | Ja | Ja | Nee | Nee |
| Eigen regels inspreken | Ja, als ze een rol hebben | Ja | Nee | Nee |
| Opnames van medespelers horen tijdens het oefenen | Ja | Ja | Nee | Nee |
| Opnames los beluisteren en afkeuren | Ja | Nee | Nee | Nee |
| Zien wie heeft ingesproken en geoefend | Ja | Alleen zichzelf | Nee | Nee |
| Opname van een nummer uploaden, vervangen of verwijderen | Ja | Nee | Ja | Nee |
| Opname van een nummer horen | Ja | Ja, bij het oefenen | Ja | Nee |

## Ontwerpen

De ontwerpen staan in `docs/design/`. Het overzicht in `docs/design/README.md` zegt op welke schermafbeelding elk scherm staat.

| Bestand | Scherm |
| --- | --- |
| `MobielScript.dc.html` | Mobiel, oefenen: tegenspeler, met de vier modi |
| `MobielOefenLuisteren.dc.html` | Mobiel, oefenen: luisteren, met een muzieknummer |
| `MobielOefenWachtwoord.dc.html` | Mobiel, oefenen: wachtwoord |
| `MobielOefenInstellingen.dc.html` | Mobiel, instellingen en stemmen |
| `MobielInspreken.dc.html` | Mobiel, een regel inspreken |
| `MobielInspreekOverzicht.dc.html` | Mobiel, inspreken: overzicht |
| `MobielVoortgang.dc.html` | Mobiel, mijn voortgang |
| `MobielOffline.dc.html` | Mobiel, offline oefenen |
| `Audio.dc.html` | Desktop, opnames beluisteren en afkeuren |
| `AudioOefenen.dc.html` | Desktop, wie heeft geoefend |
| `AudioMuziek.dc.html` | Desktop, opnames van de band |

## Acceptatiecriteria

Hoe elk punt is aangetoond, staat in [acceptatie-fase-3.md](acceptatie-fase-3.md).

- [x] Alle schermen van fase 1 en 2 volgen de nieuwe stijl in licht en donker, en de controlelijst in `docs/fase-3-stijl.md` is afgewerkt.
- [x] Geen scherm laadt een lettertype of ander bestand van een derde partij.
- [ ] Een speler spreekt een regel in op een iPhone en op een Android-telefoon. Een medespeler hoort die opname op beide soorten telefoons.
- [x] Selma (Marilou A) hoort in scène 1 de opname van Greet voor Nadine. Zonder opname van Greet hoort ze de computerstem, niet de Nadine van een andere generatie.
- [x] In de tegenspelermodus wacht de tool op de eigen regel tot de speler tikt. Met 'vanzelf doorgaan' gaat hij na vier seconden verder.
- [x] In de wachtwoordmodus klinken alleen de laatste woorden vóór de eigen regel.
- [x] Met 'regie voorlezen' aan wordt een regieaanwijzing voorgelezen met een andere stem dan de dialoog.
- [x] Een nummer met een opname speelt mee op de plek waar het in het draaiboek staat, en is over te slaan.
- [x] Na een revisie valt een gewijzigde regel terug op de computerstem en staat hij bij de speler onder 'opnieuw'. Een kleine wijziging laat de opname geldig.
- [x] De regie keurt een opname af met een notitie. De speler krijgt een melding, ziet de notitie en de opname wordt niet meer afgespeeld.
- [x] De regie ziet voor Selma '3 keer, zondag' bij scène 1 en nergens een tijdstip of een duur. Selma ziet hetzelfde op 'Mijn voortgang'.
- [x] Een gedownloade scène is in vliegtuigmodus te oefenen in alle modi, met dezelfde stemmen als online.
- [x] Na een nieuwe revisie toont een gedownloade scène 'bijwerken'.
- [x] Een speler verwijdert zijn opnames en ze zijn direct onbruikbaar voor anderen.
- [x] Na het afsluiten van een productie kan niemand meer inspreken en blijven alle opnames bewaard.
- [x] Een crewlid zonder rol kan geen opname van een speler opvragen, ook niet met een directe URL.
- [x] Zonder de stem van de server werkt alles door met de stem van de browser.

## Open vragen

| Vraag | Voorstel |
| --- | --- |
| Is de stem van de server goed genoeg in het Nederlands? | Ja. Beproefd en gekozen, zie `docs/fase-3-proef-stem.md`. |
| Wie spreekt een regel in een scène met twee generaties? | Een blok krijgt een optionele generatie. Zonder generatie geldt de generatie van de scène. Scène 13 van het Winterspel heeft dit nodig. |
| Welke stem krijgt welk personage van de server? | Per personage te kiezen uit de beschikbare stemmen. Standaard wisselend, zodat twee personages in één scène verschillend klinken. |
| Mag de regie een opname zelf vervangen of inkorten? | Nee. Alleen afkeuren. De stem is van de speler. |
| Hoe lang mag één opname zijn? | Zestig seconden. Langere clausen worden in het script meestal al gesplitst. |
| Telt een afgebroken oefening mee? | Alleen als de speler de laatste regel van de scène of van zijn gekozen deel bereikt. |
| Krijgt de band ook een oefenmodus? | Niet in fase 3. |
| Mogen spelers opnames van elkaar horen buiten het oefenen? | Nee. Alleen als onderdeel van een scène. |
| Wat als een speler geen toestemming geeft? | Zijn regels klinken met de computerstem. De regie ziet dat hij niet inspreekt, niet waarom. |
