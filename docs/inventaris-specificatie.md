# PlayScript: de inventaris

29 december 2026 · Leon · gebouwd. De handleiding staat in de wiki.

## Samenvatting

Rekwisieten, decorstukken en kleding staan nu per productie in PlayScript. Na afloop weet niemand meer wat er op zolder ligt. De inventaris is van de groep en blijft bestaan: wat is er, hoe groot is het, waar ligt het en wie moet je bellen om erbij te kunnen.

Een productie zoekt in de inventaris wat ze nodig heeft. Daaruit volgt vanzelf wat in gebruik is, wat er waar moet worden opgehaald en wat na afloop terug moet.

De klikbare schetsen staan in `docs/design/inventaris/`.

## Afbakening

| Onderdeel | In deze uitbreiding |
| --- | --- |
| Spullen met foto's, afmetingen, aantal, staat en zoekwoorden | Ja |
| Plekken met vakken, adres en contactpersoon | Ja |
| Kiezen vanuit Rekwisieten, Decor en Kostuum | Ja |
| Zien wat in gebruik is, en bij welke productie | Ja |
| Ophaallijst per plek, op de telefoon en op papier | Ja |
| Terugbrengen, en nieuwe spullen opnemen | Ja |
| QR-stickers voor een vak of doos | Ja, als laatste stap |
| Meer dan één groep op een server | Ja |
| Plakken uit Excel | Nee, later |
| Uitlenen aan iemand buiten een productie | Ja |
| Labels op items, om te scannen | Ja |
| Reserveren op datum, met een kalender | Nee. Iets is in gebruik tot het terug is. |
| Waarde, verzekering of afschrijving | Nee, zie regel 33 in `CLAUDE.md` |

## Eén inventaris, of meer

Een inventaris staat boven de producties. Elke productie gebruikt er hooguit één.

- **Beginnen.** Zolang een productie er geen heeft, ziet de regie bij Inventaris de knop 'Inventaris beginnen'. Ze geeft een naam op en vinkt aan welke van haar eigen producties meedoen. Wie begint, is de eerste beheerder.
- **Een volgende productie.** Heeft degene die een productie maakt toegang tot precies één inventaris, dan gebruikt de nieuwe productie die meteen. Heeft diegene er meer, dan is het een keuze in het formulier.
- **Een andere groep op dezelfde server.** Wie nergens bij hoort, ziet niet dat er al een inventaris is en kan er zelf een beginnen. Een productie wordt nooit gekoppeld door iemand die er geen toegang toe heeft.
- **Later koppelen.** Dat kan door iemand die in de productie beheerder of regie is én toegang heeft tot de inventaris. Loskoppelen of wisselen kan pas als alles terug is.

## Spullen

| Veld | Uitleg |
| --- | --- |
| Naam | Verplicht, de rest niet |
| Soort | Rekwisieten, decor, kleding, techniek of overig |
| Aantal | Begint op 1 |
| Afmetingen | Breed, hoog en diep in centimeters, elk apart leeg te laten |
| Maat | Alleen bij kleding, in plaats van de afmetingen |
| Vervoer | Vrije tekst, zoals 'met twee mensen tillen' |
| Plek en vak | Uit de lijst met plekken |
| Staat | Hoeveel stuks er kapot zijn, met een regel uitleg |
| Van wie | Van de groep, of geleend: van wie, met telefoonnummer en 'terug voor' |
| Zoekwoorden | Losse woorden, zoals 'keuken' of 'jaren 50' |
| Notitie | Vrije tekst |
| Foto's | Hooguit zes. De eerste staat in de lijst. |

- **Foto's.** Op de telefoon opent de knop de camera. Het apparaat verkleint een foto voor het versturen en maakt er een kleine versie bij voor de lijst. De locatie die een telefoon in een foto zet, gaat daarbij verloren.
- **Snel vullen.** 'Opslaan en volgende' houdt soort, plek en vak vast. Zo loop je met de telefoon een stelling langs.
- **Zoeken.** Op naam, zoekwoorden, plek en vak. Alle getypte woorden moeten voorkomen, de volgorde maakt niet uit en hoofdletters tellen niet. Filters: soort, plek, vrij, in gebruik, repareren, geleend en uit de inventaris.
- **Geleend.** Is de datum bij 'terug voor' voorbij, dan staat die in rood.
- **Weg.** Iets dat kapot is, is teruggegeven aan de eigenaar of is weggedaan, krijgt 'Uit de inventaris halen'. Het staat dan niet meer in de lijst, maar oude producties laten het nog zien. Het kan ook weer terug. Echt verwijderen kan alleen als het nooit is gebruikt. Staat iets nog uit, dan kan geen van beide.

