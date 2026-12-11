<?php

/**
 * Een eigen winkel openen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Trade;

$short = Trade::short($player, $price);
$size = (int) config('voorwerpen.player_shop.start_size');
?>
<?= partial('partials/page-head', [
    'title' => 'Een winkel openen',
    'intro' => 'Verkoop je spullen aan andere spelers, ook als je niet online bent. Het geld komt in de kas van je winkel.',
    'image' => 'stad',
    'tiles' => [['Openen kost nu', cash($price)], ['Plaats bij de start', num($size) . ' stuks', 'package']],
]) ?>
<form method="post" action="/mijn-winkel/openen" class="kaart grid gap-4 p-5" data-confirm="Open je een winkel voor <?= cash($price) ?>?">
  <?= csrf_field() ?>
  <div>
    <label class="veld-label" for="name">Naam van je winkel</label>
    <input class="veld" id="name" name="name" required minlength="3" maxlength="40" value="<?= e(old('name')) ?>" placeholder="Bij Luigi">
  </div>
  <div>
    <label class="veld-label" for="description">Wat verkoop je?</label>
    <textarea class="veld min-h-24 py-2" id="description" name="description" maxlength="255" rows="3" placeholder="Eerlijke wapens voor oneerlijke mensen."><?= e(old('description')) ?></textarea>
  </div>
  <?= partial('pages/voorwerpen/deel-uithangbord', ['picked' => old('sign') ?: 'wapens']) ?>
<?php if ($short !== null): ?>
  <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= e($short) ?></p>
<?php else: ?>
  <button class="knop">Openen voor <?= cash($price) ?></button>
<?php endif ?>
</form>
