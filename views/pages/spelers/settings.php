<?php

/**
 * Instellingen van het profiel: foto, tekst en personage.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<?= partial('partials/page-head', ['title' => 'Instellingen', 'intro' => 'Zo zien andere spelers jou.', 'image' => 'vastgoed']) ?>
<?= partial('pages/spelers/parts/tabs-settings') ?>
<div class="grid gap-5 md:grid-cols-2">
  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Je <b>foto</b></h2>
    <div class="mt-4 flex items-center gap-4">
      <img src="<?= e(avatar($player->avatar)) ?>" alt="Je foto" id="foto-voorbeeld" class="size-28 shrink-0 rounded-ui border-2 border-blood-600 object-cover">
      <p class="text-ash">Een jpg, png of webp. We snijden er een vierkant uit het midden uit.</p>
    </div>
    <form method="post" action="/instellingen/foto" enctype="multipart/form-data" class="mt-4 grid gap-3">
      <?= csrf_field() ?>
      <div>
        <label class="veld-label" for="foto">Kies een foto</label>
        <input class="veld py-2 text-sm file:mr-3 file:rounded-ui file:border-0 file:bg-coal-700 file:px-3 file:py-1 file:text-bone" id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" required data-foto="foto-voorbeeld">
      </div>
      <button class="knop"><?= icon('image-up', 'size-4') ?> Foto bewaren</button>
    </form>
<?php if ($player->avatar !== null): ?>
    <form method="post" action="/instellingen/foto/wissen" class="mt-2" data-confirm="Haal je je foto weg? Je krijgt dan weer de standaardfoto."><?= csrf_field() ?><button class="knop-zacht w-full"><?= icon('trash-2', 'size-4') ?> Foto weghalen</button></form>
<?php endif ?>
  </section>

  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Over <b>jou</b></h2>
    <p class="mt-1 text-ash">Deze tekst staat bovenaan je profiel.</p>
    <form method="post" action="/instellingen/bio" class="mt-4 flex flex-1 flex-col gap-3">
      <?= csrf_field() ?>
      <label class="sr-only" for="bio">Tekst op je profiel</label>
      <textarea class="veld flex-1 py-2" id="bio" name="bio" rows="5" maxlength="<?= (int) config('spelers.bio_max') ?>" placeholder="Waarom moeten ze bang zijn van jou?"><?= e(old('bio') !== '' ? old('bio') : $bio) ?></textarea>
      <button class="knop"><?= icon('save', 'size-4') ?> Tekst bewaren</button>
    </form>
  </section>

  <section class="kaart p-5 md:col-span-2">
    <h2 class="kop text-xl">Je <b>personage</b></h2>
    <p class="mt-1 text-ash">Je speelt nu als <?= $player->gender === 'female' ? 'vrouw' : 'man' ?>.</p>
    <form method="post" action="/instellingen/personage" class="mt-4">
      <?= csrf_field() ?>
      <input type="hidden" name="personage" value="<?= $player->gender === 'female' ? 'male' : 'female' ?>">
      <button class="knop-zacht max-sm:w-full"><?= icon('venus-and-mars', 'size-4') ?> <?= $player->gender === 'female' ? 'Verder als man' : 'Verder als vrouw' ?></button>
    </form>
  </section>
</div>
<script type="module" src="<?= asset('js/spelers.js') ?>"></script>