## Plekken

Een plek heeft een naam, een adres, een notitie ('aanhanger kan tot aan de deur') en vakken op een eigen volgorde: een stelling, een rek of een doos.

De contactpersoon staat bij de plek: naam, telefoonnummer en wanneer je kunt bellen. Dat geldt dan voor alles wat er ligt. Is er niemand nodig, dan blijft het leeg. Bij een geleend item staat daarnaast van wie het is.

Een plek of vak met spullen erin is niet te verwijderen. Eerst verhuizen de spullen, met veel tegelijk: aanvinken en 'Zet op plek'.

## In gebruik

### Kiezen

Er zijn twee ingangen.

1. **Vanuit een afdeling.** Bij een rekwisiet, een decorstuk en een onderdeel van een look staat 'Zoek in inventaris'. Het venster zoekt meteen op de naam. Bij elk resultaat staan foto, afmetingen, plek, of het vrij is en of je eerst moet bellen.
2. **Vanuit de inventaris.** 'Gebruik in deze productie', met een aantal. Handig voor techniek en voor stoelen, die nergens in het script staan. Koppelen aan iets uit het script kan daar ook, maar hoeft niet.

Aan één rekwisiet kunnen meer items hangen, en één item met meer stuks kan bij verschillende rekwisieten horen.

### Wat er verandert op het rekwisiet

- Stond het nog op 'gezocht' of 'te doen', dan wordt het 'gevonden'. Een andere status blijft staan.
- Heeft het geen eigen foto, dan is de foto uit de inventaris te zien.
- Waar het klaarligt tijdens de voorstelling blijft iets van het rekwisiet. Waar het is opgeslagen, staat alleen in de inventaris.
- Status, eigenaar, deadline en kosten blijven op het rekwisiet, zoals nu.

Hetzelfde geldt voor een decorstuk en een onderdeel van een look.

### Vrij of bezet

Iets is in gebruik vanaf het moment dat een productie het kiest tot het terug is of niet meer nodig is. Bij een aantal telt PlayScript mee: 4 van de 12 stoelen.

Wat kapot is, is niet vrij. Van zes spots waarvan er één kapot is, zijn er vijf te gebruiken. Kiest een productie er toch zes, dan staat er dat er één te weinig is. Na de reparatie zet iemand het aantal terug of gaat het vinkje eraf.

Zoekt een andere productie hetzelfde, dan staat erbij waar het in gebruik is. 'Tot' is de laatste vrijgegeven voorstelling van die productie; staat die er nog niet in, dan ontbreekt de datum. Het is toch te kiezen. Zijn er dan te weinig stuks, dan zien beide producties dat in rood bij het item. PlayScript beslist niet wie voorgaat en stuurt er geen bericht over.

Van de andere productie is alleen de naam, het aantal en de datum te zien.

### Als er iets wegvalt

Valt een rekwisiet uit het script, dan krijgt het de status vervallen, zoals nu. Het item blijft gekoppeld tot iemand het rekwisiet opruimt. Is het item dan al opgehaald, dan blijft het bij de productie staan zonder rekwisiet, want het moet nog terug. Was het nog niet opgehaald, dan is het meteen weer vrij.

## Ophalen en terugbrengen

Inventaris krijgt een derde tab, 'Ophalen en terug', voor de productie die open staat.

- **Ophalen.** Per plek: adres, notitie, contactpersoon en de spullen op volgorde van vak, met afmetingen, vervoer en aantal. Een vinkje betekent dat het is opgehaald.
- **Terug.** Alles wat is opgehaald, per plek waar het hoort. Een vinkje betekent dat het er weer ligt, en dan is het vrij. Met 'Kapot terug' geef je op hoeveel stuks er kapot zijn, met een regel uitleg. Dat aantal komt bij wat al kapot was.
- **Op papier.** Beide lijsten zijn af te drukken, één plek per pagina, met kleine foto's en vakjes. Het telefoonnummer staat erop.
- **Afvinken gaat per regel.** Zijn er van twaalf stoelen maar elf terug, dan geef je dat aantal op bij het item, bij 'Kapot terug' of na het scannen. De laatste blijft dan open staan.

Een productie afsluiten kan ook als er nog iets uitstaat. Het venster noemt het aantal. Wat is opgehaald, blijft in gebruik tot de beheerder van de inventaris het bij het item als terug afvinkt. Bij Beheer staat per productie hoeveel er nog uitstaat. Wat nooit is opgehaald, is na het afsluiten weer vrij.

