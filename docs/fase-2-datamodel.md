# Datamodel fase 2

Aanvulling op `docs/datamodel.md`. Dit is een voorstel op kolomniveau. De entiteiten en de regels onderaan liggen vast; kolommen mag je aanpassen als de bouw daarom vraagt. Werk dit bestand dan bij.

Datums en tijden staan als '2026-11-10' en '19:30' in de code (`ClockTime`), zonder tijdzone. 'Vandaag' en 'al begonnen' komen uit `LocalClock`, met de tijdzone uit `APP_TIMEZONE`. Tijdstempels blijven in UTC.

Alle tabellen hebben `id`, `created_at` en `updated_at`. Alles hangt aan een productie.

## Wijzigingen in tabellen van fase 1

### `production_members`

| Kolom | Wijziging |
| --- | --- |
| `calendar_token` | Nieuw, string, nullable, unique. Geheim voor de agenda-feed. |

De afdelingen `band` en `wardrobe` en het afdelingshoofd kwamen er ook bij. Die staan nu in `role_assignments`, zie `docs/datamodel.md`.

## Beschikbaarheid

### `availability_rounds`

Eén uitvraag van beschikbaarheid. Een productie kan er meerdere hebben.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `title` | string | 'Repetities najaar' |
| `deadline` | date | Bevestigen voor deze datum |
| `closed_at` | timestamp, nullable | Na sluiten vervallen ongebruikte data. Er wordt niets weggegooid: een ronde is weer te openen. |
| `is_for_casting` | boolean | Telt mee voor de rolverdeling. Zie `docs/aanmelden-en-rolverdeling-specificatie.md` |

### `availability_round_groups`

Voor wie de ronde geldt. Koppeltabel (`availability_round_id`, `group_type`, `group_id`). Zie 'Groepen' hieronder.

### `candidate_dates`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `availability_round_id` | fk | |
| `date` | date | |
| `start_time`, `end_time` | time | |
| `kind` | enum, nullable | Het bedoelde soort afspraak, zie `events.kind` |

### `availabilities`

Alleen uitzonderingen worden opgeslagen. Geen rij betekent 'kan', mits het lid heeft bevestigd.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `candidate_date_id` | fk | |
| `production_member_id` | fk | |
| `status` | enum | `maybe`, `no`, `partial` |
| `from_time` | time, nullable | Bij `partial`: kan pas vanaf |
| `until_time` | time, nullable | Bij `partial`: moet weg om |

Uniek op (`candidate_date_id`, `production_member_id`).

### `availability_confirmations`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `availability_round_id` | fk | |
| `production_member_id` | fk | |
| `confirmed_at` | timestamp | |

Zonder rij hier staat een lid als 'geen reactie'. Een datum die na het bevestigen is toegevoegd, heeft dat lid nog niet gezien en staat ook op 'geen reactie', tot het lid hem invult of opnieuw bevestigt. Een klaargezette datum is daarom niet te wijzigen, alleen toe te voegen en te verwijderen.

### `absences`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_member_id` | fk | |
| `from_date`, `until_date` | date | |
| `note` | string, nullable | Alleen zichtbaar voor regie |

Een afwezigheid geldt voor alle rondes en alle data in de periode, ook data die later worden toegevoegd.

## Afspraken

### `events`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `kind` | enum | `rehearsal`, `run_through`, `dress_rehearsal`, `performance`, `build_day`, `fitting` |
| `title` | string, nullable | 'Voorstelling 1', 'Decor platenzaak' |
| `date` | date | |
| `start_time`, `end_time` | time | |
| `location` | string, nullable | |
| `address` | string, nullable | Op de oproeplijst |
| `contact_name`, `contact_phone` | string, nullable | Wie je belt bij te laat of ziek |
| `message` | text, nullable | Bericht bij de uitnodiging |
| `status` | enum | `draft`, `published` |
| `published_at` | timestamp, nullable | |
| `department` | enum, nullable | Bij `build_day` en `fitting` |
| `helpers_needed` | smallint, nullable | Bij `build_day` |
| `signup_deadline` | date, nullable | Bij `build_day` |
| `slot_minutes` | smallint, nullable | Bij `fitting` |
| `slot_assignment` | enum, nullable | Bij `fitting`: `self`, `director` |
| `bring_along` | string, nullable | Bij `fitting`: wat mee te brengen |

