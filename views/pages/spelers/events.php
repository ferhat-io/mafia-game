<?php

/**
 * Gebeurtenissen per dag.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array<string, list<array>> $days
 * @var list<string>               $names spelersnamen in de teksten
 */

$pattern = $names === [] ? null : '/(?<![A-Za-z0-9_&-])(' . implode('|', array_map(static fn (string $n): string => preg_quote($n, '/'), $names)) . ')(?![A-Za-z0-9_-])/';
?>
<?= partial('partials/page-head', [
    'title' => 'Gebeurtenissen',
    'intro' => 'Alles wat jou overkwam: gevechten, geld dat binnenkwam en nieuws van je bende.',
    'image' => 'straat',
    'tiles' => [['Nieuw', num($unread), 'bell'], ['In totaal', num($pager->total), 'history']],
]) ?>
<?php if ($days === []): ?>
<?= partial('partials/empty', ['icon' => 'bell', 'text' => 'Nog niets gebeurd. Ga de straat op, dan verandert dat snel.', 'href' => '/misdaden', 'label' => 'Naar de misdaden']) ?>
<?php else: ?>
<div class="grid gap-5">
<?php foreach ($days as $label => $events): ?>
  <section class="kaart overflow-hidden">
    <h2 class="kaart-kop"><?= e($label) ?></h2>
    <ul>
<?php foreach ($events as $event): ?>
      <li class="rij flex items-start gap-3 <?= $event['read_at'] === null ? 'bg-blood-900' : '' ?>">
        <?= icon($event['icon'], 'mt-0.5 size-5 text-gold') ?>
        <div class="min-w-0 flex-1">
          <p class="break-words"><?= $pattern === null ? e($event['message']) : preg_replace_callback($pattern, static fn (array $m): string => player_link($m[1]), e($event['message'])) ?></p>
          <div class="flex flex-wrap items-center gap-x-5 text-sm text-ash">
            <span><?= date('H:i', strtotime($event['created_at'])) ?><?= $event['read_at'] === null ? ', <b class="text-gold">nieuw</b>' : '' ?></span>
            <form method="post" action="/gebeurtenissen/<?= (int) $event['id'] ?>/wissen"><?= csrf_field() ?><input type="hidden" name="p" value="<?= $pager->page ?>"><button class="inline-flex min-h-11 items-center gap-1.5 hover:text-white hover:underline"><?= icon('trash-2', 'size-4') ?> Wissen</button></form>
          </div>
        </div>
      </li>
<?php endforeach ?>
    </ul>
  </section>
<?php endforeach ?>
</div>
<?= $pager->links() ?>
<form method="post" action="/gebeurtenissen/wissen" class="mt-4" data-confirm="Wis je al je <?= num($pager->total) ?> gebeurtenissen? Dat kan je niet terugdraaien."><?= csrf_field() ?><button class="knop-zacht max-sm:w-full"><?= icon('trash-2', 'size-4') ?> Alles wissen</button></form>
<?php endif ?>
