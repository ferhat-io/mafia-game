<?php

/**
 * Voorbeeld van de slaagkans bij een misdaad.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array|null $row
 */

use App\Game\House;

$houses = House::all();
$examples = array_map(static function (int $level, float $part) use ($houses): array {
    $house = $houses[(int) floor((count($houses) - 1) * $part)];

    return ["Level {$level} met volle wil in: {$house->name}", $level, $house->willMax];
}, [1, 5, 15, 30], [0, 0.2, 0.5, 0.75]);
$factor = (float) ($row['will_factor'] ?? 0.5);
$divisor = max(0.1, (float) ($row['level_divisor'] ?? 4));
?>
<fieldset class="min-w-0 sm:col-span-full" data-kans>
  <legend class="mb-1 font-serif text-lg text-gold">Zo groot is de kans</legend>
  <p class="mb-3 text-sm text-ash">Wil maal de wilsfactor, plus level gedeeld door de leveldeler. Wil zakt bij het trainen en is het hoogst in een duur huis.</p>
  <dl class="grid grid-cols-2 gap-2 xl:grid-cols-4">
<?php foreach ($examples as [$label, $level, $will]): ?>
    <div class="tegel"><dd class="text-lg font-bold tabular-nums" data-level="<?= $level ?>" data-will="<?= $will ?>"><?= (int) max(0, min(100, floor($will * $factor + $level / $divisor))) ?>%</dd><dt class="text-sm text-ash"><?= e($label) ?> (<?= num($will) ?>)</dt></div>
<?php endforeach ?>
  </dl>
</fieldset>