Adres en contact gelden voor elke afspraak met een oproeplijst: repetitie, doorloop, generale en voorstelling. Regels bij de oproeplijst:

- Wie de afspraak mag zien, mag hem afdrukken. Er staat niets op wat niet ook op de afspraakpagina staat.
- Wie zich heeft afgemeld, staat er niet op. Dat het om een afmelding gaat, staat er ook niet.
- Ieder staat er één keer op: een speler bij de eerste generatie, anders bij de bijrollen, anders bij de afdeling. Afdelingen met dezelfde tijd staan samen, de band apart.
- Een groep komt nooit half op een volgende pagina.
- 'Aanvang' en 'Einde' komen uit de tijden van de afspraak, tenzij de regie ze zelf met een opmerking in het verloop zet.
- Bijzonderheden bij een repetitie zijn hetzelfde decor als de scène ervoor en de rekwisieten uit de tekst.

Welke klaargezette datum bij een afspraak hoort, volgt uit de datum en een overlappende tijd. Dat staat niet apart opgeslagen.

Een afdelingshoofd beheert de bouwdagen en pasmomenten van de eigen afdeling, ook in concept (`department`). Alle andere afspraken zijn van beheerder en regie. Wie een afspraak niet mag kennen, krijgt een 404 en geen 403: een geraden adres verraadt geen concept.

### `event_scenes`

Bij een repetitie.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `event_id` | fk | |
| `scene_id` | fk | |
| `scene_part_id` | fk, nullable | Als alleen een deel wordt gerepeteerd |
| `generation_id` | fk, nullable | Welke generatie van een scène met meerdere |
| `start_time` | time | |
| `position` | int | |

Zonder generatie zijn alle generaties van de scène nodig. Verdwijnt een scène of deel, dan verdwijnt de rij mee.

Een scène duurt tot de begintijd van de volgende. Wie eerder weg moet dan dat, ontbreekt. Wie nodig is, volgt uit de tekst (spreekt, komt op of gaat af) en de bezetting. Een rol zonder speler telt als ontbrekend. Een groepsrol zonder bezetting, zoals 'Iedereen', telt niet mee.

De band wordt voorgesteld bij een muziekmarkering in de tekst en bij een muzieknummer direct na de scène. 'Zelfde decor' is dezelfde plaats van de scène, of dezelfde decorstanden.

Wijzigt de tekst van een scène, dan verandert de volledigheid meteen mee. Wie er is opgeroepen, verandert pas als de regie de afspraak opnieuw opslaat.

### `event_groups`

Wie er per groep wordt opgeroepen of mag intekenen, met een eigen tijd.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `event_id` | fk | |
| `group_type` | enum | `everyone`, `cast`, `generation`, `supporting_cast`, `department` |
| `group_id` | string, nullable | Id van de generatie, of de waarde van de afdeling |
| `call_time` | time, nullable | Aanwezig vanaf. Leeg betekent de begintijd van de afspraak. |
| `note` | string, nullable | 'Soundcheck' |

### `event_attendees`

Eén rij per persoon per afspraak. Dit is wat 'Mijn rooster' en de agenda-feed lezen.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `event_id` | fk | |
| `production_member_id` | fk | |
| `call_time` | time | De eigen tijd |
| `source` | enum | `scene`, `group`, `signup`, `slot`, `manual` |
| `response` | enum | `none`, `coming`, `cancelled` |
| `responded_at` | timestamp, nullable | |
| `cancel_reason` | string, nullable | |
| `cancellation_handled_at` | timestamp, nullable | Leeg bij een open afmelding |
| `part_of_day` | enum, nullable | Bij een bouwdag: `whole`, `first_half`, `second_half` |
| `attended` | boolean, nullable | Achteraf. Geen scherm in fase 2. |

