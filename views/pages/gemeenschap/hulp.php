<?php

/**
 * Handleiding: zoeken en alle onderwerpen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string      $query
 * @var list<array> $found
 */

use App\Game\Guide;

?>
<?= partial('partials/page-head', [
    'title' => 'Hulp',
    'intro' => 'Hoe alles werkt in de stad. Zoek een woord of kies hieronder een onderwerp.',
    'image' => 'stad',
]) ?>
<form method="get" action="/hulp" class="mb-5 grid grid-cols-[minmax(0,1fr)_auto] gap-2" role="search">
  <label class="sr-only" for="zoek">Zoeken in de handleiding</label>
  <input class="veld" id="zoek" name="zoek" type="search" maxlength="60" placeholder="Zoek een woord" value="<?= e($query) ?>">
  <button class="knop"><?= icon('search', 'size-4') ?> Zoeken</button>
</form>
<?php if ($query !== ''): ?>
<div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2">
  <h2 class="text-xl font-semibold"><?= count($found) === 1 ? '1 onderwerp' : num(count($found)) . ' onderwerpen' ?> met "<?= e($query) ?>"</h2>
  <a href="/hulp" class="knop-zacht"><?= icon('arrow-left', 'size-4') ?> Alles tonen</a>
</div>
<?php if ($found === []): ?>
<?= partial('partials/empty', ['icon' => 'search', 'text' => 'Niets gevonden. Probeer een ander woord, of vraag het de crew.', 'href' => '/contact', 'label' => 'Contact']) ?>
<?php else: ?>
<ul class="kaart">
<?php foreach ($found as $topic): ?>
  <li class="border-b border-coal-700 last:border-0">
    <a href="/hulp/<?= e($topic['slug']) ?>" class="flex items-start gap-4 px-4 py-3.5 hover:bg-white/5">
      <?= icon($topic['icon'], 'mt-1 size-5 text-blood-400') ?>
      <span class="min-w-0"><b class="block text-white"><?= e($topic['title']) ?></b><span class="block text-ash"><?= e($topic['snippet']) ?></span></span>
    </a>
  </li>
<?php endforeach ?>
</ul>
<?php endif ?>
<?php else: ?>
<div class="grid gap-5">
<?php foreach (Guide::groups() as $group => $topics): ?>
  <section>
    <h2 class="mb-3 text-xl font-semibold"><?= e($group) ?></h2>
    <div class="grid gap-3 sm:grid-cols-2">
<?php foreach ($topics as $topic): ?>
      <a href="/hulp/<?= e($topic['slug']) ?>" class="kaart flex items-start gap-4 p-4 transition hover:border-blood-500 sm:last:odd:col-span-2">
        <?= icon($topic['icon'], 'mt-0.5 size-6 text-blood-400') ?>
        <span class="min-w-0"><b class="block text-white"><?= e($topic['title']) ?></b><span class="block text-ash"><?= e($topic['summary']) ?></span></span>
      </a>
<?php endforeach ?>
    </div>
  </section>
<?php endforeach ?>
</div>
<?php endif ?>
