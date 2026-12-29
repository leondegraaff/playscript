# PlayScript fase 2: planning

27 december 2026 · Leon

## Samenvatting

Fase 2 voegt de planning van de hele productie toe aan de tool. Iedereen geeft op wanneer hij niet kan, de regie plant afspraken en geeft het rooster vrij, en ieder ziet zijn eigen rooster op zijn telefoon. Het vervangt de Google Sheet waarin beschikbaarheid nu wordt bijgehouden.

De fase bouwt voort op fase 1. Wat het script al weet, wordt gebruikt: welke spelers in een scène staan, welke scènes een muzieknummer hebben, welke generatie bij welke scène hoort.

Het voorbeeld is weer het Winterspel 2026: 27 spelers, een band, techniek, decor en grime, samen 46 mensen. De repetities lopen van eind oktober tot half december, de voorstellingen zijn op 22 en 23 december.

De schatting voor fase 2 is 130 tot 220 uur.

## Afbakening

| Onderdeel | In fase 2 |
| --- | --- |
| Beschikbaarheid opgeven door spelers, band, techniek, decor en grime | Ja |
| Vijf soorten afspraken naast de repetitie | Ja |
| Repetitie plannen met scènes, volledigheid en suggesties | Ja |
| Rooster met concept en vrijgegeven | Ja |
| Mijn rooster op mobiel, 'ik kom' en afmelden | Ja |
| Afmelding met gevolgen voor de regie | Ja |
| Intekenen voor een bouwdag | Ja |
| Tijdsloten voor passen | Ja |
| Tijdlijn van de productie | Ja |
| Meldingen per e-mail, bericht voor WhatsApp, agenda-feed, push | Ja |
| Oproeplijst repetitie en oproeplijst voorstelling als pdf | Ja |
| Aanwezigheid achteraf bijhouden | Alleen het veld, geen scherm |
| Grimevolgorde op een voorstellingsdag | Nee, fase 4 |
| Taken per afdeling | Nee, fase 4 |
| Automatisch een heel rooster genereren | Nee |
| Afhankelijkheden tussen periodes op de tijdlijn | Nee |
| Koppeling met de WhatsApp-API | Nee |

De tool stelt voor en rekent door. De regie beslist. Er is geen knop die het hele seizoen in één keer inplant.

## Twee manieren van nodig zijn

Wie bij een afspraak moet zijn, volgt op twee manieren.

Spelers zijn nodig via scènes. De regie kiest scène 4 en de tool weet uit de bezetting wie erin staat. Bij een scène met meerdere generaties geldt dat voor elke generatie die in de afspraak is gekozen.

Crew en band zijn nodig via het soort afspraak en hun afdeling. Een bouwdag is voor decor, een generale voor iedereen. Bij een repetitie zijn ze er alleen als de regie ze erbij vraagt. De band hoort bij scènes met een muzieknummer; dat staat in het draaiboek en de tool stelt het voor.

Fase 1 kent de afdelingen techniek, decor en rekwisieten. Fase 2 voegt band en grime en kleding toe.

## Soorten afspraken

| Soort | Wie | Hoe iemand erbij komt | Eigen aan deze soort |
| --- | --- | --- | --- |
| Repetitie | Spelers van de gekozen scènes, eventueel band of crew | Opgeroepen via scènes | Begintijd per scène, volledigheid per scène |
| Doorloop | Spelers, band, techniek, decor | Opgeroepen per groep | Hele stuk, tijd per groep |
| Generale | Iedereen | Opgeroepen per groep | Tijd per groep, in kostuum |
| Voorstelling | Iedereen | Opgeroepen per groep | Tijd per groep, verloop van de avond |
| Bouwdag | Een afdeling, aangevuld met vrijwilligers | Zelf intekenen | Aantal helpers, taken, sluitdatum |
| Passen | Een deel van de spelers | Tijdslot kiezen of ingedeeld worden | Duur per tijdslot |

Elke afspraak heeft een datum, begin- en eindtijd, locatie, een bericht en een status: concept of vrijgegeven.

