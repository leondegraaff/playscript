# PlayScript: het personagedossier

31 december 2026 · Leon · gebouwd. De handleiding staat in de wiki.

## Samenvatting

Van een personage wist PlayScript de naam, de roepnamen, het soort rol, de spelers en de stem. Wie het ís, stond nergens. Het dossier is daar de plek voor: karakter, achtergrond, levensloop, wat het wil en hoe het verandert.

De schrijvers en de regie vullen het in en kiezen per deel wat de rest ziet. Een speler leest het dossier van zijn rol en schrijft er zijn eigen aantekeningen bij. Wat al in het script staat, zoals de scènes en de hoeveelheid tekst, rekent PlayScript zelf uit.

De klikbare schetsen staan in `docs/design/personages/`. Het dossier is de hoofdzaak. De relaties zijn een deel ervan, met een eigen scherm om ze in één beeld te zien.

## Afbakening

| Onderdeel | In deze uitbreiding |
| --- | --- |
| Een dossier per personage met vaste delen en eigen kopjes | Ja |
| Een levensloop met momenten | Ja |
| Per deel kiezen wie het ziet | Ja |
| Beelden bij een personage | Ja |
| Relaties, met het begin en het einde van het stuk | Ja |
| Een beeld van alle relaties en van wie samen op toneel staat | Ja |
| Aantekeningen van de speler | Ja |
| Afdrukken | Ja |
| Relaties die per scène veranderen | Nee, later. Begin en einde is genoeg om mee te starten. |
| Een dossier overnemen in een andere productie | Nee, later |
| Oude versies van een dossier terughalen | Nee. Revisies gaan over de tekst. |
| Zelf een karakter of een relatie laten voorstellen | Nee, zie regel 38 in `CLAUDE.md` |

## Waar het staat

Het onderdeel Personages krijgt vier tabs:

| Tab | Inhoud | Voor wie |
| --- | --- | --- |
| Dossiers | Een kaart per personage: naam, soort rol, 'In het kort', de eigenschappen, wie het speelt | Iedereen in de productie |
| Relaties | Alle relaties in één beeld | Iedereen in de productie |
| Bezetting | Wat nu op het scherm Personages staat: spelers per generatie, stemmen, dubbelrollen en generaties | Iedereen in de productie |
| Rolverdeling | Ongewijzigd | Beheerder en regie |

De tab Bezetting stond niet op de schetsen. Zonder die tab verdwijnen de spelers, de stemmen en de generaties uit beeld.

Een personage toevoegen, hernoemen en verwijderen kan op Dossiers en in het dossier zelf. Een groep, zoals 'Iedereen', kan ook een dossier hebben.

Een speler vindt zijn eigen dossier ook op het dashboard, op de kaart met zijn rol.

## Het dossier

### Delen

Een dossier bestaat uit delen. Een personage begint zonder delen; wie schrijft, voegt toe wat nodig is. Een leeg deel bestaat niet: wie alles weghaalt en opslaat, haalt het deel weg.

| Deel | Inhoud |
| --- | --- |
| In het kort | Eén zin van hoogstens 280 tekens, en gegevens met een naam en een waarde. Leeftijd, beroep, geboren en woont staan klaar om in te vullen; andere namen mogen ook. Staat bovenaan de pagina. |
| Karakter | Eigenschappen als losse woorden, en vrije tekst |
| Achtergrond | Vrije tekst |
| Levensloop | Momenten met 'wanneer' en 'wat', in een eigen volgorde |
| Wat drijft … | Wat het wil, wat het tegenhoudt, waar het bang voor is |
| Ontwikkeling | Hoe het begint en hoe het eindigt |
| Stem en houding | Een vaste uitspraak, en vrije tekst |
| Uiterlijk | Vrije tekst |
| Gewoontes | Vrije tekst |
| Geloof en overtuiging | Vrije tekst |
| Goed om te weten | Vrije tekst |
| Geheim | Vrije tekst. Is niet te delen. |
| Eigen kopje | Een titel en vrije tekst. Hiervan mogen er meer zijn. |

De andere delen komen hoogstens één keer voor. 'Wanneer' in de levensloop is vrije tekst, want 'als kind' en 'dezelfde week' zijn net zo goed als een jaartal. PlayScript sorteert er niet op. Een moment is te slepen of met knoppen te verplaatsen.

De vaste delen staan in de volgorde van de tabel. Eigen kopjes komen daarna, in de volgorde waarin ze zijn gemaakt.

### Bewerken

Het potlood opent één deel op zijn plek. De rest blijft leesbaar. Opslaan is een knop; er wordt niet tussendoor opgeslagen.

