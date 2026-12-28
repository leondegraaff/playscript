# Acceptatie van fase 4

Per criterium uit de specificatie waarmee het is aangetoond. Tests staan in `tests/Feature/Departments` (Pest) en `resources/js` (Vitest). De getallen in de criteria komen uit de ontwerpen; de tests gebruiken een eigen productie met dezelfde verhoudingen.

| Criterium | Aangetoond met |
| --- | --- |
| Een nieuwe markering geeft een rekwisiet en een kaart | `PropsTest`: a prop marked for the first time is to be found and nobodys; `TaskTest`: a mark in the script gives a card in the first column |
| Tab Rekwisieten en bord delen één status | `TaskTest`: the board shows all work from where it is, and nothing twice; handmatige proef 'Bord' |
| Vervallen na een revisie, met kosten en onder 'Vraagt aandacht' | `PropsTest`: a prop that is no longer in the script falls out with its costs; `OverviewTest`: what needs attention leads to where it is solved |
| 'Heb ik' zet een onderdeel op klaar | `LookTest`: a player says what is theirs is there, and nothing more |
| Andermans look en foto's zijn niet op te vragen | `LookTest`: nobody but the player and the crew sees a look or its photos |
| Te krappe kleedwissel, met instelbare grens | `CostumeChangeTest`: the time between two looks comes from the script |
| Geschat tot er een doorloop is geklokt | `CostumeChangeTest`: a run-through that was clocked counts, also after a revision; estimates that are far off do not raise the alarm |
| Grimevolgorde op eerste opkomst, met te weinig marge | `MakeupTest`: nine players in two chairs, in the order in which they come on |
| Verslepen schuift tijden mee, een afmelding laat de rest staan | `MakeupTest`: moving someone moves the times of that chair; a cancellation or a new player leaves the rest as it was; `makeup.test.ts`; handmatige proef 'Grime' |
| Na vrijgeven ziet de speler zijn tijd en krijgt hij een melding | `MakeupTest`: the players see it when it is released, and hear their time |
| Een cue uit een markering, een letter ertussen, hernummeren | `CueTest`: a mark for light gives a cue with the next number, and takes it along; a cue in between gets a letter and a number of its own after renumbering |
| Voorstelling volgen, ook zonder verbinding | Handmatige proef 'Volgen' |
| Afvinken verandert de status niet | `PropsTest`: a tick is for one evening and one round, and says nothing about the prop |
| Het overzicht telt de vier afdelingen op | `OverviewTest`: each department has its progress, its costs and what comes first |
| Decor ziet geen kosten van kostuum, een speler alleen de zijne | `WorkTest`: everyone sees the costs that are theirs to see; `OverviewTest`: a player sees the progress, but of costs and looks only their own |
| De tijdlijn volgt het werk | `OverviewTest`: the timeline counts the same work as the overview |
| De print van grime per speler toont foto's en onderdelen | `LookTest`: the prints show what the looks say |
| Licht en donker volgens de stijl | Handmatige proef 'Schermen'; `tokens.test.ts` |

## Handmatige proeven

Alle proeven zijn gedaan in Edge op een computer, voor de telefoonschermen op 390 bij 844 pixels. Op een echte telefoon is fase 4 niet geprobeerd.

**Schermen.** Alle nieuwe schermen geopend als regie op een breed scherm en als speler op telefoonformaat, in licht en donker. Elke tekst haalt 4,5:1 en geen enkel verzoek ging naar een ander domein. Alleen achter een geopend venster staat soms een tweede groene knop.

**Leeg.** Een productie zonder rollen, scènes en werk, met een voorstelling zonder grime. Elke tab opent en zegt in een paar woorden dat er niets is.

**Bord.** Een kaart van te doen naar klaar gesleept, en met alleen het toetsenbord teruggezet via zijn menu. De focus gaat met de kaart mee en een schermlezer krijgt te horen waar de kaart nu staat. Met een schermlezer zelf is niet geluisterd.

**Grime.** Een speler versleept, met het toetsenbord verplaatst en daarna een nieuw voorstel gevraagd.

**Volgen.** De cues geladen, de server uitgezet en met de pijltjestoetsen verder gelopen.

**Klokken.** Een doorloop geklokt met pauze, terug en opnieuw laden halverwege. De tijd blijft staan.

**Databases.** De tests van fase 4 zijn ook gedraaid op MySQL en PostgreSQL. Twee tests van een migratie draaien alleen op SQLite.
