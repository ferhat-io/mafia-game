<?php

/**
 * Openbaar profiel van een bende.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player    $player
 * @var App\Game\Gang      $gang
 * @var list<array>        $members
 * @var list<array>        $wars
 * @var array|null         $application eigen sollicitatie bij deze bende
 * @var App\Game\Gang|null $mine        andere bende van de speler
 * @var bool               $atWar
 * @var bool               $canDeclare
 */

use App\Game\Markup;

$own = $player->gangId === $gang->id;
$intro = $gang->leader === null ? 'Deze bende heeft nu geen leider.' : "Geleid door {$gang->leader}" . ($gang->underboss === null ? '.' : ", met {$gang->underboss} als onderbaas.");
?>
<?= partial('partials/page-head', ['title' => $gang->title(), 'intro' => $intro, 'image' => 'gangster', 'tiles' => [
    ['Leden', "{$gang->size} van {$gang->capacity}", 'users'],
    ['Respect', num($gang->respect), 'trophy'],
    ['Oorlogen', num($gang->wars), 'swords'],
    ['Opgericht', strstr(day($gang->createdAt), ' om ', true), 'flag'],
]]) ?>
<?= partial('pages/bendes/_tabs') ?>

<div class="grid gap-4 md:grid-cols-2">
  <section class="kaart p-5">
    <h2 class="kop text-xl">Over de <b>bende</b></h2>
    <div class="opmaak mt-2 space-y-2 text-bone/85"><?= $gang->description === '' ? '<p class="text-ash">De leiding heeft nog niets geschreven.</p>' : Markup::html($gang->description) ?></div>
  </section>

  <section class="kaart-rood flex flex-col p-5">
<?php if ($own): ?>
    <h2 class="kop text-xl">Dit is <b>jouw bende</b></h2>
    <p class="mt-1 mb-4 text-bone/85">Zo zien andere spelers jullie.</p>
    <a href="/bende" class="knop mt-auto w-full">Naar je bende</a>
<?php elseif ($application !== null): ?>
    <h2 class="kop text-xl">Je sollicitatie <b>loopt</b></h2>
    <p class="mt-1 mb-4 text-bone/85">Verstuurd op <?= day($application['created_at']) ?>. De leiding beslist. Je krijgt het te zien bij je gebeurtenissen.</p>
    <form method="post" action="/bende/sollicitatie/<?= $application['id'] ?>/intrekken" class="mt-auto"><?= csrf_field() ?><button class="knop-zacht w-full">Sollicitatie intrekken</button></form>
<?php elseif ($player->gangId === null): ?>
    <h2 class="kop text-xl">Wil je erbij <b>horen</b>?</h2>
    <p class="mt-1 text-bone/85"><?= $gang->full() ? 'De bende zit nu vol. Je kan solliciteren, maar de leiding moet eerst plaats maken.' : 'Vertel kort waarom ze jou moeten nemen. De leiding beslist.' ?></p>
    <form method="post" action="/bende/<?= $gang->id ?>/solliciteren" class="mt-3 flex flex-1 flex-col gap-3">
      <?= csrf_field() ?>
      <label class="sr-only" for="motivation">Waarom moeten ze jou nemen?</label>
      <textarea class="veld flex-1 py-2" id="motivation" name="motivation" rows="3" maxlength="<?= config('bendes.motivation_max') ?>" placeholder="Waarom moeten ze jou nemen?"></textarea>
      <button class="knop w-full"><?= icon('user-plus') ?> Solliciteren</button>
    </form>
<?php elseif ($atWar): ?>
    <h2 class="kop text-xl">Jullie zijn in <b>oorlog</b></h2>
    <p class="mt-1 mb-4 text-bone/85">Elk gevecht dat je van een lid wint, pakt <?= config('bendes.respect_per_win') ?> respect af.</p>
    <a href="/bende/oorlog" class="knop mt-auto w-full"><?= icon('swords') ?> Naar de oorlog</a>
<?php elseif ($canDeclare): ?>
    <h2 class="kop text-xl">Staan ze in de <b>weg</b>?</h2>
    <p class="mt-1 mb-4 text-bone/85">Je mag namens <?= e($mine->name) ?> de oorlog verklaren.</p>
    <a href="/bende/oorlog?tegen=<?= $gang->id ?>" class="knop mt-auto w-full"><?= icon('swords') ?> Oorlog verklaren</a>
<?php else: ?>
    <h2 class="kop text-xl">Wil je erbij <b>horen</b>?</h2>
    <p class="mt-1 mb-4 text-bone/85">Je kan maar in een bende tegelijk zitten.</p>
    <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Je zit al in <?= e($mine->name ?? 'een bende') ?></p>
<?php endif ?>
  </section>
</div>

<?php if ($wars !== []): ?>
<section class="kaart mt-4">
  <h2 class="kop kaart-kop">In <b>oorlog</b> met</h2>
  <ul>
<?php foreach ($wars as $war): ?>
    <li class="rij flex items-start gap-3"><?= icon('swords', 'mt-1 size-4 text-blood-400') ?><p class="min-w-0"><a href="/bende/<?= $war['enemy_id'] ?>" class="font-semibold text-white hover:underline"><?= e($war['enemy']) ?></a><span class="block text-sm text-ash"><?= num($war['our_wins']) ?> keer gewonnen en <?= num($war['their_wins']) ?> keer verloren sinds <?= day($war['started_at']) ?></span></p></li>
<?php endforeach ?>
  </ul>
</section>
<?php endif ?>

<section class="kaart mt-4 overflow-hidden">
  <h2 class="kop kaart-kop">De <b>leden</b></h2>
  <ul class="-mb-px grid md:grid-cols-2">
<?php foreach ($members as $member): ?>
    <li class="border-b border-coal-700 p-4">
      <div class="flex items-center gap-3">
        <img src="<?= e(avatar($member['avatar'])) ?>" alt="" class="size-11 rounded-full object-cover">
        <div class="min-w-0"><?= player_link($member['name']) ?><p class="text-sm text-ash"><?= $member['role'] ?>, level <?= $member['level'] ?>, <?= match ($member['days']) { 0 => 'nieuw lid', 1 => '1 dag lid', default => num($member['days']) . ' dagen lid' } ?></p></div>
      </div>
<?php if ($atWar): ?>
      <a href="/aanvallen/<?= rawurlencode($member['name']) ?>" class="knop-zacht mt-3 w-full"><?= icon('swords', 'size-4') ?> Aanvallen</a>
<?php endif ?>
    </li>
<?php endforeach ?>
  </ul>
</section>
