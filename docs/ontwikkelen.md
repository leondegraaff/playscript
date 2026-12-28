# Ontwikkelen

## Starten

Nodig: PHP 8.4 of hoger, Composer en Node 24.

| Commando | Wat het doet |
| --- | --- |
| `composer install && npm install` | Pakketten ophalen |
| `cp .env.example .env && php artisan key:generate` | Instellingen aanmaken |
| `php artisan migrate --seed` | Database aanmaken met een demoproductie |
| `composer run dev` | Server, queue-worker, planner en Vite samen starten |
| `npm run dev` | Alleen Vite |
| `npm run build` | De frontend bouwen |

De demoproductie heeft drie accounts met wachtwoord `password`: `regie@example.com` (beheerder), `speler@example.com` (speler) en `techniek@example.com` (afdeling techniek). De regie ziet er ook een scèneplan en een gevuld ideeënbord. Gebruik de seed niet op een server die van buiten bereikbaar is.

Zonder mailserver komen e-mails in `storage/logs/laravel.log`, ook de inloglinks.

Op Windows vindt PHP zijn `openssl.cnf` vaak niet. `php artisan push:keys` en het versturen van push lukken dan niet, en twee tests worden overgeslagen. Zet de omgevingsvariabele `OPENSSL_CONF` op `extras\ssl\openssl.cnf` in de map van PHP.

## Controleren

| Commando | Wat het doet |
| --- | --- |
| `composer test` | Opmaak, statische analyse en de backendtests. Heeft een gebouwde frontend nodig. |
| `npm test` | Frontendtests |
| `npm run check` | Opmaak en lint van de frontend |
| `npm run types:check` | TypeScript |

## Documentatie

- [Specificatie van fase 1](fase-1-specificatie.md)
- [Datamodel](datamodel.md)
- [Bouwplan](bouwplan.md)
- [Specificatie van fase 2](fase-2-specificatie.md)
- [Datamodel van fase 2](fase-2-datamodel.md)
- [Bouwplan van fase 2](fase-2-bouwplan.md)
- [Stijl](fase-3-stijl.md)
- [Specificatie van fase 3](fase-3-specificatie.md)
- [Datamodel van fase 3](fase-3-datamodel.md)
- [Bouwplan van fase 3](fase-3-bouwplan.md)
- [Specificatie van fase 4](fase-4-specificatie.md)
- [Datamodel van fase 4](fase-4-datamodel.md)
- [Bouwplan van fase 4](fase-4-bouwplan.md)
- [Acceptatie van fase 1](acceptatie.md)
- [Acceptatie van fase 3](acceptatie-fase-3.md)
- [Acceptatie van fase 4](acceptatie-fase-4.md)
- [Proef: een volledig script plakken](plakproef.md)

## De image voor Unraid

Community Apps van Unraid installeert één container per app. Daarvoor is er een aparte image met alles erin: de webserver, de wachtrij, de planner, de stem en een SQLite-database. Hij wordt gemaakt uit de twee images van `compose.yaml` en staat in `docker/all-in-one`.

```sh
docker compose build app voices
docker build -t playscript-all-in-one docker/all-in-one
sh docker/all-in-one/test.sh
```

Gebruik je Git Bash onder Windows, zet dan `MSYS_NO_PATHCONV=1` voor het laatste commando.

- Alles wat bewaard moet blijven, staat in `/app/storage`, ook de database.
- `PUID` en `PGID` bepalen van wie de bestanden zijn. Op Unraid is dat 99 en 100.
- `create-admin` maakt in de console van de container een beheerder.
- Een andere database kan met `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` en `DB_PASSWORD`.

Een nieuwe versie verschijnt door op GitHub een tag zoals `v1.0.0` te zetten. `.github/workflows/image.yml` bouwt en test de image dan en zet hem op `ghcr.io/leondegraaff/playscript`, met het versienummer en als `latest`. Het sjabloon voor Unraid staat in een eigen repository, `leondegraaff/unraid-templates`.
