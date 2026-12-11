<?php

/**
 * Alle bendes in de stad, met het meeste respect eerst.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player     $player
 * @var list<App\Game\Gang> $gangs
 * @var list<int>           $applied
 * @var string|null         $own naam van de eigen bende
 * @var string              $search
 * @var App\Core\Pager      $pager
 */

?>
<?= partial('partials/page-head', ['title' => 'Alle bendes', 'intro' => 'Wie in de stad het meeste respect heeft, staat bovenaan.', 'image' => 'gangster', 'tiles' => [
    ['Bendes' . ($search === '' ? '' : ' gevonden'), num($pager->total), 'flag'],
    ['Jouw bende', $own ?? 'Geen', 'users'],
]]) ?>
<?= partial('pages/bendes/_tabs') ?>

<form method="get" action="/bendes" class="mb-4 grid grid-cols-[minmax(0,1fr)_auto] gap-2 sm:max-w-md">
  <label class="sr-only" for="zoek">Zoek een bende</label>
  <input class="veld" id="zoek" name="zoek" value="<?= e($search) ?>" placeholder="Zoek op naam of teken">
  <button class="knop-zacht"><?= icon('search') ?><span class="max-sm:sr-only">Zoeken</span></button>
</form>

<?php if ($gangs === []): ?>
<?= $search !== ''
    ? partial('partials/empty', ['icon' => 'search', 'text' => "Geen bende gevonden met \"{$search}\" in de naam.", 'href' => '/bendes', 'label' => 'Toon alle bendes'])
    : partial('partials/empty', ['icon' => 'flag', 'text' => 'Er is nog geen enkele bende in de stad. Jij kan de eerste zijn.', 'href' => '/bende', 'label' => 'Bende oprichten']) ?>
<?php else: ?>
<ol class="kaart">
<?php foreach ($gangs as $i => $gang): $mine = $gang->id === $player->gangId; ?>
  <li class="rij <?= $mine ? 'bg-blood-900' : '' ?>">
    <a href="/bende/<?= $gang->id ?>" class="group grid gap-x-6 gap-y-2 md:grid-cols-[minmax(0,1fr)_21rem] md:items-center">
      <span class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-ui bg-black/50 font-bold text-ash tabular-nums"><?= $pager->offset + $i + 1 ?></span>
        <span class="min-w-0"><b class="block font-serif text-lg leading-snug break-words group-hover:underline"><?= e($gang->title()) ?></b><span class="block text-sm text-ash"><?= $gang->leader === null ? 'Zonder leider' : 'Leider ' . e($gang->leader) ?><?= $mine ? ', jouw bende' : (in_array($gang->id, $applied, true) ? ', sollicitatie loopt' : '') ?></span></span>
      </span>
      <dl class="grid grid-cols-3 gap-2 text-center">
        <div class="flex flex-col-reverse"><dt class="text-sm text-ash">Respect</dt><dd class="font-bold tabular-nums"><?= num($gang->respect) ?></dd></div>
        <div class="flex flex-col-reverse"><dt class="text-sm text-ash">Leden</dt><dd class="font-bold tabular-nums"><?= $gang->size ?> / <?= $gang->capacity ?></dd></div>
        <div class="flex flex-col-reverse"><dt class="text-sm text-ash">Oorlogen</dt><dd class="font-bold tabular-nums <?= $gang->wars > 0 ? 'text-blood-400' : '' ?>"><?= $gang->wars ?></dd></div>
      </dl>
    </a>
  </li>
<?php endforeach ?>
</ol>
<?= $pager->links() ?>
<?php endif ?>
