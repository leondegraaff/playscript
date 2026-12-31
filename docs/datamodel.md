# Datamodel fase 1

Dit is een voorstel op kolomniveau. De entiteiten en de regels onderaan liggen vast; namen van kolommen en indexen mag je aanpassen als de bouw daarom vraagt. Werk dit bestand dan bij.

Alle tabellen hebben `id`, `created_at` en `updated_at`. Die staan hieronder niet steeds genoemd. Alles hangt aan een productie; een query zonder productie is een fout.

## Mensen en rechten

### `users`

Standaard Laravel, met twee extra kolommen. Eén gebruiker kan lid zijn van meerdere producties.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `appearance` | enum | `light`, `dark`, `system` |
| `can_create_productions` | boolean | Recht om producties aan te maken. Standaard uit; het beheerdercommando zet het aan. |

### `productions`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `name` | string | 'Winterspel 2026' |
| `title` | string, nullable | 'Het oude station' |
| `year` | smallint, nullable | |
| `slug` | string, unique | |

### `production_members`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `user_id` | fk, nullable | Leeg zolang een uitnodiging niet is aangenomen |
| `display_name` | string | 'Selma'. Ook bruikbaar voor spelers zonder account. |
| `calendar_token` | string, nullable, unique | Geheim voor de agenda-feed van fase 2 |
| `invite_token` | string, nullable, unique | Leeg zodra de uitnodiging is aangenomen |

Uniek op (`production_id`, `user_id`). Wat iemand doet, staat in `role_assignments`.

Een uitnodigingslink werkt één keer en is te vernieuwen, waarna de oude niet meer werkt. Een productie houdt altijd minstens één beheerder of regisseur met een account.

### `role_assignments`