Schrijven twee mensen tegelijk aan hetzelfde deel, dan wint niet de laatste. De tweede krijgt een melding dat het deel is gewijzigd en ziet de nieuwe tekst naast de eigen tekst. Twee verschillende delen zitten elkaar niet in de weg.

Een deel weghalen vraagt een bevestiging en is niet terug te draaien.

### Wie ziet wat

Elk deel is voor 'Schrijvers en regie' of voor 'Iedereen'. Een nieuw deel begint bij 'Schrijvers en regie'. De keuze staat onder het invulveld. Wat niet is gedeeld, heeft een gestippelde rand en een slotje met 'Alleen schrijvers en regie'.

Binnen een gedeelde levensloop kan één moment verborgen blijven, met hetzelfde slotje.

'Deel dossier' zet alle delen van een personage in één keer op 'Iedereen'. De bevestiging noemt welke delen dat zijn. Het geheim, de verborgen momenten, de relaties en de beelden doen daar niet aan mee.

Wie iets niet mag zien, merkt ook niet dat het er is. Er staat geen 'verborgen deel', het aantal delen op de kaart telt alleen wat die lezer ziet, en een verborgen moment laat geen gat in de levensloop. Delen geeft geen melding en geen mail.

'Bekijk als speler' toont aan wie schrijft de pagina zoals een speler hem krijgt. Het antwoord komt dan ook van de server zoals een speler het krijgt, zodat een fout in het verbergen hier opvalt.

### Beelden

Bij een personage horen hoogstens twaalf beelden, met een bijschrift als dat nodig is. Een beeld begint verborgen en is per stuk te delen. Eén beeld kan het portret zijn; dat vervangt de letter in het rondje. Is het portret niet gedeeld, dan ziet een speler de letter.

De beelden zijn niet publiek. Elk verzoek gaat langs een policy, net als bij looks. Voor soort en grootte gelden dezelfde eisen als bij andere foto's.

### Wat PlayScript zelf toont

| Blok | Inhoud |
| --- | --- |
| In het stuk | De scènes waarin het personage zit, het aantal regels, de geschatte tijd, en met wie het het vaakst samen in een scène zit |
| Hoort erbij | De spelers per generatie, de looks, de rekwisieten die in de eigen tekst van het personage zijn gemarkeerd, en de ideeën |

Niets hiervan wordt opgeslagen. De scènes komen uit de tekst. Voor wie schrijft, staan geplande scènes erbij met een open vakje; een ander ziet die niet, ook niet als aantal. Een look staat er alleen bij wie die look mag zien. Ideeën ziet alleen wie schrijft.

Een kaartje van het ideeënbord is vanaf nu ook aan een personage te hangen, met 'Hang aan een personage' naast 'Hang aan een scène'.

### Aantekeningen van de speler

Wie een personage speelt, heeft in het dossier een eigen vak. Alleen die speler en de regie kunnen het lezen. Dat staat erbij, voordat de speler iets typt: 'Zichtbaar voor jou en de regie'. Met 'regie' is hier bedoeld: regie en beheerder, niet de schrijvers.

- Spelen twee generaties dezelfde rol, dan heeft elke speler een eigen vak en ziet hij dat van de ander niet.
- De regie leest de aantekeningen en kan ze niet wijzigen of verwijderen.
- Speelt iemand de rol niet meer, dan ziet de regie de aantekening niet meer. De speler kan hem nog lezen en weghalen.
- Verlaat iemand de productie, dan verdwijnen de aantekeningen.

## Relaties

Een relatie is tussen twee personages en heeft een soort en een paar woorden, voor het begin en voor het einde van het stuk. Het einde mag leeg blijven; dan verandert er niets.

De soorten zijn familie, liefde, vriendschap, werk, ruzie en anders. Elke soort heeft een eigen kleur en een eigen vorm van de lijn: dubbel, golvend, dik, gestreept, zigzag en gestippeld.

De woorden horen bij de relatie en niet bij één kant. 'Broer en zus' klopt van beide kanten, 'zus' niet. In het dossier van Douwe staat dus: 'Hanna · Broer en zus'.

Tussen twee personages mogen meer relaties bestaan. Zo kan iedereen weten dat twee mensen samen varen, terwijl alleen de schrijvers weten dat ze vader en dochter zijn.

Een relatie begint verborgen en is per stuk te delen, zoals een deel. Zit een van de twee personages alleen in het plan, dan ziet een ander de relatie niet, ook niet als hij gedeeld is.

### In één beeld

