# Zelf verder bouwen

Geen framework en geen Composer. Wie PHP kent, kan meteen beginnen.

## Waar staat wat

| Map | Wat |
|---|---|
| `app/Core` | router, databank, sessie, views, taken, installatie |
| `app/Game` | de spelregels, één klasse per onderwerp |
| `app/Controllers` | dun: invoer lezen, spelregel aanroepen, doorsturen |
| `app/routes` | de paden, per onderdeel; nieuwe bestanden worden vanzelf geladen |
| `app/cron` | taken op vaste tijden |
| `app/hooks` | reageren op iets uit een ander onderdeel |
| `views/pages` | de schermen |
| `config` | getallen en prijzen; het beheer kan ze aanpassen |
| `database` | tabellen (`migrations`) en beginrijen (`seeds`) |

## Een pagina toevoegen

1. Zet het pad in een bestand in `app/routes`:

   ```php
   $router->get('/haven', [HarbourController::class, 'index']);
   $router->post('/haven', [HarbourController::class, 'smuggle'], free: true);
   ```

   Met `free: true` kan het niet vanuit de cel, het ziekenhuis of op reis.

2. Schrijf de controller en toon een view met `View::page('haven', ['title' => 'Haven'])`.
3. Zet de link in `config/menu.php`.

## Regels die het spel eerlijk houden

- Geld, energie en eigenschappen wijzig je alleen binnen `Player::act()` of `Player::actBoth()`. Die zetten de speler op slot, zodat dubbel klikken niets oplevert.
- Roep `redirect()` nooit aan binnen `Player::act()`, want dan wordt er niets bewaard.
- Alles wat iets wijzigt is POST met `csrf_field()`.
- Alles op het scherm gaat door `e()`, elke vraag aan de databank gebruikt `?`.

## Nieuwe tabel

Maak `database/migrations/080_haven.sql` en draai `php bin/migrate.php`.

## Stijl

Tailwind 4. Na een wijziging in een view:

```bash
npm install
npm run build
```

De kleuren staan bovenaan in `resources/css/app.css`.

## Testen

Zet eerst `debug` aan in `config/local.php`.

```bash
./bin/serve.sh            # in een eerste venster
php bin/migrate.php       # databank bijwerken
for t in tests/*.php; do case "$t" in *lib.php) ;; *) php "$t";; esac; done
```

De tests maken eigen spelers aan en ruimen ze op. Draai ze nooit op een spel waar echte spelers op zitten.
