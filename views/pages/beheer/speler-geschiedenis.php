<?php

/**
 * Wat een speler meemaakte.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var App\Game\Player $target
 * @var list<array> $events
 * @var array<string, list<array>> $logs
 */

use App\Game\Admin\LogBook;

?>
<?= partial('pages/beheer/deel-dossier', ['player' => $player, 'target' => $target]) ?>
<div class="grid grid-cols-[minmax(0,1fr)] gap-4 md:grid-cols-2">
  <section class="kaart overflow-hidden md:col-span-2">
    <h2 class="kop kaart-kop">Laatste <b>gebeurtenissen</b></h2>
<?php if ($events === []): ?>
    <p class="p-4 text-ash">Nog niets gebeurd.</p>
<?php endif ?>
    <ul>
<?php foreach ($events as $event): ?>
      <li class="rij flex items-start gap-3"><?= icon($event['icon'], 'mt-1 size-4 text-gold') ?><p class="min-w-0 flex-1 break-words"><?= e($event['message']) ?><span class="block text-sm text-ash"><?= day($event['created_at']) ?></span></p></li>
<?php endforeach ?>
    </ul>
  </section>
<?php foreach ($logs as $key => $rows): $book = LogBook::find($key); ?>
  <section class="kaart overflow-hidden">
    <div class="kaart-kop flex flex-wrap items-center justify-between gap-2"><h2><?= e($book->label) ?></h2><a href="/beheer/logboek/<?= e($key) ?>?dagen=0&amp;naam=<?= e(rawurlencode($target->name)) ?>" class="font-sans text-sm font-semibold text-gold hover:underline">Alles bekijken</a></div>
<?php if ($rows === []): ?>
    <p class="p-4 text-ash">Nog niets.</p>
<?php else: ?>
    <?= partial('pages/beheer/deel-logregels', ['rows' => $rows]) ?>
<?php endif ?>
  </section>
<?php endforeach ?>
</div>
