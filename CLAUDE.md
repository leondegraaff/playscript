# PlayScript

Een open source webapplicatie waarin een toneel- of musicalproductie haar script schrijft en waaruit alle versies van dat script komen: voor spelers, techniek, decor en rekwisieten. Deze repository bouwt fase 1, 2, 3, 4 en 5.

De naam staat op één plek (`config/app.php`, `APP_NAME`). Schrijf hem nergens anders uit in code.

## Lees eerst

| Bestand | Wat erin staat |
| --- | --- |
| `docs/fase-1-specificatie.md` | Wat fase 1 is, voor wie, en waarom. De bron van waarheid voor gedrag. |
| `docs/datamodel.md` | Tabellen, kolommen en de regels die het model afdwingt. |
| `docs/bouwplan.md` | De negen stappen in bouwvolgorde, met taken en een klaar-als per stap. |
| `docs/fase-2-specificatie.md` | Wat fase 2 is: beschikbaarheid, afspraken, rooster, afmelden, tijdlijn, meldingen. |
| `docs/fase-2-datamodel.md` | De tabellen van fase 2 en de rekenklassen. |
| `docs/fase-2-bouwplan.md` | De tien stappen van fase 2 met taken en een klaar-als per stap. |
| `docs/fase-3-stijl.md` | De nieuwe stijl, de vertaling van oude naar nieuwe tokens en de controlelijst. Vervangt 'Look en feel' in de specificatie van fase 1. |
| `docs/fase-3-specificatie.md` | Wat fase 3 is: de stijl omzetten en oefenen met audio. |
| `docs/fase-3-datamodel.md` | De tabellen van fase 3 en de rekenklassen. |
| `docs/fase-3-bouwplan.md` | De negen stappen van fase 3 met taken en een klaar-als per stap. |
| `docs/fase-3-proef-stem.md` | De gekozen stemmen van de server, met licenties en metingen. |
| `docs/fase-4-specificatie.md` | Wat fase 4 is: een werkplek per afdeling, looks, kleedwissels, grime, cues en taken. |
| `docs/fase-4-datamodel.md` | De tabellen van fase 4 en de rekenklassen. |
| `docs/fase-4-bouwplan.md` | De tien stappen van fase 4 met taken en een klaar-als per stap. |
| `docs/fase-5-specificatie.md` | Wat fase 5 is: het ideeënbord en het scèneplan. Het datamodel en de zes bouwstappen staan erin. |
| `docs/groot-scherm-specificatie.md` | Uitbreiding op fase 5: ideeën en scèneplan op een groot scherm. Met datamodel en bouwstappen. |
| `docs/aanmelden-en-rolverdeling-specificatie.md` | Aanmelden met een groepslink, meer functies per persoon en de rolverdeling. Met datamodel en zes bouwstappen. De handleiding staat in de wiki. |
| `docs/vaste-taken-specificatie.md` | Groepen en periodes voor taken, taken overnemen of plakken, en de opruimlijst per avond. Met datamodel en zes bouwstappen. De handleiding staat in de wiki. |
| `docs/inventaris-specificatie.md` | De inventaris: spullen, plekken met contactpersoon, kiezen vanuit een afdeling, ophalen en terugbrengen. Met datamodel en zes bouwstappen. De handleiding staat in de wiki. |
| `docs/personagedossier-specificatie.md` | Het personagedossier: delen, wie wat ziet, beelden, relaties en aantekeningen van de speler. Met datamodel en zes bouwstappen. De handleiding staat in de wiki. |
| `docs/talen-specificatie.md` | De talen van de interface en van het script, een taal toevoegen en de woordenlijst met theatertermen. |
| `docs/design/README.md` | Welke ontwerpen er zijn en hoe je ze leest. |
| `docs/design/tokens.css` | Kleuren, contouren, radii en lettertypes voor licht en donker. |
| `voorbeelden/README.md` | Vier documenten van een echte productie en waarvoor je ze gebruikt. Alleen lokaal aanwezig, en de inhoud komt nergens in de repository terug. |

