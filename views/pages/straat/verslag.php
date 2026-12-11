<?php

/**
 * Verslag van een gevecht, ronde per ronde.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Finish;

/**
 * @var App\Game\Player $player
 * @var array           $fight
 * @var array           $report
 * @var int             $side
 * @var list<Finish>    $choices
 * @var array|null      $pending
 */
$tent = $fight['fighter_id'] !== null;
$staff = !in_array($player->id, [(int) $fight['attacker_id'], (int) $fight['defender_id']], true);
$other = $side === 0 ? $fight['defender'] : $fight['attacker'];
$won = match ($fight['outcome']) {
    'won' => $side === 0,
    'lost' => $side === 1,
    'guarded' => $side === 1,
    default => null,
};
$me = $staff ? $fight['attacker'] : 'Jij';
$last = $report === [] ? 0 : (int) array_last($report['rounds'])[0];
$finish = Finish::tryFrom((string) $fight['finish']);
$intro = match (true) {
    $fight['outcome'] === 'guarded' && $side === 1 => "Je lijfwacht sloeg {$other} het ziekenhuis in.",
    $fight['outcome'] === 'guarded' => "Er sprong een lijfwacht voor {$other}. Je had geen schijn van kans.",
    $won === null => "Na {$last} rondes staat iedereen nog recht. Niemand wint.",
    $won => "{$me} wint na {$last} " . ($last === 1 ? 'ronde.' : 'rondes.'),
    default => "{$me} verliest na {$last} " . ($last === 1 ? 'ronde.' : 'rondes.'),
};
$tiles = [];
$dealt = array_sum(array_map(static fn (array $hit): int => $hit[1] === $side ? $hit[3] : 0, $report['rounds'] ?? []));
$taken = array_sum(array_column($report['rounds'] ?? [], 3)) - $dealt;
if ($won === true && $tent) {
    $tiles[] = ['Beloning', cash($fight['cash']), 'banknote'];
    $tiles[] = ['Ervaring', num($fight['xp']), 'star'];
} elseif ($finish === Finish::Mug) {
    $tiles[] = [$won ? 'Gestolen' : 'Kwijt', cash($fight['cash']), 'hand-coins'];
} elseif ($finish === Finish::Leave && $won) {
    $tiles[] = ['Ervaring', '+' . num($fight['xp']), 'star'];
} elseif ($fight['outcome'] === 'lost' && $side === 0 && !$tent) {
    $tiles[] = ['Ervaring', '-' . num($fight['xp']), 'star'];
}
if ((int) $fight['ladder_points'] > 0) {
    $tiles[] = ['Ladder', ($won ? '+' : '-') . num($fight['ladder_points']) . ' punten', 'chart-no-axes-column-increasing'];
}
if ($report !== []) {
    array_unshift($tiles, ['Uitgedeelde schade', num($dealt), 'swords'], ['Schade aan jou', num($taken), 'heart-crack']);
    if (count($tiles) === 3) {
        $tiles[] = ['Rondes', num($last), 'clock'];
    }
}
?>
<?= partial('pages/straat/_tabs', ['group' => 'vechten']) ?>
<?= partial('partials/page-head', [
    'title' => $won === null ? "Gelijk tegen {$other}" : ($won ? "Gewonnen van {$other}" : "Verloren van {$other}"),
    'intro' => $intro . ' ' . ucfirst(day($fight['created_at'])) . '.',
    'image' => 'wapens',
    'tiles' => $tiles,
]) ?>

<?php if ($choices !== []): ?>
<?= partial('pages/straat/_keuze', ['pending' => $pending]) ?>
<?php endif ?>

<?php if ($report !== []): ?>
<section class="kaart mb-5 grid gap-4 p-5 md:grid-cols-2 md:gap-6">
<?php foreach ([[$side, $me], [1 - $side, $other]] as [$s, $name]): $end = $report['left'][$s]; ?>
  <div>
    <div class="mb-1.5 flex items-baseline justify-between gap-3"><b><?= e($name) ?></b><span class="text-sm text-ash tabular-nums"><?= num($report['start'][$s]) ?> naar <b class="text-white"><?= num($end) ?></b> leven</span></div>
    <div class="blokjes h-3 bg-white/12"><i class="block h-full <?= $end > 0 ? 'bg-health' : 'bg-blood-500' ?>" style="width:<?= round($end / max(1, $report['max'][$s]) * 100) ?>%"></i></div>
  </div>
<?php endforeach ?>
</section>

<section class="kaart overflow-hidden">
  <h2 class="kop kaart-kop">Ronde per <b>ronde</b></h2>
  <ol>
<?php foreach (array_reduce($report['rounds'], static function (array $list, array $hit): array { $list[$hit[0]][] = $hit; return $list; }, []) as $round => $hits): ?>
    <li class="grid gap-x-5 gap-y-1.5 border-b border-coal-700 px-4 py-3 last:border-0 sm:grid-cols-[4.5rem_1fr_1fr]">
      <span class="text-sm font-semibold text-ash">Ronde <?= $round ?></span>
<?php foreach ($hits as [, $s, $weapon, $damage, $critical, $left]): $mine = $s === $side; ?>
      <span class="flex items-start gap-2.5">
        <?= $damage > 0 ? icon('swords', 'mt-1 size-4 ' . ($mine ? 'text-money' : 'text-blood-400')) : icon('wind', 'mt-1 size-4 text-ash') ?>
        <span class="<?= $damage > 0 ? '' : 'text-ash' ?>"><b class="<?= $damage > 0 ? ($mine ? 'text-money' : 'text-blood-400') : '' ?>"><?= e($mine ? $me : $other) ?></b> <?= $damage > 0 ? 'raakt voor <b class="tabular-nums">' . num($damage) . '</b>' . ' met ' . e($weapon) . ($critical ? ', vol in de roos' : '') : 'mist met ' . e($weapon) ?><?= $left === 0 ? '. Het is voorbij.' : '' ?></span>
      </span>
<?php endforeach ?>
    </li>
<?php endforeach ?>
  </ol>
</section>
<?php endif ?>

<div class="mt-5 flex flex-wrap gap-3"><a href="<?= $tent ? '/vechttent' : '/aanvallen' ?>" class="knop-zacht"><?= icon('arrow-left', 'size-4') ?> <?= $tent ? 'Naar de vechttent' : 'Naar de doelwitten' ?></a></div>