De opruimlijst van een avond blijft los hiervan. PlayScript zet er geen klussen op. Wel stelt het veld 'waarheen' de namen van de plekken voor.

## Opnemen in de inventaris

Wat voor een productie is gekocht of gemaakt, kan de inventaris in. De knop 'Opnemen in de inventaris' staat bij een rekwisiet, decorstuk en onderdeel van een look. Voor na afloop is er een scherm met alles van de productie dat nog niet in de inventaris staat, met vinkjes. Er staat niets aangevinkt.

De naam, het soort en de foto van een rekwisiet of decorstuk gaan mee. Kosten, notities en eigenaar niet. Een foto van een look gaat nooit mee, want daar staat een speler op. Wat iemand zelf meeneemt, staat er wel tussen, met 'neemt zelf mee' erbij.

Het nieuwe item is meteen in gebruik bij die productie en geldt als opgehaald. Zo komt het vanzelf op de lijst 'Terug', ook als er nog geen plek is gekozen.

## Uitlenen

Iemand leent iets zonder dat het voor een productie is. Bij 'Uitlenen' staat aan wie, hoeveel, een telefoonnummer en 'terug voor'. Alleen de naam is verplicht, en de lener heeft geen account nodig.

- Wat is uitgeleend, is niet vrij. In de lijst staat 'Uitgeleend' en bij het item de naam. Er is een filter dat per uitleen laat zien wie het heeft en wie je moet bellen, met wat het eerst terug moet bovenaan.
- Is de datum voorbij, dan wordt die rood. Er gaat geen bericht uit.
- Komt een deel terug, dan blijft de rest uitgeleend.
- Het staat los van producties. Een productie afsluiten verandert er niets aan.
- Als het terug is, blijft de naam bij 'Gebruikt in' staan. Het telefoonnummer wordt gewist.

## Labels en scannen

Elk item heeft een eigen code van acht tekens, die niets zegt over wat het is. Het label bevat een QR-code met het adres `/l/<code>`.

**Wie bij de inventaris mag**, ziet na het scannen de foto, waar het hoort en wat vrij is.

- 'Ik neem dit mee' vraagt voor welke productie, of aan wie het wordt uitgeleend. De productie die open staat, is ingevuld. Had de productie het item al gekozen, dan geldt dat als opgehaald, ook als het maar een deel is. Wat er extra meegaat, is voor de hele productie.
- 'Ligt terug' zet het weer vrij en laat zien in welk vak het hoort. Bij meer stuks geef je op hoeveel er terug zijn en hoeveel er kapot zijn.
- 'Vergissing' draait de laatste handeling terug. Heeft iemand anders intussen iets veranderd, dan gebeurt er niets en staat er een melding.
- Wat een andere productie heeft, kan alleen de beheerder van de inventaris terugmelden.

**Ieder ander** ziet alleen van wie het is: de naam, het telefoonnummer en het e-mailadres die bij Beheer zijn ingevuld. Ook wie is ingelogd zonder toegang.

Een vak of doos krijgt een label op dezelfde vellen. Dat opent het vak, en zonder toegang niets.

### Labelmaten

Zonder instellen zijn er drie vellen op gewoon A4 om te knippen: naam en code (12), een hanglabel met een gaatje (9) en een groot label met van wie het is (2).

Bij Beheer voegt de groep toe wat ze in huis heeft:

- **Stickervel.** De maat van één label, hoeveel er naast en onder elkaar zitten, marges, tussenruimte en de maat van het vel. Schuift de printer iets op, dan zijn er twee velden om dat goed te zetten.
- **Labelprinter.** Alleen breedte en hoogte. Elk label is een eigen pagina.

Alles is in millimeters, met een komma of een punt. Past het niet op het vel, dan is opslaan niet mogelijk. Wordt de QR-code kleiner dan 18 mm, dan staat dat er in rood bij. Een proefvel drukt alleen de randen af.

Bij het afdrukken staat het aantal labels per item op het aantal stuks. Bij een deels gebruikt vel kies je waar het afdrukken begint. Het apparaat onthoudt per soort spullen welk label het laatst is gebruikt, want de printer staat bij dat apparaat. Op een klein label vallen eerst de afmetingen weg en daarna de naam van de groep. De naam van het item en de code blijven.

## Op de telefoon

De inventaris staat onder Meer. Zoeken, een item bekijken, bellen, een item toevoegen en afvinken werken er allemaal. Zonder internet werkt het niet; in een schuur zonder bereik geldt het papier.

## Rechten