Uniek op (`event_id`, `production_member_id`).

De rijen worden opnieuw berekend zodra de scènes of groepen van een afspraak wijzigen. Bij een wijziging in de bezetting of de leden gebeurt dat voor alle afspraken vanaf vandaag; wat geweest is, blijft staan. Rijen met `source` `signup`, `slot` of `manual` blijven staan. Een bestaande `response` blijft bewaard als de persoon opgeroepen blijft.

### `event_tasks`

Bij een bouwdag.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `event_id` | fk | |
| `title` | string | 'Kast ombouwen tot bar' |
| `position` | int | |

### `event_moments`

Bij een voorstelling, generale of doorloop: het verloop van de avond op de oproeplijst, voor wat niet uit `event_groups` volgt.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `event_id` | fk | |
| `time` | time | |
| `title` | string | 'Zaal open', 'Pauze' |
| `note` | string, nullable | 'Niemand meer over het toneel' |

### `event_changes`

Wat er aan een vrijgegeven afspraak wijzigde, per persoon die het raakt. De melding 'rooster gewijzigd' leest dit. Concepten en afspraken in het verleden laten geen spoor na.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `event_id` | fk, nullable | Leeg als de afspraak is verwijderd |
| `production_member_id` | fk | Voor wie |
| `kind` | enum | `added`, `changed`, `removed` |
| `before`, `after` | json, nullable | Wat, datum, eigen tijd, eindtijd en locatie |
| `notified_at` | timestamp, nullable | |

### `event_slots`

Bij passen.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `event_id` | fk | |
| `start_time` | time | |
| `production_member_id` | fk, nullable | Leeg is vrij |

Uniek op (`event_id`, `start_time`) en op (`event_id`, `production_member_id`). Een tijdslot kiezen is een update met de voorwaarde dat `production_member_id` leeg is; als die geen rij raakt, was iemand anders eerder.

## Tijdlijn

### `timeline_periods`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `name` | string | 'Schrijven' |
| `subtitle` | string, nullable | 'Script en revisies' |
| `start_date`, `end_date` | date | |
| `progress_source` | enum | `scenes_written`, `dates_planned`, `department_work` (in fase 2 `props_ready`), `manual`, `none` |
| `manual_done`, `manual_total` | smallint, nullable | Bij `manual`: '5 van 8' |
| `manual_unit` | string, nullable | Bij `manual`: 'nummers' |
| `event_kinds` | json, nullable | Welke soorten afspraken als streepje onder de balk komen |
| `position` | int | |

### `milestones`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `name` | string | 'Script vast' |
| `date` | date | |

Regels bij de tijdlijn:

- Alleen vrijgegeven afspraken tellen mee en staan als streepje onder de balk. Een concept is nog niet ingepland.
- 'Ingeplande data' telt de klaargezette data binnen de periode, en op hoeveel daarvan een afspraak van een gekozen soort valt. Zonder gekozen soorten telt elke afspraak.
- De verstreken tijd loopt van de begindatum tot de einddatum. Precies 15 procentpunt achter is nog op schema.
- Een periode zonder voortgang heeft alleen de status 'nog niet gestart'. Is hij begonnen, dan valt er niets te vergelijken en staat er geen status.
- Een productie begint zonder periodes. De regie voegt ze zelf toe.

## Meldingen

### `notification_preferences`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `user_id` | fk | |
| `type` | string | `schedule_published`, `schedule_changed`, `reminder`, `script_updated`, `comment_reply`, `cancellation`, en sinds fase 3 `recording_rejected` en `record_again` |
| `email` | boolean | |
| `push` | boolean | |

