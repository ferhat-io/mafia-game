<?php

/**
 * Profiel van een speler.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player  wie kijkt
 * @var App\Game\Player $target  wiens profiel
 */

use App\Game\{PlainText, PlayerSearch, Role};

$url = profile_url($target->name);
$job = match ($target->role) {
    Role::Admin => 'Beheerder',
    Role::Secretary => 'Secretaris',
    Role::Assistant => 'Assistent',
    Role::Npc => 'Computerspeler',
    default => null,
};
$score = $rating['good'] - $rating['bad'];
$votes = $rating['good'] + $rating['bad'];
?>
<section class="kaart-rood relative mb-5 overflow-hidden">
  <img src="<?= img('stad') ?>" alt="" class="kopbeeld">
  <div class="relative p-5">
    <div class="flex items-center gap-4 sm:gap-6">
      <img src="<?= e(avatar($target->avatar)) ?>" alt="" class="size-24 shrink-0 rounded-ui border-2 border-blood-600 object-cover sm:size-36">
      <div class="min-w-0">
        <p class="flex flex-wrap items-center gap-x-2 text-gold"><?= e($rank) ?><?= $job !== null ? '<span class="rounded-ui bg-blood-600 px-2 text-sm text-white">' . e($job) . '</span>' : '' ?></p>
        <h1 class="flex items-center gap-2 text-2xl font-semibold sm:text-4xl"><span class="min-w-0 wrap-anywhere"><?= e($target->name) ?></span><?= $target->isVip ? icon('crown', 'size-6 text-gold') : '' ?></h1>
        <p class="mt-1 flex items-center gap-2 text-sm"><span class="size-2.5 shrink-0 rounded-full <?= $target->isOnline || $isMe ? 'bg-money' : 'bg-coal-600' ?>"></span><?= e($isMe || $target->isOnline ? 'Nu online' : ($target->lastSeen === null ? 'Nog niet gezien' : 'Laatst gezien: ' . PlayerSearch::seen($target->lastSeen))) ?></p>
      </div>
    </div>
<?php if ($extra['bio'] !== null): ?>
    <div class="opmaak mt-4 max-w-2xl text-bone/90"><?= PlainText::html($extra['bio']) ?></div>
<?php endif ?>
<?php if ($away !== null && !$isMe): ?>
    <p class="mt-4 flex items-start gap-2.5 rounded-ui bg-black/55 px-3 py-2"><?= icon($away[0], 'mt-0.5 size-5 text-blood-400') ?><span><?= e($away[1]) ?><?= (string) $away[2] !== '' ? ': ' . e(lcfirst($away[2])) : '' ?>. Nog <b class="text-white"><?= countdown($away[3]) ?></b>.</span></p>
<?php endif ?>
    <dl class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
      <div class="rounded-ui bg-black/55 px-3 py-2"><dd class="text-lg font-bold"><?= num($target->level) ?></dd><dt class="text-sm text-ash">Level</dt></div>
      <div class="rounded-ui bg-black/55 px-3 py-2"><dd class="text-lg font-bold"><?= e($target->city) ?></dd><dt class="text-sm text-ash">Stad</dt></div>
      <div class="rounded-ui bg-black/55 px-3 py-2"><dd class="text-lg font-bold break-words"><?= $extra['gang_id'] !== null ? '<a href="/bende/' . (int) $extra['gang_id'] . '" class="underline underline-offset-4 hover:text-white">' . e($extra['gang_name']) . '</a>' : 'Geen' ?></dd><dt class="text-sm text-ash">Bende</dt></div>
      <div class="rounded-ui bg-black/55 px-3 py-2"><dd class="text-lg font-bold"><?= e($target->house) ?></dd><dt class="text-sm text-ash">Woning</dt></div>
    </dl>
<?php if ($isMe): ?>
    <div class="mt-4 flex flex-wrap gap-2"><a href="/instellingen" class="knop max-sm:w-full"><?= icon('pencil', 'size-4') ?> Profiel aanpassen</a><a href="/uitnodigen" class="knop-zacht max-sm:w-full"><?= icon('user-plus', 'size-4') ?> Vrienden uitnodigen</a></div>
<?php endif ?>
  </div>
</section>