Bij doorloop, generale en voorstelling heeft elke groep een eigen tijd om aanwezig te zijn. In het ontwerp van de generale op zaterdag 19 december: decor en techniek om 11:00, grime en kleding om 11:30, spelers om 12:00, band om 12:30, aanvang 13:00.

## Beschikbaarheid

Zo werkt het nu: de regie geeft ruim data op, laat dagen weg waarop ze zelf niet kan, en iedereen vult in een Google Sheet in wanneer hij kan. De tool houdt die volgorde aan en maakt het invullen op een telefoon makkelijk.

1. De regie zet data klaar, met per datum een tijd en eventueel een soort afspraak. Ze kiest een datum waarop iedereen bevestigd moet hebben.
2. Elk lid krijgt de lijst. Elke datum staat standaard op 'kan'. Je past alleen de uitzonderingen aan: misschien, niet, of pas vanaf een tijd.
3. Wie langer weg is, voegt een periode afwezig toe. Alle data in die periode gaan op 'niet'.
4. Je bevestigt de lijst. Pas daarna telt 'kan' als een antwoord.
5. De regie ziet per datum wie kan, wie niet, en wie nog niet heeft bevestigd.

Wie niet bevestigt, staat als 'geen reactie'. Dat is iets anders dan 'kan' en telt niet mee als beschikbaar.

In het overzicht van de regie staan de mensen in de rijen en de data in de kolommen. Het is te filteren op iedereen, een generatie, band, techniek of decor. Onderaan staat per datum hoeveel mensen kunnen en wat er al is ingepland.

## Een repetitie plannen

De regie kiest een datum en ziet welke scènes die avond kunnen. Per scène zijn er drie uitkomsten.

| Uitkomst | Betekenis |
| --- | --- |
| Compleet | Alle spelers van de scène kunnen |
| Compleet vanaf een tijd | Alle spelers kunnen, maar één of meer pas later |
| Mist iemand | Eén of meer spelers kunnen niet; de tool noemt wie |

Wie 'misschien' heeft opgegeven, maakt een scène niet compleet. De tool noemt de naam met 'misschien' erbij. Wie eerder weg moet, telt alleen mee voor een scène die dan al klaar is.

De tool stelt scènes voor die bij de keuze passen. Een scène past als hij dezelfde spelers heeft, of weinig extra spelers, en bij voorkeur hetzelfde decor. In het ontwerp: scène 1 en 4 spelen allebei in de platenzaak en delen vier spelers, dus samen plannen scheelt een decorwissel.

Elke scène krijgt een begintijd. Spelers die alleen in een latere scène staan, worden pas vanaf die tijd opgeroepen. Iemand die pas vanaf 20:00 kan, past in een scène die om 20:15 begint.

De regie kan band, techniek, decor of grime erbij vragen. Bij een scène met een muzieknummer stelt de tool de band voor.

De tool houdt bij welke scènes nog nergens zijn ingepland en welke scènes door hun bezetting moeilijk te plannen zijn. Scène 13 van het Winterspel heeft generatie A en C samen nodig, tien spelers.

## Rooster en vrijgeven

Het rooster is de lijst van alle afspraken met soort, wie er nodig is en status. Het is te filteren op soort, groep en status.

Een afspraak begint als concept. Alleen de regie ziet hem. Bij vrijgeven krijgt iedereen die is opgeroepen een melding en verschijnt de afspraak in zijn rooster.

Een vrijgegeven afspraak wijzigen kan. Wie erdoor geraakt wordt, krijgt een melding 'rooster gewijzigd' met wat er anders is. Wie niet meer nodig is, krijgt dat ook te horen.

De klaargezette data die niet zijn gebruikt, vervallen pas als de regie de ronde sluit. Ze ziet vooraf hoeveel dat er zijn. Vrijgeven laat ze staan, omdat een rooster ook in delen vrij te geven is.

## Mijn rooster

Op mobiel ziet ieder zijn eigen afspraken, de eerstvolgende bovenaan. Per afspraak staat het soort, de tijd waarop hij zelf aanwezig moet zijn en een korte regel over wat er gebeurt.

Bij de eerstvolgende afspraak staan twee knoppen: 'Ik kom' en 'Afmelden'. Met één knop zet je het hele rooster in je eigen agenda.

