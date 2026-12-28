# Acceptatie van fase 3

Per criterium uit de specificatie waarmee het is aangetoond. Tests staan in `tests/Feature` (Pest) en `resources/js` (Vitest). Eén punt staat nog open: inspreken en afspelen op een echte iPhone en een echte Android-telefoon.

| Criterium | Aangetoond met |
| --- | --- |
| Nieuwe stijl in licht en donker, controlelijst afgewerkt | Handmatige proef 'Stijl'; `tokens.test.ts` |
| Geen bestanden van een derde partij | Handmatige proef 'Stijl' |
| Inspreken op een iPhone en een Android-telefoon | **Nog niet aangetoond.** `AudioProcessorTest`: every phone gives the same kind of file. Er is niet op echte telefoons ingesproken |
| Eigen generatie, anders de computerstem | `PracticeTest`: a line sounds as the player of the generation of the scene, else as the computer; a recording of the other generation is never used |
| Tegenspeler wacht, 'vanzelf doorgaan' na vier seconden | `practice.test.ts`: waits at the own lines; handmatige proef 'Oefenen' |
| Alleen de laatste woorden vóór de eigen regel | `practice.test.ts`: gives only the cue before an own line; `AudioProcessorTest`: the cue is the last sentence, twelve words at most |
| Regie voorlezen met een andere stem | `VoiceTest`: directions have a voice of their own |
| Nummer speelt mee en is over te slaan | `MusicTest`: a number plays where it is in the running order; handmatige proef 'Oefenen' |
| Na een revisie 'opnieuw', bij een kleine wijziging niet | `ReviewTest`: after a revision a changed line has to be recorded again; a small change leaves the recording as it is |
| Afkeuren met notitie en melding | `ReviewTest`: the director rejects a recording with a note; `PracticeTest`: only a good recording sounds |
| '3 keer, zondag', zonder tijdstip of duur | `ReviewTest`: the director sees how often, and on which day; `PracticeTest`: only the day is kept |
| Zonder verbinding in alle modi | `OfflineTest`: the bundle has the same as the page; handmatige proef 'Zonder verbinding' |
| 'Bijwerken' na een revisie | `OfflineTest`: the version changes with a revision; handmatige proef 'Zonder verbinding' |
| Speler verwijdert opnames | `RecordingTest`: a player deletes a recording, or all of them, with the files |
| Na afsluiten niet inspreken, opnames blijven | `ClosureTest`: closing removes no recording, however long ago it was; after closing nobody records |
| Crewlid zonder rol krijgt geen opname | `RecordingTest`: who may hear a recording |
| Zonder de stem van de server | `VoiceTest`: without the server the browser speaks, and nothing complains |

## Handmatige proeven

Alle proeven zijn gedaan in Edge op een computer, voor de telefoonschermen op 390 bij 844 pixels.

**Stijl.** De schermen van een productie geopend als regie op een breed scherm en als speler op telefoonformaat, in licht en donker. Elke tekst haalt 4,5:1, geen scherm heeft meer dan één groene knop en geen enkel verzoek ging naar een ander domein.

**Oefenen.** Een scène doorlopen in de vier modi, met opnames, de computerstem en een nummer van de band. De tegenspelermodus wacht op een tik, 'vanzelf doorgaan' gaat na vier seconden verder en het nummer is over te slaan.

**Zonder verbinding.** Een scène gedownload en daarna de server uitgezet. Alle modi werken, het aantal keer oefenen komt binnen zodra de server terug is, en na een revisie staat er 'bijwerken'. Deze proef liep met opnames en de stem van de browser; dat ook de fragmenten van de stem van de server in het pakket zitten, toont alleen `OfflineTest`.

**Databases.** De tests van de onderdelen die in fase 3 zijn gemaakt, zijn ook gedraaid op MySQL en PostgreSQL.
