# Talen

De interface is er in het Nederlands, Brits Engels, Duits, Frans, Spaans en Italiaans. Achter elke taal behalve Nederlands staat 'beta', tot iemand die in die taal toneel speelt de teksten heeft nagelezen. Haal het woord daarna weg in `resources/js/lib/i18n.ts`.

## Twee keuzes

| Keuze | Geldt voor | Waar |
| --- | --- | --- |
| Taal van een persoon (`users.language`) | schermen, meldingen, mails, agenda-feed | Instellingen, Weergave. Zonder in te loggen: onder het inlogvenster |
| Taal van het script (`productions.language`) | prints, oproeplijst, het bericht voor de groepsapp, uitnodigingen, het grote scherm, de computerstem | Nieuwe productie, en onderaan het dashboard voor beheerder en regie |

- Wie niet is ingelogd, krijgt de eigen keuze op dit apparaat (cookie), anders de taal van de browser, anders `APP_LOCALE`.
- Een nieuwe gebruiker houdt de taal waarin die het account aanmaakte. Een nieuwe productie begint in de taal van de maker.
- Bij het bijwerken krijgen bestaande gebruikers en producties de taal van de installatie. Niemand wisselt ongevraagd.
- Wisselen van taal vertaalt niets wat mensen zelf hebben getypt.
- Labels voor de inventaris zijn van de groep en volgen de taal van wie ze afdrukt.

## Stem

De modellen van de server spreken alleen Nederlands (`config/voices.php`, `languages`). Is het script in een andere taal, dan spreekt de browser. Voor Engels gaat een Britse stem voor een andere Engelse.

## Datums, tijden en bedragen

Datums en getallen volgen de taal van de lezer. Bedragen zijn in elke taal euro's. Een tijd staat altijd als 19:30.

## Zo zit het in elkaar

- `App\Enums\Language` is de lijst. `SetLanguage` kiest per verzoek.
- De pagina laadt één bestand met teksten, `resources/js/lang/<taal>.ts`, vóór de rest. Ook het offline-pakket krijgt alleen dat bestand.
- De taal zit in de Inertia-versie. Een pagina die nog openstaat in een andere taal, wordt daardoor opnieuw geladen.
- Tekst die de tool zelf heeft neergezet en later vergelijkt (zoals 'Einde scène' bij een cue), wordt in elke taal herkend: `Language::isText`.
- Plakken uit Excel herkent kolomnamen en maanden in elke taal, ongeacht de taal van de lezer. Hetzelfde geldt voor scènekoppen in geplakte tekst ('Szene 3', 'Escena 3').
- In het Duits houden zelfstandige naamwoorden hun hoofdletter midden in een zin. Zet tekst daarom met `Language::inText()` of `inText()` in een zin, nooit met een eigen kleine letter.
- We spreken mensen in elke taal informeel aan: du, tu, tú, tu.

## Een taal toevoegen

1. Leg eerst de woordenlijst hieronder vast voor die taal. Laat hem liefst nalezen door iemand die in die taal toneel speelt.
2. Voeg een case toe aan `App\Enums\Language`, en de naam en regio in `resources/js/lib/i18n.ts`.
3. Maak `lang/<taal>/`, `lang/<taal>.json` en `resources/js/lang/<taal>.ts`, en zet dat laatste in `vite.config.ts`.
4. Vul `Language::dayFormat()`, `Language::number()`, `decimal()` en de woorden in `task-paste.ts`, `speakers.ts` en `scenes.ts` aan waar nodig.
5. `LanguageTest` meldt elke tekst die ontbreekt en elke plaatshouder die niet klopt.
6. Loop de schermen na op een telefoon van 390 pixels breed.

## Woordenlijst