Een rij per functie van een lid. Iemand heeft er minstens één en mag er meer hebben.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_member_id` | fk | |
| `role` | enum | `admin`, `director`, `writer`, `department`, `actor`, `custom` |
| `department` | enum, nullable | `tech`, `set`, `props`, `band`, `wardrobe` (grime en kleding). Alleen bij `role = department`. |
| `custom_role_id` | fk, nullable | Alleen bij `role = custom` |
| `is_head` | boolean | Hoofd van die afdeling. Rechten: zie de specificatie van fase 2. |

Uniek op (`production_member_id`, `role`, `department`).

De rechten tellen op: één functie met het recht is genoeg. Vraag ze daarom aan het lid (`$member->canManage(...)`) en niet aan een losse `MemberRole`. Wijzigen gaat met `ProductionMember::setRoles()`, dat alle functies in één keer vervangt.

### `custom_roles`

Een functie die alleen deze productie heeft, zoals de kantine: `production_id` en `name`, samen uniek. Ze geeft geen rechten en is te kiezen als groep. Verwijderen kan pas als niemand haar heeft of erom vraagt.

### `join_links`

De groepslink, hooguit één per productie: `token` (uniek), `until` (laatste dag, op de klok van de productie) en `options` (json, sleutels van `App\Support\Job` zoals `actor`, `department:set` en `custom:3`). Een verlopen, vernieuwde of uitgezette link toont niets, ook niet de naam van de productie.

### `applications` en `application_choices`

Een aanmelding van een gebruiker, uniek op (`production_id`, `user_id`): `part_size` (`large`, `small`, `any`, alleen bij Speler), `note`, `status` (`open`, `admitted`, `declined`, `withdrawn`), `production_member_id` (na toelaten) en `decided_at`. De keuzes staan in `application_choices` met `role`, `department` en `custom_role_id`.

Een aanmelding is geen lidmaatschap en geeft nergens toegang toe. Afgewezen en ingetrokken aanmeldingen verdwijnen na dertig dagen met `model:prune`, open aanmeldingen bij het afsluiten van de productie.

### `casting_drafts`

De rolverdeling in concept: `production_id`, `character_id`, `generation_id` (nullable) en `production_member_id` (nullable, leeg is 'niemand'). Er staat alleen in wat afwijkt van `castings`. Alleen `App\Support\CastingPlan` leest deze tabel; geen ander scherm, print of melding doet dat. `ConfirmCasting` zet alles in één keer om en maakt de tabel voor die productie leeg.

## Personages en bezetting

### `characters`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `name` | string | Volledig uitgeschreven: 'Cassander', niet 'Cas' |
| `kind` | enum | `lead`, `supporting`, `group` |
| `position` | int | Sorteervolgorde |

Uniek op (`production_id`, `name`).

### `character_aliases`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `character_id` | fk | |
| `alias` | string | 'Cas', 'Snoes' |

Een alias is uniek binnen de productie en mag niet gelijk zijn aan de naam van een ander personage. Vergelijk zonder hoofdletters. De applicatie bewaakt dit; in de database zelf is een alias alleen uniek per personage. Een naam of roepnaam bevat geen dubbele punt.

### `generations`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `letter` | string | 'A' tot en met 'D' |
| `label` | string, nullable | '1974 tot 1984' |
| `position` | int | |

Een productie zonder generaties is geldig. De meeste stukken hebben er geen.

### `castings`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `character_id` | fk | |
| `generation_id` | fk, nullable | Leeg bij bijrollen en bij producties zonder generaties |
| `production_member_id` | fk | De speler |

Uniek op (`character_id`, `generation_id`). Een speler mag in meerdere rijen voorkomen: dat zijn dubbelrollen. Een database staat meerdere rijen zonder generatie toe; de applicatie houdt er één over.

## Draaiboek

### `scenes`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `number` | string, nullable | '1', '8'. String, zodat '8a' kan. Alleen leeg bij `planned`. |
| `title` | string | 'Het vertrek' |
| `setting` | string, nullable | '1974, 16 jaar' |
| `status` | enum | `planned`, `sketch`, `written`, `processed`. Een geplande scène is verborgen, zie `docs/fase-5-specificatie.md`. |
| `summary` | string(280), nullable | De kern, alleen voor schrijvers en regie |
| `planned_minutes` | int, nullable | Verwachte duur |
| `text_version` | int | Teller van wijzigingen in de tekst, zie Opslaan en samenwerken |

### `scene_generation`

Koppeltabel (`scene_id`, `generation_id`). Een scène kan meer dan één generatie hebben.

### `planned_characters`

Koppeltabel (`scene_id`, `character_id`). Wie de schrijvers in een scène willen. Zodra er tekst is, bepaalt die wie er op toneel staat.

### Ideeënbord

Alleen voor wie schrijft, zie `docs/fase-5-specificatie.md`.

| Tabel | Kolommen | Opmerking |
| --- | --- | --- |
| `idea_stacks` | `production_id`, `name` string(100), `position` | De naam is uniek per productie |
| `ideas` | `production_id`, `idea_stack_id` nullable, `created_by` lid nullable, `text`, `url`, `photo_path`, `position`, `parked_at` | Minstens een tekst, een link of een foto. Een nieuw kaartje komt bovenaan, dus `position` kan negatief zijn. Met `parked_at` ligt het in 'Niet nu' en is `idea_stack_id` leeg. |
| `idea_replies` | `idea_id`, `production_member_id` nullable, `author`, `body` | `author` bewaart de naam als het lid weg is |
| `idea_uses` | `idea_id`, `usable_type`, `usable_id`, `made_as` nullable | Wat er van een idee werd, of de scène of het personage waar het aan hangt. Verdwijnt met het ding of met het idee. |

### Personagedossier

Alleen `App\Support\CharacterDossier` leest deze tabellen voor een pagina of een print, zie `docs/personagedossier-specificatie.md`.

| Tabel | Kolommen | Opmerking |
| --- | --- | --- |
| `character_parts` | `production_id`, `character_id`, `kind`, `title` nullable, `content` json, `is_shared`, `position`, `version`, `updated_by` lid nullable | `PartContent` bepaalt per soort de velden. Een geheim is nooit te delen. |
| `character_images` | `production_id`, `character_id`, `path`, `caption` nullable, `is_shared`, `is_portrait`, `position`, `uploaded_by` lid nullable | Hoogstens één portret en twaalf beelden per personage |
| `character_relations` | `production_id`, `character_id`, `other_character_id`, `kind`, `label`, `end_kind` nullable, `end_label` nullable, `is_shared` | Het laagste id staat vooraan. Een leeg einde betekent dat er niets verandert. |
| `character_notes` | `character_id`, `production_member_id`, `body` | Uniek samen. Verdwijnt met het lid. |

### `displays`

Een groot scherm dat nu het bord en het plan van een productie toont. De kolommen en regels staan in `docs/groot-scherm-specificatie.md`. Een rij leeft hoogstens twaalf uur en verdwijnt met het lid dat koppelde.

### `scene_parts`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `scene_id` | fk | |
| `title` | string | 'Nadine en Marilou' |
| `position` | int | |

### `music_items`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `title` | string | 'Avond' |

### `running_order_items`

Eén gedeelde volgorde voor scènes en muzieknummers.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `position` | int | |
| `item_type` | string | `scene` of `music_item` |
| `item_id` | bigint | |

## Tekst

### `blocks`

Eén alinea in het script. Dit is de eenheid van vergrendelen, reageren en reviseren.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `scene_id` | fk | |
| `uid` | uuid | De vaste `blockId` uit de editor, uniek binnen de scène |
| `scene_part_id` | fk, nullable | |
| `type` | enum | `free`, `dialogue`, `direction`, `heading` |
| `character_id` | fk, nullable | Alleen bij `dialogue`. Leeg bij een onbekende spreker |
| `speaker` | string, nullable | Alleen bij `dialogue`: de naam zoals getypt |
| `is_literal` | boolean | 'Gewone tekst': deze alinea niet als dialoog herkennen |
| `content` | json | ProseMirror-inhoud van deze alinea, met marks |
| `plain_text` | text | Platte tekst, voor zoeken en vergelijken |
| `position` | int | Volgorde binnen de scène, met ruimte ertussen zodat invoegen de rest niet raakt |
| `version` | int | De `scenes.text_version` waarin dit blok voor het laatst wijzigde |
| `last_client` | string, nullable | Het editorvenster van die wijziging, voor een veilige herhaling na een gemist antwoord |
| `locked_by` | fk naar `production_members`, nullable | |
| `locked_at` | timestamp, nullable | Vergrendeling vervalt na 30 seconden zonder activiteit |
| `changed_in_revision` | int, nullable | Nummer van de revisie waarin dit blok voor het laatst inhoudelijk wijzigde |
| `minor_change` | boolean | De laatste wijziging was een kleine wijziging |

De editor toont een scène als één doorlopend document. Bij opslaan wordt het document per alinea naar blokken geschreven. Een blok houdt zijn `id` zolang de alinea bestaat, ook als hij verplaatst wordt. Geef daarvoor elke alinea in ProseMirror een vast `blockId`-attribuut.

### Opslaan en samenwerken

De editor vraagt elke twee seconden om wijzigingen en stuurt de eigen wijzigingen kort na het typen mee, in één verzoek per keer (`scenes/{scene}/sync`). Er is bewust gekozen voor herhaald vragen en niet voor Laravel Reverb: het heeft op een eigen server niets extra's nodig, geen proces en geen poort. Lezers vragen elke tien seconden.

- `scenes.text_version` telt op bij elke wijziging. Een editor krijgt alleen de blokken die nieuwer zijn dan wat hij kent, plus de volledige volgorde.
- De server weigert een wijziging als een ander het blok vergrendeld heeft, of als het blok is gewijzigd nadat deze editor het voor het laatst zag.
- Geweigerde tekst gaat niet verloren. De editor zet hem als eigen alinea onder de alinea van de ander.
- Verwijdert de een een alinea waar de ander nog in typt, dan komt die alinea terug.
- Een vergrendeling hoort bij de alinea met de cursor en wordt ververst zolang er activiteit is.
- Een personage met tekst kan niet worden verwijderd. Verdwijnt een deel, dan blijft de tekst staan zonder deel.

Regie binnen een claus ('Kijkt naar Percy.') is een mark `direction` in de inhoud van een `dialogue`-blok, geen eigen blok.

### `annotations`

Markeringen staan als marks in `blocks.content`: één mark `annotation` met `id`, `kind`, `subjects`, `direction` en `note`. Markeringen mogen over elkaar heen liggen. Deze tabel is de index daarvan, opnieuw opgebouwd bij elke keer opslaan van een blok (`AnnotationIndex`).

Een markering die naar meer dingen wijst, zoals 'Marilou en Nadine komen op', heeft een rij per ding. Wie een rekwisiet gebruikt, volgt uit de alinea: de spreker, of in een regieaanwijzing de genoemde personages.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `block_id` | fk | |
| `mark_id` | string | Het id van de mark in de inhoud |
| `type` | enum | `entrance`, `prop`, `set`, `light`, `sound`, `music`, `question` |
| `text` | string | De gemarkeerde woorden |
| `subject_type` | string, nullable | `prop`, `set_element`, `character`, `music_item` |
| `subject_id` | bigint, nullable | |
| `data` | json, nullable | Bij `entrance`: `{"direction": "on"}` of `"off"`. Bij een cue de naam: `{"note": "Car R"}` |

## Wat uit het script volgt

### `props`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `name` | string | 'Sleutel van de platenzaak' |
| `location` | string, nullable | 'Op de bar', 'Coulisse links' |
| `owner_member_id` | fk, nullable | Wie het regelt |
| `status` | enum | Sinds fase 4 andere waarden, zie `docs/fase-4-datamodel.md` |
| `note` | text, nullable | |
| `photo_path` | string, nullable | |

In welke scènes een rekwisiet zit en wie het gebruikt, volgt uit de annotaties. Dat wordt niet apart opgeslagen.

### `set_elements`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `name` | string | 'Boekenkast' |
| `position` | int | |

### `set_states`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `set_element_id` | fk | |
| `scene_id` | fk | |
| `state` | string | 'Servies' |
| `changed_by` | string, nullable | 'Pien en Ruth'. Vrije tekst in fase 1. Leeg is de decorploeg. |

Uniek op (`set_element_id`, `scene_id`). Ontbreekt een rij, dan geldt de stand van de vorige scène in het draaiboek.

De foto van het decor hoort bij de hele scène: `scenes.set_photo_path`.

### `tech_states`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `scene_id` | fk | |
| `kind` | enum | `light`, `music`. De ledstrip hoort bij `light`. |
| `name` | string | 'Twee spots op 2 auto's' |

Uniek op (`scene_id`, `kind`).

## Reacties en revisies

### `comments`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `scene_id` | fk | |
| `block_uid` | uuid | De alinea. Geen fk: na Ongedaan maken van een verwijdering is het een nieuwe rij met dezelfde `uid` |
| `quote`, `quote_start` | text en int, nullable | De woorden waar de reactie bij hoort en waar ze stonden. Zijn ze weg, dan hoort de reactie bij de alinea |
| `mark_id` | uuid, nullable | De markering van de vraag waar het gesprek over gaat. Of een vraag open is, staat alleen hier in `resolved_at`; de markering blijft in de tekst. Een vraag zonder gesprek is open |
| `production_member_id` | fk, nullable | Leeg als de schrijver geen lid meer is |
| `author` | string | De naam van de schrijver op dat moment |
| `parent_id` | fk, nullable | Antwoord op een andere reactie |
| `body` | text | |
| `department` | enum, nullable | Doorgestuurd naar een afdeling, zie `production_members` |
| `resolved_at` | timestamp, nullable | |

`scenes.comments_version` telt op bij elke wijziging, zodat een open editor weet dat er iets nieuws is.

### `revisions`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_id` | fk | |
| `number` | int | Oplopend per productie |
| `summary` | string | |
| `created_by` | fk naar `production_members`, nullable | |
| `author` | string | De naam van toen, ook als het lid weg is |
| `scenes` | json | De scènes op volgorde: id, nummer, titel, setting, generaties en delen |