<?php if (!$isMe): ?>
<section class="kaart mb-5 p-5">
  <h2 class="kop text-xl">Wat wil je <b>doen</b>?</h2>
  <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
<?php foreach ($actions as $i => $action): ?>
<?php if ($action['reason'] !== null): ?>
    <p class="knop-slot flex-col gap-1 px-2 py-3"><?= icon('lock', 'size-5') ?><span class="text-bone/80"><?= e($action['label']) ?></span><span class="text-[13px] leading-tight font-normal wrap-anywhere"><?= e($action['reason']) ?></span></p>
<?php else: ?>
    <a href="<?= e($action['href']) ?>" class="<?= $i === 0 ? 'knop' : 'knop-zacht' ?> flex-col gap-1.5 px-2 py-3 text-sm whitespace-normal"><?= icon($action['icon'], 'size-5') ?><?= e($action['label']) ?></a>
<?php endif ?>
<?php endforeach ?>
  </div>
<?php if ($target->role !== Role::Npc): ?>
  <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
<?php foreach ([
    ['friend', 'handshake', 'Vriend toevoegen', 'Uit je vrienden halen', 'Zet deze speler bij je vrienden.'],
    ['contact', 'contact', 'Contact toevoegen', 'Uit je contacten halen', 'Bewaar deze speler bij je contacten.'],
    ['blocked', 'ban', 'Op de zwarte lijst', 'Van de zwarte lijst', 'Deze speler kan je dan geen post meer sturen.'],
    ['muted', 'bell-off', 'Dempen', 'Niet meer dempen', 'Je krijgt geen meldingen meer van deze speler. Hij merkt er niets van.'],
] as [$kind, $icon, $add, $remove, $explain]): $on = in_array($kind, $lists, true); ?>
    <?= partial('pages/spelers/parts/list-toggle', ['name' => $target->name, 'kind' => $kind, 'on' => $on, 'icon' => $icon, 'label' => $on ? $remove : $add, 'title' => $explain]) ?>
<?php endforeach ?>
  </div>
  <p class="mt-3 text-sm text-ash">Wie op je zwarte lijst staat, kan je geen post sturen. Wie je dempt, merkt daar niets van: jij krijgt alleen geen meldingen meer.</p>
  <a href="/meldpunt?naam=<?= e(rawurlencode($target->name)) ?>" class="inline-flex min-h-11 items-center gap-1.5 text-sm text-ash hover:text-white hover:underline"><?= icon('flag', 'size-4') ?> Houdt deze speler zich niet aan de regels? Meld hem</a>
<?php endif ?>
</section>
<?php endif ?>

<div class="mb-5 grid gap-5 md:grid-cols-2">
  <section class="kaart p-5">
    <h2 class="kop text-xl">Het <b>dossier</b></h2>
    <dl class="mt-4 grid grid-cols-2 gap-2">
<?php foreach ([
    'Geld op zak' => cash($target->cash),
    'Kristallen' => num($target->crystals),
    'Gewonnen gevechten' => num($target->fightsWon),
    'Verloren gevechten' => num($target->fightsLost),
    'Dagen in de stad' => num($target->days),
    'Vrienden uitgenodigd' => num($extra['invited']),
] as $label => $value): ?>
      <div class="tegel"><dd class="text-lg font-bold tabular-nums"><?= $value ?></dd><dt class="text-sm text-ash"><?= $label ?></dt></div>
<?php endforeach ?>
    </dl>
  </section>

  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Naam in de <b>stad</b></h2>
    <div class="mt-4 flex items-baseline gap-3">
      <b class="font-serif text-4xl tabular-nums <?= $score > 0 ? 'text-money' : ($score < 0 ? 'text-blood-400' : '') ?>"><?= $score > 0 ? '+' : '' ?><?= num($score) ?></b>
      <p class="text-ash"><?= $votes === 0 ? 'Nog niemand gaf een oordeel.' : num($rating['good']) . ' goed, ' . num($rating['bad']) . ' slecht' ?></p>
    </div>
<?php if ($votes > 0): ?>
    <div class="mt-3 flex h-2.5 gap-0.5 overflow-hidden rounded-full bg-white/10"><i class="block bg-money" style="width:<?= round($rating['good'] / $votes * 100) ?>%"></i><i class="block flex-1 bg-blood-400"></i></div>
