<?php

/**
 * Volledig menu als venster, voor gsm.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player      $player
 * @var array<string, int>   $badges
 */

use App\Core\View;

$menu = require ROOT . '/config/menu.php';
if ($player->role->isStaff()) {
    $menu['Beheer'] = [['Beheer', 'wrench', '/beheer']];
}

?>
<dialog id="menu" class="h-dvh w-screen" aria-label="Menu">
  <div class="ml-auto flex h-full w-full max-w-md flex-col overflow-y-auto overscroll-contain border-l border-blood-700 bg-coal-900">
    <div class="sticky top-0 z-10 flex items-center justify-between border-b border-coal-700 bg-coal-900 px-4 py-3">
      <?= partial('partials/logo', ['size' => 'text-2xl']) ?>
      <button type="button" data-close class="grid size-11 place-items-center rounded-ui hover:bg-white/10" aria-label="Sluiten"><?= icon('x', 'size-6') ?></button>
    </div>
    <div class="grid gap-6 p-4 pb-10">
<?php foreach ($menu as $group => $items): ?>
      <section>
        <h2 class="mb-2 text-lg"><?= e($group) ?></h2>
        <div class="grid grid-cols-3 gap-2">
<?php foreach ($items as [$label, $icon, $href]): ?>
          <a href="<?= e($href) ?>" class="relative flex min-h-20 flex-col items-center justify-center gap-1.5 rounded-ui px-1 py-2 text-center text-[13px] leading-tight <?= $href === View::path() ? 'bg-blood-700 text-white' : 'bg-white/5 text-bone hover:bg-white/10' ?>"><?= icon($icon, 'size-6 text-blood-400' . ($href === View::path() ? ' text-white' : '')) ?><?= e($label) ?><?= ($badges[$href] ?? 0) > 0 ? '<span class="stip top-1 right-1">' . num($badges[$href]) . '</span>' : '' ?></a>
<?php endforeach ?>
        </div>
      </section>
<?php endforeach ?>
      <form method="post" action="/uitloggen"><?= csrf_field() ?><button class="knop-zacht w-full"><?= icon('log-out') ?> Uitloggen</button></form>
    </div>
  </div>
</dialog>