### `revision_blocks`

Momentopname van elk blok op het moment van vastleggen.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `revision_id` | fk | |
| `uid` | uuid | Van het blok. Geen fk: het blok mag later verwijderd zijn |
| `scene_id`, `scene_part_id`, `character_id`, `generation_id` | bigint | Geen fk, om dezelfde reden |
| `speaker` | string, nullable | De naam zoals hij toen getoond werd |
| `type`, `content`, `plain_text`, `position`, `changed_in_revision` | | Kopie van het blok |

Een blok is gewijzigd als de tekst, het soort, het personage of de generatie anders is dan in de revisie ervoor, of als het nieuw is. Krijgt een regel voor het eerst een generatie, dan telt dat niet als wijziging. De eerste revisie markeert niets. Na het vastleggen staat `minor_change` overal weer uit.

## Regels die het model afdwingt

1. Een speler kan meerdere personages spelen. In het Winterspel speelt Ruth Aleid, Loes en Annabel.
2. Een scène kan meer dan één generatie hebben. Scène 13 heeft generatie A en C tegelijk op toneel.
3. Roepnamen dienen alleen om een spreker te herkennen. 'Cas:' aan het begin van een regel wordt een claus van Cassander en toont als 'Cassander:'. 'Cas' midden in gesproken tekst blijft staan.
4. Een wissel is het verschil tussen de decorstand van twee opeenvolgende scènes in het draaiboek. Er is geen tabel voor.
5. De rekwisietenlijst van een scène is de verzameling `prop`-annotaties in die scène.
6. Wie in een scène op toneel staat, is de verzameling sprekers plus de personages uit `entrance`-annotaties.
7. Een speler ziet 'zijn' regels via `castings`: alle `dialogue`-blokken van zijn personages, in scènes van zijn generatie of zonder generatie.

## Afgeleide gegevens: waar de logica woont

Zet de afleidingen in losse klassen zonder database-afhankelijke trucs, zodat ze te testen zijn met een handvol blokken:

- `ChangeoverCalculator`: draaiboek plus `set_states` in, lijst wissels uit.
- `SceneSummary`: blokken en annotaties van een scène in; sprekers, op toneel, rekwisieten en aantal vrije alinea's uit.
- `ScriptText`: het script om te lezen, van nu of van een revisie. De weergaven en printdocumenten hieronder krijgen dit binnen.
- `Roles`: elk personage per generatie met wie het speelt; bepaalt van wie een regel is.
- `CueSheet`: een scène in; per alinea de cues en standby's voor de techniekversie uit.
- `FullScript`: productie in; per scène de tekst met genummerde markeringen, openstaande reacties, standen en rekwisieten uit, voor het volledige script.
- `ActorScript`: script en rollen in; de regels voor het spelersscript uit, met per regel of hij eigen is en of hij gewijzigd is.
- `SpeakerRecognizer` (frontend, TypeScript): een regel tekst en de lijst namen en roepnamen in; spreker of 'onbekend' uit.
