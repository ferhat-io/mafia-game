<?php

/**
 * Melding na een actie, bovenaan de pagina.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array{type: string, text: string}> $flash
 */

$look = [
    'good' => ['circle-check', 'border-money/50 bg-money/10', 'text-money'],
    'bad' => ['siren', 'border-blood-500 bg-blood-900/80', 'text-blood-400'],
    'info' => ['info', 'border-gold/40 bg-gold/10', 'text-gold'],
];
?>
<?php foreach ($flash as $item): [$icon, $box, $color] = $look[$item['type']]; ?>
<div role="status" class="mb-4 flex items-start gap-3 rounded-ui border px-4 py-3 <?= $box ?>">
  <?= icon($icon, "mt-0.5 size-5 {$color}") ?>
  <p class="min-w-0"><?= e($item['text']) ?></p>
</div>
<?php endforeach ?>
