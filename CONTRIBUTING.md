# Meehelpen

*You can write issues and pull requests in English. The interface and the documentation are in Dutch.*

## Een fout of een idee

Kijk eerst of er al [een issue](https://github.com/leondegraaff/playscript/issues) over is. Zo niet, [maak er dan een](https://github.com/leondegraaff/playscript/issues/new/choose). Issues zijn openbaar, dus laat scripttekst, namen en wachtwoorden weg. Een beveiligingslek meld je [privé](SECURITY.md).

## Code

Overleg eerst in een issue als je iets nieuws wilt bouwen of iets groots wilt veranderen. Voor een kleine verbetering kun je meteen een pull request maken.

1. Zet PlayScript lokaal op met [Ontwikkelen](docs/ontwikkelen.md).
2. Houd een pull request bij één onderwerp en schrijf een test voor het nieuwe gedrag.
3. Draai `composer test`, `npm test`, `npm run check` en `npm run types:check`.
4. Verandert het gedrag, werk dan ook de documentatie in `docs/` bij. De handleidingen voor gebruikers staan in de [wiki](https://github.com/leondegraaff/playscript/wiki). Schrijf in je pull request wat daar moet veranderen.

Code is Engels, de interface en de documentatie zijn Nederlands. De regels van het project en de vaste vertalingen staan in [CLAUDE.md](CLAUDE.md).

Gebruik in tests, voorbeelden en schermafbeeldingen alleen verzonnen namen en teksten. Een bestaand script is van de schrijvers.

PlayScript valt onder de [AGPL, versie 3](LICENSE). Dat geldt ook voor wat je bijdraagt.
