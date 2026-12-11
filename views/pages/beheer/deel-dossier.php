<?php

/**
 * Kop en tabbladen van een dossier.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var App\Game\Player $target
 */

use App\Game\Admin\Rights;
use App\Game\PlayerSearch;

$base = "/beheer/speler/{$target->id}";
$tabs = array_values(array_filter([
    ['Dossier', $base],
    Rights::can($player, 'logs') ? ['Geschiedenis', "{$base}/geschiedenis"] : null,
    Rights::can($player, 'credit') ? ['Geven', "{$base}/crediteren"] : null,
    ['Straffen', "{$base}/straffen"],
    Rights::can($player, 'edit') ? ['Aanpassen', "{$base}/aanpassen"] : null,
]));
// Heel grote bedragen passen anders niet in een tegel op gsm.
$short = static fn (int $v): string => match (true) {
    $v >= 1_000_000_000 => '$' . number_format($v / 1_000_000_000, 1, ',', '.') . ' mjd',
    $v >= 100_000_000 => '$' . number_format($v / 1_000_000, 1, ',', '.') . ' mln',
    default => cash($v),
};
?>
<?= partial('partials/page-head', [
    'title' => $target->name,
    'intro' => Rights::label($target->role) . ", level {$target->level}, " . lcfirst(PlayerSearch::seen($target->lastSeen)) . ($target->isVip ? ', VIP tot ' . day($target->vipUntil) : ''),
    'tiles' => [['Op zak', $short($target->cash)], ['Op de bank', $short(($target->bank ?? 0) + ($target->cyberBank ?? 0))], ['Kristallen', num($target->crystals)], ['Dagen in de stad', num($target->days)]],
]) ?>
<?= partial('partials/tabs', ['tabs' => $tabs]) ?>