Uniek op (`user_id`, `type`). Geen rij betekent de standaard uit de specificatie.

### `push_subscriptions`

Een apparaat dat meldingen toont.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `user_id` | fk | Wie het apparaat het laatst aanzette |
| `endpoint` | text | Het adres bij de pushdienst van de browser |
| `endpoint_hash` | char(64), uniek | Het adres is te lang voor een unieke index in MySQL |
| `public_key`, `auth_token` | string | Om het bericht te versleutelen |
| `device_label` | string, nullable | 'iPhone' |

Regels bij push:

- Zonder sleutels in `.env` is er geen push: de kolom Push en de schakelaar ontbreken dan.
- De server stuurt alleen naar de pushdiensten van Google, Mozilla, Apple en Microsoft.
- Op een pushmelding staat geen reden van een afmelding. Hij is te lezen op een vergrendeld scherm.
- Uitloggen zet push op dat apparaat uit. Zo krijgt de volgende gebruiker van een gedeeld apparaat geen meldingen van een ander.
- Een apparaat dat niet meer bestaat, verdwijnt bij het eerste bericht dat niet aankomt.

Regels bij de meldingen:

- Wie iets zelf vrijgeeft of wijzigt, krijgt daar geen melding van.
- Vrijgeven stuurt één bericht per persoon, met de eigen tijden. Bij een bouwdag en bij passen waarbij spelers zelf kiezen, krijgen ook de mensen die mogen intekenen het.
- Wijzigingen wachten vijf minuten. Komt er in die tijd een wijziging bij, dan gaan ze samen in één bericht. Wat is teruggezet, komt er niet in.
- De herinnering gaat om 18:00 op de klok van de productie, en niet naar wie zich heeft afgemeld.
- Een afmelding gaat naar beheerder, regie en het hoofd van de eigen afdeling. De reden staat in de e-mail.
- Een reactie gaat naar iedereen die in dat gesprek schreef.
- Of een bericht nog klopt, wordt bij het versturen opnieuw bekeken. Een afspraak die intussen weg is, komt er niet meer in.
- Een lid dat de uitnodiging nog niet heeft aangenomen, heeft geen adres en krijgt niets.
- De agenda-feed bevat ook afspraken die geweest zijn. Een afmelding verdwijnt eruit.

## Groepen

Op drie plekken wordt naar een groep verwezen: een ronde, een afspraak en een intekenlijst. Overal met hetzelfde paar `group_type` en `group_id`.

| `group_type` | `group_id` | Wie |
| --- | --- | --- |
| `everyone` | leeg | Alle leden |
| `cast` | leeg | Iedereen met een bezetting |
| `generation` | id van de generatie | Spelers met een bezetting in die generatie |
| `supporting_cast` | leeg | Spelers met een bezetting zonder generatie |
| `department` | `tech`, `set`, `props`, `band`, `wardrobe` | Leden van die afdeling |

Zet het uitrekenen van 'wie zit in deze groep' in één klasse, `GroupResolver`.

## Rooster en afmelden

- Beheerder, regie en afdelingshoofden zien op de tab Rooster alle afspraken en openen hun eigen rooster met een knop. Alle anderen krijgen daar meteen hun eigen rooster.
- Wie een afspraak mag zien, ziet op de afspraakpagina ook wie er verwacht wordt. Wie zich heeft afgemeld, staat daar niet meer bij. Alleen beheerder, regie en het eigen afdelingshoofd zien dat het een afmelding is, en waarom.
- De gevolgen van een afmelding rekenen alleen met afmeldingen, niet met de opgegeven beschikbaarheid.
- 'Laten staan' handelt een afmelding af en is terug te draaien. Komt iemand terug op zijn afmelding, dan vervallen de reden en de afhandeling. Een nieuwe afmelding staat weer open.
- Vrijgeven van een reeks gaat in één keer of helemaal niet.