Het rooster toont de eigen tijd. Selma staat bij de generale om 12:00, omdat spelers dan aanwezig moeten zijn, ook al begint de generale om 13:00.

## Afmelden

Afmelden kan tot het begin van de afspraak, met een korte reden. De regie krijgt meteen een melding.

De regie ziet bij een afmelding wat de gevolgen zijn. In het ontwerp meldt Joris (Percy A) zich af voor dinsdag 10 november. Scène 4 blijft compleet met vier van de vier spelers. Scène 1 is niet meer compleet: zes van de zeven, Percy A ontbreekt. De tool toont ook wie er alleen voor scène 1 zou komen, Pien en Mare.

De regie kiest zelf: het rooster aanpassen, het laten staan, of een bericht sturen. De tool stelt geen vervangende scène of datum voor.

Een afmelding is open tot de regie hem heeft afgehandeld. Open afmeldingen staan als teller op de tab en als rood label bij de afspraak in het rooster.

## Intekenen en tijdsloten

Een bouwdag roept niemand op. De regie geeft op hoeveel helpers er nodig zijn, welke groepen mogen intekenen, tot wanneer, en wat er gedaan moet worden. Op mobiel ziet iemand hoeveel helpers er nog nodig zijn, de taken en wie er al komt. Hij kiest de hele middag of een deel en tekent in.

Bij passen krijgt elke speler een tijdslot, één speler tegelijk. De regie kiest de duur, voor welke groepen het is, en of spelers zelf kiezen of dat zij indeelt. Op mobiel staan de tijdsloten onder elkaar. Vrije tijdsloten zijn te kiezen, het eigen tijdslot is uitgelicht en te wijzigen, de tijdsloten van anderen tonen alleen een naam.

## Tijdlijn

De tijdlijn is het overzicht van het hele project voor regie en afdelingshoofden. Hij staat alleen op desktop.

Elke rij is een werkstroom met één balk van begin tot eind. In het ontwerp zijn dat er acht: schrijven, repetities spelers, band, decor, rekwisieten, kostuum en grime, techniek en voorstellingen. De regie voert alleen een naam, een begin en een eind in.

| Onderdeel | Wat het toont |
| --- | --- |
| Balk | De periode. Het gevulde deel is de voortgang. |
| Getal naast de balk | De voortgang in woorden: '10 van 14 scènes' |
| Streepjes onder de balk | Losse afspraken in die periode |
| Stippellijn | Een mijlpaal: script vast, doorloop, generale, première |
| Zwarte lijn | Vandaag |
| Status rechts | Op schema, loopt achter of nog niet gestart |

De status vergelijkt hoe ver de balk gevuld is met hoe ver de periode verstreken is. Een werkstroom loopt achter als de voortgang meer dan 15 procentpunt onder de verstreken tijd ligt. Schrijven staat in het voorbeeld op 10 van 14 scènes terwijl 92 procent van de periode om is, en loopt dus achter.

De voortgang komt uit de tool waar dat kan. In fase 2 zijn drie bronnen beschikbaar: het aantal scènes met status uitgeschreven of verwerkt, het aantal ingeplande data, en het aantal rekwisieten met status klaar. Voor de andere werkstromen vult de regie met de hand in hoeveel er klaar is, zoals '5 van 8 nummers'. Fase 4 vervangt dat door taken en looks.

Er zijn geen afhankelijkheden tussen balken en balken zijn niet te verslepen.

## Meldingen

Iedereen kiest per soort melding hoe hij hem wil krijgen.

| Melding | Standaard e-mail | Standaard push |
| --- | --- | --- |
| Rooster vrijgegeven | Aan | Aan |
| Rooster gewijzigd | Aan | Aan |
| Herinnering een dag vooraf | Uit | Aan |
| Script bijgewerkt | Aan | Uit |
| Reactie op mijn opmerking | Uit | Uit |
| Afmelding, alleen voor regie | Aan | Aan |
| Opruimlijst gedeeld, zie `docs/vaste-taken-specificatie.md` | Aan | Aan |

E-mail is de basis en moet werken zonder iets te installeren.

