<?php

/**
 * Alle oorlogen tussen bendes.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array>    $wars
 * @var App\Core\Pager $pager
 */

?>
<?= partial('partials/page-head', ['title' => 'Bendeoorlogen', 'intro' => 'Elk gewonnen gevecht tegen een vijandig lid verschuift ' . config('bendes.respect_per_win') . ' respect. Wie op 0 staat, valt uiteen.', 'image' => 'gangster', 'tiles' => [
    ['Oorlogen bezig', num($pager->total), 'swords'],
]]) ?>
<?= partial('pages/bendes/_tabs') ?>

<?php if ($wars === []): ?>
<?= partial('partials/empty', ['icon' => 'swords', 'text' => 'Het is rustig in de stad: geen enkele bende is in oorlog.', 'href' => '/bendes', 'label' => 'Bekijk de bendes']) ?>
<?php else: ?>
<div class="grid gap-4 md:grid-cols-2">
<?php foreach ($wars as $war): ?>
  <section class="kaart p-5">
    <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] gap-3 text-center">
<?php foreach (['attacker', 'defender'] as $i => $side): ?>
<?php if ($i === 1): ?>
      <p class="grid size-11 place-items-center rounded-full bg-blood-800"><?= icon('swords', 'size-5 text-white') ?></p>
<?php endif ?>
      <div class="flex min-w-0 flex-col">
        <h2 class="text-lg break-words"><a href="/bende/<?= $war["{$side}_id"] ?>" class="hover:underline"><?= e($war[$side]) ?></a></h2>
        <p class="mt-auto text-sm text-ash"><?= num($war["{$side}_respect"]) ?> respect</p>
        <p class="mt-2 text-2xl font-bold tabular-nums"><?= num($war["{$side}_wins"]) ?></p>
      </div>
<?php endforeach ?>
    </div>
    <p class="mt-3 text-center text-sm text-ash">Gewonnen gevechten sinds <?= day($war['started_at']) ?></p>
  </section>
<?php endforeach ?>
</div>
<?= $pager->links() ?>
<?php endif ?>
