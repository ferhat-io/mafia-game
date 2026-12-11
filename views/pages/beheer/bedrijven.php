<?php

/**
 * Alle bedrijven.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<App\Game\Company> $companies
 * @var App\Core\Pager $pager
 */

?>
<?= partial('partials/page-head', ['title' => 'Bedrijven', 'intro' => 'De bedrijven van spelers, met de bekendste bovenaan.']) ?>
<?php if ($companies === []): ?>
<?= partial('partials/empty', ['icon' => 'building-2', 'text' => 'Er zijn nog geen bedrijven.']) ?>
<?php else: ?>
<ul class="kaart overflow-hidden">
<?php foreach ($companies as $company): ?>
  <li class="border-b border-coal-700 last:border-0"><a href="/beheer/bedrijf/<?= $company->id ?>" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5"><?= icon($company->icon, 'size-5 text-blood-400') ?><span class="min-w-0 flex-1"><b class="block break-words text-white"><?= e($company->name) ?></b><span class="block text-sm text-ash"><?= e($company->type) ?> van <?= e($company->director) ?>, <?= num($company->staff) ?> van <?= num($company->spots) ?> plaatsen, kas <?= cash($company->cash) ?></span></span><?= icon('chevron-right', 'size-5 text-ash') ?></a></li>
<?php endforeach ?>
</ul>
<?= $pager->links() ?>
<?php endif ?>
