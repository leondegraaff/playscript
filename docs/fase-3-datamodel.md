# Datamodel fase 3

Aanvulling op `docs/datamodel.md` en `docs/fase-2-datamodel.md`. Dit is een voorstel op kolomniveau. De entiteiten en de regels onderaan liggen vast; kolommen mag je aanpassen als de bouw daarom vraagt. Werk dit bestand dan bij.

Alle tabellen hebben `id`, `created_at` en `updated_at`, behalve `practice_stats`. Alles hangt aan een productie.

## Wijzigingen in bestaande tabellen

### `blocks`

| Kolom | Wijziging |
| --- | --- |
| `generation_id` | Nieuw, fk, nullable. Alleen nodig in een scène met meer dan één generatie: welke generatie deze regel zegt. Leeg betekent de generatie van de scène. Wie het script schrijft kiest hem in de werkbalk van de editor, ook voor meer regels tegelijk. Gaat de generatie uit de scène, dan wordt het veld leeg. |

### `characters`

| Kolom | Wijziging |
| --- | --- |
| `tts_voice` | Nieuw, string, nullable. De stem van de server voor dit personage, een sleutel uit `config/voices.php`. Leeg tot hij nodig is: dan krijgt het personage de stem die in zijn scènes het minst klinkt, en die houdt het. De regie kan een andere kiezen. |

### `music_items`

| Kolom | Wijziging |
| --- | --- |
| `recording_path` | Nieuw, string, nullable |
| `recording_duration_ms` | Nieuw, int, nullable |
| `recording_uploaded_by` | Nieuw, fk naar `production_members`, nullable |
| `recording_uploaded_at` | Nieuw, datum en tijd, nullable |
| `recording_raw_path` | Nieuw, string, nullable. Het bestand zoals het is geüpload, tot het verwerkt is |
| `recording_failed` | Nieuw, boolean, standaard false. Het laatste bestand was niet bruikbaar |
| `play_in_practice` | Nieuw, boolean, standaard true |

### `production_members`

| Kolom | Wijziging |
| --- | --- |
| `recording_consent_at` | Nieuw, timestamp, nullable. Zonder waarde kan het lid niet inspreken. |

### `productions`

| Kolom | Wijziging |
| --- | --- |
| `closed_at` | Nieuw, timestamp, nullable. Vanaf dan kan niemand meer inspreken. Opnames blijven staan. |

## Opnames

### `recordings`

Eén rij per regel per speler. Opnieuw inspreken vervangt de inhoud van de rij en het bestand.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `block_id` | fk, nullable | De claus. Leeg als de regel uit het script is geknipt; ongedaan maken vult hem weer. |
| `block_uid` | string | De vaste sleutel van de claus, voor dat herstel |
| `production_member_id` | fk | Wie hem insprak |
| `raw_path` | string, nullable | Het bestand zoals de telefoon het stuurde, tot het is verwerkt |
| `path` | string, nullable | Het bestand na verwerking |
| `duration_ms` | int, nullable | |
| `text_hash` | string | Hash van de gesproken woorden. Zo vervalt een opname niet als hij al bij de nieuwe tekst is gemaakt. |
| `block_revision` | int | De waarde van `blocks.changed_in_revision` op het moment van inspreken |
| `status` | enum | `processing`, `ok`, `failed`, `stale`, `rejected` |
| `director_note` | string, nullable | Bij `rejected` |
| `reviewed_by` | fk naar `production_members`, nullable | |
| `reviewed_at` | timestamp, nullable | |

Uniek op (`block_id`, `production_member_id`).

`processing` wacht op de queue-worker en telt voor de speler als klaar. `failed` is een bestand zonder hoorbare stem of dat niet te lezen is; de regel staat dan onder 'opnieuw'.

`stale` is een opname van een regel die sindsdien inhoudelijk is gewijzigd. Hij blijft staan tot de speler opnieuw inspreekt, maar wordt niet afgespeeld.

