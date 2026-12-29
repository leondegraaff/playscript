# PlayScript: aanmelden en rolverdeling

28 december 2026 · Leon · akkoord. Alle zes stappen zijn gebouwd.

## Samenvatting

Aan het begin van een productie is er nog geen groep. De regie deelt één link, bijvoorbeeld in de groepsapp. Wie mee wil doen, meldt zich daarmee aan en kiest wat diegene wil doen: spelen, schrijven, decor, techniek. Meer keuzes tegelijk mag.

De regie laat mensen toe en deelt ze in voor één of meer functies. Daarna geven de spelers op wanneer ze kunnen. Op het scherm Rolverdeling ziet de regie hoe groot elke rol is, hoe vaak iemand kan en of dat past bij de tegenspelers. De regie schuift met rollen tot het klopt en stelt de verdeling dan vast.

De handleiding staat in de [wiki](https://github.com/leondegraaff/playscript/wiki/Aanmelden-en-rollen). De klikbare schetsen staan in `docs/design/aanmelden-rolverdeling/`.

## Afbakening

| Onderdeel | In deze uitbreiding |
| --- | --- |
| Eén link voor de hele groep, met een sluitdatum | Ja |
| Een account maken via die link, of inloggen met een bestaand account | Ja |
| Meer functies per persoon | Ja |
| Eigen functies toevoegen, zoals kantine of kaartverkoop | Ja |
| Mensen kiezen voor een klus op het takenbord, één of meer | Ja |
| Rolverdeling in concept, met beschikbaarheid | Ja |
| Rollen automatisch toedelen, of een score per speler | Nee, zie de regels |
| Audities plannen | Nee. Dat kan al met een afspraak met tijdslots. |
| Meer concepten van de rolverdeling naast elkaar | Nee, later |

## Van link tot rol

1. De regie zet de link aan en deelt hem.
2. Mensen melden zich aan en kiezen wat ze willen doen.
3. De regie laat ze toe en deelt ze in.
4. De regie stuurt een ronde beschikbaarheid naar iedereen die speelt.
5. De regie verdeelt de rollen in concept en stelt ze vast.

Elke stap werkt ook los. Een productie die haar mensen al heeft, begint bij stap 4.

## De groepslink

De link staat bij Mensen, op de tab Aanmeldingen. De regie kiest tot en met welke dag hij werkt en welke functies erop staan. De link is te kopiëren, te delen met de deelknop van het apparaat en te tonen als QR-code. Vernieuwen maakt de oude link onbruikbaar. Uitzetten kan altijd.

De persoonlijke uitnodiging blijft bestaan. Die is voor wie de regie zelf al heeft ingedeeld.

### Aanmelden

Bovenaan staan de naam van de productie en de titel van het stuk. Daaronder:

- **Account.** Wie geen account heeft, vult naam, e-mailadres en wachtwoord in. Wie er al een heeft, logt in en komt op dezelfde plek terug. Een account is voor alle producties; de keuzes gelden alleen voor deze.
- **Wat wil je doen?** Speler, Schrijver, Decor, Rekwisieten, Techniek, Band, Grime en kleding, en de eigen functies van de productie. Minstens één.
- **Welke rol heeft je voorkeur?** Alleen bij Speler: groot, klein of maakt niet uit. 'Maakt niet uit' staat voor.
- **Opmerking.** Vrij veld, niet verplicht.

Na het versturen staat er 'Je aanmelding is verstuurd'. Tot de regie beslist, kan diegene de keuzes wijzigen of de aanmelding intrekken. Meer is er niet te zien: geen script, geen rooster, geen namen van anderen.

Beheerder, regie en afdelingshoofd staan niet in de lijst. Die functies geeft alleen de regie.

## Aanmeldingen

Mensen krijgt twee tabs: Leden en Aanmeldingen. Bij elke aanmelding staan de naam, de keuzes, de voorkeur voor een rol en de opmerking. De lijst is te filteren op functie.

- **Toelaten.** De keuzes van de persoon staan aangevinkt. De regie haalt weg wat niet nodig is of voegt iets toe. Daarna is diegene lid.
- **Meer tegelijk.** De regie vinkt mensen aan en deelt ze samen in voor een of meer functies.
- **Koppelen.** Staat iemand al zonder account in de ledenlijst, dan koppelt de regie de aanmelding daaraan. Rollen, taken en functies blijven dan staan; de aangevinkte functies komen erbij.
- **Afwijzen.** De aanmelding verdwijnt uit de lijst. De persoon krijgt geen automatisch bericht; dat vertelt de regie liever zelf.

Wie is toegelaten, krijgt één bericht met de functies erin. Wat iemand wilde, blijft bij het lid staan. Zoekt de regie in maart nog hulp voor het decor, dan is te zien wie dat had aangevinkt.

### Kiezen voor een klus

Op het takenbord heeft een losse taak nu één eigenaar. Daar komen helpers bij. Bij het kiezen staan eerst de mensen die zijn ingedeeld voor die afdeling, dan wie dat had aangevinkt, dan de rest. Wie iets had aangevinkt, ziet alleen de regie; een afdelingshoofd krijgt die mensen bij de rest. Met een knop per eigen functie voegt de regie een hele groep toe.

De eigenaar regelt het, de helpers zien de taak in hun eigen lijst. Een helper krijgt één keer bericht. De herinnering aan de deadline en de kosten blijven bij de eigenaar.

## Meer functies per persoon

Een lid had één rol en hooguit één afdeling. Dat is een lijst geworden. Iemand is dan bijvoorbeeld speler, schrijver en hoofd van het decor.

- De rechten tellen op. Wie schrijver en speler is, bewerkt het script en heeft een eigen spelersscript.
- Hoofd zijn geldt per afdeling.
- Een eigen functie, zoals kantine, geeft geen rechten. Ze is wel te kiezen als groep bij een afspraak, een ronde of een taak.
- Bestaande leden houden precies wat ze hadden.

De eigen functies komen in stap 2, omdat ze daar voor het eerst te kiezen zijn. De rest is stap 1. Voor bestaande producties verandert alleen het venster van een lid: daar zijn nu meer functies aan te vinken.

## Beschikbaarheid voor de rolverdeling

De groep 'Spelers' bestaat nu uit mensen die al een rol hebben. Er komt een groep bij: 'Iedereen die speelt', ook zonder rol.

De ronde krijgt een schakelaar 'Telt mee voor de rolverdeling'. Staat hij aan, dan ziet iedereen dat boven de lijst met data. Dit is geen uitleg over de bediening. Mensen horen te weten waar hun antwoord voor wordt gebruikt.

## Rolverdeling

Het scherm staat bij Personages, als tab naast de lijst. Alleen beheerder en regie zien het.

### De rollen

Een rij per rol, en bij generaties een rij per rol en generatie. In elke rij staan het aantal scènes, het aantal clausen en wie de rol in concept heeft. Een scène zonder tekst telt mee vanuit het scèneplan, met een open rondje, en heeft nog geen clausen. PlayScript noemt een rol niet groot of klein.

### De spelers

Kiest de regie een rol, dan staan daarnaast de mensen die spelen:

| Gegeven | Betekenis |
| --- | --- |
| Repetities | Op hoeveel klaargezette data iemand kan. 'Misschien' en 'vanaf een tijd' staan er apart bij. |
| Voorstellingen | Hetzelfde voor data van het soort voorstelling en generale. |
| Samen | Op hoeveel repetities iemand kan samen met de spelers die al in dezelfde scène staan. Getoond wordt de scène waar dat het minst is, met erachter hoeveel het er zonder deze speler zijn: '0 van 14, was 2'. |
| Voorkeur | Groot, klein of maakt niet uit |
| Heeft al | De rollen die iemand in dit concept al heeft, met het totaal aan scènes |

Staat iemand al in dezelfde scène met een andere rol, dan staat dat er in rood bij. Het mag wel, want een dubbelrol binnen een scène kan bedoeld zijn.

De cijfers komen uit de laatste ronde die meetelt voor de rolverdeling. Een bouwdag of passen telt niet als repetitie. Alleen een volledig 'kan' telt mee in het grote getal en bij 'Samen'. Staat er in een scène iemand die nog niet heeft gereageerd, dan telt die scène niet mee bij 'Samen' en staat erbij dat hij nog niet bekend is. Wie niet bij de ronde hoort, staat apart bij 'Niet gevraagd'.

De lijst staat op naam. De regie kan sorteren op repetities, voorstellingen of samen. Wie de ronde niet heeft bevestigd, staat onderaan bij 'Geen reactie', zonder aantallen.

### Concept en vaststellen

Het concept begint als kopie van de huidige bezetting. Wijzigen kan zonder dat iemand het merkt. Met 'Concept wissen' gaat de regie terug naar de vastgestelde verdeling. Bij 'Stel vast' staat er eerst wat er verandert. Heeft iemand anders intussen iets gewijzigd, dan gaat het niet door en kijkt de regie opnieuw. Daarna:

- geldt de verdeling overal: script, rooster, oefenen en looks;
- krijgt iedereen van wie iets veranderde één bericht;
- blijft de rolverdeling te wijzigen, met een nieuw concept.

Neemt iemand een rol over, dan gaat de look mee, zoals nu. Wordt een rol leeg, dan verdwijnt de look van die rol met de foto's. Dat staat dan apart in het venster en vraagt een eigen bevestiging. Opnames blijven altijd bestaan.

## Rechten en veiligheid

| Handeling | Beheerder | Regie | Afdelingshoofd | Andere leden | Aangemeld |
| --- | --- | --- | --- | --- | --- |
| Groepslink beheren | Ja | Ja | Nee | Nee | Nee |
| Aanmeldingen zien en beslissen | Ja | Ja | Nee | Nee | Alleen de eigen |
| Helpers kiezen bij een taak | Ja | Ja | Eigen afdeling | Nee | Nee |
| Rolverdeling zien en wijzigen | Ja | Ja | Nee | Nee | Nee |

- **De link geeft geen toegang.** Hij komt vroeg of laat bij een buitenstaander. Wie zich aanmeldt, is nog geen lid en ziet niets van de productie.
- **Er is nog steeds geen open registratie.** Een account maken kan alleen met een geldige link, met een maximum per uur.
- **De link verklapt weinig.** Alleen de naam van de productie, de titel en de functies. Een verlopen link toont ook dat niet.
- **Aanmeldingen worden opgeruimd.** Afgewezen en ingetrokken aanmeldingen verdwijnen na dertig dagen, open aanmeldingen bij het afsluiten van de productie. Het account blijft van de persoon zelf, die het kan verwijderen.
- **De beschikbaarheid blijft privé.** Een afdelingshoofd ziet de cijfers op dit scherm niet.

## Regels

Deze staan ook in `CLAUDE.md`:

1. **Aangemeld is geen lid.** Wie niet is toegelaten, ziet niets van de productie, ook niet met een directe URL.
2. **De rolverdeling laat cijfers zien en geeft geen oordeel.** Geen score, geen voorstel, geen volgorde die de regie niet zelf koos.
3. **Een concept van de rolverdeling is onzichtbaar.** Niets ervan komt bij spelers of afdelingen, ook niet via een melding, print of teller.

Regel 12 geldt ook hier: 'geen reactie' is geen 'kan', en ook geen 'kan weinig'.

## Datamodel

| Tabel | Kolommen |
| --- | --- |
| `role_assignments` (gebouwd) | `production_member_id`, `role`, `department` (nullable), `custom_role_id` (nullable), `is_head`. Vervangt `role`, `department` en `is_department_head` op `production_members`. |
| `custom_roles` (gebouwd) | `production_id`, `name` |
| `join_links` (gebouwd) | `production_id` (uniek), `token` (uniek), `until`, `options` (json) |
| `applications` (gebouwd) | `production_id`, `user_id`, `part_size` (`large`, `small`, `any`, nullable), `note`, `status` (`open`, `admitted`, `declined`, `withdrawn`), `production_member_id` (nullable), `decided_at` |
| `application_choices` (gebouwd) | `application_id`, `role`, `department` (nullable), `custom_role_id` (nullable) |
| `task_helpers` (gebouwd) | `task_id`, `production_member_id` |
| `casting_drafts` (gebouwd) | `production_id`, `character_id`, `generation_id` (nullable), `production_member_id` (nullable) |
| `availability_rounds` | Erbij: `is_for_casting` (gebouwd) |

- `applications` is uniek op productie en gebruiker.
- De aantallen op het scherm worden berekend en niet opgeslagen. `CastingFit` gebruikt `AvailabilityMatrix` voor wie wanneer kan en `ScenePlan` voor wie in welke scène zit: volgens de tekst, en zonder tekst volgens het plan.
- `casting_drafts` bewaart alleen wat afwijkt van de vastgestelde bezetting. `CastingPlan` legt dat over de bezetting heen en is de enige plek die de tabel leest. Een rij zonder lid betekent dat de rol leeg wordt.
- De nieuwe groepen `players` en `custom_role` komen in `GroupResolver`.
- De migratie zet elk bestaand lid om naar één rij in `role_assignments`.

### Namen

| Nederlands | In code |
| --- | --- |
| groepslink | `JoinLink` |
| aanmelding | `Application` |
| toelaten, afwijzen, intrekken | `admit`, `decline`, `withdraw` |
| functie | `RoleAssignment`, met het soort in `MemberRole` |
| eigen functie | `CustomRole` |
| rolverdeling in concept | `CastingDraft` |
| vaststellen | `confirm` |
| helper | helper |

`Signup` is al in gebruik voor intekenen bij een bouwdag.

## Bouwstappen

| Stap | Wat | Klaar als |
| --- | --- | --- |
| 1 | Meer functies per persoon | Bestaande leden houden precies hun rechten, en een speler die ook decor doet kan allebei |
| 2 | Groepslink, eigen functies en aanmelden, met en zonder account | Een aangemelde komt met geen enkele URL in de productie |
| 3 | Aanmeldingen beoordelen, indelen, koppelen, en helpers bij een taak | Tien mensen zijn in één handeling ingedeeld |
| 4 | Ronde voor iedereen die speelt, met de melding over de rolverdeling | Iemand zonder rol geeft beschikbaarheid op |
| 5 | Rolverdeling in concept | De aantallen kloppen met de matrix van dezelfde ronde, en een speler ziet er niets van |
| 6 | Vaststellen, bericht, handleiding en demoproductie | Script, rooster en looks volgen de nieuwe verdeling |

Stap 1 tot en met 3 zijn ook zonder de rolverdeling te gebruiken.

## Open vragen

| Vraag | Voorstel |
| --- | --- |
| Moet de regie iedereen zelf toelaten? | Ja. Anders leest iedereen met de link het script. Zo besloten. |
| Mag een speler zonder rol het script al lezen? | Ja, na toelaten. Zo weet iemand waar die ja tegen zegt. Zo besloten. |
| Betekent 'klus' een functie, een taak op het takenbord, of allebei? | Allebei, zoals hierboven. |
| Vragen we de leeftijd, voor kinderen in de productie? | Nee. Het kan in de opmerking, en minder gegevens is veiliger. |
| Mag een afdelingshoofd zien wie zich voor de eigen afdeling heeft aangemeld? | Nog niet. Het hoofd ziet de mensen zodra ze zijn ingedeeld. |
| Krijgt iemand die wordt afgewezen een bericht? | Niet automatisch. Zo besloten. |
