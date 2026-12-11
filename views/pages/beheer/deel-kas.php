<?php

/**
 * De kas van een bende of bedrijf aanvullen of verminderen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string $action
 * @var bool $hasCrystals
 * @var string $name
 * @var string $once
 */

?>
<form method="post" action="<?= e($action) ?>" class="kaart flex flex-col gap-3 p-5" data-zin="geld" data-naam="<?= e($name) ?>" data-confirm="Verander je de kas van <?= e($name) ?>?">
  <h2 class="kop text-xl">De <b>kas</b></h2>
  <?= csrf_field() ?><input type="hidden" name="once" value="<?= e($once) ?>">
  <?= partial('pages/beheer/deel-kant') ?>
  <div class="grid <?= $hasCrystals ? 'grid-cols-2' : '' ?> gap-3">
    <div><label class="veld-label" for="cash">Bedrag</label><input class="veld" id="cash" name="cash" inputmode="numeric" autocomplete="off" placeholder="0" value="<?= e(old('cash')) ?>"></div>
<?php if ($hasCrystals): ?>
    <div><label class="veld-label" for="crystals">Kristallen</label><input class="veld" id="crystals" name="crystals" inputmode="numeric" autocomplete="off" placeholder="0" value="<?= e(old('crystals')) ?>"></div>
<?php endif ?>
  </div>
  <div><label class="veld-label" for="reason-kas">Waarom</label><input class="veld" id="reason-kas" name="reason" required minlength="3" maxlength="150" value="<?= e(old('reason')) ?>" placeholder="Komt in het logboek te staan"></div>
  <button class="knop mt-auto">Bevestigen</button>
</form>