WhatsApp blijft het kanaal van de groep. De tool maakt een kort bericht met een link, dat de regie zelf in de groep plakt of via de deelknop van de telefoon verstuurt. Er is geen koppeling met WhatsApp.

De agenda-feed is een persoonlijke iCal-link met alleen de eigen afspraken en de eigen tijden. De link bevat een geheim en is in te trekken.

Push werkt via de browser. De tool is daarvoor te installeren op het beginscherm. Op een iPhone werkt push alleen na die installatie. Push is de laatste stap van de fase, zodat de rest er niet op wacht.

Meldingen worden gebundeld. Wie voor vijf afspraken tegelijk wordt opgeroepen, krijgt één bericht.

## Print

| Document | Indeling |
| --- | --- |
| Oproeplijst repetitie | Datum, tijd, locatie, wie je belt bij afmelden. Avondindeling per scène. Lijst van wie verwacht wordt met tijd en afvinkvak. |
| Oproeplijst voorstelling | Aanvang, locatie met adres, wie je belt. Verloop van de avond per tijdstip. Afvinklijst per groep. |

De oproeplijst voor een voorstelling hangt bij de kleedkamer en in de coulissen. Bij 46 mensen zijn het twee pagina's. De grimevolgorde staat er niet op; die komt in fase 4.

Beide zijn zwart-wit en A4, in dezelfde stijl als de printpagina's van fase 1.

## Rechten

| Handeling | Beheerder en regie | Afdelingshoofd | Overige leden |
| --- | --- | --- | --- |
| Eigen beschikbaarheid opgeven | Ja | Ja | Ja |
| Beschikbaarheid van anderen zien | Ja | Eigen afdeling | Nee |
| Afspraak maken en vrijgeven | Ja | Bouwdag en passen van de eigen afdeling | Nee |
| Rooster van iedereen zien | Ja | Ja | Alleen eigen afspraken |
| Afmeldingen afhandelen | Ja | Eigen afdeling | Nee |
| Tijdlijn zien | Ja | Ja | Nee |
| Tijdlijn bewerken | Ja | Nee | Nee |

'Afdelingshoofd' is een nieuw kenmerk van een lid met de rol afdeling. Wie in meer afdelingen zit, is per afdeling hoofd of niet.

Spelers zien van elkaar niet waarom iemand zich afmeldt. Bij een bouwdag en bij passen zien ze wel wie er komt.

## Ontwerpen

De ontwerpen staan in `docs/design/`. `docs/design/README.md` zegt welk scherm op welke schermafbeelding staat.

| Bestand | Scherm |
| --- | --- |
| `Rooster.dc.html` | Desktop, rooster met alle afspraken |
| `Tijdlijn.dc.html` | Desktop, tijdlijn van de productie |
| `Planning.dc.html` | Desktop, beschikbaarheid en scènes inplannen |
| `Afmelding.dc.html` | Desktop, afmelding met gevolgen |
| `AfspraakRepetitie.dc.html` | Desktop, nieuwe afspraak: repetitie |
| `AfspraakNieuw.dc.html` | Desktop, nieuwe afspraak: generale |
| `AfspraakBouwdag.dc.html` | Desktop, nieuwe afspraak: bouwdag |
| `AfspraakPassen.dc.html` | Desktop, nieuwe afspraak: passen |
| `MobielBeschikbaarheid.dc.html` | Mobiel, beschikbaarheid opgeven |
| `MobielRooster.dc.html` | Mobiel, mijn rooster |
| `MobielIntekenen.dc.html` | Mobiel, intekenen voor een bouwdag |
| `MobielPassen.dc.html` | Mobiel, tijdslot kiezen |
| `MobielMeldingen.dc.html` | Mobiel, meldingsvoorkeuren |
| `PrintOproeplijst.dc.html` | Print, oproeplijst repetitie |
| `PrintOproepVoorstelling.dc.html` | Print, oproeplijst voorstelling |

Doorloop en voorstelling hebben geen eigen ontwerp voor 'Nieuwe afspraak'. Ze gebruiken dat van de generale.

De vier planningsschermen op desktop delen een rij tabs: Rooster, Tijdlijn, Beschikbaarheid en Afmeldingen. Op mobiel staat het rooster onder de tab Rooster en staan de meldingsvoorkeuren onder Meer.