| Nederlands | Brits Engels | Duits | Frans | Spaans | Italiaans |
| --- | --- | --- | --- | --- | --- |
| repetitie | rehearsal | Probe | répétition | ensayo | prova |
| doorloop | run-through | Durchlauf | filage | pase completo | filata |
| generale | dress rehearsal | Generalprobe | générale | ensayo general | prova generale |
| voorstelling | performance | Vorstellung | représentation | función | spettacolo |
| première | opening night | Premiere | première | estreno | prima |
| bouwdag | get-in | Aufbau | montage | montaje | montaggio |
| passen | fitting | Anprobe | essayage | prueba de vestuario | prova costumi |
| aanvang (doek op) | curtain up | Vorstellungsbeginn | lever de rideau | inicio de la función | inizio spettacolo |
| zaal open | house opens | Einlass | ouverture des portes | apertura de puertas | apertura sala |
| aanwezig vanaf | call time | anwesend ab | présence à partir de | presente desde | presente dalle |
| oproeplijst | call sheet | Tagesdispo | feuille de service | hoja de convocatoria | ordine del giorno |
| draaiboek (volgorde) | running order | Ablaufplan | conducteur | orden de escenas | scaletta |
| stuk | play | Stück | pièce | obra | spettacolo |
| script | script | Textbuch | texte | libreto | copione |
| regie | director | Regie | mise en scène | dirección | regia |
| speler | actor | Spieler/in (kort: Spieler) | comédien (algemeen: comédiens) | actor | attore |
| personage | character | Figur | personnage | personaje | personaggio |
| hoofdrol, bijrol | lead, supporting role | Hauptrolle, Nebenrolle | rôle principal, rôle secondaire | papel principal, papel secundario | ruolo principale, ruolo secondario |
| groep (ensemble) | ensemble | Ensemble | ensemble | conjunto | ensemble |
| dubbelrol | doubling | Doppelrolle | double rôle | doble papel | doppio ruolo |
| rolverdeling | casting | Besetzung | distribution | reparto | distribuzione dei ruoli |
| bezetting, generatie | cast, generation | Besetzung, Generation | distribution, génération | elenco, generación | cast, generazione |
| scène, deel | scene, part | Szene, Teil | scène, partie | escena, parte | scena, parte |
| scèneplan | scene plan | Szenenplan | plan des scènes | plan de escenas | piano delle scene |
| rekwisiet | prop | Requisit | accessoire | objeto de utilería (rubriek: Utilería) | oggetto di scena (rubriek: Attrezzeria) |
| decor, decorstuk | set, set piece | Bühnenbild, Bühnenteil | décor, élément de décor | escenografía, elemento de escenografía | scenografia, elemento scenico |
| decorwissel | scene change | Umbau | changement de décor | cambio de escenografía | cambio scena |
| toneelploeg | stage crew | Bühnentechnik | machinistes | maquinistas | macchinisti |
| klaarleggen, tijdens, opruimen | preset, during, strike | Einrichten, während, Abräumen | mise en place, pendant, rangement | preparación, durante, recogida | preset, durante, riordino |
| opruimlijst | clean-up list | Aufräumliste | liste de rangement | lista de recogida | lista di riordino |
| op, af | enter, exit | Auftritt, Abgang | entrée, sortie | entrada, salida (kort: entra, sale) | entrata, uscita |
| op toneel | on stage | auf der Bühne | sur scène | en escena | in scena |
| regieaanwijzing | stage direction | Regieanweisung | didascalie | acotación | didascalia |
| claus, regel | line | Einsatz (tekst: Textzeile) | réplique | réplica (tekst: intervención) | battuta |
| oefenen (tekst leren) | practise | Üben | S'entraîner | Practicar | Esercitarsi |
| tegenspeler | scene partner | Spielpartner | partenaire | compañero de escena | partner di scena |
| wachtwoord (laatste woorden voor je claus) | cue line | Stichwort | réplique de départ | pie | battuta d'attacco |
| inspreken | record lines | Text aufnehmen | enregistrer ses répliques | grabar el texto | registrare le battute |
| look, kostuum | look, costume | Look, Kostüm | tenue, costume | look, vestuario | look, costume |
| kleedwissel | costume change, quick change | Kostümwechsel, Schnellumzug | changement de costume, changement rapide | cambio de vestuario, cambio rápido | cambio costume, cambio rapido |
| grime | make-up | Maske | maquillage | maquillaje | trucco |
| grimelijst | make-up schedule | Maskenplan | ordre de passage au maquillage (kort: planning maquillage) | orden de maquillaje | ordine del trucco |
| kleding (afdeling) | wardrobe | Kostüm | costumes | vestuario | costumi |
| techniek | technical | Technik | technique | técnica | tecnica |
| licht, geluid | lighting, sound | Licht, Ton | lumière, son | iluminación (kort: luz), sonido | luci, suono |
| cue, cuelijst | cue, cue list | Cue, Cueliste | effet, conduite | cue, lista de cues | cue, lista cue |
| cue L, cue G | LX, SQ | L, T | L, S | L, S | L, S |
| band, muzieknummer | band, music | Band, Musiknummer | musiciens, morceau | banda, número musical | band, brano |
| afdeling, hoofd | department, head | Abteilung, Leitung | pôle, responsable | departamento, responsable | reparto, responsabile |
| rooster, planning | schedule, planning | Probenplan, Planung | planning, organisation | calendario, planificación | calendario, pianificazione |
| beschikbaarheid, afmelding | availability, cancellation | Verfügbarkeit, Absage | disponibilités, absence | disponibilidad, ausencia | disponibilità, assenza |
| aanmelding | sign-up | Anmeldung | inscription | inscripción | iscrizione |
| taak, klus, helper | task, job, helper | Aufgabe, Einsatz (opruimen: Aufgabe), Helfer | tâche, tâche, bénévole | tarea, tarea, ayudante | compito, compito, aiutante |
| inventaris, item, plek, vak | inventory, item, place, shelf | Fundus, Gegenstand, Ort, Fach | réserve, objet, lieu, emplacement | almacén, objeto, lugar, estante | magazzino, oggetto, luogo, scomparto |
| uitlenen, lenen | lend, borrow | verleihen, leihen | prêter, emprunter | prestar, pedir prestado | prestare, prendere in prestito |
| revisie | revision | Fassung | révision | revisión | revisione |
| idee, stapel | idea, pile | Idee, Stapel | idée, pile | idea, montón | idea, pila |
| groot scherm | big screen | Großer Bildschirm | grand écran | pantalla grande | schermo grande |
| dossier | character profile | Figurenprofil | fiche personnage | ficha del personaje | scheda del personaggio |
| levensloop | life story | Lebenslauf | parcours de vie | historia de vida | storia di vita |
| wat drijft | what drives | was treibt … an | ce qui anime | qué mueve a | cosa spinge |
| ontwikkeling | character arc | Entwicklung | évolution | evolución | evoluzione |
| relatie | relationship | Beziehung | relation | relación | relazione |
| aantekening | note | Notiz | note | nota | appunto |
