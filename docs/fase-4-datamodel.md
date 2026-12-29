# Datamodel fase 4

Aanvulling op `docs/datamodel.md`, `docs/fase-2-datamodel.md` en `docs/fase-3-datamodel.md`. Dit is een voorstel op kolomniveau. De entiteiten en de regels onderaan liggen vast; kolommen mag je aanpassen als de bouw daarom vraagt. Werk dit bestand dan bij.

Alle tabellen hebben `id`, `created_at` en `updated_at`. Alles hangt aan een productie. Bedragen zijn hele centen in een integer.

## De gedeelde velden voor werk

Vier tabellen stellen werk voor: `props`, `set_elements`, `look_items` en `cues`. Samen met `tasks` krijgen ze dezelfde velden, zodat het takenbord, het overzicht en 'mijn taken' ze op één manier lezen.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `owner_member_id` | fk naar `production_members`, nullable | Wie het regelt. Bij `props` bestaat deze al. |
| `status` | enum | Per tabel eigen waarden, zie hieronder |
| `due_date` | date, nullable | |
| `cost_cents` | int, nullable | Niet bij `cues` |
| `note` | text, nullable | |
| `orphaned_at` | timestamp, nullable | Gevuld als de laatste markering is verdwenen. Niet bij `look_items` en `tasks`. |

Een losse taak kan helpers hebben, in `task_helpers` (`task_id`, `production_member_id`, samen uniek). Zie `docs/aanmelden-en-rolverdeling-specificatie.md`.

Leg dit vast in één PHP-interface, bijvoorbeeld `Workable`, met de methodes `department()`, `statusGroup()`, `isLate()` en `sceneLabel()`. Alle soorten staan in `DepartmentWork`; wat daar wordt toegevoegd, telt overal mee. De groep van een status is `todo`, `doing` of `done` en staat op één plek, in de enum zelf.

## Wijzigingen in bestaande tabellen

### `props`

| Kolom | Wijziging |
| --- | --- |
| `status` | Nieuwe waarden: `to_find`, `found`, `ordered`, `in_progress`, `ready`. Migratie: `to_arrange` wordt `to_find`, `to_make` wordt `to_find` met `acquire = make`, `ready` blijft. |
| `acquire` | Nieuw, enum, nullable: `bring`, `borrow`, `buy`, `make` |
| `due_date`, `cost_cents`, `orphaned_at` | Nieuw, zie de gedeelde velden |

`location` blijft vrije tekst: waar het klaarligt.

### `set_elements`

| Kolom | Wijziging |
| --- | --- |
| `owner_member_id`, `status`, `due_date`, `cost_cents`, `note`, `orphaned_at` | Nieuw. `status`: `todo`, `found`, `in_progress`, `ready`. Standaard `todo`. |
| `acquire` | Nieuw, enum, nullable, zelfde waarden als bij `props` |
| `photo_path` | Nieuw, string, nullable |

### `set_states`

| Kolom | Wijziging |
| --- | --- |
| `change_seconds` | Nieuw, smallint, nullable. Hoe lang het wisselen van dit stuk naar deze stand duurt. De duur van een wissel is het maximum over de stukken die veranderen, niet de som: ze worden tegelijk verplaatst. Is van geen enkel stuk de duur bekend, dan heeft de wissel er ook geen. |

### `tech_states`

Blijft bestaan als de stand per scène voor de techniekversie van het script. Een cue verwijst er niet naar.

### `event_tasks`

| Kolom | Wijziging |
| --- | --- |
| `workable_type`, `workable_id` | Nieuw, nullable. Een taak op een bouwdag kan verwijzen naar een decorstuk, een rekwisiet of een losse taak. Zonder verwijzing blijft het vrije tekst, zoals in fase 2. De titel blijft staan als het ding waar hij over gaat verdwijnt. |

### `timeline_periods`

| Kolom | Wijziging |
| --- | --- |
| `progress_source` | Nieuwe waarde `department_work`. De waarde `props_ready` wordt gemigreerd naar `department_work` met `department = props`. |
| `department` | Nieuw, enum, nullable. Bij `department_work`: welke afdeling. |

### `productions`

