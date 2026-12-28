# Bouwplan fase 2

Tien stappen, in deze volgorde. Elke stap heeft taken en een klaar-als die je met tests aantoont voordat je doorgaat. De uren zijn een schatting voor een mens en tonen alleen de verhouding tussen de stappen. Samen 130 tot 220 uur.

Fase 2 begint pas als fase 1 aan zijn acceptatiecriteria voldoet. Gebruik de demoproductie uit fase 1 en breid de seed uit met leden voor band, techniek, decor en grime, zodat er ongeveer 45 leden zijn.

De voorbeelden in dit plan zijn verzonnen: namen, data en scènes van het Winterspel 2026.

## Stap 0. Voorbereiden (2 uur)

Taken

- Voeg de inhoud van `CLAUDE.fase-2.md` toe aan `CLAUDE.md` en verwijder `CLAUDE.fase-2.md`.
- Migraties voor de wijzigingen in `production_members`: afdelingen `band` en `wardrobe`, `is_department_head`, `calendar_token`.
- `GroupResolver` met tests voor alle vijf soorten groepen.
- De rij tabs Rooster, Tijdlijn, Beschikbaarheid, Afmeldingen onder Planning in de navigatie. Op mobiel de tab Rooster.

Klaar als

- Alle tests van fase 1 zijn nog groen.
- `GroupResolver` geeft voor 'generatie A' precies de spelers met een bezetting in A.

## Stap 1. Beschikbaarheid (20 tot 30 uur)

Taken

- Rondes met een sluitdatum, klaargezette data en de groepen voor wie de ronde geldt.
- Mobiel scherm om op te geven: per datum kan, misschien, niet of een tijd; periode afwezig; bevestigen.
- `AvailabilityMatrix`.
- Overzicht voor de regie: leden in rijen, data in kolommen, filter op groep, telling per datum.

Klaar als

- Elke datum staat voor een lid vooringevuld op 'kan'. Opslaan gebeurt pas bij een wijziging of bij bevestigen.
- Een week vakantie zet alle data in die week op 'niet', ook een datum die de regie daarna toevoegt.
- Een lid dat niet heeft bevestigd, telt nergens als beschikbaar.
- Een speler krijgt een 403 op de beschikbaarheid van een ander.

## Stap 2. Afspraken en rooster (20 tot 30 uur)

Taken

- `events` met de zes soorten, concept en vrijgegeven.
- 'Nieuwe afspraak' voor doorloop, generale en voorstelling: datum, tijden, locatie, bericht en een tijd per groep. Rechts de beschikbaarheid op die datum.
- `AttendeeCalculator` voor afspraken met groepen.
- Het rooster op desktop met filters op soort, groep en status.

Klaar als

- Een generale met vier groepen en vier tijden levert voor elk lid één rij in `event_attendees` met de tijd van zijn groep.
- Iemand die in twee groepen valt, krijgt de vroegste tijd.
- Een afspraak in concept komt niet voor in wat een speler kan opvragen.

## Stap 3. Een repetitie plannen (20 tot 35 uur)

Dit is het hart van de fase. Bouw eerst de drie rekenklassen met tests en daarna het scherm.

Taken

- `SceneReadiness`, `SceneSuggester` en `AttendeeCalculator` voor scènes.
- In het beschikbaarheidsscherm: een datum kiezen toont rechts welke scènes kunnen, de avondindeling en een tip.
- 'Nieuwe afspraak: repetitie': scènes met een begintijd, status per scène, 'past er ook bij', en band of crew erbij vragen.
- Onderaan het overzicht: scènes die nog nergens zijn ingepland en scènes met meerdere generaties.

Klaar als

- Met de voorbeeldgegevens toont dinsdag 10 november: scène 4 compleet, scène 1 compleet vanaf 20:00, scène 3 mist Jurre.
- Bij scène 4 staat scène 1 als suggestie bovenaan.
- Een speler die alleen in de scène van 20:15 staat, heeft 20:15 als eigen tijd.
- Bij een scène met een muzieknummer stelt het scherm de band voor.

## Stap 4. Mijn rooster en afmelden (15 tot 25 uur)

Taken

- Vrijgeven van één afspraak of van een reeks.
- 'Mijn rooster' op mobiel met de eerstvolgende afspraak bovenaan, 'Ik kom' en 'Afmelden'.
- Afmelden met een reden.
- `CancellationImpact` en het scherm Afmeldingen voor de regie, met afhandelen.
- Wijzigen van een vrijgegeven afspraak, met bijhouden wat er veranderde en voor wie.