## Intekenen en tijdsloten

- Een bouwdag en een pasmoment roepen niemand op. Wie in een gekozen groep zit, ziet de vrijgegeven afspraak onder 'Nog te kiezen' in het eigen rooster en krijgt pas een rij in `event_attendees` door in te tekenen of een tijdslot te krijgen.
- Elke intekening telt als één plek, ook voor een halve dag. Zonder `helpers_needed` is er geen maximum. De helft ligt op het dichtstbijzijnde kwartier vóór het midden.
- Uitschrijven kan tot en met de sluitdatum en verwijdert de rij. Daarna is het een afmelding met reden. Zonder sluitdatum loopt intekenen door tot het begin.
- Een ander tijdslot kiezen geeft het oude vrij in dezelfde transactie. Is het nieuwe net bezet, dan blijft het oude staan.
- Een afmelding voor passen geeft het tijdslot vrij. Terugkomen kan alleen door opnieuw een plek te kiezen.
- Een wijziging die een bezet tijdslot zou laten vervallen, of minder plekken geeft dan er helpers zijn, wordt geweigerd met de namen of het aantal erbij.
- Ook als spelers zelf kiezen, kan wie de afspraak beheert iemand indelen of een tijdslot vrijmaken.

## Regels die het model afdwingt

1. Geen rij in `availabilities` betekent 'kan', maar alleen voor wie de ronde heeft bevestigd. Wie niet heeft bevestigd, is 'geen reactie' en telt nergens als beschikbaar.
2. Een afwezigheid overschrijft elke andere status op data in die periode.
3. Een speler is voor een repetitie nodig als hij een bezetting heeft voor een personage dat in de gekozen scène spreekt of opkomt, in de gekozen generatie of zonder generatie. Gebruik dezelfde afleiding als `SceneSummary` uit fase 1.
4. De eigen tijd van een speler bij een repetitie is de vroegste begintijd van de scènes waarin hij staat.
5. Een scène is compleet als alle nodige spelers op die datum 'kan' hebben. Hij is compleet vanaf een tijd als de laatste `from_time` van een `partial` vóór het einde van de afspraak ligt. Wie vóór het einde van de afspraak weg moet (`until_time`), telt alleen mee voor een scène die dan al klaar is. Anders mist hij iemand. 'Misschien' telt als missen, met die status bij de naam.
6. Een afspraak in concept is onzichtbaar voor iedereen behalve beheerder, regie en het afdelingshoofd dat hem maakte.
7. Een bouwdag accepteert niet meer intekeningen dan `helpers_needed`, en niet na `signup_deadline`.
8. Een tijdslot heeft hoogstens één speler, en een speler heeft per afspraak hoogstens één tijdslot.
9. De afmeldreden is alleen zichtbaar voor beheerder, regie en het eigen afdelingshoofd.

## Waar de logica woont

Losse klassen, te testen met een handvol leden en data:

- `AvailabilityMatrix`: ronde en groep in; per lid en datum een status uit, met afwezigheden en bevestiging verwerkt.
- `SceneReadiness`: datum, tijdvak en scène in; `complete`, `complete_from` met tijd, of `missing` met namen uit.
- `SceneSuggester`: de gekozen scènes en een datum in; scènes uit die erbij passen, gesorteerd op minste extra spelers en gelijk decor.
- `AttendeeCalculator`: een afspraak in; de rijen voor `event_attendees` uit.
- `CancellationImpact`: een afmelding in; per scène van die avond of hij nog compleet is, en wie er alleen voor een geraakte scène zou komen.
- `TimelineProgress`: een periode in; gedaan, totaal, eenheid en status uit.
- `CalendarFeed`: een lid in; iCal-tekst uit met alleen vrijgegeven afspraken en de eigen tijden.
- `ScheduleMessage`: een afspraak of een reeks afspraken in; de tekst voor WhatsApp uit.
