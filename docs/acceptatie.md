# Acceptatie van fase 1

Per criterium uit de specificatie waarmee het is aangetoond. Tests staan in `tests/Feature` (Pest) en `resources/js` (Vitest).

| Criterium | Aangetoond met |
| --- | --- |
| Neerzetten met Docker Compose, productie aanmaken | Handmatige proef hieronder; `CreateAdminTest`, `ProductionTest` |
| Volledig script in één keer plakken | [Plakproef](plakproef.md); `ImportTest`, `scenes.test.ts` |
| Nieuwe scène typen zonder bloksoort te kiezen | `recognition.test.ts`: a whole scene is typed without choosing a kind |
| 'Cas:' is Cassander, de gesproken tekst blijft | `SceneTextTest`: Cas becomes an alias of Cassander; `recognition.test.ts` |
| Vijf personages met vier spelers, scène met twee generaties | `CastTest`: five characters each have four players; `RunningOrderTest`: a scene has two generations at the same time |
| Eén speler met drie personages | `CastTest`: one player has three characters; `PrintTest`: a player with three characters sees all three |
| Gemarkeerd rekwisiet staat op de rekwisietenpagina | `AnnotationTest`: a marked prop is in the list of its scene; `PrintTest`: props have a page per scene |
| Scène verplaatsen past de wissels aan | `SetTest`: moving a scene changes the changeovers around it |
| Spelersscript van scène 1 voor Marilou A op één A4 | Handmatige proef hieronder; `PrintTest`: a player gets the own lines marked |
| Gewijzigde eigen regels na een revisie | `RevisionTest`: a player sees the own lines that changed |
| Met twee mensen in dezelfde scène | `SceneTextTest`: de tests over sloten en geweigerde wijzigingen; `sync.test.ts` |
| Lezen op een telefoon, licht en donker | Handmatige proef hieronder |
| Speler wijzigt niets, techniek alleen licht, geluid en muziek | `SceneTextTest`: an actor reads along; `AnnotationTest`: a department may place only its own marks |
| Toetsenbord en contrast | Handmatige proef hieronder; `tokens.test.ts` |

## Handmatige proeven

**Docker.** De twee commando's uit de README (nu ook in `installeren.md`) uitgevoerd zonder bestaande gegevens. Daarna ingelogd als beheerder, een productie met een scène aangemaakt, een speler per e-mail uitgenodigd (de queue-worker verwerkte de mail) en een pdf opgehaald. De back-up uit de README gemaakt, de installatie met alle gegevens verwijderd en in een nieuwe teruggezet: hetzelfde account en dezelfde productie waren er weer.

**Spelersscript.** Scène 1 van een echt script in de tool gezet en als pdf voor Marilou A gemaakt: 28 alinea's op één A4, de eigen regels gemarkeerd.

**Telefoon.** Scène en spelersscript geopend op 375 bij 812 pixels, in licht en donker: de tekst loopt over de volle breedte, de eigen regels vallen op en niets hoeft opzij geschoven te worden.

**Toetsenbord en contrast.** Alle elf schermen van een productie in licht en donker nagemeten: elke tekst haalt 4,5:1 en elke knop en elk veld heeft een naam. Menu's openen met Enter en sluiten met Escape; de focus is zichtbaar als een rand van 2 pixels.

**Databases.** De hele backendtestset is gedraaid op SQLite, MySQL 8.4 en PostgreSQL 17. Op MySQL kwam daar een fout uit die op SQLite niet te zien was (de volgorde van velden in JSON); die is hersteld en heeft een eigen test.
