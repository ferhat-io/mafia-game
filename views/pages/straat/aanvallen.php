<?php

/**
 * Wie er in jouw stad aan te vallen is.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/**
 * @var App\Game\Player            $player
 * @var list<App\Game\Target>      $targets
 * @var App\Core\Pager             $pager
 * @var array|null                 $pending
 * @var int                        $cost
 * @var App\Game\Fighter           $me
 * @var list<array>                $recent
 */
?>
<?= partial('pages/straat/_tabs', ['group' => 'vechten']) ?>
<?= partial('partials/page-head', [
    'title' => 'Aanvallen',
    'intro' => "Kies een doelwit in {$player->city}. Wie wint, mag de ander beroven.",
    'image' => 'wapens',
    'tiles' => [
        ['Energie per gevecht', num($cost), 'zap'],
        ['Jouw wapenkracht', $me->weapons === [] ? 'Geen' : num($me->weaponPower), 'sword'],
        ['Gewonnen', num($player->fightsWon), 'trophy'],
        ['Verloren', num($player->fightsLost), 'skull'],
    ],
]) ?>

<?php if ($pending !== null): ?>
<?= partial('pages/straat/_keuze', ['pending' => $pending]) ?>
<?php elseif ($me->weapons === []): ?>
<section class="kaart mb-5 p-5">
  <p class="flex items-start gap-3"><?= icon('sword', 'mt-0.5 size-5 text-gold') ?><span>Zonder wapen kan je niemand aanvallen. Koop er een en neem het in de hand.</span></p>
  <div class="mt-4 grid gap-3 sm:flex"><a href="/winkels" class="knop">Naar de winkels</a><a href="/inventaris" class="knop-zacht">Naar je inventaris</a></div>
</section>
<?php endif ?>

<section class="kaart overflow-hidden">
  <h2 class="kop kaart-kop">Spelers in <b><?= e($player->city) ?></b></h2>
<?php if ($targets === []): ?>
  <p class="px-4 py-8 text-center text-ash">Er is niemand anders in deze stad. Reis naar een andere stad om iemand te vinden.</p>
<?php else: ?>
  <ul>
<?php foreach ($targets as $target): $lock = $target->attackLock($player); ?>
    <li class="border-b border-coal-700 last:border-0">
      <a href="/aanvallen/<?= rawurlencode($target->name) ?>" class="flex min-h-16 items-center gap-3 px-4 py-2.5 hover:bg-white/5">
        <img src="<?= e(avatar($target->avatar)) ?>" alt="" class="size-11 rounded-full <?= $lock === null ? '' : 'opacity-50' ?>">
        <span class="min-w-0 flex-1">
          <span class="flex items-center gap-2"><b class="truncate <?= $lock === null ? 'text-white' : 'text-ash' ?>"><?= e($target->name) ?></b><?php if ($target->isOnline): ?><span class="size-2 shrink-0 rounded-full bg-money" title="Online"></span><span class="sr-only">online</span><?php endif ?></span>
          <span class="block text-sm text-ash">Level <?= num($target->level) ?><?= $target->gang !== null ? ', ' . e($target->gang) : '' ?></span>
<?php if ($lock !== null): ?>
          <span class="block text-sm text-ash"><?= e($lock) ?></span>
<?php endif ?>
        </span>
        <?= $lock === null ? icon('swords', 'size-6 text-blood-400') : icon('lock', 'size-5 text-ash') ?>
      </a>
    </li>
<?php endforeach ?>
  </ul>
<?php endif ?>
</section>
<?= $pager->links() ?>

<?php if ($recent !== []): ?>
<section class="kaart mt-5 overflow-hidden">
  <h2 class="kop kaart-kop">Jouw laatste <b>gevechten</b></h2>
  <ul>
<?php foreach ($recent as $fight):
    $attacked = (int) $fight['attacker_id'] === $player->id;
    $won = $fight['outcome'] === ($attacked ? 'won' : 'lost');
    $text = match (true) {
        $fight['outcome'] === 'guarded' => $attacked ? "De lijfwacht van {$fight['defender']} hield je tegen" : "Je lijfwacht hield {$fight['attacker']} tegen",
        $fight['outcome'] === 'draw' => $attacked ? "Gelijk tegen {$fight['defender']}" : "{$fight['attacker']} viel je aan: gelijk",
        $attacked => ($won ? 'Gewonnen van ' : 'Verloren van ') . $fight['defender'],
        default => "{$fight['attacker']} viel je aan: " . ($won ? 'jij won' : 'jij verloor'),
    };
?>
    <li class="border-b border-coal-700 last:border-0">
      <a href="/gevecht/<?= (int) $fight['id'] ?>" class="flex min-h-12 items-center gap-3 px-4 py-2.5 hover:bg-white/5">
        <?= $won || ($fight['outcome'] === 'guarded' && !$attacked) ? icon('trophy', 'size-5 text-gold') : icon('skull', 'size-5 text-ash') ?>
        <span class="min-w-0 flex-1"><?= e($text) ?><span class="block text-sm text-ash"><?= e(day($fight['created_at'])) ?></span></span>
        <?= icon('chevron-right', 'size-5 text-ash') ?>
      </a>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?php endif ?>