Bij tegenspraak gaat de specificatie voor het datamodel, en het datamodel voor het bouwplan. Meld de tegenspraak en los hem niet stil op.

## Zo werk je

- Bouw de stappen uit `docs/bouwplan.md` (fase 1), `docs/fase-2-bouwplan.md`, `docs/fase-3-bouwplan.md`, `docs/fase-4-bouwplan.md` en `docs/fase-5-specificatie.md` in volgorde. Begin niet aan een stap voordat de vorige aan zijn klaar-als voldoet.
- Eén stap is één of meer kleine commits. Elke commit laat de tests groen.
- Schrijf bij elke stap tests voor het gedrag uit de klaar-als. Feature-tests in Pest voor de backend, Vitest voor losse frontendlogica (herkenning van sprekers, afleiden van wissels).
- Stop en vraag bij een open vraag uit de specificatie die je werk raakt. De tabel 'Open vragen' geeft per vraag een voorstel. Je mag het voorstel volgen als de keuze later goedkoop te wijzigen is; zeg dan welke keuze je maakte. Vraag altijd bij: licentie, naam, alles wat gegevens weggooit.
- Bouw niets uit fase 6 (standalone, film en tv). De specificatie zegt per fase waar rekening mee wordt gehouden; meer dan dat is niet nodig.
- Werk `docs/` bij als gedrag afwijkt van wat er staat, in dezelfde commit.
- De handleidingen voor gebruikers staan in de wiki op GitHub, een eigen git-repository (`playscript.wiki.git`). Werk die op hetzelfde moment bij als de app.

## Stack

- Laravel (laatste stabiele versie), PHP 8.4 of hoger.
- Inertia met React en TypeScript. Geen losse REST-API voor de eigen schermen.
- Tiptap (ProseMirror) voor de editor.
- Tailwind met de tokens uit `docs/design/tokens.css` als CSS-variabelen. Geen losse hex-kleuren in componenten.
- Lettertypes Figtree en Fraunces voor de interface en Inter voor print, meegeleverd in de repository als woff2. Geen verzoeken naar Google Fonts of een andere derde partij.
- ffmpeg in de Docker-image, voor het verwerken van opnames.
- Headless componenten (Radix of React Aria). Geen kant-en-klare UI-kit met een eigen uiterlijk.
- MySQL of PostgreSQL op de server, SQLite voor tests en later standalone.
- Docker Compose voor installatie.

## Harde regels