| Kolom | Wijziging |
| --- | --- |
| `tight_change_seconds` | Nieuw, smallint, standaard 60. Onder deze tijd is een kleedwissel te krap. |
| `reading_wpm` | Nieuw, smallint, standaard 150. Voor de geschatte duur. |
| `direction_seconds` | Nieuw, smallint, standaard 4. Geschatte tijd per regieaanwijzing. |

### `comments`

| Kolom | Wijziging |
| --- | --- |
| `task_id` | Nieuw, fk, nullable. Gevuld als de reactie is omgezet in een losse taak. Weer leeg als die taak is verwijderd. |

## Looks

### `looks`

Eén per bezetting.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | Overgenomen van het personage, om alle looks in één keer te lezen |
| `casting_id` | fk, unique | Personage, generatie en speler |
| `description` | text, nullable | 'Spijkeroverall met wit T-shirt. Pruik op.' |
| `makeup_note` | text, nullable | 'Basis blijft staan, lippenstift eraf.' |
| `makeup_minutes` | smallint, nullable | Standaard 10. Leeg betekent: geen grime nodig voor deze look. |

De volgorde is die van de personages en generaties; onderdelen en foto's staan in de volgorde waarin ze zijn toegevoegd.

Een look ontstaat zodra er een bezetting is. Neemt een andere speler de rol over, dan blijft de look en gaan de onderdelen die de vorige speler regelde naar de nieuwe. In welke scènes de look voorkomt, volgt uit de dialoog en de markeringen voor op en af van het personage en wordt niet opgeslagen: `Appearances` leest het uit de tekst.

### `look_items`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `look_id` | fk | |
| `name` | string | 'Pruik, blond kort' |
| `acquire` | enum | `bring`, `borrow`, `buy`, `make` |
| `owner_member_id` | fk, nullable | Bij `bring` standaard de speler zelf |
| `status` | enum | `to_find`, `found`, `ordered`, `in_progress`, `fitted`, `ready` |
| `due_date`, `cost_cents`, `note` | | Zie de gedeelde velden |

### `look_photos`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `look_id` | fk | |
| `path` | string | Niet publiek. Opvragen gaat langs een policy. |
| `uploaded_by` | fk naar `production_members` | |

## Tijd en kleedwissels

### `scene_timings`

De gemeten duur van een scène of scènedeel.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `scene_id` | fk | |
| `scene_part_id` | fk, nullable | Bij een scène met delen wordt per deel geklokt |
| `event_id` | fk, nullable | De doorloop waarbij is geklokt |
| `duration_seconds` | int | |
| `words`, `directions` | int | Hoeveel tekst en regieaanwijzingen er toen waren |
| `measured_at` | timestamp | |

De laatste meting per scène of deel geldt. Oudere metingen blijven staan. Is de tekst sindsdien langer of korter geworden, dan verandert de tijd naar verhouding mee. Zonder wijziging is hij precies wat er is gemeten.

### `music_items`

| Kolom | Wijziging |
| --- | --- |
| `duration_seconds` | Nieuw, int, nullable. Met de hand ingevuld in het draaiboek. Is er een opname, dan geldt `recording_duration_ms`; `MusicItem::seconds()` kiest. |

### `costume_change_notes`

Een kleedwissel wordt berekend en niet opgeslagen. Wat de afdeling erbij invult wel.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `from_look_id` | fk | |
| `to_look_id` | fk | |
| `to_scene_id` | fk | De scène van de opkomst in de nieuwe look |
| `to_scene_part_id` | fk, nullable | |
| `what` | string, nullable | 'Jurk uit, overall aan, pruik op' |
| `helper_member_id` | fk, nullable | |
| `helper_location` | string, nullable | 'Coulisse links' |
| `no_help_needed` | boolean, standaard false | |

Eén per (`from_look_id`, `to_look_id`, `to_scene_id`, `to_scene_part_id`). De controller bewaakt dat, want een unieke sleutel ziet een leeg deel niet als dubbel. Verdwijnt de wissel door een revisie, dan blijft de notitie staan en wordt hij niet meer getoond.

## Grime

### `makeup_plans`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `event_id` | fk, unique | Een voorstelling, generale of doorloop |
| `start_time` | time | '18:15' |
| `chairs` | smallint | Standaard 2 |
| `min_margin_minutes` | smallint | Standaard 30 |
| `released_at` | timestamp, nullable | |
| `changed_at` | timestamp, nullable | De laatste wijziging na het vrijgeven. De melding wacht tot het vijf minuten stil is. |

