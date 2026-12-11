<?php

/**
 * Een advertentie in de krant plaatsen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var string|null     $locked
 */

$price = (int) config('gemeenschap.ad_price');
$days = (int) config('gemeenschap.ad_days');
?>
<?= partial('partials/page-head', [
    'title' => 'Adverteren',
    'intro' => 'Zoek leden voor je bende, verkoop je wapens of daag iemand uit. Elke speler die de krant leest, ziet je advertentie.',
    'image' => 'krant',
    'tiles' => [['Prijs', cash($price), 'banknote'], ['Blijft staan', "{$days} dagen", 'calendar']],
]) ?>
<form method="post" action="/krant/adverteren" class="kaart grid gap-4 p-5" data-confirm="Plaats je deze advertentie voor <?= cash($price) ?>?">
  <?= csrf_field() ?>
  <div>
    <label class="veld-label" for="title">Titel</label>
    <input class="veld" id="title" name="title" required minlength="3" maxlength="60" value="<?= e(old('title')) ?>">
  </div>
  <div>
    <label class="veld-label" for="body">Tekst</label>
    <textarea class="veld py-2.5" id="body" name="body" rows="5" required minlength="5" maxlength="400"><?= e(old('body')) ?></textarea>
    <p class="mt-1 text-sm text-ash">Gewone tekst, tot 400 tekens. Reclame voor andere spellen halen we weg, en dan ben je je geld kwijt.</p>
  </div>
  <div class="flex flex-wrap gap-2">
<?php if ($locked === null): ?>
    <button class="knop"><?= icon('megaphone', 'size-4') ?> Plaatsen voor <?= cash($price) ?></button>
<?php else: ?>
    <p class="knop-slot"><?= icon('lock', 'size-4') ?><?= e($locked) ?></p>
<?php endif ?>
    <a href="/krant" class="knop-zacht">Terug naar de krant</a>
  </div>
</form>
