<?php

/**
 * Nieuw bericht aan een speler.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string      $to    naam van de ontvanger
 * @var string|null $lock  waarom het niet kan
 * @var list<string> $names namen uit contacten en vrienden
 */

?>
<?= partial('partials/page-head', ['title' => 'Nieuw bericht', 'intro' => 'Alleen jij en de ontvanger kunnen dit lezen. Adressen worden vanzelf klikbaar.', 'image' => 'krant']) ?>
<?= partial('pages/spelers/parts/tabs-mail') ?>
<section class="kaart p-5">
<?php if ($lock !== null): ?>
  <p class="knop-slot mb-4 w-full"><?= icon('lock', 'size-4') ?><?= e($lock) ?></p>
<?php endif ?>
  <form method="post" action="/postvak/nieuw" class="grid gap-4">
    <?= csrf_field() ?>
    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="veld-label" for="aan">Aan</label>
        <input class="veld" id="aan" name="aan" required maxlength="20" list="namen" autocomplete="off" autocapitalize="off" value="<?= e($to) ?>" placeholder="Naam van de speler">
        <datalist id="namen">
<?php foreach ($names as $name): ?>
          <option value="<?= e($name) ?>"></option>
<?php endforeach ?>
        </datalist>
      </div>
      <div>
        <label class="veld-label" for="onderwerp">Onderwerp <span class="font-normal text-ash">(mag leeg)</span></label>
        <input class="veld" id="onderwerp" name="onderwerp" maxlength="<?= (int) config('spelers.message.subject_max') ?>" value="<?= e(old('onderwerp')) ?>">
      </div>
    </div>
    <div>
      <label class="veld-label" for="bericht">Bericht</label>
      <textarea class="veld py-2" id="bericht" name="bericht" rows="8" required maxlength="<?= (int) config('spelers.message.body_max') ?>"><?= e(old('bericht')) ?></textarea>
    </div>
    <button class="knop sm:justify-self-start"><?= icon('send', 'size-4') ?> Versturen</button>
  </form>
</section>
