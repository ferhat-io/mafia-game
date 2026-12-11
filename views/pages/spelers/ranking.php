<?php

/**
 * Ranglijst van spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string   $list
 * @var string   $who   vip, gewoon of leeg
 * @var int|null $place eigen plaats
 * @var int      $total
 */

use App\Game\Ranking;

[, $icon, , $intro] = Ranking::LISTS[$list];
$path = $list === 'level' ? '/toplijst' : "/toplijst/{$list}";
?>
<?= partial('pages/spelers/parts/ranking-head', ['intro' => $intro, 'tiles' => [
    ['Jouw plaats', $place === null ? 'Niet in deze lijst' : num($place), 'medal'],
    ['Spelers in deze lijst', num($total), $icon],
]]) ?>
<section class="kaart overflow-hidden">
  <div class="kaart-kop flex flex-wrap items-center justify-between gap-x-5 gap-y-1">
    <h2 class="kop">De <b>top <?= (int) config('spelers.top_size') ?></b></h2>
    <nav class="flex gap-5 font-sans text-sm" aria-label="Wie telt mee">
<?php foreach (['' => 'Iedereen', 'vip' => 'VIP', 'gewoon' => 'Zonder VIP'] as $key => $text): ?>
      <a href="<?= $path . ($key === '' ? '' : "?wie={$key}") ?>" <?= $who === $key ? 'aria-current="true"' : '' ?> class="flex min-h-11 items-center <?= $who === $key ? 'font-semibold text-white underline decoration-blood-400 decoration-2 underline-offset-8' : 'text-ash hover:text-white' ?>"><?= $text ?></a>
<?php endforeach ?>
    </nav>
  </div>
<?php if ($rows === []): ?>
  <p class="px-5 py-8 text-center text-ash">Nog niemand in deze lijst.</p>
<?php else: ?>
  <ol>
<?php foreach ($rows as $i => $row): ?>
    <?= partial('pages/spelers/parts/player-row', ['row' => $row, 'place' => $i + 1, 'value' => Ranking::value($list, $row), 'mine' => (int) $row['id'] === $player->id]) ?>
<?php endforeach ?>
  </ol>
<?php endif ?>
</section>
<?php if ($place !== null && $place > count($rows)): ?>
<p class="kaart mt-5 px-5 py-4">Jij staat op plaats <b class="text-white"><?= num($place) ?></b>. <?= $list === 'level' ? 'Pleeg misdaden en win gevechten om te stijgen.' : 'Nog even doorbijten.' ?></p>
<?php endif ?>
