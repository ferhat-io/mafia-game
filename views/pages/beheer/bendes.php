<?php

/**
 * Alle bendes.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<App\Game\Gang> $gangs
 * @var App\Core\Pager $pager
 * @var string $search
 */

?>
<?= partial('partials/page-head', ['title' => 'Bendes', 'intro' => 'Bekijk een bende, vul de kas aan of pas de gegevens aan.']) ?>
<form method="get" action="/beheer/bendes" class="kaart mb-4 grid grid-cols-[minmax(0,1fr)_auto] gap-2 p-4">
  <label class="sr-only" for="naam">Naam van de bende</label><input class="veld" id="naam" name="naam" autocomplete="off" value="<?= e($search) ?>" placeholder="Naam van de bende">
  <button class="knop" aria-label="Zoeken"><?= icon('search', 'size-4') ?></button>
</form>
<?php if ($gangs === []): ?>
<?= partial('partials/empty', ['icon' => 'users', 'text' => $search === '' ? 'Er zijn nog geen bendes.' : 'Geen bende met die naam.']) ?>
<?php else: ?>
<ul class="kaart overflow-hidden">
<?php foreach ($gangs as $gang): ?>
  <li class="border-b border-coal-700 last:border-0"><a href="/beheer/bende/<?= $gang->id ?>" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5"><?= icon('users', 'size-5 text-blood-400') ?><span class="min-w-0 flex-1"><b class="block break-words text-white"><?= e($gang->title()) ?></b><span class="block text-sm text-ash"><?= e($gang->leader ?? 'Geen leider') ?>, <?= num($gang->size) ?> van <?= num($gang->capacity) ?> leden, <?= num($gang->respect) ?> respect, <?= cash($gang->cash) ?></span></span><?= icon('chevron-right', 'size-5 text-ash') ?></a></li>
<?php endforeach ?>
</ul>
<?= $pager->links() ?>
<?php endif ?>
