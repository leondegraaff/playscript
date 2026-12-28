# Bouwplan fase 4

Tien stappen, in deze volgorde. Elke stap heeft taken en een klaar-als die je met tests aantoont voordat je doorgaat. De uren zijn een schatting voor een mens en tonen alleen de verhouding tussen de stappen. Samen 129 tot 207 uur.

Fase 4 begint pas als fase 3 aan zijn acceptatiecriteria voldoet. De map `docs/design/` in dit pakket vervangt de vorige.

De voorbeelden zijn verzonnen: namen, rekwisieten en tijden uit het Winterspel 2026.

## Stap 0. Voorbereiden (1 uur)

Taken

- Voeg de inhoud van `CLAUDE.fase-4.md` toe aan `CLAUDE.md` en verwijder `CLAUDE.fase-4.md`.
- Vervang de tijdelijke naam door PlayScript, overal.
- Lees `docs/design/README.md` opnieuw. Het is aangevuld.

Klaar als

- `CLAUDE.md` bevat de regels van fase 4.

## Stap 1. De basis voor werk (10 tot 16 uur)

Taken

- De gedeelde velden op `props` en `set_elements`, met de migratie van de oude statussen.
- De interface `Workable` en per soort een enum met de statusgroep.
- De tabel `tasks`.
- De policies: regie, afdelingshoofd, lid van een afdeling, speler.
- `DepartmentProgress` en `DepartmentCosts`.
- In de navigatie wordt 'Taken' 'Afdelingen', met de acht tabs. Tabs die nog niet gebouwd zijn, staan er nog niet.

Klaar als

- Bestaande rekwisieten hebben na de migratie een status uit de nieuwe reeks en zijn niets kwijt.
- Een lid van decor kan een decorstuk bijwerken en een rekwisiet niet.
- `DepartmentCosts` geeft een speler alleen de bedragen van zijn eigen werk terug.

## Stap 2. Rekwisieten (14 tot 22 uur)

Taken

- De tab Rekwisieten: lijst, filters, zoeken, bewerken in een paneel.
- `OrphanDetector` na een revisie, met de status vervallen en de keuzes verwijderen of opnieuw koppelen.
- `prop_checks` en `PropChecklist`.
- Mobiel: afvinken in drie rondes, licht en donker.
- De prints voor rekwisieten uit fase 1 lezen eigenaar, status en plek uit de nieuwe velden.

Klaar als

- De eerste drie acceptatiecriteria uit de specificatie, voor zover ze over de lijst gaan.
- Afvinken bij klaarleggen laat de status van het rekwisiet ongemoeid.
- Twee mensen die tegelijk afvinken, zien elkaars vinkjes na verversen en er ontstaat geen dubbele rij.

## Stap 3. Decor (8 tot 12 uur)

Taken

- De tab Decor: decorstukken met de gedeelde velden, en 'Stand per scène' met het aantal stukken en de duur per wissel.
- `change_seconds` op `set_states`, en de wissel rood als hij langer duurt dan het script toelaat. Dat laatste kan pas na stap 6; toon tot dan alleen de duur.
- De koppeling van een taak op een bouwdag naar een decorstuk.
- De print van decorwissels leest eigenaar en foto uit de nieuwe velden.

Klaar als

- De wissel naar scène 5 toont zes stukken en 2:05.
- 'Bouwdag plannen' opent een nieuwe afspraak van het soort bouwdag.

## Stap 4. Techniek (16 tot 26 uur)

Taken

- De tabel `cues`, `CueSync` en `CueNumberer`.
- De tab Techniek: cuelijst, filters, bewerken, hernummeren met bevestiging.
- Het moment van een cue afleiden uit de markering: de woorden, de spreker en de regel, of de plek in de scène.
- Een startcue voor elk muzieknummer in het draaiboek.
- Voorstelling volgen: donker, grote regels, pijltjestoetsen, positie op het apparaat.
- De print van de cuelijst.

Klaar als

- Een markering voor licht geeft een cue met het volgende nummer. Verwijderen van de markering zet de cue op vervallen. Terugzetten haalt dat weer weg.
- Een cue tussen L2 en L3 heet L2a. Na hernummeren heet hij L3 en schuift de rest op.
- Volgen werkt met de verbinding uit, na het laden.

De print van de cuelijst is voorgelegd: licht en geluid samen, per scène op scriptvolgorde, met een lege kolom voor notities.

## Stap 5. Looks en kostuum (20 tot 32 uur)

Taken

