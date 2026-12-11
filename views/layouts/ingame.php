<?php

/**
 * Spellayout met vaste meters boven, iconenbalk links en nieuws rechts.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Core\View;
use App\Game\World;

$rail = [['Home', 'house', '/'], ['Misdaden', 'skull', '/misdaden'], ['Trainen', 'dumbbell', '/sportschool'], ['Stad', 'map', '/stad'], ['Baan', 'briefcase', '/baan'], ['Bende', 'users', '/bende'], ['Post', 'mail', '/postvak'], ['Meldingen', 'bell', '/gebeurtenissen']];
$badges = App\Game\Badges::for($player);
$news = array_sum($badges);
$meters = array_slice($player->meters, 0, 4);
?>
<div class="min-h-dvh lg:pl-24">
  <header class="sticky top-(--kop) z-30 border-b border-blood-700 bg-gradient-to-b from-blood-900 to-black">
    <div class="flex flex-wrap items-center gap-x-6 gap-y-2.5 px-4 py-2.5 lg:flex-nowrap lg:px-6 lg:py-3">
      <a href="/" class="flex min-w-0 items-center gap-3">
        <span class="ring-kans size-12" style="--p:<?= min(100, round($player->xp / $player->xpNeeded * 100)) ?>;--kleur:var(--color-gold)"><img src="<?= e(avatar($player->avatar)) ?>" alt="" class="size-10 rounded-full"></span>
        <span class="min-w-0"><b class="block truncate leading-tight"><?= e($player->name) ?></b><span class="text-sm text-gold">Level <?= $player->level ?></span></span>
      </a>
      <div class="ml-auto flex flex-col items-end leading-tight lg:order-3 lg:ml-0">
        <b class="text-lg text-money tabular-nums"><?= cash($player->cash) ?></b>
        <span class="flex items-center gap-1 text-sm text-ash tabular-nums"><?= icon('gem', 'size-3.5 text-will') ?><?= num($player->crystals) ?></span>
      </div>
      <dl class="grid w-full grid-cols-4 gap-3 lg:order-2 lg:mx-auto lg:max-w-3xl lg:gap-6">
<?php foreach ($meters as $label => [$now, $max, $icon, $color]): ?>
        <div>
          <div class="mb-1 flex items-center justify-between gap-1 text-xs sm:text-sm"><dt class="flex items-center gap-1.5"><?= icon($icon, "size-4 text-{$color}") ?><span class="max-sm:sr-only"><?= $label ?></span></dt><dd class="font-semibold tabular-nums"><?= num($now) ?><span class="text-ash max-sm:hidden"> / <?= num($max) ?></span></dd></div>
          <div class="blokjes h-2.5 bg-white/12"><i class="block h-full bg-<?= $color ?>" style="width:<?= $max ? round($now / $max * 100) : 0 ?>%"></i></div>
        </div>
<?php endforeach ?>
      </dl>
    </div>
  </header>

  <nav class="fixed top-(--kop) bottom-0 left-0 z-40 hidden w-24 flex-col gap-1 overflow-y-auto border-r border-blood-700 bg-coal-900 p-2 lg:flex" aria-label="Hoofdmenu">
<?php foreach ($rail as [$label, $icon, $href]): $on = $href === View::path(); ?>
    <a href="<?= $href ?>" <?= $on ? 'aria-current="page"' : '' ?> class="relative flex flex-col items-center gap-1 rounded-ui py-2.5 text-sm font-semibold <?= $on ? 'bg-blood-700 text-white' : 'text-ash hover:bg-white/5 hover:text-white' ?>"><?= icon($icon, 'size-6') ?><?= $label ?><?= ($badges[$href] ?? 0) > 0 ? '<span class="stip top-1 right-3">' . num($badges[$href]) . '</span>' : '' ?></a>
<?php endforeach ?>
    <button type="button" data-open="menu" class="mt-auto flex flex-col items-center gap-1 rounded-ui py-2.5 text-sm font-semibold text-ash hover:bg-white/5 hover:text-white"><?= icon('layout-grid', 'size-6') ?>Alles</button>
  </nav>

  <div class="rook">
    <div class="mx-auto grid max-w-[1500px] gap-5 px-4 py-5 pb-28 lg:px-6 lg:pb-8 xl:grid-cols-[minmax(0,1fr)_300px]">
      <main class="min-w-0">
        <?= partial('partials/flash', ['flash' => $flash]) ?>
        <?= partial('partials/status', ['player' => $player]) ?>
        <?= $body ?>
      </main>
      <aside class="hidden content-start gap-5 xl:grid">
        <section class="kaart overflow-hidden">
          <h2 class="kop border-b border-coal-700 px-4 py-3 text-xl">Nu in de <b>stad</b></h2>
          <ul>
<?php foreach (World::news() as $item): ?>
            <li class="border-b border-coal-700 px-4 py-2.5 text-ash last:border-0"><?= news_line($item) ?><span class="block text-sm"><?= ago($item['created_at']) ?></span></li>
<?php endforeach ?>
          </ul>
        </section>
        <section class="kaart overflow-hidden">
          <h2 class="kop border-b border-coal-700 px-4 py-3 text-xl">De <b>top</b></h2>
          <ol>
<?php foreach (World::top() as $row): ?>
            <li class="flex items-center justify-between border-b border-coal-700 px-4 py-2 last:border-0 <?= $row['username'] === $player->name ? 'bg-blood-900 text-white' : '' ?>"><span class="truncate"><?= player_link($row['username'], 'hover:underline') ?></span><span class="text-sm whitespace-nowrap text-ash">level <?= $row['level'] ?></span></li>
<?php endforeach ?>
          </ol>
        </section>
      </aside>
      <footer class="pt-2 xl:col-span-2"><?= partial('partials/footer-links') ?><?= partial('partials/credit') ?></footer>
    </div>
  </div>

  <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-blood-700 bg-coal-900 pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Snelmenu">
<?php foreach (array_slice($rail, 0, 4) as [$label, $icon, $href]): $on = $href === View::path(); ?>
    <a href="<?= $href ?>" <?= $on ? 'aria-current="page"' : '' ?> class="flex flex-col items-center gap-1 border-t-2 py-2.5 text-xs font-semibold <?= $on ? 'border-blood-400 text-white' : 'border-transparent text-ash' ?>"><?= icon($icon, 'size-6') ?><?= $label ?></a>
<?php endforeach ?>
    <button type="button" data-open="menu" class="relative flex flex-col items-center gap-1 border-t-2 border-transparent py-2.5 text-xs font-semibold text-ash"><?= icon('layout-grid', 'size-6') ?>Alles<?= $news > 0 ? '<span class="stip top-1 right-4">' . num($news) . '</span>' : '' ?></button>
  </nav>
  <?= partial('partials/menu-sheet', ['player' => $player, 'badges' => $badges]) ?>
</div>
