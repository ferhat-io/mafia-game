<?php

/**
 * Een onderwerp uit de handleiding, met de inhoud ernaast.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player|null $player
 * @var array                $topic
 * @var array|null           $next
 */

use App\Game\{Guide, Markup};

?>
<?= partial('partials/page-head', ['title' => $topic['title'], 'intro' => $topic['summary'], 'image' => 'stad']) ?>
<div class="mb-4 flex flex-wrap gap-2">
  <a href="/hulp" class="knop-zacht"><?= icon('arrow-left', 'size-4') ?> Alle onderwerpen</a>
</div>
<div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_15rem]">
  <div class="flex min-w-0 flex-col gap-4">
    <article class="kaart grid flex-1 content-start gap-6 p-5 sm:p-6">
<?php foreach ($topic['parts'] as $heading => $text): ?>
      <section>
        <h2 class="text-xl font-semibold"><?= e($heading) ?></h2>
        <div class="opmaak mt-2 max-w-prose space-y-3 text-base text-bone/90"><?= Markup::html($text) ?></div>
      </section>
<?php endforeach ?>
    </article>
  </div>
  <nav class="kaart py-2 max-md:hidden" aria-label="<?= e($topic['group']) ?>">
    <p class="px-4 py-2 font-serif text-lg font-semibold"><?= e($topic['group']) ?></p>
<?php foreach (Guide::groups()[$topic['group']] as $item): $on = $item['slug'] === $topic['slug']; ?>
    <a href="/hulp/<?= e($item['slug']) ?>" <?= $on ? 'aria-current="page"' : '' ?> class="flex min-h-11 items-center border-l-4 px-4 py-1.5 <?= $on ? 'border-blood-400 bg-blood-900 text-white' : 'border-transparent text-ash hover:bg-white/5 hover:text-white' ?>"><?= e($item['title']) ?></a>
<?php endforeach ?>
  </nav>
</div>
<div class="mt-4 flex flex-wrap gap-2">
<?php if ($player !== null && $topic['link'] !== null): ?>
  <a href="<?= e($topic['link'][1]) ?>" class="knop"><?= e($topic['link'][0]) ?></a>
<?php elseif ($player === null): ?>
  <a href="/?meedoen" class="knop"><?= icon('play', 'size-4') ?> Speel gratis</a>
<?php endif ?>
<?php if ($next !== null): ?>
  <a href="/hulp/<?= e($next['slug']) ?>" class="knop-zacht max-sm:whitespace-normal">Volgende: <?= e($next['title']) ?> <?= icon('chevron-right', 'size-4') ?></a>
<?php endif ?>
</div>