<?php endif ?>
    <p class="mt-4 text-ash">Bij <b class="text-bone"><?= num($friends) ?></b> <?= $friends === 1 ? 'speler' : 'spelers' ?> op de vriendenlijst, bij <b class="text-bone"><?= num($enemies) ?></b> op de zwarte lijst.</p>
<?php if (!$isMe && $target->role !== Role::Npc): ?>
    <form method="post" action="<?= e($url) ?>/beoordelen" class="mt-auto grid grid-cols-2 gap-2 pt-4">
      <?= csrf_field() ?>
      <button name="oordeel" value="goed" class="<?= $rating['mine'] === 1 ? 'knop-zacht border-money text-money' : 'knop-zacht' ?>" <?= $rating['mine'] === 1 ? 'aria-pressed="true"' : '' ?>><?= icon('thumbs-up') ?> Goed</button>
      <button name="oordeel" value="slecht" class="<?= $rating['mine'] === -1 ? 'knop-zacht border-blood-400 text-blood-400' : 'knop-zacht' ?>" <?= $rating['mine'] === -1 ? 'aria-pressed="true"' : '' ?>><?= icon('thumbs-down') ?> Slecht</button>
    </form>
    <p class="mt-2 text-sm text-ash"><?= $rating['mine'] === 0 ? 'Je geeft een oordeel per speler. Je kan het later nog veranderen.' : 'Jouw oordeel: ' . ($rating['mine'] === 1 ? 'goed' : 'slecht') . '. Je kan het nog veranderen.' ?></p>
<?php endif ?>
  </section>
</div>

<section class="kaart scroll-mt-40 overflow-hidden" id="prikbord">
  <h2 class="kop kaart-kop">Het <b>prikbord</b></h2>
<?php if ($commentLock !== null): ?>
  <div class="border-b border-coal-700 p-4"><p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= e($commentLock) ?></p></div>
<?php else: ?>
  <form method="post" action="<?= e($url) ?>/prikbord" class="grid gap-2 border-b border-coal-700 p-4 sm:grid-cols-[1fr_auto]">
    <?= csrf_field() ?>
    <label class="sr-only" for="reactie">Jouw reactie</label>
    <textarea class="veld py-2" id="reactie" name="reactie" rows="2" maxlength="<?= (int) config('spelers.comment.max') ?>" required placeholder="<?= $isMe ? 'Hang zelf iets op' : 'Schrijf iets voor ' . e($target->name) ?>"><?= e(old('reactie')) ?></textarea>
    <button class="knop"><?= icon('pin', 'size-4') ?> Ophangen</button>
  </form>
<?php endif ?>
<?php if ($comments === []): ?>
  <p class="px-5 py-8 text-center text-ash"><?= $isMe ? 'Je prikbord is nog leeg. Hier schrijven andere spelers iets voor jou.' : 'Nog niets opgehangen. Schrijf jij het eerste briefje?' ?></p>
<?php else: ?>
  <ul>
<?php foreach ($comments as $comment): ?>
    <li class="rij">
      <div class="flex items-center gap-3">
        <img src="<?= e(avatar($comment['avatar'])) ?>" alt="" class="size-10 rounded-full object-cover" loading="lazy">
        <p class="min-w-0 leading-tight"><?= player_link($comment['username']) ?><span class="block text-sm text-ash"><?= day($comment['created_at']) ?></span></p>
      </div>
      <p class="mt-2 break-words"><?= PlainText::html($comment['message']) ?></p>
<?php if ($isMe || (int) $comment['author_id'] === $player->id || $player->role->isStaff()): ?>
      <form method="post" action="/prikbord/<?= (int) $comment['id'] ?>/verwijderen" data-confirm="Haal je dit briefje van <?= e($comment['username']) ?> weg?"><?= csrf_field() ?><button class="inline-flex min-h-11 items-center gap-1.5 text-sm text-ash hover:text-white hover:underline"><?= icon('trash-2', 'size-4') ?> Weghalen</button></form>
<?php endif ?>
    </li>
<?php endforeach ?>
  </ul>
<?php endif ?>
</section>
<?= $pager->links() ?>
