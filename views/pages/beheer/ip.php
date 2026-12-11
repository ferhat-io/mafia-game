<?php

/**
 * Spelers op hetzelfde IP-adres.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string $ip
 * @var list<array> $rows
 */

?>
<?= partial('partials/page-head', ['title' => 'IP-adres', 'intro' => 'Wie speelde ooit vanaf dit adres? Huisgenoten kunnen hetzelfde adres hebben, dus kijk eerst verder voor je straft.']) ?>
<form method="get" action="/beheer/ip" class="kaart mb-4 grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
  <div><label class="veld-label" for="ip">IP-adres</label><input class="veld" id="ip" name="ip" autocomplete="off" autocapitalize="off" value="<?= e($ip) ?>"></div>
  <button class="knop"><?= icon('search', 'size-4') ?> Zoeken</button>
</form>
<?php if ($rows !== []): ?>
<ul class="kaart overflow-hidden">
<?php foreach ($rows as $row): ?>
  <?= partial('pages/beheer/deel-speler', ['row' => $row]) ?>
<?php endforeach ?>
</ul>
<form method="post" action="/beheer/ip" class="kaart mt-4 grid gap-3 p-5 sm:grid-cols-2" data-confirm="Zet je iedereen met dit adres in de federale gevangenis?">
  <?= csrf_field() ?>
  <input type="hidden" name="ip" value="<?= e($ip) ?>">
  <h2 class="kop text-xl sm:col-span-2">Allemaal <b>straffen</b></h2>
  <p class="text-bone/85 sm:col-span-2">Iedereen hierboven gaat de federale gevangenis in, behalve wie bij de crew even hoog of hoger staat.</p>
  <?= partial('pages/beheer/deel-strafduur', ['forever' => false]) ?>
  <button class="knop sm:col-span-2"><?= icon('gavel', 'size-4') ?> Allemaal straffen</button>
</form>
<?php elseif ($ip !== ''): ?>
<?= partial('partials/empty', ['icon' => 'search', 'text' => 'Niemand speelde vanaf dit adres.']) ?>
<?php endif ?>