Rechten op de inventaris komen uit de functie in een productie die hem gebruikt en niet is afgesloten. Alleen de beheerders van de inventaris staan daar los van.

| Handeling | Beheerder van de inventaris | Beheerder en regie van een productie | Afdelingshoofd | Andere leden |
| --- | --- | --- | --- | --- |
| Zoeken en alles bekijken, met adres en contactpersoon | Ja | Ja | Ja | Nee |
| Items toevoegen, wijzigen en foto's maken | Ja | Ja | Ja | Nee |
| Items uit de inventaris halen of verwijderen, plekken beheren | Ja | Nee | Nee | Nee |
| Iets kiezen voor de productie | Nee | Ja | Ja, bij werk van de eigen afdeling of los | Nee |
| Ophalen en terug afvinken | Ja | Eigen productie | Eigen productie | Nee |
| Uitlenen en terugmelden, labels afdrukken | Ja | Ja | Ja | Nee |
| Opnemen in de inventaris | Nee | Ja | Eigen afdeling | Nee |
| Beheerders aanwijzen, naam, labelmaten en wat op het label staat | Ja | Nee | Nee | Nee |

- Een beheerder die ook regie is, mag alles uit beide kolommen.
- Andere leden zien bij een rekwisiet of decorstuk de naam, de foto en de naam van de plek. Adres, contactpersoon, eigenaar en telefoonnummers gaan niet naar hun apparaat. Bij kleding geldt wat nu voor looks geldt: een speler ziet alleen de eigen.
- Een beheerder wordt gekozen uit de leden van producties die de inventaris gebruiken. De laatste beheerder kan zichzelf niet weghalen. Verdwijnt diens account, dan heeft de regie van de gekoppelde producties die rechten tot er weer een beheerder is.
- Een beheerder zonder productie komt bij de inventaris vanuit het overzicht van producties.

### Gegevens van contactpersonen

Een contactpersoon heeft vaak geen account en weet misschien niet dat het nummer erin staat. Daarom:

- alleen naam, telefoonnummer en wanneer je kunt bellen;
- niet in meldingen, tellers, logbestanden of het offline-pakket;
- niet doorzoekbaar;
- leeg te maken met één keer opslaan. Er wordt geen oude versie bewaard.

## Regels

Deze staan ook in `CLAUDE.md`, als regel 50 tot en met 53:

1. **De inventaris is van de groep.** Een productie gebruikt spullen en bezit ze niet. Wat iets is en waar het hoort, staat op het item. Hoe ver het is, staat op het rekwisiet, het decorstuk of het onderdeel van een look.
2. **In gebruik wordt berekend.** Het volgt uit wat producties hebben gekozen en nog niet hebben teruggebracht, uit wat is uitgeleend en uit hoeveel stuks er kapot zijn. Er is geen veld 'vrij'.
3. **Wie moet je bellen is niet voor iedereen.** Adres, eigenaar, contactpersoon en wie iets leent gaan alleen naar wie iets mag ophalen.
4. **Een label vertelt een vreemde alleen van wie het is.** Niet wat het is, waar het hoort of wie het heeft.

## Datamodel

| Tabel | Kolommen |
| --- | --- |
| `inventories` (nieuw) | `name`, `owner_name`, `owner_phone`, `owner_email` (nullable, op het label) |
| `inventory_managers` (nieuw) | `inventory_id`, `user_id`. Uniek samen. |
| `productions` | Erbij: `inventory_id` (nullable) |
| `storage_places` (nieuw) | `inventory_id`, `name`, `address`, `note`, `contact_name`, `contact_phone`, `contact_note` (alles na de naam nullable), `position` |
| `storage_spots` (nieuw) | `storage_place_id`, `name`, `position` |
| `inventory_items` (nieuw) | `inventory_id`, `name`, `kind`, `quantity`, `width_mm`, `height_mm`, `depth_mm`, `size`, `transport`, `storage_place_id`, `storage_spot_id`, `broken_quantity`, `state_note`, `lender_name`, `lender_phone`, `return_by`, `keywords`, `note`, `search_text`, `code` (uniek), `removed_at`, `created_by` |
| `inventory_photos` (nieuw) | `inventory_item_id`, `path`, `thumb_path`, `position` |
| `inventory_uses` (nieuw) | `inventory_item_id`, `production_id`, `subject_type` (nullable: `prop`, `set_element`, `look_item`), `subject_id` (nullable), `quantity`, `collected_at`, `collected_by`, `returned_at`, `returned_by` |
| `inventory_loans` (nieuw) | `inventory_item_id`, `quantity`, `borrower_name`, `borrower_phone`, `return_by`, `lent_by`, `returned_at`, `returned_by` |
| `label_formats` (nieuw) | `inventory_id`, `name`, `style` (`item`, `tag` of `owner`), `layout` (JSON, altijd als geheel gelezen) |

