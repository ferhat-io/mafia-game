<?php

/**
 * Spelers zoeken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\PlayerSearch $search
 */

use App\Game\PlayerSearch;

$query = $search->query();
$extra = $search->extraFilters();
?>
<?= partial('partials/page-head', [
    'title' => 'Spelers',
    'intro' => 'Zoek een speler om aan te vallen, te schrijven of mee samen te werken.',
    'image' => 'stad',
    'tiles' => [['Spelers', num($total), 'users'], ['Nu online', num($online), 'wifi']],
]) ?>
<?= partial('pages/spelers/parts/tabs-players') ?>

<section class="kaart mb-5 p-5">
  <form method="get" action="/spelers" class="grid gap-3">
    <div class="grid gap-3 sm:grid-cols-[1fr_auto]">
      <div>
        <label class="veld-label" for="naam">Naam</label>
        <input class="veld" id="naam" name="naam" maxlength="20" autocomplete="off" autocapitalize="off" value="<?= e($search->name) ?>" placeholder="Of een stuk ervan">
      </div>
      <button class="knop sm:self-end"><?= icon('search', 'size-4') ?> Zoeken</button>
    </div>
    <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="online" value="1" class="size-5 scheme-dark accent-blood-500" <?= $search->online ? 'checked' : '' ?>> Alleen wie nu online is</label>
    <details class="[&:not([open])>div]:hidden" <?= $extra > 0 ? 'open' : '' ?>>
      <summary class="inline-flex min-h-11 list-none items-center gap-2 font-semibold text-ash hover:text-white [&::-webkit-details-marker]:hidden"><?= icon('sliders-horizontal', 'size-4') ?> Meer filters<?= $extra > 0 ? " ({$extra})" : '' ?></summary>
      <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
        <div><label class="veld-label" for="van">Level vanaf</label><input class="veld" id="van" name="van" type="number" inputmode="numeric" min="1" value="<?= $search->levelMin ?: '' ?>"></div>
        <div><label class="veld-label" for="tot">Level tot</label><input class="veld" id="tot" name="tot" type="number" inputmode="numeric" min="1" value="<?= $search->levelMax ?: '' ?>"></div>
        <div class="max-sm:col-span-2"><label class="veld-label" for="geld">Minstens zoveel geld</label><input class="veld" id="geld" name="geld" inputmode="numeric" value="<?= $search->cashMin > 0 ? num($search->cashMin) : '' ?>"></div>
        <div><label class="veld-label" for="dagen">Dagen vanaf</label><input class="veld" id="dagen" name="dagen" type="number" inputmode="numeric" min="0" value="<?= $search->daysMin ?: '' ?>"></div>
        <div><label class="veld-label" for="dagentot">Dagen tot</label><input class="veld" id="dagentot" name="dagentot" type="number" inputmode="numeric" min="0" value="<?= $search->daysMax ?: '' ?>"></div>
        <div class="max-sm:col-span-2"><label class="veld-label" for="stad">Stad</label>
          <select class="veld" id="stad" name="stad">
            <option value="">Alle steden</option>
<?php foreach ($cities as $city): ?>
            <option value="<?= (int) $city['id'] ?>" <?= $search->cityId === (int) $city['id'] ? 'selected' : '' ?>><?= e($city['name']) ?></option>
<?php endforeach ?>
          </select>
        </div>
        <div class="col-span-2 sm:col-span-3"><label class="veld-label" for="sorteer">Sorteer op</label>
          <select class="veld" id="sorteer" name="sorteer">
<?php foreach (PlayerSearch::SORTS as $key => [$label]): ?>
            <option value="<?= $key ?>" <?= $search->sort === $key ? 'selected' : '' ?>><?= $label ?></option>
<?php endforeach ?>
          </select>
        </div>
      </div>
    </details>
  </form>
</section>

<div class="mb-4 flex flex-wrap items-center gap-2">
  <p class="mr-auto max-sm:w-full"><b><?= num($pager->total) ?></b> <?= $pager->total === 1 ? 'speler' : 'spelers' ?> gevonden<?= $isSaved ? ' met je bewaarde zoekopdracht' : '' ?></p>
<?php if ($query !== [] && !$isSaved): ?>
  <form method="post" action="/spelers/bewaren"><?= csrf_field() ?><?php foreach ($query as $key => $value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach ?><button class="knop-zacht"><?= icon('save', 'size-4') ?> Zoekopdracht bewaren</button></form>
<?php endif ?>
<?php if ($hasSaved): ?>
  <form method="post" action="/spelers/vergeten"><?= csrf_field() ?><button class="knop-zacht"><?= icon('trash-2', 'size-4') ?> Bewaarde wissen</button></form>
<?php endif ?>
</div>

<?php if ($rows === []): ?>
<?= partial('partials/empty', ['icon' => 'search', 'text' => 'Niemand gevonden. Probeer een ander stuk van de naam of minder filters.', 'href' => '/spelers?naam=', 'label' => 'Toon alle spelers']) ?>
<?php else: ?>
<section class="kaart overflow-hidden">
  <ul>
<?php foreach ($rows as $row): ?>
    <?= partial('pages/spelers/parts/player-row', ['row' => $row, 'mine' => (int) $row['id'] === $player->id]) ?>
<?php endforeach ?>
  </ul>
</section>
<?= $pager->links() ?>
<?php endif ?>
