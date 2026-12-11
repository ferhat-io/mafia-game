<?php

/**
 * Stemmen op toplijsten voor een beloning.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<App\Game\VoteSite> $sites
 * @var list<string>            $claimed
 */

$left = count(array_filter($sites, static fn (App\Game\VoteSite $s): bool => !in_array($s->key, $claimed, true)));
?>
<?= partial('partials/page-head', [
    'title' => 'Stemmen',
    'intro' => 'Stem op ons spel en krijg elke dag een beloning per site.',
    'image' => 'stad',
    'tiles' => [['Stemsites', num(count($sites)), 'vote'], ['Vandaag nog te doen', num($left), 'gift']],
]) ?>
<?php if ($sites === []): ?>
<?= partial('partials/empty', ['icon' => 'vote', 'text' => 'Er zijn nu geen stemsites. Zodra er een is, kan je hier elke dag een beloning ophalen.', 'href' => '/', 'label' => 'Terug naar de stad']) ?>
<?php endif ?>
<div class="grid gap-4 sm:grid-cols-2">
<?php foreach ($sites as $site): ?>
  <section class="kaart flex flex-col p-5">
    <h2 class="text-xl font-semibold"><?= e($site->name) ?></h2>
    <p class="mt-1 mb-4 flex items-center gap-2"><?= icon('gift', 'size-4 text-gold') ?><?= e($site->rewardText()) ?></p>
<?php if (in_array($site->key, $claimed, true)): ?>
    <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Morgen opnieuw</p>
<?php else: ?>
    <form method="post" action="/stemmen/<?= e(rawurlencode($site->key)) ?>" class="mt-auto"><?= csrf_field() ?><button class="knop w-full"><?= icon('external-link', 'size-4') ?> Stemmen</button></form>
<?php endif ?>
  </section>
<?php endforeach ?>
</div>
