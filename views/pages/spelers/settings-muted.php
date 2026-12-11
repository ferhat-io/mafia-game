<?php

/**
 * Gedempte spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array> $muted
 */

?>
<?= partial('partials/page-head', ['title' => 'Gedempte spelers', 'intro' => 'Van deze spelers krijg je geen meldingen meer: hun post telt niet als ongelezen. Zij merken er niets van.', 'image' => 'vastgoed', 'tiles' => [['Gedempt', num(count($muted)), 'bell-off']]]) ?>
<?= partial('pages/spelers/parts/tabs-settings') ?>
<section class="kaart mb-5 p-5">
  <h2 class="kop text-xl">Iemand <b>dempen</b></h2>
  <form method="post" action="/contacten/toevoegen" class="mt-4 grid gap-3 sm:grid-cols-[1fr_auto]">
    <?= csrf_field() ?>
    <input type="hidden" name="lijst" value="muted">
    <div><label class="veld-label" for="naam">Naam van de speler</label><input class="veld" id="naam" name="naam" required maxlength="20" autocomplete="off" autocapitalize="off" value="<?= e(old('naam')) ?>"></div>
    <button class="knop sm:self-end"><?= icon('bell-off', 'size-4') ?> Dempen</button>
  </form>
</section>
<?php if ($muted === []): ?>
<?= partial('partials/empty', ['icon' => 'bell', 'text' => 'Je hebt niemand gedempt. Wil je helemaal geen post van iemand? Zet hem dan op je zwarte lijst.', 'href' => '/contacten/zwarte-lijst', 'label' => 'Naar de zwarte lijst']) ?>
<?php else: ?>
<section class="kaart overflow-hidden">
  <ul>
<?php foreach ($muted as $row): ?>
    <li class="rij flex flex-wrap items-center gap-3">
      <img src="<?= e(avatar($row['avatar'])) ?>" alt="" class="size-12 rounded-full object-cover" loading="lazy">
      <div class="min-w-0 flex-1"><p class="truncate"><?= player_link($row['username']) ?></p><p class="text-sm text-ash">Level <?= num($row['level']) ?>, <?= e($row['city']) ?></p></div>
      <form method="post" action="/contacten/verwijderen" class="max-sm:w-full"><?= csrf_field() ?><input type="hidden" name="lijst" value="muted"><input type="hidden" name="naam" value="<?= e($row['username']) ?>"><button class="knop-zacht w-full"><?= icon('bell', 'size-4') ?> Niet meer dempen</button></form>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?php endif ?>