1. **Geen database-specifieke SQL.** Alles moet op MySQL, PostgreSQL en SQLite draaien. Gebruik de query builder; JSON-kolommen alleen lezen en schrijven als geheel, niet op zoeken.
2. **Geen Filament in schermen die gebruikers zien.** De interface is een eigen omgeving.
3. **Geen uitlegtekst in de interface.** Geen 'zo werkt dit'-vakken, geen hints onder knoppen, geen onboarding-tekst. Labels, titels en foutmeldingen mogen. Uitleg hoort in `docs/`.
4. **De gesproken tekst wordt nooit automatisch gewijzigd.** Herkenning mag het soort van een alinea en de spreker bepalen. De woorden zelf blijven zoals getypt, ook als er een roepnaam in staat.
5. **Elke automatische herkenning is met één keer Ongedaan maken terug te draaien.**
6. **Afgeleid blijft afgeleid.** Wissels, rekwisietenlijsten en 'wie staat op toneel' worden berekend uit het script en nergens als eigen waarheid opgeslagen. Een index voor snelheid mag, als hij uit de bron te herbouwen is.
7. **Rechten gelden per productie** en worden op de server afgedwongen met policies. De frontend verbergt alleen.
8. **Alle interfacetekst staat in vertaalbestanden** (`lang/<taal>`), in elke taal. Een nieuwe tekst komt er in dezelfde commit in alle talen bij. Schermen en mails volgen de taal van de lezer, prints en stem die van het script. Gebruik de woordenlijst in `docs/talen-specificatie.md`.
9. **Licht en donker komen uit dezelfde tokens.** Een component dat alleen in licht klopt, is niet af.
10. **De map `voorbeelden/` wordt niet gecommit** en niet als seed gebruikt. Het script is van de schrijvers.
11. **De tool stelt voor, de regie beslist.** Geen automatisch inplannen, geen automatisch verplaatsen bij een afmelding.
12. **'Geen reactie' is niet 'kan'.** Wie een ronde niet heeft bevestigd, telt nergens als beschikbaar.
13. **Beschikbaarheid en afmeldredenen zijn privé.** Alleen beheerder, regie en het eigen afdelingshoofd zien ze. Dwing dit af in policies en test het met een directe URL.
14. **Ieder ziet zijn eigen tijd.** In 'Mijn rooster', in e-mails en in de agenda-feed staat de tijd waarop die persoon aanwezig moet zijn, niet de begintijd van de afspraak.
15. **Een concept is onzichtbaar.** Niets uit een afspraak in concept mag bij een speler terechtkomen, ook niet via een melding of de feed.
16. **Meldingen worden gebundeld en respecteren de voorkeuren.** Nooit meer dan één bericht per persoon per vrijgave.
17. **Tijden zijn lokale tijden van de productie.** Sla datum en tijd apart op, zonder omrekening naar UTC. De agenda-feed geeft de tijdzone van de installatie mee (`APP_TIMEZONE`).
18. **Geen koppeling met WhatsApp.** Alleen een tekst met een link en de deelknop van het apparaat.
19. **De stijl heeft vaste rollen voor kleur.** Leigrijs is voor wat actief of gekozen is, groen voor de hoofdactie, voortgang en een schakelaar die aan staat, rood voor wat niet kan of niet klopt. Per scherm hoogstens één groene knop. Zie `docs/fase-3-stijl.md`.
20. **Geen bestanden van een derde partij bij het laden.** Geen lettertypes, scripts of afbeeldingen van een ander domein.
21. **Geen stemmen klonen.** Opnames worden afgespeeld zoals ze zijn ingesproken en nergens anders voor gebruikt, ook niet om de computerstem te verbeteren.
22. **Een speler hoort zijn eigen generatie.** Ontbreekt een opname, dan klinkt de computerstem, nooit de opname van een andere generatie.
23. **Eén plek bepaalt welke stem klinkt.** Oefenscherm, instellingen en het offline-pakket gebruiken allemaal `VoiceResolver`.
24. **Opnames zijn niet publiek.** Elk verzoek om een opname gaat langs een policy. Geen publieke adressen, geen adressen die blijven werken na uitloggen.
25. **De tool telt oefenen, hij volgt het niet.** Alleen een aantal en een datum per scène. Geen tijdstip, geen duur, geen losse sessies, ook niet in logbestanden.
26. **De speler ziet wat de regie van hem ziet.** Alles wat de regie over het oefenen van een speler kan zien, staat ook op 'Mijn voortgang'.
27. **De stem is van de speler.** De regie kan een opname afkeuren, niet bewerken of vervangen. Een speler kan zijn opnames altijd verwijderen, en dan is ook het bestand weg.
28. **De stem van de server is optioneel.** Met de container uit werkt alles door met de stem van de browser.
29. **Eén waarheid per ding.** Status, eigenaar, deadline en kosten staan op het rekwisiet, het decorstuk, het onderdeel van een look of de cue zelf. Het takenbord is een weergave daarvan, geen kopie. Alleen een losse taak heeft een eigen rij.
30. **Wat uit het script komt, verdwijnt niet stil.** Valt bij een revisie de laatste markering van een rekwisiet, decorstuk of cue weg, dan krijgt het de status vervallen. Een mens ruimt het op.
31. **Eén plek rekent met tijd.** Kleedwissels, de marge bij grime en de duur van een decorwissel gebruiken allemaal `SceneClock`.
32. **Een voorstel overschrijft geen handwerk.** De grimevolgorde en de cuenummers veranderen alleen als iemand om een nieuw voorstel of om hernummeren vraagt.
33. **Kosten zijn bedragen, geen boekhouding.** Hele centen, geen budget, geen btw, geen bonnetjes. Een speler ziet alleen de kosten van zijn eigen onderdelen.
34. **Foto's van looks zijn niet publiek.** Elk verzoek om een foto gaat langs een policy, net als een opname in fase 3.
35. **Een speler past alleen het zijne aan.** Zijn eigen onderdelen, zijn eigen taken. De rest leest hij.
36. **Een afdeling is geen eiland.** De regie ziet en bewerkt alles. Een afdelingshoofd bewerkt zijn eigen afdeling en leest de andere.
37. **Een plan is onzichtbaar.** Niets uit het ideeënbord of een geplande scène komt bij spelers of afdelingen terecht, ook niet via een print, melding, teller of het offline-pakket. `Scene` verbergt geplande scènes standaard; alleen het scèneplan en het ideeënbord vragen er zelf om.
38. **PlayScript bedenkt niets.** De tool ordent wat mensen invoeren. Hij stelt geen ideeën, scènes of zinnen voor.
39. **Er is één volgorde.** Het scèneplan en het draaiboek zijn hetzelfde. Er is geen plan dat uit de pas kan lopen met het script.
40. **De tekst wint van het plan.** Zodra er tekst is, bepaalt die wie er in een scène zit. Het plan toont het verschil en past niets aan.
41. **Een scherm is geen gebruiker.** Een groot scherm heeft een eigen sleutel, ziet alleen het bord en het plan van één productie, en wijzigt alleen zijn eigen stand.
42. **Wie het plan niet mag zien, kan het ook niet laten zien.** De koppeling van een scherm leunt bij elk verzoek op het recht van degene die koppelde.
43. **Aangemeld is geen lid.** Wie niet is toegelaten, ziet niets van de productie, ook niet met een directe URL.
44. **De rolverdeling laat cijfers zien en geeft geen oordeel.** Geen score, geen voorstel, geen volgorde die de regie niet zelf koos.
45. **Een concept van de rolverdeling is onzichtbaar.** Niets ervan komt bij spelers of afdelingen, ook niet via een melding, print of teller.
46. **Rechten tellen op.** Een lid kan meer functies hebben. Vraag een recht aan het lid, nooit aan één functie.
47. **Een deadline schuift alleen als de regie dat zegt.** Ook als de première verandert.
48. **Overnemen kopieert het werk, niet de mensen.** Geen eigenaar, geen helper en geen naam op een klus gaat vanzelf mee.
49. **Een opruimlijst is onzichtbaar tot hij is gedeeld.** Ook niet via een print, melding of teller.
50. **De inventaris is van de groep.** Een productie gebruikt spullen en bezit ze niet. Wat iets is en waar het hoort, staat op het item. Hoe ver het is, staat op het rekwisiet, het decorstuk of het onderdeel van een look.
51. **In gebruik wordt berekend.** Het volgt uit wat producties hebben gekozen en nog niet hebben teruggebracht, uit wat is uitgeleend en uit hoeveel stuks er kapot zijn, in `InventoryAvailability`. Er is geen veld 'vrij'.
52. **Wie je moet bellen is niet voor iedereen.** Adres, eigenaar, contactpersoon en wie iets leent gaan alleen naar wie iets mag ophalen.
53. **Een label vertelt een vreemde alleen van wie het is.** Naam, telefoonnummer en e-mailadres van de groep, zoals bij Beheer ingevuld. Niet wat het is, waar het hoort of wie het heeft.
54. **Een verborgen deel bestaat niet voor wie het niet mag zien.** Geen kopje, geen aantal, geen gat, ook niet via een print of een directe URL. Alleen `CharacterDossier` leest een dossier.
55. **Delen is een keuze van een mens.** Alles in een dossier begint verborgen, en een geheim is niet te delen.
56. **De aantekening is van de speler.** Alleen de speler en de regie lezen hem, en dat staat erbij.