Klaar als

- Joris meldt zich af voor 10 november. De regie ziet: scène 4 compleet met 4 van 4, scène 1 niet compleet met 6 van 7, Percy A ontbreekt, Pien en Mare komen alleen voor scène 1.
- De teller op de tab telt alleen open afmeldingen.
- Na 'Laten staan' is de afmelding afgehandeld en blijft de afspraak ongewijzigd.
- Een speler ziet de afmeldreden van een ander nergens.

## Stap 5. Intekenen en tijdsloten (10 tot 20 uur)

Taken

- 'Nieuwe afspraak: bouwdag' met afdeling, aantal helpers, groepen, sluitdatum en taken.
- Intekenen op mobiel, voor de hele middag of een deel, en weer uitschrijven.
- 'Nieuwe afspraak: passen' met duur, groepen en de keuze tussen zelf kiezen en indelen.
- Tijdslot kiezen en wijzigen op mobiel.

Klaar als

- De zevende intekening op een bouwdag met zes plekken wordt geweigerd met een leesbare melding.
- Twee gelijktijdige verzoeken om hetzelfde tijdslot leveren één winnaar op. Toon dit met een test.
- Een speler ziet van andere tijdsloten alleen de naam.

## Stap 6. Meldingen (15 tot 25 uur)

Taken

- Meldingen als Laravel notifications op de queue, met de zes soorten uit de specificatie.
- Voorkeuren per soort en kanaal, met de standaarden uit de specificatie.
- E-mails in het Nederlands, in dezelfde rustige stijl als de interface.
- Bundelen: één bericht per persoon per vrijgave.
- Herinnering een dag vooraf om 18:00, via de scheduler.
- `ScheduleMessage` en een deelknop die de deelfunctie van de telefoon gebruikt, met kopiëren als terugval.
- `CalendarFeed` op een adres met het geheim van het lid, en een knop om het geheim te vernieuwen.

Klaar als

- Vijf afspraken tegelijk vrijgeven levert per persoon één e-mail op.
- Wie e-mail uitzet voor 'rooster gewijzigd', krijgt hem niet.
- De feed valideert als iCal, bevat alleen vrijgegeven afspraken en de eigen tijden, en geeft na vernieuwen van het geheim een 404 op het oude adres.
- Het WhatsApp-bericht voor 10 november noemt datum, tijd, scène 4 en 1 en een link.

## Stap 7. Tijdlijn (10 tot 20 uur)

Taken

- Periodes en mijlpalen beheren.
- `TimelineProgress` met de drie bronnen uit de tool en de handmatige invoer.
- Het scherm: maanden als kolommen, een balk per periode, voortgang, streepjes voor afspraken, mijlpalen, de lijn van vandaag en de status.

Klaar als

- Met de voorbeeldgegevens en vandaag op 9 november staat Schrijven op 'loopt achter' en Repetities spelers op 'op schema'.
- Een periode die nog niet begonnen is, staat op 'nog niet gestart'.
- Het scherm is niet bereikbaar voor een speler.
- De tijdlijn is leesbaar in donker.

## Stap 8. Print (8 tot 12 uur)

Taken

- Oproeplijst repetitie en oproeplijst voorstelling als printweergave en pdf, met dezelfde techniek als in fase 1.

Klaar als

- Beide komen overeen met de schermafbeeldingen in indeling en inhoud.
- De oproeplijst voor de voorstelling verdeelt 46 mensen over twee pagina's zonder een groep te splitsen.

## Stap 9. Push (10 tot 20 uur)

Taken

- Web app manifest en service worker, zodat de tool op het beginscherm te zetten is.
- Web Push met VAPID-sleutels in `.env`.
- Aanmelden en afmelden per apparaat in de meldingsvoorkeuren.
- Op een iPhone zonder installatie: de knop 'Zet op beginscherm' in plaats van de schakelaar.

Klaar als

- Een vrijgegeven rooster levert een pushmelding op een Android-telefoon en op een iPhone met de tool op het beginscherm.
- De rest van de tool werkt ongewijzigd als de browser geen push ondersteunt.
- De README beschrijft hoe een beheerder de sleutels aanmaakt.

## Wat je niet bouwt

Een knop die een heel rooster genereert, vervangende scènes of data voorstellen bij een afmelding, afhankelijkheden op de tijdlijn, een tijdlijn op mobiel, een koppeling met de WhatsApp-API, een scherm voor aanwezigheid achteraf, de grimevolgorde.
