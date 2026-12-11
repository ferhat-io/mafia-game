<?php

/**
 * Overzicht van je bende: mededeling, wat er loopt, prikbord en gebeurtenissen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var App\Game\Gang   $gang
 * @var int             $waiting
 * @var array|null      $job
 * @var list<array>     $wars
 * @var list<array>     $posts
 * @var list<array>     $events
 * @var App\Core\Pager  $pager
 */

use App\Game\{GangRight, Markup};

$role = $gang->role($player->id);
?>
<?= partial('pages/bendes/_kop', ['gang' => $gang, 'waiting' => $waiting, 'intro' => match ($role) {
    'Leider' => 'Jij leidt deze bende.',
    'Onderbaas' => 'Jij bent de onderbaas van deze bende.',
    default => $gang->leader === null ? 'Jouw bende.' : "Jij bent lid. {$gang->leader} heeft de leiding.",
}]) ?>

<?php if ($gang->announcement !== '' || in_array(GangRight::Texts, $rights, true)): ?>
<section class="kaart-rood mb-4 p-5">
  <h2 class="kop flex items-center gap-2.5 text-xl"><?= icon('megaphone', 'size-5 text-blood-400') ?><span>Van de <b>leiding</b></span></h2>
<?php if ($gang->announcement !== ''): ?>
  <div class="opmaak mt-2 space-y-2"><?= Markup::html($gang->announcement) ?></div>
<?php else: ?>
  <p class="mt-1 text-bone/85">Nog geen mededeling. Vertel je leden wat er vandaag moet gebeuren.</p>
  <a href="/bende/leiding#teksten" class="knop-zacht mt-4 w-full sm:w-auto">Mededeling schrijven</a>
<?php endif ?>
</section>
<?php endif ?>

<div class="grid gap-4 md:grid-cols-2 md:grid-rows-[auto_1fr]">
  <section class="kaart md:col-start-2 md:row-start-1">
    <h2 class="kop kaart-kop">Nu <b>bezig</b></h2>
    <ul>
<?php if ($waiting > 0): ?>
      <li class="rij"><a href="/bende/leiding" class="flex items-start gap-3 hover:underline"><?= icon('user-plus', 'mt-1 size-4 text-gold') ?><span><b><?= $waiting === 1 ? '1 speler wil' : "{$waiting} spelers willen" ?> bij de bende</b><span class="block text-sm text-ash">Bekijk de sollicitaties</span></span></a></li>
<?php endif ?>
<?php if ($job !== null): ?>
      <li class="rij"><a href="/bende/misdaad" class="flex items-start gap-3 hover:underline"><?= icon($job['icon'], 'mt-1 size-4 text-gold') ?><span><b><?= e($job['name']) ?></b><span class="block text-sm text-ash">In voorbereiding, nog <?= $job['seconds'] > 0 ? countdown($job['seconds']) : 'heel even' ?></span></span></a></li>
<?php else: ?>
      <li class="rij"><a href="/bende/misdaad" class="flex items-start gap-3 hover:underline"><?= icon('skull', 'mt-1 size-4 text-ash') ?><span>Geen misdaad in voorbereiding<span class="block text-sm text-ash"><?= in_array(GangRight::Crime, $rights, true) ? 'Kies de volgende klus' : 'De leiding kiest de volgende klus' ?></span></span></a></li>
<?php endif ?>
<?php foreach ($wars as $war): ?>
      <li class="rij"><a href="/bende/oorlog" class="flex items-start gap-3 hover:underline"><?= icon('swords', 'mt-1 size-4 text-blood-400') ?><span><b>Oorlog met <?= e($war['enemy']) ?></b><span class="block text-sm text-ash"><?= $war['offer'] === 'theirs' ? 'Ze willen zich overgeven' : num($war['our_wins']) . ' gewonnen, ' . num($war['their_wins']) . ' verloren' ?></span></span></a></li>
<?php endforeach ?>
<?php if ($wars === []): ?>
      <li class="rij"><a href="/bende/oorlog" class="flex items-start gap-3 hover:underline"><?= icon('swords', 'mt-1 size-4 text-ash') ?><span>Geen oorlog<span class="block text-sm text-ash">Jullie leven met iedereen in vrede</span></span></a></li>
<?php endif ?>
    </ul>
  </section>

  <section class="kaart md:col-start-1 md:row-span-2 md:row-start-1" id="prikbord">
    <h2 class="kop kaart-kop">Het <b>prikbord</b></h2>
    <form method="post" action="/bende/prikbord" class="grid gap-3 border-b border-coal-700 p-4">
      <?= csrf_field() ?>
      <label class="sr-only" for="body">Schrijf iets voor de bende</label>
      <textarea class="veld py-2" id="body" name="body" rows="2" maxlength="<?= config('bendes.post_max') ?>" required placeholder="Schrijf iets voor de bende"></textarea>
      <button class="knop w-full">Ophangen</button>
    </form>
    <ul>
<?php foreach ($posts as $post): $mine = (int) $post['user_id'] === $player->id; ?>
      <li class="rij">
        <div class="flex items-center gap-3">
          <img src="<?= e(avatar($post['avatar'])) ?>" alt="" class="size-10 rounded-full object-cover">
          <div class="min-w-0"><?= player_link($post['username']) ?><p class="text-sm text-ash"><?= day($post['created_at']) ?><?= $post['edited_at'] !== null ? ', aangepast' : '' ?></p></div>
        </div>
        <div class="opmaak mt-2 space-y-2"><?= Markup::html($post['body']) ?></div>
<?php if ($mine || $gang->isBoss($player->id)): ?>
        <details class="group mt-1">
          <summary class="flex min-h-11 w-max list-none items-center gap-2 text-sm text-ash hover:text-white [&::-webkit-details-marker]:hidden"><?= icon('pencil', 'size-4') ?>Aanpassen</summary>
          <form method="post" action="/bende/prikbord/<?= $post['id'] ?>" class="hidden gap-3 group-open:grid">
            <?= csrf_field() ?>
            <label class="sr-only" for="post-<?= $post['id'] ?>">Je bericht</label>
            <textarea class="veld py-2" id="post-<?= $post['id'] ?>" name="body" rows="3" maxlength="<?= config('bendes.post_max') ?>" required><?= e($post['body']) ?></textarea>
            <div class="grid grid-cols-2 gap-3">
              <button class="knop px-2">Bewaren</button>
              <button class="knop-zacht px-2" formaction="/bende/prikbord/<?= $post['id'] ?>/wissen" formnovalidate data-confirm="Haal je dit bericht van <?= $mine ? 'jezelf' : e($post['username']) ?> van het prikbord? Het is dan weg.">Wissen</button>
            </div>
          </form>
        </details>
<?php endif ?>
      </li>
<?php endforeach ?>
<?php if ($posts === []): ?>
      <li class="rij text-ash">Er hangt nog niets. Schrijf het eerste bericht.</li>
<?php endif ?>
    </ul>
<?php if ($pager->pages > 1): ?>
    <div class="p-4 pt-0"><?= $pager->links() ?></div>
<?php endif ?>
  </section>

  <section class="kaart md:col-start-2 md:row-start-2">
    <h2 class="kop kaart-kop">Laatste <b>gebeurtenissen</b></h2>
    <?= partial('pages/bendes/_gebeurtenissen', ['events' => $events]) ?>
  </section>
</div>
