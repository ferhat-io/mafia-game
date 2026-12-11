<?php

/**
 * Vrienden uitnodigen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string $link persoonlijke link
 */

$reward = (int) config('spelers.invite_crystals');
$text = 'Speel mee met ' . config('name') . ': ' . $link;
?>
<?= partial('partials/page-head', [
    'title' => 'Vrienden uitnodigen',
    'intro' => "Voor elke vriend die via jouw link een account maakt, krijg je {$reward} kristallen.",
    'image' => 'vastgoed',
    'tiles' => [['Uitgenodigd', num($totals['total']), 'user-plus'], ['Verdiend', num($totals['crystals']) . ' kristallen', 'gem']],
]) ?>
<section class="kaart mb-5 p-5">
  <h2 class="kop text-xl">Jouw <b>link</b></h2>
  <label class="sr-only" for="link">Jouw persoonlijke link</label>
  <input class="veld mt-4" id="link" readonly value="<?= e($link) ?>">
  <div class="mt-3 flex flex-wrap gap-2">
    <button type="button" class="knop max-sm:w-full" data-copy="link"><?= icon('copy', 'size-4') ?> <span>Link kopiëren</span></button>
    <a href="https://wa.me/?text=<?= e(rawurlencode($text)) ?>" target="_blank" rel="noopener" class="knop-zacht max-sm:w-full"><?= icon('share-2', 'size-4') ?> Delen via WhatsApp</a>
  </div>
  <p class="mt-3 text-sm text-ash">Iemand die op hetzelfde internet zit als jij, telt niet mee voor de kristallen.</p>
</section>
<?php if ($rows === []): ?>
<?= partial('partials/empty', ['icon' => 'user-plus', 'text' => 'Nog niemand kwam via jouw link. Stuur hem naar een vriend.']) ?>
<?php else: ?>
<section class="kaart overflow-hidden">
  <h2 class="kop kaart-kop">Door jou <b>binnengehaald</b></h2>
  <ul>
<?php foreach ($rows as $row): ?>
    <li class="rij flex items-center gap-3">
      <img src="<?= e(avatar($row['avatar'])) ?>" alt="" class="size-12 rounded-full object-cover" loading="lazy">
      <div class="min-w-0"><p class="truncate"><?= player_link($row['username']) ?></p><p class="text-sm text-ash">Level <?= num($row['level']) ?>, sinds <?= day($row['created_at']) ?></p><p class="text-sm <?= (int) $row['crystals'] > 0 ? 'text-gold' : 'text-ash' ?>"><?= (int) $row['crystals'] > 0 ? num($row['crystals']) . ' kristallen gekregen' : 'Zelfde internetadres, geen kristallen' ?></p></div>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?= $pager->links() ?>
<?php endif ?>
<script type="module" src="<?= asset('js/spelers.js') ?>"></script>