- `kind` is `prop`, `set`, `clothing`, `equipment` of `other`.
- Een item is geleend als `lender_name` is ingevuld. Er is geen los veld voor.
- Afmetingen staan in hele millimeters, zodat '12,5 cm' klopt zonder afronding.
- `broken_quantity` is nooit hoger dan `quantity`. Is het nul, dan is `state_note` leeg. Het model dwingt beide af.
- `search_text` is een index in kleine letters van naam, zoekwoorden, plek en vak. Hij is altijd uit de andere velden te herbouwen, ook als een plek een andere naam krijgt. Zo werkt zoeken op elke database hetzelfde.
- Een vak hoort bij de plek van het item. Het model dwingt dat af.
- `InventoryAvailability` rekent op één plek uit hoeveel er in gebruik is: de som van `quantity` waar `returned_at` leeg is, zonder wat in een afgesloten productie nooit is opgehaald. Vrij is het aantal min wat in gebruik is, min wat is uitgeleend en min `broken_quantity`. Lijst, item, zoekvenster en filter gebruiken die allemaal.
- Een item komt per rekwisiet, decorstuk of onderdeel één keer voor zolang het niet terug is, of twee keer als er pas een deel is opgehaald. De actie bewaakt dat, want een unieke sleutel met lege waarden werkt niet op elke database gelijk.
- Een regel uit `inventory_uses` blijft staan nadat iets terug is. Daaruit komt 'Gebruikt in'.
- Foto's staan buiten het publieke pad, in een eigen map per inventaris, en elk verzoek gaat langs een policy.
- `props.photo_path` en `set_elements.photo_path` blijven. De foto uit de inventaris is een terugval en geen kopie. Bij opnemen in de inventaris wordt het bestand wel gekopieerd, zodat het een het ander niet kan weggooien.
- Bestaande producties houden een lege `inventory_id`. De migratie verandert geen bestaande gegevens.

### Namen

| Nederlands | In code |
| --- | --- |
| inventaris | `Inventory` |
| item, spullen | `InventoryItem` |
| beheerder van de inventaris | `managers`, tabel `inventory_managers` |
| plek, vak | `StoragePlace`, `StorageSpot` |
| in gebruik | `InventoryUse`, `InventoryAvailability` |
| ophalen, terug | `collected_at`, `returned_at` |
| geleend van | `lender_name` |
| uit de inventaris halen | `removed_at` |
| opnemen in de inventaris | `AddToInventory` |

## Bouwstappen

| Stap | Wat | Klaar als |
| --- | --- | --- |
| 1 | Inventaris beginnen, koppelen, beheerders en rechten | Iemand van een andere groep op dezelfde server merkt nergens dat de inventaris bestaat, ook niet met een directe URL of bij het maken van een productie |
| 2 | Plekken en spullen, met foto's en zoeken | Met de telefoon staan tien items van één stelling erin zonder de plek opnieuw te kiezen, en zoeken in 1.000 items geeft op elke database hetzelfde antwoord |
| 3 | Kiezen vanuit Rekwisieten, Decor en Kostuum, en vrij of bezet | Twee producties die samen 14 van de 12 stoelen kiezen, zien dat allebei. Een speler krijgt adres en telefoonnummer niet, ook niet in de gegevens achter het scherm |
| 4 | Ophalen en terug, met print | Alles wat een productie koos, staat precies één keer op de lijst en is na 'terug' weer vrij |
| 5 | Opnemen in de inventaris, handleiding en demoproductie | De spullen van een productie staan in één handeling in de inventaris, zonder foto's van spelers |
| 6 | QR-stickers | Een gescande sticker opent het juiste vak, en zonder toegang niets |

Na stap 3 is de inventaris bruikbaar. De handleiding komt in de wiki, met beelden.

## Open vragen

| Vraag | Voorstel |
| --- | --- |
| Mogen gewone leden van een afdeling ook zoeken en kiezen? | Nog niet. Zij mogen rekwisieten van hun afdeling al bewerken, dus het is later eenvoudig open te zetten, zonder de telefoonnummers. |
| Komt er een herinnering als iets geleends terug moet? | Nog niet. De datum wordt rood en er is een filter. |
| Moet een bestaande lijst uit Excel te plakken zijn? | Later, op dezelfde manier als bij taken. Foto's en plekken moeten toch met de hand. |
