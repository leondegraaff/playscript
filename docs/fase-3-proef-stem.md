# Proef met de stem van de server

De uitkomst van stap 2 uit [het bouwplan](fase-3-bouwplan.md): tien regels uit scène 1, gemaakt met Piper in een container zonder netwerk.

## Besluit

De stem van de server gaat door, met `pim` als mannenstem en `nathalie` als vrouwenstem. Stap 5 wordt gebouwd.

Afgekeurd bij het luisteren: `nl_NL-mls-medium` met spreker 7432. Die stem is onverstaanbaar.

## Licenties

| Onderdeel | Licentie | Gevolg |
| --- | --- | --- |
| Piper (`piper-tts` 1.9.2, OHF-Voice/piper1-gpl) | GPL-3.0-or-later | Past naast AGPL-3.0. Draait in een eigen container. |
| Mannenstem `nl_NL-pim-medium` | CC0 | Geen voorwaarden. |
| Vrouwenstem `nl_BE-nathalie-medium` (Vlaams) | CC0 | Geen voorwaarden. |

## Metingen

Voor tien regels, samen 56 seconden geluid.

| | Eén rekenkern | Twee rekenkernen |
| --- | --- | --- |
| Alle tien regels | 4,5 s | 2,7 s |
| Langste regel (11 s geluid) | 1,0 s | 0,5 s |
| Een volledig script, 635 clausen (geschat) | bijna 5 minuten | bijna 3 minuten |

- Laden kost ongeveer 1 seconde per stem, eenmalig.
- Beide stemmen samen gebruiken ongeveer 600 MB geheugen. De image is 327 MB, de twee stemmen samen 126 MB.
- Als mp3 op 64 kbit/s is het hele stuk naar schatting 28 MB.

## In het gebruik

Gemeten in stap 5, met twee rekenkernen en de worker op Windows: scène 1 (91 regels en regieaanwijzingen, bijna 7 minuten geluid) in 88 seconden. De meeste tijd gaat naar ffmpeg, niet naar de stem.

De acht stemmen komen uit `pim` en `nathalie`, met een andere toonhoogte: mannen rond 108, 119, 133 en 150 Hz, vrouwen rond 148, 168, 186 en 206 Hz. De stem voor regie zit op 134 Hz en praat trager.

`onnxruntime`, waar Piper op draait, stuurt uit zichzelf gebruiksgegevens naar de maker. Dat staat uit (`ORT_DISABLE_TELEMETRY`), en de container heeft geen internet.

## Voor stap 5

- Eén mannenstem en één vrouwenstem is te weinig om twee personages in dezelfde scène altijd verschillend te laten klinken, zoals het bouwplan vraagt. Voor mannen zijn er nog `ronnie` en `alex` (niet beproefd). Een tweede vrouwenstem is er niet; daar blijft een andere toonhoogte of een ander tempo over.
- Zet het aantal rekendraden vast op het aantal kernen van de container. Zonder die instelling neemt Piper alle kernen van de machine en duurde een vergelijkbare proef op twee kernen 35 seconden.
- Buitenlandse namen worden op zijn Nederlands uitgesproken: 'James' klinkt als 'Jaa-mes'.
- Geef tekst met de markering voor regie niet mee aan de stem van het personage.
