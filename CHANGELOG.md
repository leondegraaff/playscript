# Versies

Maak voor elke update een [back-up](https://github.com/leondegraaff/playscript/wiki/Bijwerken-en-backup#back-up). De database wordt bij het starten vanzelf bijgewerkt.

## 1.7.0

**Nieuw**

- Elk personage heeft een dossier: karakter, achtergrond, levensloop, wat het drijft, een geheim, beelden en eigen kopjes. Je kiest per deel of iedereen het ziet of alleen schrijvers en regie.
- PlayScript laat in het dossier zelf zien in welke scènes een personage zit, hoeveel tekst het heeft en met wie het vaak op toneel staat.
- Leg vast wat personages van elkaar zijn, aan het begin en aan het einde van het stuk, en zie het in één beeld.
- Een speler vindt de eigen rol op het dashboard en schrijft er aantekeningen bij. Alleen de regie leest mee.
- Hang een idee aan een personage, en druk dossiers af.

De spelers, stemmen en generaties staan nu op de tab Bezetting. Hoe het werkt, staat in [Personages](https://github.com/leondegraaff/playscript/wiki/Personages). De database krijgt vier nieuwe tabellen.

## 1.6.0

**Nieuw**

- PlayScript is er ook in het Engels, Duits, Frans, Spaans en Italiaans. Die vertalingen zijn nog beta: een verbetering geef je door via een [issue](https://github.com/leondegraaff/playscript/issues). Ieder kiest de eigen taal bij Instellingen, Weergave, of onder het inlogvenster. Mails en meldingen gaan mee. Het script zelf wordt niet vertaald.
- Per productie kies je de taal van het script, onderaan het dashboard. Prints, de oproeplijst en de voorleesstem volgen die taal. In een andere taal dan Nederlands leest de browser voor, want de stem van de server spreekt alleen Nederlands.

**Verbeterd**

- De grimelijst past weer op het scherm van een telefoon.
- Passen de knoppen boven de editor niet op één regel, dan lopen ze door op een tweede.

Bestaande gebruikers en producties blijven in de taal die ze hadden. De database krijgt twee nieuwe kolommen.

## 1.5.0

**Nieuw**

- Labels voor de spullen zelf, met een QR-code. Scan een label en geef aan dat je iets meeneemt of dat het weer terug ligt.
- Uitlenen aan iemand buiten een productie, met telefoonnummer en 'terug voor'. Een filter laat zien wie wat heeft.
- Op het label staat van wie het is. Wie geen toegang heeft en de code scant, ziet alleen dat.
- Stel de maten in van je eigen stickervellen en labelprinter. Labels voor plekken gaan op dezelfde vellen.

**Verbeterd**

- Bij spullen met meer stuks geef je op hoeveel er kapot zijn. Die tellen niet mee als vrij. Stond er al 'Repareren' bij een item, dan staat het aantal nu op 1.
- Is iets kapot terug, dan vul je meteen in om hoeveel stuks het gaat. Komt er maar een deel terug, dan blijft de rest openstaan.
- 'Zet op plek' staat nu onder 'Kiezen', samen met het afdrukken van labels.

Hoe het werkt, staat in [De inventaris](https://github.com/leondegraaff/playscript/wiki/Inventaris). De database krijgt nieuwe tabellen.

## 1.4.0

**Nieuw**

- Een inventaris van de groep: welke spullen er zijn, met foto's en afmetingen, waar ze liggen en wie je moet bellen om erbij te kunnen.
- Kies spullen vanuit Rekwisieten, Decor en Kostuum. Je ziet of iets vrij is en welke productie het anders heeft.
- Een lijst om op te halen en terug te brengen, op de telefoon en op papier.
- Stickers met een QR-code voor stellingen en dozen.
- Een knop naar de handleiding in het menu.

Hoe het werkt, staat in [De inventaris](https://github.com/leondegraaff/playscript/wiki/Inventaris). De database krijgt nieuwe tabellen.

## 1.3.1

- De knop Doneer gaat naar de donatiepagina op playscript.nl.

De database verandert niet.

## 1.3.0

**Nieuw**

- Taken staan in eigen groepen en periodes, op een bord of in een lijst. Bij een taak kun je uitleg zetten.
- Neem taken over uit een vorige productie, of plak ze uit Excel. Je ziet wie een taak de vorige keer deed.
- Verschuift de première, dan kiest de regie welke deadlines meeschuiven.
- Een opruimlijst per avond, die je deelt met de groep. Iedereen ziet zijn klus op de telefoon. Afdrukken kan ook.

**Verbeterd**

- E-mails komen van PlayScript en hebben het logo.

Hoe het werkt, staat in [Vaste taken en de opruimlijst](https://github.com/leondegraaff/playscript/wiki/Vaste-taken-en-de-opruimlijst). De database krijgt nieuwe tabellen.

## 1.2.0

**Nieuw**

- Een vraag in de tekst is een gesprek. Iedereen kan antwoorden, en je sluit de vraag als het antwoord er is.
- Een deelknop in het menu.

**Verbeterd**

- Reacties zijn grijs in de tekst, zodat ze niet lijken op een markering voor muziek.
- PlayScript herkent https achter een proxy of Cloudflare-tunnel aan het adres in `APP_URL`.

De database verandert.

## 1.1.0

**Nieuw**

- Een groepslink waarmee iedereen zich aanmeldt en kiest wat die wil doen. De regie laat mensen toe.
- Eén persoon kan meer functies hebben, ook functies die je zelf toevoegt.
- De rolverdeling: per rol de scènes en clausen, en per speler op hoeveel repetities en voorstellingen die kan.
- Helpers bij een taak.

Hoe het werkt, staat in [Aanmelden en rollen](https://github.com/leondegraaff/playscript/wiki/Aanmelden-en-rollen). De database krijgt nieuwe tabellen.

## 1.0.0

De eerste versie, met het ideeënbord, het script, de planning, oefenen met audio en een werkplek per afdeling. Te installeren met Docker Compose en op Unraid.