Zonder rijen in `makeup_slots` heeft niemand de volgorde aangeraakt. Dan geldt het voorstel, en dat wordt bij elk verzoek opnieuw berekend. De rijen ontstaan bij de eerste aanpassing of bij het vrijgeven. Wijzigen van de instellingen alleen maakt nog geen rijen.

### `makeup_slots`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `makeup_plan_id` | fk | |
| `production_member_id` | fk | De speler |
| `look_id` | fk | De look van zijn eerste opkomst |
| `chair` | smallint | 1, 2 |
| `position` | int | Volgorde binnen de stoel |
| `duration_minutes` | smallint | Overgenomen van de look, per rij aan te passen |
| `done_at` | timestamp, nullable | Afgetikt door de grime |
| `told_time` | time, nullable | De tijd die de speler het laatst heeft gehoord. Alleen wie een andere tijd krijgt, krijgt een nieuwe melding. |

Uniek op (`makeup_plan_id`, `production_member_id`). De begintijd wordt niet opgeslagen: die volgt uit `start_time` en de duur van de rijen ervoor op dezelfde stoel.

## Cues

### `cues`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `kind` | enum | `light`, `sound` |
| `number` | smallint | 1, 2, 3 |
| `suffix` | string | 'a' bij een cue die er later tussen is gekomen. Leeg en niet null, want de unieke sleutel ziet twee keer null niet als dubbel. |
| `scene_id` | fk, nullable | Volgt uit het script. Leeg als de scène is verwijderd; de cue is dan vervallen. |
| `mark_id` | uuid, nullable | De markering waar de cue bij hoort. Niet de rij in `annotations`: die wordt bij elke wijziging opnieuw gemaakt. Leeg bij een cue die met de hand is toegevoegd. |
| `music_item_id` | fk, nullable | Bij de startcue van een nummer |
| `moment` | string, nullable | Alleen bij een cue zonder markering: 'Bij aanvang' |
| `script_text` | text, nullable | Wat het script erover zegt: de notitie bij de markering, anders de gemarkeerde woorden, of 'Start' met de titel van het nummer. Loopt mee met het script en blijft staan als de cue vervalt. |
| `description` | string, nullable | 'Ledstrip naar 1974', in de woorden van de techniek. Leeg betekent dat `script_text` geldt. |
| `status` | enum | `open`, `in_progress`, `programmed` |
| `owner_member_id`, `due_date`, `note`, `orphaned_at` | | Zie de gedeelde velden |

Uniek op (`production_id`, `kind`, `number`, `suffix`). Het label 'L2a' is `kind`, `number` en `suffix` samen en wordt niet opgeslagen.

## Taken

### `tasks`

Alleen losse taken. Werk dat uit het script komt staat in zijn eigen tabel.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `department` | enum, nullable | `wardrobe`, `set`, `props`, `tech`, `band`. Leeg is algemeen. |
| `title` | string | 'Posters ophangen' |
| `status` | enum | `todo`, `doing`, `done` |
| `owner_member_id`, `due_date`, `cost_cents`, `note` | | Zie de gedeelde velden |
| `task_group_id`, `task_period_id`, `instructions` | nullable | Zie `docs/vaste-taken-specificatie.md`. Een taak heeft een `department` of een groep, nooit allebei. |
| `created_by` | fk naar `production_members`, nullable | Leeg als die persoon de productie heeft verlaten; de taak blijft |
| `done_at` | timestamp, nullable | |

## Afvinken van rekwisieten

### `prop_checks`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `event_id` | fk | De voorstelling of doorloop |
| `prop_id` | fk | |
| `scene_id` | fk | |
| `round` | enum | `preset`, `during`, `strike` |
| `checked_by` | fk naar `production_members` | |
| `checked_at` | timestamp | |

Uniek op (`event_id`, `prop_id`, `scene_id`, `round`). Een vinkje weghalen verwijdert de rij. `checked_by` is leeg als die persoon de productie heeft verlaten.

## Meldingen

`notification_preferences` uit fase 2 krijgt drie soorten erbij: `work_assigned`, `work_due`, `makeup_released`.

### `work_assignments`

