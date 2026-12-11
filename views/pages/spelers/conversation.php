<?php

/**
 * Gesprek met een speler, nieuwste onderaan.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $other
 */

use App\Game\{PlainText, PlayerSearch};

$to = rawurlencode($other->name);
$last = array_key_last($messages);
?>
<section class="kaart-rood mb-5 p-5">
  <div class="flex items-center gap-4">
    <img src="<?= e(avatar($other->avatar)) ?>" alt="" class="size-16 shrink-0 rounded-ui border-2 border-blood-600 object-cover">
    <div class="min-w-0">
      <p class="text-sm text-gold">Post met</p>
      <h1 class="text-2xl font-semibold wrap-anywhere sm:text-3xl"><?= e($other->name) ?></h1>
      <p class="flex items-center gap-2 text-sm"><span class="size-2.5 shrink-0 rounded-full <?= $other->isOnline ? 'bg-money' : 'bg-coal-600' ?>"></span>Level <?= num($other->level) ?>, <?= e(lcfirst(PlayerSearch::seen($other->lastSeen))) ?></p>
    </div>
  </div>
  <div class="mt-4 grid grid-cols-2 gap-2 sm:flex">
    <a href="/postvak" class="knop-zacht"><?= icon('chevron-left', 'size-4') ?> Postvak</a>
    <a href="<?= e(profile_url($other->name)) ?>" class="knop-zacht"><?= icon('user', 'size-4') ?> Profiel</a>
<?php if ($messages !== []): ?>
    <form method="post" action="/postvak/gesprek/<?= e($to) ?>/wissen" class="max-sm:col-span-2" data-confirm="Wis je alle post met <?= e($other->name) ?>? Bij <?= e($other->name) ?> blijft alles staan."><?= csrf_field() ?><button class="knop-zacht w-full"><?= icon('trash-2', 'size-4') ?> Alles wissen</button></form>
<?php endif ?>
  </div>
</section>

<?= $pager->links() !== '' ? '<div class="mb-4">' . $pager->links() . '</div>' : '' ?>
<?php if ($messages === []): ?>
<p class="kaart px-5 py-8 text-center text-ash">Nog geen berichten. Schrijf het eerste.</p>
<?php else: ?>
<ol class="grid gap-3">
<?php foreach ($messages as $i => $m): $mine = (int) $m['sender_id'] === $player->id; ?>
  <li id="<?= $i === $last ? 'laatste' : 'b' . (int) $m['id'] ?>" class="scroll-mt-44 <?= $mine ? 'ml-8 sm:ml-24' : 'mr-8 sm:mr-24' ?>">
    <div class="rounded-ui border px-4 py-3 <?= $mine ? 'border-blood-700 bg-blood-900' : 'border-coal-600 bg-coal-800' ?>">
      <p class="text-sm text-ash"><b class="<?= $mine ? 'text-gold' : 'text-white' ?>"><?= $mine ? 'Jij' : e($other->name) ?></b>, <?= day($m['created_at']) ?><?= !$mine && $m['read_at'] === null ? ' <span class="rounded-ui bg-blood-500 px-1.5 font-semibold text-white">nieuw</span>' : '' ?></p>
<?php if ($m['subject'] !== ''): ?>
      <p class="mt-1 font-semibold break-words text-white"><?= e($m['subject']) ?></p>
<?php endif ?>
      <div class="mt-1 break-words"><?= PlainText::html($m['body']) ?></div>
      <div class="mt-1 flex flex-wrap items-center gap-x-5">
        <form method="post" action="/postvak/bericht/<?= (int) $m['id'] ?>/wissen" data-confirm="Wis je dit bericht? Bij <?= e($other->name) ?> blijft het staan."><?= csrf_field() ?><input type="hidden" name="met" value="<?= e($other->name) ?>"><button class="inline-flex min-h-11 items-center gap-1.5 text-sm text-ash hover:text-white hover:underline"><?= icon('trash-2', 'size-4') ?> Wissen</button></form>
<?php if (!$mine && $m['report_id'] !== null): ?>
        <p class="flex min-h-11 items-center gap-1.5 text-sm text-ash"><?= icon('flag', 'size-4') ?> Gemeld</p>
<?php elseif (!$mine): ?>
        <details class="min-w-0 open:w-full [&:not([open])>form]:hidden">
          <summary class="inline-flex min-h-11 list-none items-center gap-1.5 text-sm text-ash hover:text-white hover:underline [&::-webkit-details-marker]:hidden"><?= icon('flag', 'size-4') ?> Melden</summary>
          <form method="post" action="/postvak/bericht/<?= (int) $m['id'] ?>/melden" class="grid gap-2 pb-2">
            <?= csrf_field() ?>
            <input type="hidden" name="met" value="<?= e($other->name) ?>">
            <label class="text-sm text-ash" for="reden-<?= (int) $m['id'] ?>">Wat is er mis met dit bericht? De crew krijgt een kopie.</label>
            <input class="veld" id="reden-<?= (int) $m['id'] ?>" name="reden" maxlength="255" placeholder="Bijvoorbeeld: schelden of reclame">
            <button class="knop-zacht justify-self-start"><?= icon('flag', 'size-4') ?> Melden bij de crew</button>
          </form>
        </details>
<?php endif ?>
      </div>
    </div>
  </li>
<?php endforeach ?>
</ol>
<?php endif ?>

<section class="kaart mt-5 p-4">
<?php if ($lock !== null): ?>
  <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= e($lock) ?></p>
<?php else: ?>
  <form method="post" action="/postvak/nieuw" class="grid gap-3">
    <?= csrf_field() ?>
    <input type="hidden" name="aan" value="<?= e($other->name) ?>">
    <input type="hidden" name="gesprek" value="1">
    <label class="sr-only" for="bericht">Jouw bericht</label>
    <textarea class="veld py-2" id="bericht" name="bericht" rows="4" required maxlength="<?= (int) config('spelers.message.body_max') ?>" placeholder="Schrijf <?= e($other->name) ?> terug"><?= e(old('bericht')) ?></textarea>
    <button class="knop sm:justify-self-start"><?= icon('send', 'size-4') ?> Versturen</button>
  </form>
<?php endif ?>
</section>
