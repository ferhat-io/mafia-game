<?php

/**
 * Spelers die door het beheer gestraft zijn.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Duration;

/** @var list<array{string, list<array>, string}> $lists */
?>
<?= partial('pages/straat/_tabs', ['group' => 'tralies']) ?>
<?= partial('partials/page-head', [
    'title' => 'Federale gevangenis',
    'intro' => 'Wie de regels van het spel breekt, komt hier terecht. Vrijkopen of bevrijden kan niet.',
    'image' => 'cel',
    'tiles' => [
        ['Opgesloten', num(count($lists[0][1])), 'gavel'],
        ['Met een verbod', num(count($lists[1][1]) + count($lists[2][1])), 'ban'],
    ],
]) ?>

<div class="grid items-start gap-5 md:grid-cols-3">
<?php foreach ($lists as [$label, $rows, $empty]): ?>
  <section class="kaart overflow-hidden md:h-full">
    <h2 class="kaart-kop"><?= e($label) ?></h2>
<?php if ($rows === []): ?>
    <p class="px-4 py-5 text-ash"><?= e($empty) ?></p>
<?php else: ?>
    <ul>
<?php foreach ($rows as $row): ?>
      <li class="rij"><?= player_link($row['username']) ?><span class="block text-sm text-ash">Nog <?= Duration::text(strtotime($row['until_at']) - time()) ?><?= $row['reason'] !== '' ? '. ' . e($row['reason']) : '' ?></span></li>
<?php endforeach ?>
    </ul>
<?php endif ?>
  </section>
<?php endforeach ?>
</div>
<p class="mt-4 text-sm text-ash">Niet eens met een straf? <a href="/contact" class="text-gold underline">Neem contact op</a> of lees <a href="/regels" class="text-gold underline">de regels</a> nog eens na.</p>