- **Relaties.** Iedereen als rondje, met lijnen ertussen en de woorden op de lijn. Bovenaan wissel je tussen het begin en het einde van het stuk en zet je soorten uit. Een personage aanklikken licht zijn relaties uit en toont ze in een lijst ernaast, met een knop naar het dossier.
- **Samen op toneel.** Dezelfde rondjes, met een dikkere lijn naarmate twee personages vaker samen in een scène zitten. Dit volgt uit het script. Wie schrijft, telt de geplande scènes mee; een ander niet.

PlayScript kiest zelf een indeling, steeds dezelfde bij dezelfde relaties. Wie wil, sleept de rondjes. Dat blijft bewaard op het eigen apparaat en niet voor de groep.

Op een telefoon staan er geen woorden op de lijnen. Die staan in de lijst eronder. Die lijst is er op elk scherm en bevat alles wat het beeld toont, zodat het ook met een schermlezer en met het toetsenbord te volgen is.

Bij meer dan twintig personages toont het beeld eerst alleen wie een relatie heeft.

## Afdrukken

Er komt één document bij: 'Dossier', van één personage of van alle personages, elk op een eigen pagina. Het bevat wat een speler ziet, ook als een schrijver het afdrukt. Wie schrijft, kan 'Met wat verborgen is' aanzetten; dan staat boven elke pagina 'Alleen schrijvers en regie'. Aantekeningen van spelers staan nooit op papier. De kopjes zijn in de taal van het script, zoals bij elke print.

## Rechten

| Actie | Beheerder | Regie | Schrijver | Afdelingshoofd | Speler |
| --- | --- | --- | --- | --- | --- |
| Gedeelde delen, relaties en beelden zien | Ja | Ja | Ja | Ja | Ja |
| Verborgen delen, relaties en beelden zien | Ja | Ja | Ja | Nee | Nee |
| Dossier, relaties en beelden wijzigen en delen | Ja | Ja | Ja | Nee | Nee |
| Aantekening bij de eigen rol schrijven | Eigen rol | Eigen rol | Eigen rol | Eigen rol | Eigen rol |
| Aantekeningen van een speler lezen | Ja | Ja | Nee | Nee | Nee |

- Rechten tellen op. Een schrijver die ook speelt, ziet alles van elk dossier.
- Een personage dat alleen in het plan zit, heeft voor een ander geen dossier. Het adres geeft dan een 404, net als bij een personage dat niet bestaat.
- Een beeld dat niet is gedeeld, geeft een 404.
- In een afgesloten productie is alles te lezen en niets te wijzigen. Een speler kan zijn eigen aantekening dan nog wel weghalen.
- Een groot scherm toont geen dossiers. In het offline-pakket zit er niets van.

## Regels

Deze komen bij het bouwen in `CLAUDE.md`:

1. **Een verborgen deel bestaat niet voor wie het niet mag zien.** Geen kopje, geen aantal, geen gat, ook niet via een print of een directe URL.
2. **Delen is een keuze van een mens.** Alles in een dossier begint verborgen, en een geheim is niet te delen.
3. **De aantekening is van de speler.** Alleen de speler en de regie lezen hem, en dat staat erbij.

## Datamodel

| Tabel | Kolommen |
| --- | --- |
| `character_parts` (nieuw) | `production_id`, `character_id`, `kind`, `title` string(100) nullable, `content` json, `is_shared`, `position`, `version`, `updated_by` lid nullable |
| `character_relations` (nieuw) | `production_id`, `character_id`, `other_character_id`, `kind`, `label` string(100), `end_kind` nullable, `end_label` string(100) nullable, `is_shared` |
| `character_images` (nieuw) | `production_id`, `character_id`, `path`, `caption` string(150) nullable, `is_shared`, `is_portrait`, `position`, `uploaded_by` lid nullable |
| `character_notes` (nieuw) | `character_id`, `production_member_id`, `body`. Uniek samen. |

- `content` wordt als geheel gelezen en geschreven, en er wordt niet op gezocht. `PartContent` controleert per soort welke velden erin mogen en hoe lang ze zijn. Een moment uit de levensloop heeft een eigen `is_secret`.
- Alles wat een dossier toont, komt uit `CharacterDossier`. Die krijgt het lid mee en laat weg wat het niet mag zien. Overzicht, dossier, relaties, dashboard en print gebruiken allemaal deze klasse. Geen enkel scherm leest de tabellen zelf.
- Een soort komt per personage één keer voor, behalve `custom`. De applicatie bewaakt dat onder het slot van de productie, omdat een unieke index met een uitzondering niet op elke database werkt.
- `version` telt bij elke keer opslaan op. Een wijziging op een oude versie wordt geweigerd met de nieuwe inhoud erbij.
- Een relatie wordt één keer opgeslagen. Het personage met het laagste nummer staat in `character_id`. Een personage heeft geen relatie met zichzelf.
- De scènes, regels, tijd en 'samen op toneel' komen uit de bestaande klassen voor het script en uit `SceneClock`. Er komt geen veld bij.
- `idea_uses` kent het type `character` al. Het ongedaan maken van 'Maak hier een personage van' mag niet meer kunnen zodra er een dossier is, anders gaat er tekst verloren. `IdeaUses::isUsed()` kijkt daarom ook naar delen, relaties, beelden en aantekeningen.
- Een personage met tekst is al niet te verwijderen. Bij een personage zonder tekst noemt de bevestiging voortaan het dossier en de aantekeningen als die er zijn. Met het personage verdwijnen ook de bestanden van de beelden.
- Elke tabel werkt op MySQL, PostgreSQL en SQLite.