### `tts_clips`

De stem van de server, gemaakt in een wachtrij en bewaard.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `block_id` | fk | |
| `voice` | string | Een sleutel uit `config/voices.php`, of `narrator` voor regie |
| `kind` | enum | `line` voor de claus, `direction` voor regie |
| `text_hash` | string | Hash van de tekst en van de instellingen van de stem waarmee de clip is gemaakt |
| `path` | string | |
| `duration_ms` | int | |

Uniek op (`block_id`, `voice`, `kind`). Wijkt `text_hash` af van de huidige tekst, dan klinkt de clip niet meer en wordt hij opnieuw gemaakt. Een blok houdt één clip over: een nieuwe vervangt de oude, met het bestand. Vrije tekst, een regel van een onbekende spreker en een regel zonder woorden krijgen geen clip.

## Oefenen

### `practice_stats`

Alleen een telling. Er is bewust geen tabel met losse sessies.

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `production_member_id` | fk | |
| `scene_id` | fk | |
| `count` | int | Aantal keren sinds `since_revision` |
| `last_practiced_on` | date | Een datum, geen tijdstip |
| `since_revision` | int | Bij een nieuwe revisie begint de telling opnieuw |

Uniek op (`production_member_id`, `scene_id`). Deze tabel heeft geen `created_at` en `updated_at`: die zouden alsnog een tijdstip bewaren.

### `practice_settings`

| Kolom | Type | Toelichting |
| --- | --- | --- |
| `user_id` | fk, unique | |
| `read_directions` | boolean | Standaard false |
| `play_music` | boolean | Standaard true |
| `auto_advance` | boolean | Standaard false |
| `tempo` | decimal | 0.8, 1.0 of 1.2 |

Of een speler een regel 'wist' in de wachtwoordmodus, en waar hij in een scène was gebleven, blijft op het toestel en heeft geen tabel.

Een telling van vóór de laatste revisie blijft staan tot de volgende oefening, maar wordt getoond als nul. Vóór de eerste revisie is `since_revision` 0.

## Bestanden

Opnames staan op dezelfde opslag als de uploads van fase 1, in een eigen map die niet publiek leesbaar is. Elk verzoek om een opname gaat langs een policy. Gebruik geen publieke adressen.

De server zet elke opname om naar één formaat dat op iPhone en Android afspeelt: AAC in een m4a-bestand, mono, 64 kbit/s. Daarbij wordt stilte aan begin en eind weggehaald en het volume gelijkgetrokken. Dat gebeurt met ffmpeg in een wachtrij; de Docker-image krijgt ffmpeg erbij. Het oorspronkelijke bestand wordt na verwerking verwijderd.

Muziek mag mp3, m4a, aac, wav, flac of ogg zijn, tot 50 MB en vijftien minuten. Staat de server minder toe, dan geldt die grens. Muziek wordt AAC in stereo, 128 kbit/s, met alleen het volume gelijkgetrokken; stilte blijft staan.

De stem van de server draait in een eigen container (`docker/voices`) zonder internet en is uit te zetten met `TTS_ENABLED=0` in `.env`. De container krijgt alleen de losse tekst van een regel en bewaart niets.

## Regels die het model afdwingt

