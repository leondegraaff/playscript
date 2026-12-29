# PlayScript: vaste taken en de opruimlijst

29 december 2026 · Leon · gebouwd. De handleiding staat in de [wiki](https://github.com/leondegraaff/playscript/wiki/Vaste-taken-en-de-opruimlijst).

## Samenvatting

Veel werk rond een productie komt elk jaar terug: een leesavond prikken, de barploeg vragen, het programmaboekje laten drukken. Een nieuwe productie neemt die taken over uit een vorige. De deadlines schuiven mee met de première, en bij elke taak staat wie het toen deed en wat diegene opschreef.

De opruimlijst is voor één avond. Iedereen krijgt een klus, zodat het voor niemand veel is. De lijst staat op de telefoon en hangt op papier aan de muur.

De klikbare schetsen staan in `docs/design/vaste-taken/`.

## Afbakening

| Onderdeel | In deze uitbreiding |
| --- | --- |
| Eigen groepen, zoals kaartverkoop of randzaken | Ja |
| Eigen periodes om taken over het jaar te verdelen | Ja |
| Een lijst naast het bord | Ja |
| Taken overnemen uit een andere productie | Ja |
| Taken plakken uit Excel | Ja |
| Opruimlijst per avond, met telefoon en papier | Ja |
| Een los sjabloon dat je apart bijhoudt | Nee. De vorige productie is het sjabloon. |
| Een bestand uploaden in plaats van plakken | Nee, later |
| Klussen automatisch verdelen | Nee, zie regel 11 in `CLAUDE.md` |
| Eters, dieetwensen en allergieën | Nee. Dat zijn gezondheidsgegevens en die vragen een eigen besluit. |

## Vaste taken

Alles hieronder gaat over losse taken. Een rekwisiet, decorstuk, look of cue hoort bij het stuk en wordt nooit overgenomen.

### Groepen

Een taak hoort nu bij een afdeling of is algemeen. Daar komen eigen groepen bij, per productie, met een naam en een volgorde. In het formulier blijft het één keuze: een afdeling, een groep, of algemeen. De groepen staan bij de filters boven het bord.

Een groep geeft geen rechten. De regie beheert de taken in een groep, zoals nu bij algemene taken. De eigenaar van een taak werkt die zelf bij. Wordt een groep verwijderd, dan worden de taken algemeen.

### Periodes

De regie verdeelt de taken in periodes. Een periode heeft een naam, een begin en een eind, bijvoorbeeld 'Voorbereiden, 1 oktober tot en met 31 december'. Hoeveel het er zijn, hoe ze heten en wanneer ze lopen, bepaalt de regie zelf. Een nieuwe productie begint zonder.

- **Beheren.** Met de knop Periodes voegt de regie er een toe, past die aan of verwijdert die. Ze staan op begindatum en mogen overlappen. Alleen een naam is ook goed; zo'n periode staat na de andere.
- **Verdelen.** In het formulier van een taak, door de rij in de lijst naar een andere periode te slepen, of met veel tegelijk: Kies, taken aanvinken, 'Zet in periode'. Een taak zit in hooguit één periode.
- **Los van de groep.** Een periode bevat taken uit alle groepen en afdelingen. Zo is te zien wat er nu moet gebeuren, wie het ook doet.
- **Deadline.** Een taak zonder eigen deadline moet af zijn aan het eind van de periode. Dat staat erbij als 'eind van de periode'. Te laat en de herinnering gaan dan daarover. Valt een eigen deadline buiten de periode, dan blijft die staan. PlayScript verplaatst niets.
- **Verwijderen.** De taken blijven bestaan en staan dan bij 'Zonder periode'.

Dit zijn andere periodes dan de werkstromen op de tijdlijn. Een werkstroom volgt één soort werk, zoals schrijven of decor, en loopt naast de andere. Een periode verdeelt de losse taken over het jaar.

### Bord en lijst

Boven het takenbord komt de keuze Bord of Lijst. PlayScript onthoudt de keuze op het apparaat. De lijst toont al het werk dat ook op het bord staat:

- per periode een blok, met de datums en hoeveel er klaar is. De periode van vandaag heeft het label 'Nu'. Is een periode voorbij en alles klaar, dan is het blok dichtgeklapt;
- werk zonder periode onderaan, bij 'Zonder periode'. Daar staan ook de rekwisieten, decorstukken en andere dingen uit het script;
- per rij een vinkje, titel, groep of afdeling, eigenaar, deadline en stand;
- op volgorde van deadline;
- alles wat klaar is, niet alleen de laatste twintig.

Is er geen eigenaar, dan staat bij wie de taak mag beheren de naam van vorig keer erbij: 'Niemand · vorige keer Joost'.

### Uitleg en notitie

Een taak krijgt een uitleg: hoe het moet, elk jaar hetzelfde. De bestaande notitie is voor dit jaar. Bij het overnemen gaat de uitleg mee. De notitie wordt 'vorige keer'.

### De première

Een deadline blijft gewoon een datum. Daarnaast staat het aantal dagen voor of na de première, dat wordt berekend.

De premièredatum is de eerste vrijgegeven voorstelling in het rooster. Aan het begin van het jaar is die er vaak nog niet. Dan geldt de datum die bij het overnemen is ingevuld. Komt er later een voorstelling in het rooster op een andere dag, of verschuift die, dan ziet de regie: 'Première is nu vr 23 april. Schuif 14 deadlines en 4 periodes mee?' Pas na die klik schuiven de periodes en de deadlines van open taken op. Met 'Laat staan' verdwijnt de vraag zonder dat er iets verschuift. De vraag staat op de tab Taken en komt alleen als er iets te schuiven valt. Taken die klaar zijn blijven staan, en ook wat uit het script komt. Een doorloop of generale telt niet als première.

### Taken overnemen

De knop staat op de tab Taken en opent een eigen scherm, want een lijst van zestig taken past niet in een venster.

1. **Kies de productie.** Alleen producties waarin je zelf beheerder of regie bent, ook als ze zijn afgesloten.
2. **Kies de première.** Ingevuld als die al bekend is. De oude première komt uit het oude rooster. Staat die er niet in, dan vraagt het scherm ernaar. Zonder een van beide datums komen de taken en periodes mee zonder datum. Is de première van de nieuwe productie al bekend, dan ligt die vast.
3. **Vink uit wat niet nodig is.** Per groep, met de oude en de nieuwe deadline. Alles staat aan, behalve taken die uit een reactie op het script zijn gemaakt en taken met een titel die in deze productie al bestaat.

| Gaat mee | Gaat niet mee |
| --- | --- |
| Titel, afdeling of groep, uitleg | Status: alles begint op 'te doen' |
| De periodes, met hun taken |  |
| Deadlines en datums van periodes, verschoven met de première | Eigenaar en helpers |
| Naam van de vorige eigenaar en de notitie van toen | Kosten |

Een groep of periode met dezelfde naam wordt hergebruikt, anders komt die erbij. Een periode die er al was, houdt haar eigen datums. Bij het toewijzen staat de vorige eigenaar bovenaan, als diegene lid is van de nieuwe productie. Er wordt niemand vanzelf toegewezen en er gaat geen bericht uit.

De vorige naam en notitie zijn een kopie van dat moment. Alleen wie de taak mag bewerken en de helpers zien ze, want niet iedereen in de nieuwe productie zat ook in de vorige.

### Plakken uit Excel

Voor de eerste keer, als er nog geen vorige productie in PlayScript staat. De regie kopieert de cellen in Excel of een ander rekenblad en plakt ze in een tekstvak.

- PlayScript herkent de kolommen aan hun kop. Per kolom is te kiezen wat het is: taak, groep, periode, deadline, wie, uitleg, notitie van vorige keer, of overslaan.
  Heeft de kolom met de taken geen kop, dan is het de eerste kolom zonder kop. Uitleg en notitie mogen uit meer kolommen komen.
- Een rij met alleen de naam van de taak wordt een groep voor de rijen eronder. Staat er niets onder, dan is het toch een taak. Heet een groep zoals een afdeling, dan horen de taken bij die afdeling.
- Elke waarde in de kolom periode wordt een periode. Staat er in de lijst alleen een cijfer, dan heet die 'Periode 1'. In het voorbeeld zijn de naam en de datums meteen in te vullen.
- Daarna volgt een lijst zoals bij het overnemen, met vinkjes. Een deadline die niet als datum te lezen is, staat er in rood bij en blijft leeg. Een datum zonder jaar valt in het seizoen dat naar de première loopt.
- Een naam wordt alleen eigenaar als hij precies overeenkomt met één lid. Anders komt hij bij 'vorige keer'. Staan er eigenaren tussen, dan krijgen zij de gewone, gebundelde melding.
- Er wordt niets bewaard voordat de regie op de knop drukt. Hooguit 300 rijen per keer.

De regie kan hiermee ook persoonsgegevens binnenhalen, zoals een e-mailadres in een notitie. Daarom is elke kolom die niet is herkend, eerst op 'overslaan' gezet.

## De opruimlijst

### Een lijst per avond

Afdelingen krijgt een tab Opruimen. Bovenaan staat de avond, uit dezelfde lijst als bij het afvinken van rekwisieten. De laatste voorstelling staat voor.

Een klus heeft:

| Veld | Voorbeeld |
| --- | --- |
| Wat | Doeken en vloerkleed |
| Wie | Eén of meer leden, 'Iedereen', of 'Wie er nog is' |
| Waarheen | Zolder |
| Extra | Opvouwen, kleed oprollen |

De volgorde is te slepen en met het toetsenbord te wijzigen.

### Verdelen

Kiest de regie een klus, dan staan ernaast de mensen van die avond in twee groepen: nog geen klus, en al een klus met het aantal erbij. Beide staan op naam. 'Iedereen' en 'Wie er nog is' tellen niet als eigen klus. De mensen van de avond zijn wie is opgeroepen, zonder wie zich heeft afgemeld. Andere leden zijn ook te kiezen, onder 'Iedereen in de productie'.

Meldt iemand zich af die al een klus heeft, dan blijft de naam staan en ziet de regie 'afgemeld' erbij. PlayScript verdeelt niets opnieuw. Andere leden zien die afmelding niet.

### Delen

De lijst is een concept tot de regie op 'Deel de lijst' drukt. Tot dan ziet niemand anders hem, ook niet op papier. Bij het delen krijgt iedereen van die avond één bericht met de eigen klussen. Wie een klus heeft zonder te zijn opgeroepen krijgt het ook, wie is afgemeld niet. Wie op de knop drukt weet het al. Is de avond voorbij, dan gaat er niets uit. Een lege lijst is niet te delen, en delen is niet terug te draaien. Wijzigingen daarna zijn meteen te zien en geven geen nieuw bericht.

### Op de telefoon

Na het delen staat op de dag zelf een kaart 'Opruimen' op het startscherm. De dag loopt door tot zes uur 's ochtends, want opruimen gaat na middernacht door. Op andere dagen is de lijst te openen vanuit het bericht en bij de afspraak in het rooster. Op de lijst staat:

1. **Jouw klus**, groot, met waarheen, extra en de knop Klaar.
2. **Met iedereen**, met een vinkje. Dat vinkje is van de hele groep: vinkt één iemand het af, dan is het voor iedereen klaar.
3. **Hier is hulp nodig**: open klussen van anderen. Eerst die waar nog niemand op staat, dan die met de minste mensen. 'Ik help' zet je erbij, en met 'Toch niet' ga je er weer af. Dat kan alleen als je er zelf bij bent gekomen; wat de regie gaf, blijft staan.
4. **Als laatste**: de klussen voor wie er nog is.
5. **Klaar**: wat anderen al hebben gedaan, zodat een verkeerd vinkje weer weg kan.

Elk lid mag elke klus afvinken en het vinkje weer weghalen. De lijst ververst vanzelf zolang het scherm open is. Zonder internet werkt afvinken niet; dan geldt het papier.

### Op papier

Eén lijst met een vakje, wat, wie, waarheen en extra. In een groot genoeg lettertype voor aan de muur. Past hij niet op één A4, dan loopt hij door en breekt een klus niet in tweeën.

### Overnemen

'Lijst overnemen' haalt de klussen van een andere avond, uit deze of een eerdere productie. Bij een eerdere productie gelden dezelfde rechten als bij taken. Namen gaan nooit mee; 'Iedereen' en 'Wie er nog is' wel. Heeft de avond al klussen, dan komen de nieuwe eronder.

### Naast de rekwisieten

De opruimronde van de rekwisieten blijft zoals hij is: elk rekwisiet terug naar zijn plek. De opruimlijst gaat over de rest. PlayScript zet geen klussen neer op basis van rekwisieten of decorstukken.

## Rechten

| Handeling | Beheerder en regie | Afdelingshoofd | Andere leden |
| --- | --- | --- | --- |
| Lijst met taken lezen | Ja | Ja | Ja |
| Groepen en periodes beheren, taken overnemen of plakken, deadlines verschuiven | Ja | Nee | Nee |
| Periode en uitleg van een taak wijzigen | Ja | Eigen afdeling | Alleen van eigen taken |
| 'Vorige keer' zien | Ja | Eigen afdeling | Alleen bij eigen taken |
| Opruimlijst maken, verdelen en delen | Ja | Nee | Nee |
| Gedeelde opruimlijst lezen, afvinken, helpen | Ja | Ja | Ja |

In een afgesloten productie is alles uit de eerste en de vijfde rij alleen nog te lezen. Een losse taak zelf is daar nog te bewerken, zoals al het werk op het bord. Overnemen uit zo'n productie kan wel.

Een gedeelde lijst is in een afgesloten productie nog wel af te vinken.

Wordt een afspraak verwijderd waar een opruimlijst bij hoort, dan verdwijnt de lijst mee. Het venster noemt dat met het aantal klussen.

## Regels

Deze komen bij het bouwen ook in `CLAUDE.md`:

1. **Overnemen kopieert het werk, niet de mensen.** Geen eigenaar, geen helper en geen naam op een klus gaat vanzelf mee.
2. **Een deadline schuift alleen als de regie dat zegt.** Ook als de première verandert.
3. **Een opruimlijst is onzichtbaar tot hij is gedeeld.** Ook niet via een print, melding of teller.

## Datamodel

| Tabel | Kolommen |
| --- | --- |
| `task_groups` (nieuw) | `production_id`, `name`, `position` |
| `task_periods` (nieuw) | `production_id`, `name`, `start_date` (nullable), `end_date` (nullable) |
| `tasks` | Erbij: `task_group_id` (nullable), `task_period_id` (nullable), `instructions` (nullable), `previous_owner` (nullable), `previous_user_id` (nullable), `previous_note` (nullable) |
| `productions` | Erbij: `premiere_on` (nullable): de dag waar de deadlines vanaf zijn gerekend |
| `events` | Erbij: `cleanup_shared_at` (nullable) |
| `cleanup_jobs` (nieuw) | `event_id`, `title`, `audience` (`members`, `everyone`, `last`), `destination` (nullable), `extra` (nullable), `position`, `done_at` (nullable), `done_by` (nullable) |
| `cleanup_job_members` (nieuw) | `cleanup_job_id`, `production_member_id`, `is_helper` (zelf erbij gekomen). Uniek samen. |

- De naam van een groep of periode komt per productie één keer voor, zonder op hoofdletters te letten. `TaskLayout` bewaakt dat en niet de database, zodat twee namen in één keer kunnen ruilen.
- Een taak heeft een `department` of een `task_group_id`, nooit allebei. Het model dwingt dat af.
- De deadline van een taak wordt op één plek bepaald: `due_date`, en anders het eind van de periode. Bord, lijst, 'te laat' en de herinnering gebruiken die allemaal.
- `premiere_on` is niet de premièredatum zelf. `Premiere` bepaalt die op één plek: de eerste vrijgegeven voorstelling, en anders `premiere_on`. Wijken ze af, dan volgt de vraag om te verschuiven. Na het verschuiven zijn ze gelijk. Bij een eerste voorstelling zonder `premiere_on` wordt die zonder vraag gevuld, net als wanneer er niets te schuiven is.
- Het aantal dagen voor of na de première wordt berekend en niet opgeslagen.
- `previous_user_id` wijst naar het account en niet naar het lid, omdat een lid bij één productie hoort. Wordt het account verwijderd, dan worden de verwijzing en `previous_owner` leeg.
- `cleanup_jobs` staat los van `tasks`. Een klus hoort bij een avond, heeft geen deadline, kosten of status en hoort niet op het takenbord.
- Elke nieuwe tabel werkt op MySQL, PostgreSQL en SQLite.

### Namen

| Nederlands | In code |
| --- | --- |
| groep (van taken) | `TaskGroup` |
| periode (van taken) | `TaskPeriod` |
| uitleg | `instructions` |
| vorige keer | `previous_owner`, `previous_note` |
| overnemen | take over, `TaskTakeover` |
| plakken uit Excel | `TaskPasteController`, `lib/task-paste.ts` |
| première | `Premiere` |
| opruimlijst, klus | cleanup list, `CleanupJob` |
| iedereen, wie er nog is | `everyone`, `last` |

## Bouwstappen

| Stap | Wat | Klaar als |
| --- | --- | --- |
| 1 | Groepen, periodes, uitleg en de lijst naast het bord | Twintig taken staan in één handeling in een andere periode, bestaande taken zien er op het bord hetzelfde uit, en de lijst telt evenveel werk als het bord |
| 2 | Première en deadlines verschuiven | Een voorstelling die een week opschuift, verandert geen deadline voordat de regie klikt |
| 3 | Taken overnemen | Zestig taken staan in één handeling in de nieuwe productie, zonder eigenaar en zonder één bericht. Wie geen regie is in de oude productie, komt er ook met een directe URL niet bij |
| 4 | Plakken uit Excel | Een geplakte lijst met drie groepen, vier periodes, regeleindes in cellen en een onleesbare datum komt goed door het voorbeeld |
| 5 | Opruimlijst maken, verdelen, overnemen en afdrukken | Een speler ziet van een lijst die niet is gedeeld niets, ook niet met een directe URL |
| 6 | Delen, telefoon, handleiding en demoproductie | Twee mensen die tegelijk afvinken of helpen, geven één uitkomst, en iedereen krijgt hooguit één bericht |

Na stap 4 zijn de vaste taken klaar en los te gebruiken. Stap 5 en 6 hangen er niet van af.

## Open vragen

| Vraag | Voorstel |
| --- | --- |
| Moeten de periodes ook op de tijdlijn te zien zijn? | Nog niet. De tijdlijn is van de werkstromen. Later kan er een balk met periodes boven. |
| Mag iemand die geen regie is de opruimlijst maken? | Nog niet. Later kan de regie er één lid voor aanwijzen. |
| Mag een afdelingshoofd taken van de eigen afdeling overnemen? | Nog niet. De regie doet het in één keer voor iedereen. |
| Moet 'Eigen spullen opruimen' per persoon worden afgevinkt? | Nee. Eén vinkje voor de groep; anders wordt het een controlelijst op personen. |
