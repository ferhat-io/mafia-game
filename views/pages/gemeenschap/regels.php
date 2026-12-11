<?php

/**
 * De spelregels.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player|null $player
 */

$rules = [
    ['user', 'Een account per persoon', 'Heb je er twee of meer, dan gaan ze allemaal dicht. Speelt er thuis nog iemand mee op hetzelfde internet, laat het ons dan weten via het contactformulier.'],
    ['key-round', 'Hou je wachtwoord voor jezelf', 'Wat er met je account gebeurt, is jouw verantwoordelijkheid. De crew vraagt nooit naar je wachtwoord. Iemand die dat wel doet, is niet van de crew.'],
    ['message-circle', 'Praat netjes', 'Er spelen ook jongere mensen mee. Een keer vloeken mag, schelden, haat en seksuele praat niet.'],
    ['image', 'Toon gepaste foto\'s', 'Geen naakt, geen haat en niets wat je niet aan je oma zou tonen. Dat geldt voor je foto en voor je profiel.'],
    ['heart-handshake', 'Pest niemand', 'Iemand drie keer in het ziekenhuis slaan hoort bij het spel. Iemand buiten het spel lastigvallen niet. Twijfel je of je te ver gaat, dan ga je te ver.'],
    ['hand-coins', 'Licht niemand op', 'Stelen doe je met een misdaad of een overval. Een andere speler iets beloven, het geld aannemen en niets geven, dat is oplichting.'],
    ['megaphone', 'Maak geen reclame', 'Je mag gerust nog andere spellen spelen, maar maak er hier geen reclame voor. De eerste keer krijg je een waarschuwing.'],
    ['bug', 'Gebruik geen trucs', 'Geen robots, geen scripts en geen fouten in het spel uitbuiten. Vind je een fout, meld ze dan. Daar houden we van.'],
    ['mail', 'Een bericht is genoeg', 'Stuur de crew een keer wat er scheelt. We lezen alles, maar niet sneller als je het tien keer stuurt.'],
    ['scale', 'De crew speelt ook volgens de regels', 'Behandelt iemand van de crew je oneerlijk, laat het dan weten via het contactformulier. Dat komt bij de beheerder terecht.'],
];
$steps = [
    ['triangle-alert', 'Waarschuwing', 'Bij een kleine fout. Je past je aan en het is vergeten.'],
    ['message-circle-off', 'Zwijgplicht', 'Je kan een tijd niet meer schrijven op het forum of in het postvak.'],
    ['lock', 'Federale gevangenis', 'Je ligt dagen of weken stil. Je kan alleen nog wachten.'],
    ['ban', 'Account dicht', 'Voor wie blijft bedriegen. Dat is voorgoed.'],
];
?>
<?= partial('partials/page-head', [
    'title' => 'Spelregels',
    'intro' => 'In de stad mag bijna alles. Tussen de spelers zijn er een paar afspraken, zodat het voor iedereen plezant blijft.',
    'image' => 'cel',
]) ?>
<div class="grid gap-3 md:grid-cols-2">
<?php foreach ($rules as [$icon, $title, $text]): ?>
  <section class="kaart p-5">
    <h2 class="flex items-center gap-3 text-xl font-semibold"><?= icon($icon, 'size-5 text-blood-400') ?><?= e($title) ?></h2>
    <p class="mt-2 text-bone/85"><?= e($text) ?></p>
  </section>
<?php endforeach ?>
</div>
<section class="kaart mt-5">
  <h2 class="kop kaart-kop">Wie de regels <b>breekt</b></h2>
  <ul class="grid gap-x-8 gap-y-5 p-5 sm:grid-cols-2">
<?php foreach ($steps as [$icon, $title, $text]): ?>
    <li class="flex items-start gap-3"><?= icon($icon, 'mt-0.5 size-5 text-gold') ?><span class="min-w-0"><b class="block text-white"><?= e($title) ?></b><span class="text-ash"><?= e($text) ?></span></span></li>
<?php endforeach ?>
  </ul>
</section>
<p class="mt-4 text-sm text-ash">De regels kunnen veranderen. De nieuwste versie staat altijd op deze pagina.</p>
<div class="mt-3 flex flex-wrap gap-2">
<?php if ($player !== null): ?>
  <a href="/meldpunt" class="knop"><?= icon('flag', 'size-4') ?> Een speler melden</a>
<?php endif ?>
  <a href="/contact" class="knop-zacht"><?= icon('mail', 'size-4') ?> Contact met de crew</a>
</div>