- De tabellen `looks`, `look_items` en `look_photos`. Een look ontstaat bij een bezetting.
- Foto's uploaden, verkleinen en opvragen langs een policy.
- De tab Kostuum: lijst met voortgang en status, de look rechts, onderdelen toevoegen en bewerken.
- De scènes van een look afleiden uit het script.
- Mobiel: mijn looks als lijst, één look met 'Heb ik'.
- De print van grime en kleding per speler uit fase 1 leest uit de looks. De print van het lookbook is nieuw.

Klaar als

- De acceptatiecriteria over Ruth en Annabel.
- Een speler krijgt een 403 op de foto van een andere speler.
- Een bezetting verwijderen haalt de foto's van de schijf.

Het lookbook is voorgelegd: één look per pagina, met grote foto's.

## Stap 6. Tijd en kleedwissels (14 tot 24 uur)

Taken

- `SceneClock`: geschat op woorden, regieaanwijzingen en muziek. Daarna gemeten, uit `scene_timings`.
- Het klokken bij een doorloop. Doe eerst een voorstel voor het scherm en leg het voor.
- `CostumeChangeCalculator`, met de plek van op en af binnen een scène.
- De tab Kleedwissels: lijst, sorteren, de grens, de bron van de tijd, 'wat' en 'hulp' invullen.
- De teller op de tab en de regels onder 'Vraagt aandacht'.
- De snelle wissel op 'mijn look'.
- De decorwissel rood als hij niet past, uit stap 3.
- De print van de wissellijst.

Klaar als

- De wissel van Ruth staat bovenaan met 0:40 en die van Maurits daaronder met 0:55, met testgegevens die die tijden opleveren.
- Een revisie die scène 8, deel 2 langer maakt, maakt de wissel van Ruth ruimer zonder dat iemand iets doet.
- Geen andere klasse dan `SceneClock` leest `reading_wpm`.

## Stap 7. Grime (16 tot 26 uur)

Taken

- De tabellen `makeup_plans` en `makeup_slots`, `MakeupPlanner` en `MakeupTimes`.
- De tab Grime: keuze van de afspraak, het voorstel, slepen binnen en tussen stoelen, de duur per rij, het paneel met de instellingen en de melding bij te weinig marge.
- Nieuw voorstel met bevestiging. Bijwerken na een oproep of afmelding zonder het handwerk te raken.
- Vrijgeven en de melding.
- Mobiel: de volgorde met de eigen rij uitgelicht, aftikken door de grime, licht en donker.
- De print van de grimevolgorde.

Klaar als

- De acceptatiecriteria over dinsdag 22 december.
- Slepen is ook met het toetsenbord te doen.
- Na een nieuw voorstel is `done_at` van alle rijen leeg.

## Stap 8. Taken (12 tot 20 uur)

Taken

- `TaskBoard` en de tab Taken: drie kolommen, slepen, filters, de kosten erboven.
- Een kaart openen en bewerken, voor elk van de vijf soorten in het paneel van die soort.
- Losse taken toevoegen. Een reactie omzetten in een losse taak.
- Mobiel: mijn taken, afvinken, een taak toevoegen.

Klaar als

- Een rekwisiet verslepen naar klaar zet de status op ligt klaar, en dat is te zien op de tab Rekwisieten.
- De kolom klaar toont twintig kaarten en de teller 51.
- 'Mijn taken' van Ruth toont de pruik, de sneakers en de posters, met de pruik bovenaan.

## Stap 9. Overzicht, dashboard, tijdlijn en meldingen (10 tot 16 uur)

Taken

- De tab Overzicht: vier kaarten en 'Vraagt aandacht'.
- De kaart voor afdelingen op het dashboard.
- De bron `department_work` voor de tijdlijn, met de migratie van `props_ready`.
- De drie meldingen, met één bericht per dag voor deadlines.

Klaar als

- De totalen op het overzicht zijn de som van de vier afdelingen.
- De balk Rekwisieten op de tijdlijn toont hetzelfde getal als de kaart op het overzicht.
- Wie zichzelf werk toewijst, krijgt geen melding.

## Stap 10. Afronden (8 tot 12 uur)

Taken

- Alle nieuwe schermen in donker nalopen.
- Toetsenbord en schermlezer: tabs, het bord, slepen, de volgmodus.
- Lege toestanden: een afdeling zonder werk, een productie zonder looks, een afspraak zonder grime.
- De acceptatiecriteria uit de specificatie één voor één nalopen.

Klaar als

- Alle acceptatiecriteria zijn afgevinkt.
- Alle tests van fase 1 tot en met 3 zijn nog groen.