## Taal en namen

Code, tabellen, kolommen en commits zijn Engels. Interfacetekst en documentatie zijn Nederlands. Gebruik deze vertalingen, zodat het domein in de code herkenbaar blijft.

| Nederlands | In code |
| --- | --- |
| productie | `Production` |
| lid | `ProductionMember` |
| personage | `Character` |
| roepnaam | `CharacterAlias` |
| generatie | `Generation` |
| bezetting | `Casting` |
| scène | `Scene` |
| deel | `ScenePart` |
| muzieknummer | `MusicItem` |
| draaiboek | running order |
| blok, alinea | `Block` |
| vrije tekst, dialoog, regie, kop | `free`, `dialogue`, `direction`, `heading` |
| claus | een `Block` van het soort `dialogue` |
| markering | `Annotation` |
| op of af | `entrance` |
| rekwisiet | `Prop` |
| decorelement | `SetElement` |
| decorstand | `SetState` |
| wissel | `changeover` (afgeleid, geen tabel) |
| techniekstand | `TechState` |
| reactie | `Comment` |
| revisie | `Revision` |
| weergave | `view` (`Bekijk als`) |
| beschikbaarheid | `Availability` |
| ronde | `AvailabilityRound` |
| klaargezette datum | `CandidateDate` |
| periode afwezig | `Absence` |
| afspraak | `Event` |
| repetitie, doorloop, generale, voorstelling, bouwdag, passen | `rehearsal`, `run_through`, `dress_rehearsal`, `performance`, `build_day`, `fitting` |
| concept, vrijgegeven | `draft`, `published` |
| opgeroepen | `EventAttendee` |
| aanwezig vanaf | `call_time` |
| afmelding | cancellation (`response = cancelled`) |
| intekenen | signup |
| tijdslot | `EventSlot` |
| tijdlijn, periode, mijlpaal | timeline, `TimelinePeriod`, `Milestone` |
| werkstroom | een `TimelinePeriod` |
| functie | `RoleAssignment`, `MemberRole` |
| afdelingshoofd | head (`is_head`, `isHead()`) |
| oproeplijst | call sheet |
| opname | `Recording` |
| inspreken | recording (handeling), `RecordingTodo` (wat nog moet) |
| vervallen, afgekeurd | `stale`, `rejected` |
| computerstem, stem van de server | TTS, `TtsClip` |
| stem van de browser | browser voice (Web Speech) |
| oefenen | practice |
| lezen, luisteren, tegenspeler, wachtwoord | `read`, `listen`, `partner`, `cue` |
| wachtwoord (de woorden) | cue |
| vanzelf doorgaan | auto advance |
| regie voorlezen | read directions |
| mijn voortgang | `PracticeStat` |
| offline oefenen | offline bundle |
| toestemming | `recording_consent_at` |
| productie afsluiten | `closed_at` |
| afdeling | department |
| look | `Look` |
| onderdeel (van een look) | `LookItem` |
| zelf meenemen, lenen, kopen, maken | `bring`, `borrow`, `buy`, `make` |
| gezocht, gevonden, besteld, bezig, gepast, klaar, ligt klaar | `to_find`, `found`, `ordered`, `in_progress`, `fitted`, `ready` |
| te doen, bezig, klaar (kolommen) | `todo`, `doing`, `done` |
| vervallen | `orphaned_at` |
| kleedwissel | costume change |
| te krap | tight |
| grimevolgorde | `MakeupPlan`, `MakeupSlot` |
| stoel | chair |
| marge | margin |
| cue, cuelijst | `Cue`, cue list |
| hernummeren | renumber |
| voorstelling volgen | follow mode |
| losse taak | `Task` |
| groep (van taken) | `TaskGroup` |
| periode (van taken) | `TaskPeriod` |
| uitleg | `instructions` |
| première | `Premiere` |
| vorige keer | `previous_owner`, `previous_note` |
| overnemen | take over, `TaskTakeover` |
| opruimlijst, klus | cleanup list, `CleanupJob` |
| iedereen, wie er nog is | `everyone`, `last` |
| de lijst delen, helpen | `cleanup_shared_at`, `is_helper` |
| plakken uit Excel | paste (`lib/task-paste.ts`) |
| takenbord | task board |
| inventaris | `Inventory` |
| item, spullen | `InventoryItem` |
| beheerder van de inventaris | `managers`, tabel `inventory_managers` |
| plek, vak | `StoragePlace`, `StorageSpot` |
| in gebruik | `InventoryUse`, `InventoryAvailability` |
| ophalen, terug | `collected_at`, `returned_at` |
| geleend van | `lender_name` |
| repareren, hoeveel kapot | `broken_quantity` |
| uitlenen | `InventoryLoan`, `borrower_name` |
| label scannen, meenemen, ligt terug | `LabelScanController`, `take`, `back` |
| vergissing | `InventoryUndo` |
| labelmaat, onze labels | `LabelFormat`, `LabelLayout` |
| uit de inventaris halen | `removed_at` |
| opnemen in de inventaris | adopt, `AddToInventory` |
| klaarleggen, tijdens, opruimen | `preset`, `during`, `strike` |
| leestempo, gemeten duur | reading pace, measured duration |
| idee, kaartje | `Idea` |
| stapel | `IdeaStack` |
| niet nu | `parked_at` |
| omgezet in, hangt aan | `IdeaUse` |
| scèneplan | scene plan |
| gepland | `planned` |
| kern | `summary` |
| begin met schrijven | start scene |
| groot scherm | `Display` |
| groepslink | `JoinLink` |
| aanmelding | `Application` |
| toelaten, afwijzen, intrekken | `admit`, `decline`, `withdraw` |
| eigen functie | `CustomRole` |
| wat iemand kan kiezen | `Job` |
| rolverdeling in concept, vaststellen | `CastingDraft`, `confirm` |
| helper | helper |
| koppelen, afstandsbediening | pairing, remote |
| uitlichten | focus |
| dossier | `CharacterDossier` |
| deel (van een dossier) | `CharacterPart`, `DossierPart` |
| in het kort, karakter, achtergrond, levensloop | `intro`, `traits`, `background`, `life` |
| wat drijft, ontwikkeling, stem en houding | `drive`, `arc`, `voice` |
| uiterlijk, gewoontes, geloof en overtuiging, goed om te weten | `appearance`, `habits`, `beliefs`, `facts` |
| geheim, eigen kopje | `secret`, `custom` |
| gedeeld (deel, relatie, beeld) | `is_shared` |
| relatie | `CharacterRelation`, `RelationKind` |
| familie, liefde, vriendschap, werk, ruzie, anders | `family`, `love`, `friendship`, `work`, `conflict`, `other` |
| samen op toneel | `StagePairs` |
| beeld, portret | `CharacterImage`, `is_portrait` |
| aantekening | `CharacterNote` |
| taal (van een persoon, van het script) | `Language`, `users.language`, `productions.language` |

## Commando's

Leg deze vast in `docs/ontwikkelen.md` (`docker compose` in de wiki), en houd ze werkend:

- `composer install && npm install`
- `php artisan migrate --seed` (zet de demoproductie neer)
- `composer test` en `npm test`
- `npm run dev` en `npm run build`
- `docker compose up -d`

## Toegankelijkheid

- Alle schermen zijn met het toetsenbord te bedienen, met zichtbare focus.
- Tekst haalt minstens 4,5:1 contrast in beide modi.
- Elke markering heeft naast een kleur een eigen vorm (onderstreping, omlijning, achtergrond).
- Aanraakdoelen op mobiel zijn minstens 44 pixels hoog.
