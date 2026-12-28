# Bouwplan fase 3

Negen stappen, in deze volgorde. Elke stap heeft taken en een klaar-als die je met tests aantoont voordat je doorgaat. De uren zijn een schatting voor een mens en tonen alleen de verhouding tussen de stappen. Samen 125 tot 205 uur.

Fase 3 begint pas als fase 2 aan zijn acceptatiecriteria voldoet. Pak dit pakket ook pas dan uit: de map `docs/design/` vervangt de ontwerpen waarmee fase 2 is gebouwd.

De voorbeelden zijn verzonnen: namen en regels uit scène 1 van het Winterspel 2026.

## Stap 0. Voorbereiden (1 uur)

Taken

- Voeg de inhoud van `CLAUDE.fase-3.md` toe aan `CLAUDE.md` en verwijder `CLAUDE.fase-3.md`.
- Vervang in `docs/fase-1-specificatie.md` de sectie 'Look en feel' door één regel die naar `docs/fase-3-stijl.md` verwijst.
- Lees `docs/design/README.md` opnieuw. Het is herschreven.

Klaar als

- `CLAUDE.md` bevat de regels van fase 3 en verwijst naar de nieuwe stijl.

## Stap 1. De stijl omzetten (15 tot 25 uur)

Alles wat in fase 1 en 2 is gebouwd, gaat naar de nieuwe stijl. Er verandert geen gedrag en geen indeling. Volg `docs/fase-3-stijl.md`.

Taken

- Vervang de tokens door `docs/design/tokens.css` en koppel de nieuwe namen aan Tailwind.
- Lever Figtree, Fraunces en Inter mee als woff2 met hun licentietekst. Haal elk verzoek naar een derde partij weg.
- Loop elke plek na waar het oude accent stond en kies leigrijs of groen volgens de tabel in het stijldocument. Begin bij de gedeelde componenten: knop, tab, filter, keuzebalk, schakelaar, voortgangsbalk, label, kaart.
- Contouren van 1,5 pixel op kaarten, knoppen en velden. De hoofdknop krijgt de harde schaduw.
- Paginatitels en de naam van de tool in de schreefletter.
- De documentpagina in de editor krijgt de papierkleur en een harde schaduw.
- De knoppen voor beschikbaarheid: groen voor kan, leigrijs voor misschien, rood voor niet.
- Donker: de nieuwe waarden, en elk scherm nalopen.
- Werk de e-mails van fase 2 bij naar dezelfde kleuren.

Klaar als

- De controlelijst onderaan `docs/fase-3-stijl.md` is afgewerkt.
- De schermen van fase 1 en 2 komen overeen met de schermafbeeldingen 01 tot en met 13 in kleur, contouren en lettertype, voor zover die schermen gebouwd zijn. Het overzicht in `docs/design/README.md` zegt welk scherm op welke afbeelding staat.
- Alle tests van fase 1 en 2 zijn groen zonder dat er een test is aangepast, behalve tests die op een kleur of klassenaam controleren.

Leg na deze stap het resultaat voor voordat je verdergaat. Stuur van vijf schermen een schermafbeelding in licht en donker: editor, dashboard, rooster, beschikbaarheid op mobiel en mijn rooster.

## Stap 2. De stem van de server beproeven (4 tot 8 uur)

Dit is een proef, geen bouwwerk. De uitkomst bepaalt of stap 5 doorgaat.

Taken

- Zet Piper in een container met een Nederlandse mannen- en vrouwenstem.
- Maak clips van tien regels uit scène 1, waaronder een lange regel, een vraag, een uitroep en een regel met een naam.
- Leg de clips voor, met de tijd die het maken kost.

Klaar als

- Er is een besluit: de serverstem gaat door, of hij vervalt en de browserstem is de enige terugval. Leg het besluit vast in `docs/`.

## Stap 3. Inspreken (20 tot 30 uur)

Taken

- De migraties van `docs/fase-3-datamodel.md`.
- Toestemming bij de eerste opname.
- Het inspreekscherm: opnemen met de microfoon van de browser, terugluisteren, opnieuw, opslaan en volgende, overslaan.
- `AudioProcessor` met ffmpeg in de wachtrij. Voeg ffmpeg toe aan de Docker-image.
- `RecordingTodo` en het overzicht.
- Eigen opnames verwijderen, per regel en allemaal.
- Opslag buiten het publieke pad en een policy op elk verzoek.

Klaar als

- Een opname van een iPhone en een van een Android-telefoon spelen allebei af op allebei.
- Twee opnames met verschillend volume klinken na verwerking even hard.
- Een speler kan geen regel inspreken van een personage dat hij niet speelt.
- Een lid zonder bezetting krijgt een 403 op het adres van een opname.

## Stap 4. Oefenen (25 tot 40 uur)

Taken

