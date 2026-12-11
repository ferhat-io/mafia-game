<?php

/**
 * Alle bedrijven, per soort.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array>            $types
 * @var int                    $typeId
 * @var list<App\Game\Company> $companies
 * @var App\Core\Pager         $pager
 * @var int                    $total
 */

?>
<?= partial('partials/page-head', [
    'title' => 'Bedrijven',
    'intro' => 'Zoek een baas die goed betaalt, of een kluis die slecht beveiligd is.',
    'image' => 'stad',
    'tiles' => [['Bedrijven', num($total), 'building-2'], ['Soorten', num(count($types)), 'store']],
]) ?>
<nav class="geen-balk -mx-4 mb-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:flex-wrap lg:px-0" aria-label="Soorten">
  <a href="/bedrijven" <?= $typeId === 0 ? 'aria-current="page"' : '' ?> class="tab">Alle</a>
<?php foreach ($types as $type): ?>
  <a href="/bedrijven?soort=<?= (int) $type['id'] ?>" <?= $typeId === (int) $type['id'] ? 'aria-current="page"' : '' ?> class="tab"><?= icon($type['icon'], 'size-4') ?><?= e($type['name']) ?></a>
<?php endforeach ?>
</nav>
<?php if ($companies === []): ?>
<?= partial('partials/empty', ['icon' => 'building-2', 'text' => 'Hier is nog geen enkel bedrijf. Wees de eerste.', 'href' => '/bedrijf/oprichten', 'label' => 'Bedrijf oprichten']) ?>
<?php else: ?>
<section class="kaart overflow-hidden">
  <ul>
<?php foreach ($companies as $company): $free = $company->spots - $company->staff; ?>
    <li class="rij p-0">
      <a href="/bedrijf/<?= $company->id ?>" class="flex items-center gap-4 px-4 py-3 hover:bg-white/5">
        <?= icon($company->icon, 'size-7 text-blood-400') ?>
        <span class="min-w-0 flex-1">
          <span class="flex flex-wrap items-center gap-x-3"><b class="text-white"><?= e($company->name) ?></b><?= partial('pages/werk/deel-sterren', ['stars' => $company->stars]) ?></span>
          <span class="block text-sm text-ash"><?= e($company->type) ?> van <?= e($company->director) ?></span>
          <span class="block text-sm <?= $company->isHiring && $free > 0 ? 'text-money' : 'text-ash' ?>"><?= !$company->isHiring ? 'Zoekt niemand' : ($free <= 0 ? 'Volzet' : ($free === 1 ? 'Nog 1 plaats vrij' : "Nog {$free} plaatsen vrij")) ?></span>
        </span>
        <?= icon('chevron-right', 'size-5 text-ash') ?>
      </a>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?= $pager->links() ?>
<div class="mt-4"><a href="/bedrijf/oprichten" class="knop w-full sm:w-auto">Zelf een bedrijf oprichten</a></div>
<?php endif ?>