## Acceptatiecriteria

- [ ] De regie zet 18 data klaar met een sluitdatum. Elk lid ziet ze op zijn telefoon met 'kan' vooringevuld.
- [ ] Een speler zet één datum op 'niet', één op 'pas vanaf 11:00', voegt een week vakantie toe en bevestigt. De regie ziet precies dat.
- [ ] Wie niet heeft bevestigd, staat als 'geen reactie' en telt niet mee als beschikbaar.
- [ ] Voor dinsdag 10 november toont de tool: scène 4 compleet, scène 1 compleet vanaf 20:00, scène 3 mist één speler, met de naam erbij.
- [ ] Bij scène 4 stelt de tool scène 1 voor, omdat ze spelers en decor delen.
- [ ] Een speler die alleen in de tweede scène van de avond staat, wordt opgeroepen vanaf de begintijd van die scène.
- [ ] Een afspraak in concept is voor spelers onzichtbaar. Na vrijgeven staat hij in hun rooster en krijgen ze één melding.
- [ ] Een generale heeft per groep een eigen tijd. In 'Mijn rooster' en in de agenda-feed staat de tijd van de eigen groep.
- [ ] Een speler meldt zich af. De regie ziet welke scènes die avond niet meer compleet zijn en wie er ontbreekt.
- [ ] Een bouwdag met zes plekken accepteert zes intekeningen. De zevende krijgt te zien dat het vol is.
- [ ] Twee spelers kunnen niet hetzelfde tijdslot kiezen, ook niet als ze tegelijk tikken.
- [ ] De tijdlijn toont acht werkstromen met voortgang, vier mijlpalen en de lijn van vandaag. Schrijven staat op 'loopt achter'.
- [ ] De agenda-feed opent in Google Agenda en in de agenda van een iPhone en werkt zichzelf bij na een wijziging.
- [ ] Het bericht voor WhatsApp bevat datum, tijd, wat er gerepeteerd wordt en een link, en is met de deelknop van de telefoon te versturen.
- [ ] Wie e-mail uitzet voor 'rooster gewijzigd', krijgt die mail niet meer.
- [ ] Beide oproeplijsten komen als pdf op A4 uit de tool.
- [ ] Een speler kan de beschikbaarheid en de afmeldreden van een andere speler niet zien, ook niet met een directe URL.

## Open vragen

| Vraag | Voorstel |
| --- | --- |
| Mag een afdelingshoofd zelf een bouwdag of pasmoment vrijgeven? | Ja, voor de eigen afdeling. De regie ziet het in het rooster. |
| Tot wanneer kan iemand zich afmelden? | Tot het begin van de afspraak. Daarna telt het als niet gekomen. |
| Moet 'Ik kom' verplicht zijn? | Nee. Het is een bevestiging voor wie dat prettig vindt. Geen reactie betekent dat iemand komt. |
| Wie mag zien wie er bij een repetitie is opgeroepen? | Iedereen die zelf is opgeroepen. |
| Hoeveel dagen vooraf gaat de herinnering? | Eén dag, om 18:00. Niet instelbaar in fase 2. |
| Mag de voortgang op de tijdlijn met de hand worden overschreven? | Ja, voor werkstromen zonder bron in de tool. |
| Eén ronde beschikbaarheid per productie, of meerdere? | Meerdere. Een productie vraagt vaak eerst de repetities uit en later de voorstellingsweek. |
| Welke drempel voor 'loopt achter'? | 15 procentpunt. Na een eerste productie bijstellen. |
| Hoe gaat push op een iPhone die de tool niet heeft geïnstalleerd? | Niet. De instelling toont dan een knop 'Zet op beginscherm'. |

## Latere fases

Fase 3 voegt oefenen met audio toe en raakt de planning niet. Fase 4 voegt taken per afdeling, looks en grime toe. Fase 2 houdt daar op drie plekken rekening mee: de tijdlijn heeft een veld voor de bron van de voortgang, een afspraak kan taken hebben, en de oproeplijst voor een voorstelling heeft ruimte voor een grimevolgorde.
