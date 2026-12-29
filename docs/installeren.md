# PlayScript installeren

Deze handleiding zet PlayScript met Docker op een eigen server. Je typt een paar commando's over; programmeren hoeft niet.

Heb je een Unraid-server, ga dan naar [Op Unraid](#op-unraid). Daar installeer je PlayScript vanuit de Apps.

1. [Wat je nodig hebt](#1-wat-je-nodig-hebt)
2. [PlayScript ophalen](#2-playscript-ophalen)
3. [Instellingen maken](#3-instellingen-maken)
4. [Starten](#4-starten)
5. [De eerste beheerder](#5-de-eerste-beheerder)
6. [Een eigen adres met https](#6-een-eigen-adres-met-https)
7. [E-mail](#7-e-mail)
8. [Pushmeldingen](#8-pushmeldingen)

Daarna: [bijwerken](#bijwerken), [back-up](#back-up), [problemen oplossen](#problemen-oplossen), [alle instellingen](#alle-instellingen), [op Unraid](#op-unraid) en [zonder Docker](#zonder-docker).

Wil je PlayScript alleen uitproberen op je eigen computer, doe dan stap 1, 2, 4 en 5.

## 1. Wat je nodig hebt

- Een server of computer met minstens 4 GB geheugen en 10 GB vrije schijfruimte. Foto's en opnames komen daar nog bij.
- [Docker](https://docs.docker.com/get-started/get-docker/), met Docker Compose. Op Windows en Mac zit dat in Docker Desktop.
- [Git](https://git-scm.com/downloads).
- Voor gebruik met de hele groep: een eigen adres, zoals `script.voorbeeld.nl`, dat naar de server wijst.

Controleer of Docker werkt:

```sh
docker compose version
```

Je ziet dan een versienummer.

## 2. PlayScript ophalen

```sh
git clone https://github.com/leondegraaff/playscript.git
cd playscript
```

Alle volgende commando's voer je uit in deze map.

## 3. Instellingen maken

Maak in de map `playscript`, naast `compose.yaml`, een bestand met de naam `.env`. Zet dit erin en vul je eigen adres en wachtwoord in:

```ini
APP_URL=https://script.voorbeeld.nl
APP_PORT=127.0.0.1:8080
TRUSTED_PROXIES=*
DB_PASSWORD=kies-hier-een-lang-wachtwoord
```

- `APP_URL` is het adres waarop mensen PlayScript openen. Het staat in uitnodigingen en inloglinks.
- `APP_PORT` met `127.0.0.1` ervoor zorgt dat PlayScript alleen via de proxy uit stap 6 bereikbaar is.
- `TRUSTED_PROXIES=*` hoort daarbij. Gebruik het alleen als de poort niet van buiten bereikbaar is.
- `DB_PASSWORD` kies je één keer, vóór de eerste start. Gebruik alleen letters, cijfers en streepjes.

Gebruik niet het bestand `.env.example`; dat is voor ontwikkelaars.

Probeer je PlayScript alleen uit op je eigen computer, dan sla je deze stap over.

## 4. Starten

```sh
docker compose up -d
```

De eerste keer bouwt Docker alles op. Dat duurt enkele minuten. Kijk daarna of alles draait:

```sh
docker compose ps
```

Er staan vijf onderdelen in de lijst: `app`, `database`, `queue`, `scheduler` en `voices`. Bij `app`, `database` en `voices` staat `healthy`.

## 5. De eerste beheerder

```sh
docker compose exec app php artisan app:create-admin
```

Vul een e-mailadres, een wachtwoord en een naam in. Tijdens het typen zie je het wachtwoord niet.

Open daarna <http://localhost:8080> als je op je eigen computer werkt. Op een server ga je eerst verder met stap 6. Log in en maak je eerste productie.

Alle anderen nodig je uit onder **Mensen**. Zelf een account aanmaken kan niet. Een uitnodigingslink kun je altijd kopiëren en zelf versturen, ook als er geen e-mail is ingesteld.

## 6. Een eigen adres met https

Zonder https geeft een browser de microfoon niet vrij en werken inspreken, offline oefenen en pushmeldingen niet. Zet daarom een proxy voor PlayScript. Heb je er nog geen, dan is [Caddy](https://caddyserver.com/docs/install) het eenvoudigst: die regelt het certificaat zelf.

Installeer Caddy op de server en zet dit in het bestand `/etc/caddy/Caddyfile`:

```
script.voorbeeld.nl {
    reverse_proxy 127.0.0.1:8080
}
```

Herlaad Caddy:

```sh
sudo systemctl reload caddy
```

Poort 80 en 443 van de server moeten open staan. Open daarna je adres in de browser.

<details>
<summary>Gebruik je nginx?</summary>

```nginx
location / {
    proxy_pass http://127.0.0.1:8080;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    client_max_body_size 60m;
}
```

Zonder `client_max_body_size` weigert nginx grotere foto's en opnames.

</details>

## 7. E-mail

PlayScript stuurt e-mail voor uitnodigingen, inloglinks, het rooster en herinneringen. Vraag de gegevens op bij je e-mailprovider en zet ze in `.env`:

```ini
MAIL_MAILER=smtp
MAIL_HOST=mail.voorbeeld.nl
MAIL_PORT=587
MAIL_USERNAME=script@voorbeeld.nl
MAIL_PASSWORD=het-wachtwoord-van-dit-adres
MAIL_FROM_ADDRESS=script@voorbeeld.nl
```

Start opnieuw om de instellingen te gebruiken:

```sh
docker compose up -d
```

Test het met 'Inloglink per e-mail' op het inlogscherm. Zonder mailserver staan de e-mails in het logboek: `docker compose logs queue`.

## 8. Pushmeldingen

Dit is niet verplicht. Pushmeldingen hebben twee sleutels nodig, en https.

1. Maak de sleutels:

   ```sh
   docker compose run --rm app php artisan push:keys
   ```

2. Zet de twee regels die je krijgt in `.env`. Ze beginnen met `VAPID_PUBLIC_KEY` en `VAPID_PRIVATE_KEY`.
3. Start opnieuw met `docker compose up -d`.

Ieder zet daarna onder Instellingen, Meldingen zijn eigen apparaat aan. Op een iPhone of iPad kan dat vanaf iOS 16.4, en pas als PlayScript op het beginscherm staat.

Maak de sleutels één keer en bewaar ze. Met andere sleutels moet iedereen zijn apparaat opnieuw aanzetten.

## Bijwerken

Maak eerst een [back-up](#back-up). Daarna:

```sh
git pull
docker compose up -d --build
```

De database wordt bij het starten vanzelf bijgewerkt.

## Back-up

Een back-up bestaat uit twee bestanden die bij elkaar horen: de database, en de map met foto's, opnames en de sleutel van de installatie. Bewaar ook je `.env`.

```sh
docker compose exec -T database sh -c 'mysqldump --no-tablespaces -u playscript -p"$MYSQL_PASSWORD" playscript' > playscript.sql
docker compose exec -T app sh -c 'tar -C /app/storage -cf - app' > playscript-bestanden.tar
```

Zet beide bestanden op een andere plek dan de server.

Terugzetten doe je in een nieuwe installatie, na stap 4:

```sh
docker compose exec -T database sh -c 'mysql -u playscript -p"$MYSQL_PASSWORD" playscript' < playscript.sql
docker compose exec -T app sh -c 'tar -C /app/storage -xpf -' < playscript-bestanden.tar
docker compose restart app queue scheduler
```

Gebruik onder Windows hiervoor Git Bash; PowerShell kan de inhoud van de bestanden veranderen bij `>`.

Opnames worden niet vanzelf verwijderd als een productie is afgelopen. Houd dus rekening met de ruimte op de schijf.

**Let op:** `docker compose down` stopt PlayScript en bewaart je gegevens. `docker compose down -v` verwijdert ook de database en alle bestanden.

## Problemen oplossen

| Wat je ziet | Wat je doet |
| --- | --- |
| De pagina opent niet | Kijk met `docker compose ps` of `app` op `healthy` staat, en met `docker compose logs app` naar de laatste meldingen. |
| `port is already allocated` bij het starten | Een ander programma gebruikt poort 8080. Kies in `.env` een andere, bijvoorbeeld `APP_PORT=8090`, en pas `APP_URL` en de proxy aan. |
| Links in e-mails wijzen naar `localhost` | Zet het juiste adres in `APP_URL` en start opnieuw met `docker compose up -d`. |
| De pagina heeft geen opmaak, links beginnen met `http` in plaats van `https`, of je krijgt na het inloggen een venster met kale tekst | Zet het https-adres dat je opent in `APP_URL` (op Unraid **Address**). Controleer daarna of de proxy het adres (`Host`) ongewijzigd doorgeeft. |
| `Access denied` in de log van `app` | `DB_PASSWORD` is gewijzigd na de eerste start. Zet het oude wachtwoord terug. |
| E-mails komen niet aan | Kijk in `docker compose logs queue`. Staan de e-mails daar zelf in, dan is `MAIL_MAILER=smtp` nog niet ingesteld. |
| De microfoon werkt niet | Open PlayScript via https en geef de browser toestemming voor de microfoon. |
| Er klinkt geen computerstem | Kijk met `docker compose ps` of `voices` draait. De eerste keer duurt het even voordat alle regels klaar zijn. |

## Een groot scherm in de vergaderzaal

Het ideeënbord en het scèneplan kunnen op een tv of beamer. Hoe je die koppelt en welke browser je nodig hebt, staat in [Ideeën en scèneplan op een groot scherm](groot-scherm.md).

## Alle instellingen

Deze zet je in `.env`. Start daarna opnieuw met `docker compose up -d`.

| Instelling | Standaard | Waarvoor |
| --- | --- | --- |
| `APP_URL` | `http://localhost:8080` | Het adres waarop mensen PlayScript openen |
| `APP_PORT` | `8080` | De poort op de server. Met `127.0.0.1:` ervoor is hij alleen op de server zelf bereikbaar. |
| `APP_NAME` | `PlayScript` | De naam in de interface |
| `APP_TIMEZONE` | `Europe/Amsterdam` | De tijdzone van de afspraken |
| `DB_PASSWORD` | `playscript` | Het wachtwoord van de database. Kies het vóór de eerste start. |
| `TRUSTED_PROXIES` | leeg | Het adres van de proxy die https verzorgt, of `*` als de poort alleen via die proxy bereikbaar is. Zonder deze instelling tellen alle bezoekers als één adres bij de limiet op het aantal pogingen |
| `MAIL_MAILER` | `log` | `smtp` om e-mail te versturen |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | | De gegevens van je mailserver |
| `MAIL_FROM_NAME` | `APP_NAME` | De naam van de afzender |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | leeg | De sleutels voor pushmeldingen |
| `VAPID_SUBJECT` | `APP_URL` | Wat de pushdienst als afzender ziet. Mag ook `mailto:naam@voorbeeld.nl` zijn. |
| `TTS_ENABLED` | `1` | `0` zet de computerstem van de server uit |

### De computerstem

Een regel zonder opname klinkt met een stem die op je eigen server draait, in het onderdeel `voices`. Dat heeft geen verbinding met internet en gebruikt ongeveer 600 MB geheugen. Heeft je server daar geen ruimte voor, zet dan `TTS_ENABLED=0` in `.env`. De browser leest de regel dan voor met de Nederlandse stem van het apparaat. Klinkt er niets of een Engelse stem, installeer dan een Nederlandse stem in de instellingen van de telefoon of computer.

## Op Unraid

PlayScript staat in de Community Apps. Alles zit in één container, ook de database en de computerstem. Je hoeft er dus niets naast te installeren.

1. Zoek in het tabblad **Apps** naar PlayScript en klik op **Install**.
2. Vul bij **Address** in waarop mensen PlayScript openen, bijvoorbeeld `http://192.168.1.10:8080`. Dit adres staat in uitnodigingen en QR-codes.
3. Klik op **Apply** en wacht tot de container is gestart.
4. Klik op het icoon van de container, kies **Console** en typ `create-admin`. Vul een e-mailadres, een wachtwoord en een naam in. Tijdens het typen zie je het wachtwoord niet.
5. Open de **WebUI** en log in.

Met de hele groep gebruik je PlayScript via https. Anders werken de microfoon, offline oefenen en pushmeldingen niet. Zet er een proxy voor, zoals Nginx Proxy Manager of SWAG, en pas dit aan in de instellingen van de container:

- Zet het https-adres bij **Address**.
- Zet het adres van de proxy bij **Trusted Proxies**.
- Sta in de proxy uploads van 60 MB toe.

Gebruik je een Cloudflare-tunnel, laat die dan naar `http://` met het IP-adres en de poort van PlayScript wijzen, en vul het volgende in:

- **Address:** het adres van de tunnel, bijvoorbeeld `https://script.voorbeeld.nl`.
- **Trusted Proxies:** `172.16.0.0/12` als cloudflared als container op dezelfde server draait. Dat is het interne netwerk van Docker. Draait cloudflared op een ander apparaat, neem dan het IP-adres daarvan.

Zet in Cloudflare bij **SSL/TLS**, **Edge Certificates** ook **Always Use HTTPS** aan. Dit geldt voor het hele domein.

E-mail stel je in met **Mail Type** `smtp` en de velden eronder. Voor pushmeldingen typ je `php artisan push:keys` in de console en zet je de twee sleutels bij **Push Public Key** en **Push Private Key**. Deze velden staan onder **Show more settings** of in de **Advanced View**.

Bijwerken doe je in het tabblad **Docker**, als Unraid een nieuwe versie meldt. Maak eerst een back-up.

Voor een back-up is de map `/mnt/user/appdata/playscript` genoeg. Daarin staan de database, foto's, opnames en de sleutel van de installatie. Stop de container voordat je de map kopieert. De plug-in Appdata Backup doet dat voor je.

De commando's met `docker compose` uit de rest van deze handleiding gelden niet voor Unraid.

## Zonder Docker

Dit is voor wie al een server voor Laravel beheert. Je hebt nodig:

- PHP 8.4 of hoger, Composer en Node 24
- MySQL, PostgreSQL of SQLite
- Chromium, Chrome of Edge voor de pdf's; staat die op een ongewone plek, zet dan `CHROMIUM_PATH`
- ffmpeg voor de opnames; staat dat niet in het pad van het systeem, zet dan `FFMPEG_PATH` en `FFPROBE_PATH`

Kopieer `.env.example` naar `.env`, zet `APP_ENV=production` en `APP_DEBUG=false`, en vul `APP_URL`, de database en e-mail in. Daarna:

```sh
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate
php artisan migrate --force
php artisan optimize
php artisan app:create-admin
```

De website wijst naar de map `public`. Laat daarnaast twee dingen lopen:

- een queue-worker: `php artisan queue:work --queue=default,voices`
- elke minuut `php artisan schedule:run`, met cron of een geplande taak in Plesk

Voor de opnames van de band moeten uploads van 50 MB zijn toegestaan: `upload_max_filesize = 50M` en `post_max_size = 60M`, en ook in een webserver of proxy ervoor.

De stem van de server is ook los te starten: bouw `docker/voices`, zet poort 5000 alleen voor deze server open en zet het adres in `TTS_URL`. Zonder `TTS_URL` spreekt de browser.
