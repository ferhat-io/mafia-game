<?php

/**
 * Postvak: ontvangen per speler, of alles wat je verstuurde.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var bool $sent verzonden in plaats van ontvangen
 */

use App\Game\PlayerSearch;

?>
<?= partial('partials/page-head', [
    'title' => 'Postvak',
    'intro' => $sent ? 'Alles wat jij naar andere spelers stuurde.' : 'Wat andere spelers jou schrijven. Tik op een speler om te lezen en te antwoorden.',
    'image' => 'krant',
    'tiles' => $sent
        ? [['Verzonden', num($pager->total), 'send'], ['Ongelezen', num($unread), 'mail']]
        : [['Ongelezen', num($unread), 'mail'], ['Spelers die je schreven', num($pager->total), 'users']],
]) ?>
<?= partial('pages/spelers/parts/tabs-mail') ?>
<?php if ($player->mailBanUntil !== null && strtotime($player->mailBanUntil) > time()): ?>
<p class="knop-slot mb-4 w-full"><?= icon('lock', 'size-4') ?>Je mag geen post sturen tot <?= day($player->mailBanUntil) ?></p>
<?php endif ?>

<?php if ($rows === []): ?>
<?= partial('partials/empty', $sent
    ? ['icon' => 'send', 'text' => 'Je hebt nog niets verstuurd.', 'href' => '/postvak/nieuw', 'label' => 'Schrijf een bericht']
    : ['icon' => 'inbox', 'text' => 'Je postvak is leeg. Schrijf zelf iemand, dan komt er vast iets terug.', 'href' => '/postvak/nieuw', 'label' => 'Schrijf een bericht']) ?>
<?php else: ?>
<section class="kaart overflow-hidden">
  <ul>
<?php foreach ($rows as $row): $new = (int) $row['unread'] > 0; $online = PlayerSearch::isOnline($row['last_seen_at']); ?>
    <li class="border-b border-coal-700 last:border-0 <?= $new ? 'bg-blood-900' : '' ?>">
      <a href="/postvak/gesprek/<?= e(rawurlencode($row['username'])) ?>#laatste" class="flex items-start gap-3 px-4 py-3 hover:bg-white/5">
        <span class="relative shrink-0">
          <img src="<?= e(avatar($row['avatar'])) ?>" alt="" class="size-12 rounded-full object-cover" loading="lazy">
<?php if ($online): ?>
          <span class="absolute right-0 bottom-0 size-3.5 rounded-full border-2 border-coal-900 bg-money"></span>
<?php endif ?>
        </span>
        <span class="min-w-0 flex-1">
          <span class="flex items-center gap-2"><b class="truncate text-white"><?= $sent ? '<span class="font-normal text-ash">Aan</span> ' : '' ?><?= e($row['username']) ?></b><?= $new ? '<span class="rounded-ui bg-blood-500 px-2 text-sm font-semibold whitespace-nowrap text-white">' . num($row['unread']) . ' nieuw</span>' : '' ?></span>
          <span class="block truncate <?= $new ? 'text-bone' : 'text-ash' ?>"><?= $row['subject'] !== '' ? '<b>' . e($row['subject']) . '</b>: ' : '' ?><?= e(mb_substr(strtr($row['body'], "\n", ' '), 0, 120)) ?></span>
          <span class="block text-sm text-ash"><?= day($row['created_at']) ?></span>
        </span>
      </a>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?= $pager->links() ?>
<div class="mt-4 flex flex-wrap gap-2">
<?php if (!$sent && $unread > 0): ?>
  <form method="post" action="/postvak/gelezen" class="max-sm:w-full"><?= csrf_field() ?><button class="knop-zacht w-full"><?= icon('mail-check', 'size-4') ?> Alles gelezen</button></form>
<?php endif ?>
  <a href="/postvak/download/<?= $sent ? 'verzonden' : 'ontvangen' ?>" class="knop-zacht max-sm:w-full"><?= icon('download', 'size-4') ?> Downloaden</a>
  <form method="post" action="/postvak/wissen/<?= $sent ? 'verzonden' : 'ontvangen' ?>" class="max-sm:w-full" data-confirm="<?= $sent ? 'Wis je alles wat je verstuurde? Bij de ontvangers blijft het staan.' : 'Wis je alle post die je kreeg? Dat kan je niet terugdraaien.' ?>"><?= csrf_field() ?><button class="knop-zacht w-full"><?= icon('trash-2', 'size-4') ?> Alles wissen</button></form>
</div>
<?php endif ?>
