<?php

/**
 * Aankondigingen van de crew.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var list<array>     $items
 * @var App\Core\Pager  $pager
 * @var int             $unread
 */

use App\Game\Markup;

?>
<?= partial('partials/page-head', [
    'title' => 'Aankondigingen',
    'intro' => 'Nieuws van de crew: nieuwe onderdelen, acties en onderhoud.',
    'image' => 'stad',
    'tiles' => [['Berichten', num($pager->total), 'megaphone'], ['Nieuw voor jou', num($unread), 'bell']],
]) ?>
<?php if ($items === []): ?>
<?= partial('partials/empty', ['icon' => 'megaphone', 'text' => 'De crew heeft nog niets aan te kondigen.']) ?>
<?php endif ?>
<div class="grid grid-cols-[minmax(0,1fr)] gap-4">
<?php foreach ($items as $i => $item): $new = $pager->offset + $i < $unread; ?>
  <article class="<?= $new ? 'kaart-rood' : 'kaart' ?> p-5">
    <h2 class="text-xl font-semibold break-words"><?= e($item['title']) ?></h2>
    <p class="mt-1 flex items-center gap-2 text-sm text-ash"><?= $new ? '<b class="text-gold">Nieuw</b>' : '' ?><?= day($item['created_at']) ?></p>
    <div class="opmaak mt-3 space-y-3"><?= Markup::html($item['body']) ?></div>
<?php if (App\Game\Admin\Rights::can($player, 'news')): ?>
    <form method="post" action="/aankondigingen/<?= (int) $item['id'] ?>/wissen" class="mt-3" data-confirm="Wis je deze aankondiging? Dat kan je niet terugdraaien."><?= csrf_field() ?><button class="knop-zacht"><?= icon('trash-2', 'size-4') ?> Wissen</button></form>
<?php endif ?>
  </article>
<?php endforeach ?>
</div>
<?= $pager->links() ?>
<?php if (App\Game\Admin\Rights::can($player, 'news')): ?>
<form method="post" action="/aankondigingen" class="kaart mt-4 grid gap-4 p-5" data-confirm="Zet je deze aankondiging online voor alle spelers?">
  <h2 class="kop text-xl">Nieuwe <b>aankondiging</b></h2>
  <?= csrf_field() ?>
  <div>
    <label class="veld-label" for="title">Titel</label>
    <input class="veld" id="title" name="title" required minlength="3" maxlength="120" value="<?= e(old('title')) ?>">
  </div>
  <?= partial('pages/gemeenschap/tekstveld', ['label' => 'Bericht', 'value' => old('body')]) ?>
  <div><button class="knop max-sm:w-full"><?= icon('megaphone', 'size-4') ?> Online zetten</button></div>
</form>
<?php endif ?>