1. Een opname hoort bij een claus en bij de speler die hem insprak. Een speler kan alleen regels inspreken van een personage waarvoor hij een bezetting heeft, in zijn eigen generatie of zonder generatie.
2. Welke stem klinkt voor een claus: de opname met status `ok` van de speler met de bezetting voor dat personage in de generatie van de regel, anders de clip van de server, anders de stem van de browser. Nooit de opname van een andere generatie.
3. De generatie van een regel is `blocks.generation_id` als die is gevuld, anders de generatie van de scène. Heeft de scène er meer dan één en is het veld leeg, dan geldt de speler die als enige in aanmerking komt. Komen er meer in aanmerking, dan staat de regel bij niemand om in te spreken, klinkt de computerstem en staat de regel op het dashboard onder 'Regels zonder generatie', voor wie het script mag bewerken. Een speler die in aanmerking komt, oefent zo'n regel als eigen regel.
4. Bij het vastleggen van een revisie krijgt elke opname waarvan het blok inhoudelijk is gewijzigd de status `stale`, als `text_hash` niet meer bij de gesproken woorden past. Dat geldt ook voor `processing` en `rejected`. Een kleine wijziging laat de status staan.
5. Een opname met status `rejected` of `stale` wordt nergens afgespeeld, behalve voor de regie op het scherm Opnames en voor de speler zelf bij het terugluisteren.
6. `practice_stats` bevat geen tijdstip en geen duur. Voeg die ook niet toe aan logbestanden.
7. Een oefening telt als de speler de laatste regel van de scène bereikt, of van het deel dat hij koos met 'begin bij'.
8. Verwijdert een speler een opname, dan gaat ook het bestand weg, direct. Hetzelfde geldt als het lid uit de productie gaat of zijn account verwijdert. Elke nacht ruimt `recordings:clean` opnames op van regels die niet meer bestaan, en losse bestanden, ook van clips en muziek. Verdwijnt een muzieknummer, dan gaat zijn opname direct mee.
9. Een afgesloten productie (`productions.closed_at`) houdt al haar opnames. Er is geen taak die ze na verloop van tijd verwijdert.
10. Een lid zonder bezetting kan geen opname van een speler en geen clip opvragen. Beheerder en regie kunnen dat wel. Een speler hoort van een ander alleen opnames met status `ok`.
11. Tekst met de markering voor regie binnen een claus wordt getoond en niet ingesproken.

## Waar de logica woont

- `VoiceResolver`: een scène en haar `LineCast` in; per claus de bron en de opname uit. Dit is de enige plek die bepaalt welke stem klinkt, voor het oefenscherm, het instellingenscherm en het offline-pakket.
- `LineCast`: een claus en zijn scène in; de bezetting die hem zegt uit, of niemand als dat open is.
- `RecordingTodo`: een speler in; zijn regels uit in vier groepen: klaar, nog niet, opnieuw, afgekeurd, met een schatting van de tijd.
- `StaleMarker`: een revisie in; zet opnames op `stale`, in dezelfde transactie als de revisie, en geeft de spelers die het raakt. `RevisionController` stuurt hun één bericht.
- `PracticeScenes`: een productie in; de scènes waarin een lid spreekt uit. Voor 'Mijn voortgang' en de tab Oefenen.
- `SendRejections`: de vertraagde taak die afgekeurde opnames van één speler bundelt.
- `AudioProcessor`: een ruw bestand in; het verwerkte bestand en de duur uit.
- `VoiceCast`: een productie in; de stem per personage uit. Geeft personages zonder stem er een.
- `MusicPlaces`: het draaiboek en de markeringen in; uit elk nummer met de scène en de plek waar het klinkt.
- `TtsGenerator`: een scène in; uit wat er nog gezegd moet worden, en per regel een clip. Draait in de wachtrij `voices`, na een revisie, na een andere stemkeuze en bij de eerste vraag.
- `CueExtractor`: de vorige claus in; de laatste zin uit, met een maximum van twaalf woorden.
- `OfflineBundle`: een scène en een luisteraar in; de inhoud van de pagina, een lijst van adressen en een versie uit, waarmee het toestel de scène ophaalt en weet wanneer hij verouderd is. `resources/js/lib/offline.ts` haalt op en bewaart, in een eigen cache per scène; de service worker (`public/sw.js`) toont het als er geen verbinding is.
- `ShellFiles`: de scripts, stijlen en lettertypes die de oefenschermen nodig hebben, uit het manifest van de build.
- `PracticeCounter`: een afgeronde oefening in; werkt `practice_stats` bij. Neemt ook tellingen aan die offline zijn opgespaard.
