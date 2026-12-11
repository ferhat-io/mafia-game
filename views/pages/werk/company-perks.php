<?php

/**
 * Bedrijfspunten inwisselen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Company|null $company
 */

use App\Game\Gains;

?>
<?= partial('partials/page-head', [
    'title' => 'Bedrijfspunten',
    'intro' => 'Elke nacht dat je in een bedrijf werkt, krijg je een punt. Hier wissel je ze in.',
    'image' => 'stad',
    'tiles' => [['Jouw punten', num($player->companyPoints), 'ticket'], ['Per nacht', '+' . num(config('werk.company.points')), 'moon']],
]) ?>
<?php if ($company !== null): ?><?= partial('pages/werk/deel-bedrijfstabs', ['company' => $company, 'player' => $player]) ?><?php endif ?>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
<?php foreach (config('werk.company.perks') as $key => $perk): ?>
  <section class="kaart flex flex-col overflow-hidden <?= $key === 'all' ? 'sm:col-span-2' : '' ?>">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon($perk['icon'], 'size-5 text-blood-400') ?><?= e($perk['name']) ?></h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="mb-4 text-bone/90">Je wint <b class="text-money"><?= e(Gains::text($perk['gains'])) ?></b>.</p>
<?php if ($company === null): ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Je werkt niet in een bedrijf</p>
<?php elseif ($player->companyPoints < $perk['cost']): ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Kost <?= num($perk['cost']) ?>, nog <?= num($perk['cost'] - $player->companyPoints) ?> punten</p>
<?php else: ?>
      <form method="post" action="/bedrijf/punten" class="mt-auto"><?= csrf_field() ?><input type="hidden" name="perk" value="<?= e($key) ?>"><button class="knop w-full">Inwisselen voor <?= num($perk['cost']) ?> punten</button></form>
<?php endif ?>
    </div>
  </section>
<?php endforeach ?>
</div>
