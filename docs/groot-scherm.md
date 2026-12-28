# Ideeën en scèneplan op een groot scherm

Hangt er in jullie vergaderzaal een tv of beamer, dan kun je daar het ideeënbord en het scèneplan op zetten. Iedereen voert ideeën in op de eigen telefoon, en die telefoon is ook de afstandsbediening.

Schrijvers, de regie en de beheerder kunnen een scherm koppelen en bedienen.

## Wat je nodig hebt

- Een scherm met een actuele browser: Chrome of Edge 111, Safari 16.4 of Firefox 128, of nieuwer.
- PlayScript op een adres dat het scherm en de telefoons kunnen openen. `localhost` werkt alleen op de computer waar PlayScript zelf op draait. Zie [PlayScript installeren](installeren.md#6-een-eigen-adres-met-https).

De ingebouwde browser van een tv is vaak te oud, ook als de tv zelf nog maar een paar jaar oud is. Je ziet dan 'Deze browser is te oud'. Sluit in dat geval een laptop of mini-pc aan op de hdmi-ingang en open PlayScript daar.

## Koppelen met de QR-code

1. Open op het scherm het adres van PlayScript met `/scherm` erachter, bijvoorbeeld `https://script.voorbeeld.nl/scherm`. Bewaar het als startpagina of bladwijzer. Inloggen is op het scherm niet nodig.
2. Scan de QR-code met de camera van je telefoon.
3. Controleer of de code op je telefoon gelijk is aan die op het scherm, en of de juiste productie is gekozen.
4. Tik op **Toon op dit scherm**.

Het ideeënbord verschijnt en je telefoon wordt de afstandsbediening. Scan alleen de code van een scherm dat je zelf voor je ziet.

## Koppelen met de code

Dit is handig op een iPhone met PlayScript op het beginscherm. Na het scannen opent daar de browser, en die vraagt je opnieuw in te loggen.

1. Open in PlayScript **Ideeën** of **Scèneplan** en tik op **Groot scherm**.
2. Typ de vier tekens die op het scherm staan en tik op **Scherm koppelen**.

Een code geldt tien minuten. Daarna staat er vanzelf een nieuwe.

## Een laptop aan het scherm

Ben je op die laptop al ingelogd, dan hoef je niets te scannen. Klik op **Groot scherm** en dan op **Toon in dit venster**. Het beeld opent in een nieuw venster; sleep dat naar het grote scherm.

Beweeg de muis en klik op **Volledig scherm**. Met `Esc` ga je er weer uit.

Je kunt het beeld ook met het toetsenbord bedienen:

| Toets | Wat er gebeurt |
| --- | --- |
| Pijltjes, Page Up en Page Down | Bladeren |
| 1 | Ideeën |
| 2 | Scèneplan |
| 3 | Personages |

## Bedienen met de telefoon

Iedereen die mag schrijven opent **Groot scherm** en bedient hetzelfde scherm. Opnieuw koppelen hoeft niet. Drukken twee mensen tegelijk op iets, dan geldt de laatste.

| Knop | Wat er gebeurt |
| --- | --- |
| **Ideeën**, **Scèneplan**, **Personages** | Kiest wat er in beeld staat |
| Pijlen | Bladert, als niet alles op één blad past |
| **Nieuw idee** | Zet een idee op het bord, eventueel met een foto. Het krijgt op het scherm even een groene rand. |
| Een kaart in de lijst | Zet die kaart schermvullend in beeld. Lange teksten en reacties lees je verder met de pijlen. |
| **Terug naar overzicht** | Haalt de uitgelichte kaart weer weg |
| **Donker** | Wisselt tussen licht en donker, alleen op het grote scherm |
| **Verbergen** | Maakt het scherm zwart, bijvoorbeeld als er iemand binnenkomt. Tik nog een keer om het beeld terug te halen. |
| **Stoppen** | Verbreekt de koppeling. Op het scherm staat dan weer een QR-code. |

Ideeën in 'Niet nu' komen nooit op het scherm.

## Meer schermen

Tik op **Ander scherm koppelen** om er een scherm bij te zetten. Elk scherm toont zijn eigen beeld en heeft zijn code in de hoek staan. Bovenaan op je telefoon kies je met die code welk scherm je bedient.

Eén browser telt als één scherm. Twee vensters in dezelfde browser tonen dus hetzelfde.

## Na afloop

Tik op **Stoppen**. Vergeet je dat, dan eindigt de koppeling twaalf uur na het koppelen vanzelf. Uitloggen op je telefoon stopt het scherm niet.

De koppeling eindigt ook als degene die koppelde geen toegang meer heeft tot het plan.

## Problemen oplossen

| Wat je ziet | Wat je doet |
| --- | --- |
| 'Deze browser is te oud' | Werk de browser bij, of sluit een laptop of mini-pc aan. |
| De telefoon kan het adres uit de QR-code niet openen | Controleer `APP_URL` in `.env`. Dat adres staat in de QR-code. |
| 'Deze code is niet bekend of verlopen.' | Neem de code over die nu op het scherm staat. |
| 'Er is geen verbinding.' op het scherm | Het laatste beeld blijft staan. Controleer het netwerk; daarna gaat het vanzelf verder. |
| Het scherm is zwart | Kijk op de afstandsbediening of **Verbergen** aan staat. |
| Het scherm valt in slaap | Open PlayScript via https, of zet de slaapstand van het apparaat uit. |
| Er staat ineens weer een QR-code | De koppeling is gestopt of verlopen. Koppel opnieuw. |
| De knop **Groot scherm** ontbreekt | Je hebt in deze productie geen rol als schrijver, regie of beheerder. |