- `VoiceResolver` met tests voor elke regel onder 'Welke stem klinkt' in de specificatie.
- De modi luisteren, tegenspeler en wachtwoord, naast het bestaande lezen.
- Afspelen in volgorde met vorige, pauze, volgende, herhaal en tempo.
- Wachten op de eigen regel, en vanzelf doorgaan na vier seconden stilte.
- `CueExtractor` voor de wachtwoordmodus.
- Instellingen, bewaard per gebruiker, en de lijst van stemmen in de scène.
- De stem van de browser als laatste terugval.
- `PracticeCounter` en het scherm 'Mijn voortgang'.

Klaar als

- Selma hoort in scène 1 Greet voor Nadine. Na het verwijderen van die opname hoort ze de computerstem.
- Een opname van Nadine uit generatie B wordt voor Selma nooit gekozen.
- In de tegenspelermodus wacht de tool tot een tik. Met vanzelf doorgaan gaat hij na vier seconden verder.
- Tempo 0,8× verlaagt de toonhoogte niet.
- Een oefening telt pas mee bij de laatste regel.
- Het werkt op een iPhone met het scherm aan. Leg vast wat er gebeurt als het scherm uitgaat.

## Stap 5. De stem van de server (15 tot 25 uur)

Alleen als stap 2 goed uitviel.

Taken

- `TtsGenerator` in de wachtrij, met `tts_clips` als bewaarplaats.
- Clips maken na het vastleggen van een revisie, en bij de eerste vraag als hij ontbreekt.
- Een stem per personage, te kiezen door de regie, met een wisselende standaard.
- Regie voorlezen met een eigen stem.
- De container is uit te zetten in `.env`. Dan valt alles terug op de browser.

Klaar als

- Een gewijzigde regel krijgt een nieuwe clip, een ongewijzigde niet.
- Twee personages in één scène klinken verschillend.
- Met de container uit werkt oefenen zonder foutmelding.

## Stap 6. Revisies en de regie (15 tot 25 uur)

Taken

- `StaleMarker` gekoppeld aan het vastleggen van een revisie.
- Het scherm Audio met de tab Opnames: telling per speler, filter, opnames per scène, afspelen, afkeuren met een notitie, toch goedkeuren.
- De notitie tonen bij het inspreken.
- De tab Oefenen.
- De knop om iedereen te herinneren die nog moet inspreken.
- Twee nieuwe meldingen in de voorkeuren van fase 2: 'opname afgekeurd' en 'opnieuw inspreken'.

Klaar als

- Na revisie 5 staat een gewijzigde regel van Koos op vervallen, klinkt de computerstem en ziet Koos hem onder 'opnieuw'.
- Een kleine wijziging laat de opname geldig.
- Wie drie regels opnieuw moet doen, krijgt één melding.
- De tab Oefenen toont nergens een tijdstip.

## Stap 7. Muziek (5 tot 10 uur)

Taken

- De tab Muziek: uploaden, vervangen, beluisteren, de schakelaar 'speelt mee'.
- Het nummer als kaart in het oefenscherm, op zijn plek in het draaiboek, met overslaan.
- Uploaden mag voor regie en voor leden van de afdeling band.

Klaar als

- Een nummer met een opname speelt mee in de luistermodus en is over te slaan.
- Een nummer zonder opname levert geen pauze op.
- Een speler kan geen opname uploaden.

## Stap 8. Offline (20 tot 35 uur)

Taken

- `OfflineBundle` en een adres dat de lijst en de versie geeft.
- De service worker van fase 2 uitbreiden: een scène ophalen, bewaren en verouderen.
- Het scherm 'Offline oefenen' met de drie toestanden, het gebruikte geheugen, alles wissen, alleen via wifi en vanzelf bijwerken.
- Tellingen offline opsparen en versturen bij verbinding.

Klaar als

- Een gedownloade scène is in vliegtuigmodus te oefenen in alle modi met dezelfde stemmen.
- Na een nieuwe revisie staat de scène op 'bijwerken'.
- Na 'alles wissen' is de opslag van de browser leeg.
- Een gedownload bestand is niet te openen door iemand die uitlogt en als een ander lid inlogt.

## Stap 9. Opruimen en opleveren (4 tot 8 uur)

Taken

- De productie afsluiten. Opnames blijven daarna staan.
- README: ffmpeg, de container voor de stem, opslag en back-up van opnames.
- Loop alle acceptatiecriteria uit de specificatie na.

Klaar als

- Een test met een verschoven klok toont dat alle opnames en bestanden er lang na het afsluiten nog staan.
- Alle vinkjes onder 'Acceptatiecriteria' zijn aangetoond met een test of een beschreven handmatige proef.

## Wat je niet bouwt

Stemmen klonen, spraakherkenning, geluidseffecten, opnames als los bestand downloaden, een tabel met losse oefensessies, inspreken zonder internet, een oefenmodus voor de band.