Wat iemand heeft gekregen en nog niet weet. Wie werk een nieuwe eigenaar geeft, maakt een rij; na vijf minuten zonder nieuwe rij stuurt `SendAssignments` alles in één bericht en verdwijnen de rijen.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_member_id` | fk | De nieuwe eigenaar |
| `work_type`, `work_id` | string, int | Het werk, met de naam uit de morph map |

De deadlines hebben geen tabel. `php artisan work:remind` draait elke dag om 9 uur en leest het werk dat morgen klaar moet zijn of gisteren klaar had moeten zijn.

## Regels die het model afdwingt

1. De status van werk staat op één plek. Er is geen tabel die een rekwisiet, decorstuk, onderdeel of cue kopieert naar een taak.
2. Een rekwisiet, decorstuk of cue met `orphaned_at` telt niet mee in 'x van y', wel in de kosten.
3. Een look hoort bij precies één bezetting. Verdwijnt de bezetting, dan verdwijnen de look, de onderdelen en de foto's, ook van de schijf.
4. Een kleedwissel wordt nooit opgeslagen. Alleen de notitie erbij.
5. De begintijd van een rij in de grimevolgorde wordt nooit opgeslagen.
6. Een cuenummer verandert alleen door hernummeren.
7. Een vinkje bij klaarleggen verandert de status van een rekwisiet niet.
8. Kosten zijn nooit negatief en nooit een kommagetal.

## Waar de logica woont

- `SceneClock`: geeft de duur van een scène, een scènedeel of een stuk daarvan, gemeten of geschat, en zegt welke van de twee. Ook de tijd tussen twee blokken in het draaiboek. De enige plek die met leestempo rekent.
- `Appearances`: waar in de avond elke bezetting op het toneel staat, uit de dialoog en de markeringen voor op en af.
- `CostumeChangeCalculator`: een productie in; per speler de wissels uit, met van, naar, de plek in het draaiboek, de seconden en of het te krap is. Gebruikt `SceneClock` en de markeringen voor op en af.
- `MakeupPlanner`: een afspraak in; de rijen uit, als voorstel of zoals ze zijn aangepast. Wie erbij komt gaat naar de stoel die het eerst vrij is, wie niet komt valt weg. Verandert niets aan bestaande rijen tenzij daar uitdrukkelijk om is gevraagd.
- `MakeupTimes`: een plan in; per rij de begintijd, de eindtijd en de marge uit.
- `CueSync`: houdt cues gelijk met de markeringen na het opslaan van een blok, na een wijziging van het draaiboek en na een revisie. Maakt aan, zet `orphaned_at`, haalt `orphaned_at` weg als de markering terugkomt.
- `CueNumberer`: geeft het volgende vrije nummer, een letter voor een cue ertussen, en hernummert op verzoek. Een cue voor de eerste krijgt nummer 0. Vervallen cues houden hun nummer en komen bij hernummeren achteraan.
- `CuePlaces`: waar elke cue in de avond zit en welk moment dat is, gelezen uit de markeringen en het draaiboek. Bepaalt de volgorde van de cuelijst.
- `OrphanDetector`: dezelfde regel voor rekwisieten en decorstukken na een revisie. Vervallen is wat in de vorige revisie gemarkeerd was en nu niet meer. Wat met de hand is toegevoegd en nooit in het script stond, vervalt niet; een decorstuk met een stand in een scène ook niet. Komt de markering terug, dan is het meteen niet meer vervallen.
- `RelinkMark`: laat een markering naar een ander rekwisiet wijzen, zonder de woorden te wijzigen. Zo koppel je een vervallen rekwisiet opnieuw.
- `TaskBoard`: leest alle vijf soorten werk en geeft kaarten per kolom terug, gefilterd op afdeling of eigenaar. Verplaatsen roept de enum van de soort aan voor de eerste status van de groep.
- `DepartmentWork`: al het werk van een productie, uit alle tabellen.
- `DepartmentOverview`: de vier kaarten, 'Vraagt aandacht' en de balken op het dashboard.
- `DepartmentProgress`: gedaan en totaal per afdeling. Het overzicht, het dashboard en de tijdlijn gebruiken dezelfde klasse.
- `DepartmentCosts`: het totaal per afdeling en van de productie, en wat een gegeven lid daarvan mag zien.
- `PropChecklist`: een afspraak en een ronde in; per scène de rekwisieten met hun vinkje uit.
