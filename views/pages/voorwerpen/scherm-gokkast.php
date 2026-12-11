<?php

/**
 * Scherm van de gokkast met de uitslag.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/** @var array|null $last vorige beurt */
$symbols = config('casino.slots.symbols');
$reels = $last['reels'] ?? ['cherry', 'bell', 'crown'];
$spun = isset($last['reels']);
$won = $last['won'] ?? 0;
$keys = array_keys($symbols);
$cells = [12, 18, 24];
?>
<div data-wacht="<?= $spun ? 2000 : 0 ?>" style="--wacht:<?= $spun ? '1.9s' : '0s' ?>">
  <div class="rollen relative mx-auto grid max-w-md grid-cols-3 gap-2 rounded-ui border-2 border-gold/50 bg-black p-2 <?= $spun ? '' : 'rol-stil' ?> <?= $won > 0 ? 'winst' : '' ?>">
<?php foreach ($reels as $i => $hit): $n = $cells[$i]; ?>
    <div class="rol rounded-ui" style="--n:<?= $n ?>;--tijd:<?= 1 + $i * .4 ?>s">
      <div class="rol-band">
<?php for ($c = 0; $c < $n; $c++): $key = $c === $n - 2 ? $hit : $keys[array_rand($keys)]; ?>
        <span class="<?= $symbols[$key]['color'] ?>"><?= icon($symbols[$key]['icon'], 'size-10 sm:size-12') ?></span>
<?php endfor ?>
      </div>
      <i class="winlijn"></i>
    </div>
<?php endforeach ?>
  </div>
  <p class="uitslag mt-4 flex min-h-14 items-center justify-center text-center text-xl font-semibold <?= $won > 0 ? 'text-gold' : 'text-bone' ?>" role="status" aria-live="polite"><?= e($last['text'] ?? 'Zet in en trek aan de hendel.') ?></p>
</div>
