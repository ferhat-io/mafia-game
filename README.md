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

## Installeren op je hosting

1. Download dit project (groene knop **Code**, dan **Download ZIP**) en zet alles op je hosting.
2. Laat je domein naar de map `public` wijzen. Kan dat niet bij jouw hosting? Geen probleem, dan stuurt `.htaccess` alles vanzelf door.
3. Maak in het paneel van je hosting een lege databank.
4. Open je site. Je vult de databank en je eigen account in, en je kan spelen.

Jij bent meteen beheerder. Het beheer staat in het menu onder **Alles**.

### Taken op de achtergrond

Loon, rente en bendemisdaden lopen vanzelf mee met de bezoekers. Op een druk spel zet je beter een echte cronjob, elke minuut:

```
* * * * * php /pad/naar/het/spel/bin/cron.php
```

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
- Maak regelmatig een kopie van je databank.
- Een bijgewerkte versie? Zet de bestanden over de oude en draai `php bin/migrate.php`.

## Licentie

[MIT](LICENSE): je mag alles, zolang de licentietekst erbij blijft. De lettertypes en iconen hebben hun eigen vrije licentie, zie [docs/licenties.md](docs/licenties.md).

Gemaakt door [Ferhat Remory](https://ferhat.io). Plezier ermee!
