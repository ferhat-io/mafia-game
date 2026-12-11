# Mafia Game

Een gratis maffiaspel voor in de browser, volledig in het Nederlands. Geschreven in gewone PHP 8.5 zonder framework, met Tailwind voor de stijl.

Ik geef het weg aan de leden van ICTscripters. Doe ermee wat je wil: spelen, ombouwen, online zetten.

![De voorpagina](docs/beelden/voorpagina.jpg)

## Wat zit erin

- **De straat**: 37 misdaden, sportschool, spelers aanvallen, gevangenis, ziekenhuis, huurmoordenaar, vechttent en vechtladder
- **Geld**: banen, school, bank, vastgoed, reizen en eigen bedrijven met werknemers
- **Handel**: inventaris, 35 winkels in 8 steden, marktplaats, kristalmarkt en spelerswinkels
- **Casino**: gokkast, roulette, blackjack, magische kasten en geluksdozen
- **Samen**: bendes met kas, misdaden en oorlogen, forum, post, krant, polls, profielen en toplijsten
- **Beheer**: spelers en straffen, alle spelinhoud, prijzen en kansen, en een logboek van alles wat de crew doet

Alles werkt op gsm en computer.

| In het spel | Op gsm |
|---|---|
| ![Overzicht](docs/beelden/spel.jpg) | ![Op gsm](docs/beelden/gsm.jpg) |

## Wat heb je nodig

- PHP **8.5** of nieuwer, met `pdo_mysql`, `mbstring` en `gd`
- Een recente MySQL of MariaDB (getest met MySQL 26 en MariaDB 12)

## Live zetten

Je hebt een eigen domein of subdomein nodig. Een submap, zoals `jouwsite.nl/spel`, werkt niet.

1. **Zet je hosting klaar.** Kies in het paneel PHP 8.5 en zet SSL (https) aan.
2. **Maak een lege databank** en noteer de naam, de gebruiker en het wachtwoord.
3. **Upload het spel.** Download de ZIP (groene knop **Code**), pak hem uit en zet alles wat *in* de map `mafia-game-main` staat in de map van je domein, meestal `public_html`. Neem ook het verborgen bestand `.htaccess` mee.
4. **Open je site.** Vul je databank en je eigen account in. Het spel maakt alles zelf aan en jij bent meteen beheerder.
5. **Zet een cronjob** die elke minuut loopt. Zonder cronjob werkt het ook, maar dan lopen loon, rente en bendemisdaden alleen als er bezoekers zijn.

   ```
   * * * * * php /pad/naar/je/spel/bin/cron.php
   ```

Het beheer vind je in het spel onder **Alles**, helemaal onderaan.

### Voor je spelers uitnodigt

- Geef je spel een naam: **Beheer**, **Instellingen**, **Het spel**.
- Probeer **Wachtwoord vergeten** uit. Komt er geen mail, kijk dan `mail_from` na in `config/local.php`: dat adres moet bij jouw domein horen.
- Lees de spelregels na en pas ze aan in `views/pages/gemeenschap/regels.php`.
- Zet een privacyverklaring op je site. Het spel bewaart e-mailadressen en IP-adressen.
- Maak regelmatig een kopie van je databank.

### Lukt het niet?

| Wat je ziet | Wat je doet |
|---|---|
| "Dit spel heeft PHP 8.5 nodig" | Kies een nieuwere PHP-versie in het paneel van je hosting |
| "Bijna klaar", of de voorpagina werkt en de rest geeft 404 | `.htaccess` ontbreekt, in de hoofdmap of in de map `public`: upload ook de verborgen bestanden |
| "Geen verbinding met de databank" | Kijk naam en wachtwoord na; de server is bijna altijd `localhost` |
| "Je server is nog niet klaar" | De pagina zegt zelf wat er ontbreekt |
| "Er ging iets mis" | De fout staat in `storage/logs/php.log` |

### Eigen server met nginx

Nginx leest geen `.htaccess`. Gebruik dan dit:

```nginx
root /pad/naar/je/spel/public;
index index.php;

location / { try_files $uri /index.php$is_args$args; }
location ^~ /uploads/ { try_files $uri =404; }
location ~ \.php$ {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_pass unix:/run/php/php8.5-fpm.sock;
}
```

### Een nieuwere versie

Maak eerst een kopie van je databank. Zet dan de nieuwe bestanden over de oude, maar laat `config/local.php` en `public/uploads` staan. Draai daarna één keer `php bin/migrate.php`, via SSH of een eenmalige cronjob.

## Op je eigen computer

Je hebt PHP 8.5 en een lege databank nodig.

1. Download dit project en pak het uit.
2. Open een terminal (Windows: opdrachtprompt) in die map en start het spel:

   ```bash
   php -S localhost:8398 -t public bin/dev-router.php
   ```

3. Open **http://localhost:8398** in je browser.
4. Vul je databank en je eigen account in. Klaar, je kan spelen.

Laat het venster open zolang je speelt. Wil je wat medespelers in je testspel, draai dan `php bin/seed-demo.php`.

## Aanpassen

- **Prijzen, kansen en inhoud**: in het beheer, zonder code.
- **Kleuren en lettertypes**: bovenaan in `resources/css/app.css`.
- **Beelden**: in `public/assets/img`.
- **Zelf pagina's bouwen**: lees [docs/ontwikkelen.md](docs/ontwikkelen.md).

## Goed om te weten

- VIP heeft nog geen echte betaling. De plek om een betaaldienst aan te sluiten is `Vip::deliver()` in `app/Game/Vip.php`.

## Blij mee?

Geef dit project dan een ster ⭐, rechts bovenaan op GitHub. Zo vinden anderen het ook.

Onderaan het spel staat een kleine vermelding naar [ferhat.io](https://ferhat.io). Je mag ze weghalen, maar laat je ze staan, dan stel ik dat erg op prijs.

## Licentie

[MIT](LICENSE): je mag alles, zolang de licentietekst erbij blijft. De lettertypes en iconen hebben hun eigen vrije licentie, zie [docs/licenties.md](docs/licenties.md).

Gemaakt door [Ferhat Remory](https://ferhat.io). Plezier ermee!