### Namen

| Nederlands | In code |
| --- | --- |
| dossier | `CharacterDossier` |
| deel (van een dossier) | `CharacterPart`, `DossierPart` |
| in het kort, karakter, achtergrond, levensloop | `intro`, `traits`, `background`, `life` |
| wat drijft, ontwikkeling, stem en houding | `drive`, `arc`, `voice` |
| uiterlijk, gewoontes, geloof en overtuiging, goed om te weten | `appearance`, `habits`, `beliefs`, `facts` |
| geheim, eigen kopje | `secret`, `custom` |
| gedeeld | `is_shared` |
| relatie | `CharacterRelation`, `RelationKind` |
| familie, liefde, vriendschap, werk, ruzie, anders | `family`, `love`, `friendship`, `work`, `conflict`, `other` |
| samen op toneel | `StagePairs` |
| beeld, portret | `CharacterImage`, `is_portrait` |
| aantekening | `CharacterNote` |

`DossierPart` en niet `ScenePart`: een deel van een scène is iets anders.

### Woorden in zes talen

Zie de woordenlijst in `docs/talen-specificatie.md`.

## Bouwstappen

| Stap | Wat | Klaar als |
| --- | --- | --- |
| 1 | De tabs, het overzicht en het dossier met alle delen, bewerken en delen | Een speler ziet van een verborgen deel, een geheim en een verborgen moment niets: geen kopje, geen aantal en niets met een directe URL. Twee schrijvers die tegelijk hetzelfde deel opslaan, raken geen tekst kwijt. De bezetting, stemmen en generaties werken zoals ervoor |
| 2 | Beelden en portret | Een beeld dat niet is gedeeld, geeft een speler een 404. Na het verwijderen van het personage staat er geen bestand meer |
| 3 | In het stuk en Hoort erbij, ideeën aan een personage hangen, de kaart op het dashboard | De scènes en regels kloppen na een wijziging in het script, en een speler ziet niets van een geplande scène |
| 4 | Relaties, het beeld en samen op toneel | Een verborgen relatie staat voor een speler niet in het beeld, de lijst en het dossier. Alles is te bereiken met het toetsenbord. Een telefoon van 390 pixels schuift niet opzij |
| 5 | Aantekeningen van de speler | Een schrijver, een medespeler en de speler van een andere generatie krijgen de aantekening niet, ook niet met een directe URL |
| 6 | Afdrukken, handleiding in de wiki en demoproductie | Een afgedrukt dossier bevat zonder de extra keuze niets wat verborgen is, ook niet bij een schrijver |

Stap 1 is los te gebruiken. Stap 2 tot en met 5 hangen niet van elkaar af.

De bestaande test in `ScenePlanTest.php` loopt alle pagina's van een productie na als speler en als afdelingshoofd. Vanaf stap 1 zoekt die ook naar een verborgen deel, een geheim, een verborgen moment, een verborgen relatie en een aantekening van een ander. De demoproductie krijgt daarvoor een dossier met van elk één. Elke nieuwe pagina doet vanzelf mee.

Elke stap krijgt de teksten in alle zes talen, en licht en donker.

## Open vragen

| Vraag | Voorstel |
| --- | --- |
| Mag een afdelingshoofd verborgen delen lezen, zoals kostuum het uiterlijk? | Nee. Wat kostuum nodig heeft, deel je. |
| Mogen schrijvers de aantekeningen van spelers lezen? | Nee, alleen de regie. Een speler schrijft vrijer als hij weet wie er leest. |
| Mag een speler zelf zijn dossier aanvullen? | Nee, alleen zijn eigen aantekeningen. Anders weet niemand meer wat van de schrijvers komt. |
| Krijgt een speler bericht als er iets is gedeeld? | Nee in deze versie. |
| Zijn er delen die ontbreken? | Eigen kopjes vangen dat op. Komt er één vaak terug, dan wordt het een vast deel. |
