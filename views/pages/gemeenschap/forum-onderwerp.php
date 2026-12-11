<?php

/**
 * Een onderwerp met zijn berichten en het antwoordveld.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var array           $topic
 * @var list<array>     $posts
 * @var App\Core\Pager  $pager
 * @var string|null     $locked
 * @var string          $quote
 * @var list<array>     $boards
 */

use App\Game\{Forum, Markup, Role};

$url = "/forum/onderwerp/{$topic['id']}";
$tool = 'inline-flex min-h-11 items-center gap-1.5 rounded-ui px-2 text-sm font-semibold text-ash hover:bg-white/5 hover:text-white';
?>
<?= partial('partials/page-head', [
    'title' => $topic['title'],
    'intro' => "Gestart door {$topic['author_name']} op " . day($topic['created_at']) . '.',
    'tiles' => [
        ['Bord', $topic['board']],
        ['Antwoorden', num($pager->total - 1)],
        ...($topic['is_locked'] ? [['Status', 'Gesloten']] : []),
    ],
]) ?>
<div class="mb-4 flex flex-wrap gap-2">
<?php if ($locked === null): ?>
  <a href="#antwoord" class="knop"><?= icon('reply', 'size-4') ?> Antwoorden</a>
<?php endif ?>
  <a href="/forum/bord/<?= e($topic['slug']) ?>" class="knop-zacht"><?= icon('arrow-left', 'size-4') ?> <?= e($topic['board']) ?></a>
</div>

<div class="grid grid-cols-[minmax(0,1fr)] gap-3">
<?php foreach ($posts as $i => $post): $isFirst = $pager->page === 1 && $i === 0; $crew = $post['user_id'] === null ? $post['author_name'] === 'De crew' : Role::from($post['role'])->isStaff(); ?>
  <article id="bericht-<?= (int) $post['id'] ?>" class="kaart scroll-mt-32 md:grid md:grid-cols-[10rem_minmax(0,1fr)] target:border-gold/60">
    <header class="flex items-center gap-3 border-coal-700 px-4 py-3 max-md:border-b md:flex-col md:border-r md:py-5 md:text-center">
      <img src="<?= e(avatar($post['avatar'])) ?>" alt="" class="size-12 rounded-full object-cover md:size-16">
      <div class="min-w-0">
        <p class="truncate"><?= $post['user_id'] !== null ? player_link($post['author_name']) : '<b class="text-white">' . e($post['author_name']) . '</b>' ?></p>
<?php if ($crew): ?>
        <p class="text-sm font-semibold text-gold">Crew</p>
<?php elseif ($post['user_id'] !== null): ?>
        <p class="text-sm text-ash"><?= e(Forum::rank((int) $post['written'])) ?>, level <?= num($post['level']) ?></p>
<?php else: ?>
        <p class="text-sm text-ash">Speelt niet meer</p>
<?php endif ?>
      </div>
    </header>
    <div class="flex flex-col">
      <div class="opmaak flex-1 space-y-3 px-4 pt-4 pb-2"><?= Markup::html($post['body']) ?></div>
      <footer class="px-4 pb-2">
        <p class="text-sm text-ash"><?= day($post['created_at']) ?><?= $post['edited_at'] !== null ? ', aangepast door ' . e($post['edited_by']) . ' op ' . day($post['edited_at']) : '' ?></p>
        <div class="-mx-2 flex flex-wrap items-center gap-x-1">
<?php if ($locked === null): ?>
          <a href="<?= $url ?>?<?= $pager->page > 1 ? "p={$pager->page}&amp;" : '' ?>citeer=<?= (int) $post['id'] ?>#antwoord" class="<?= $tool ?>"><?= icon('quote', 'size-4') ?> Citeer</a>
<?php endif ?>
<?php if (Forum::canEdit($player, $post, $topic)): ?>
          <a href="/forum/bericht/<?= (int) $post['id'] ?>/bewerken" class="<?= $tool ?>"><?= icon('pencil', 'size-4') ?> Bewerk</a>
<?php if (!$isFirst || $pager->total === 1): ?>
          <form method="post" action="/forum/bericht/<?= (int) $post['id'] ?>/wissen" data-confirm="<?= $isFirst ? 'Wis je dit onderwerp? Dat kan je niet terugdraaien.' : 'Wis je dit bericht? Dat kan je niet terugdraaien.' ?>"><?= csrf_field() ?><button class="<?= $tool ?>"><?= icon('trash-2', 'size-4') ?> Wis</button></form>
<?php endif ?>
<?php endif ?>
<?php if ($post['user_id'] !== null && (int) $post['user_id'] !== $player->id): ?>
          <a href="/meldpunt?naam=<?= rawurlencode($post['author_name']) ?>&amp;bericht=<?= (int) $post['id'] ?>" class="<?= $tool ?>"><?= icon('flag', 'size-4') ?> Meld</a>
<?php endif ?>
        </div>
      </footer>
    </div>
  </article>
<?php endforeach ?>
</div>
<?= $pager->links() ?>

<?php if ($locked !== null): ?>
<p class="knop-slot mt-4 w-full"><?= icon('lock', 'size-4') ?><?= e($locked) ?></p>
<?php else: ?>
<form id="antwoord" method="post" action="<?= $url ?>" class="kaart mt-4 grid scroll-mt-32 gap-4 p-5">
  <h2 class="kop text-xl">Jouw <b>antwoord</b></h2>
  <?= csrf_field() ?>
  <?= partial('pages/gemeenschap/tekstveld', ['label' => 'Bericht', 'value' => old('body') ?: $quote]) ?>
  <div><button class="knop max-sm:w-full"><?= icon('send', 'size-4') ?> Plaatsen</button></div>
</form>
<?php endif ?>

<?php if ($boards !== []): ?>
<section class="kaart mt-4">
  <h2 class="kop kaart-kop">Voor de <b>crew</b></h2>
  <form method="post" action="<?= $url ?>/beheer" class="grid gap-3 p-4">
    <?= csrf_field() ?>
    <div class="flex flex-wrap gap-2">
      <button name="action" value="pin" class="knop-zacht"><?= icon($topic['is_pinned'] ? 'pin-off' : 'pin', 'size-4') ?> <?= $topic['is_pinned'] ? 'Losmaken' : 'Vastzetten' ?></button>
      <button name="action" value="lock" class="knop-zacht"><?= icon($topic['is_locked'] ? 'lock-open' : 'lock', 'size-4') ?> <?= $topic['is_locked'] ? 'Heropenen' : 'Sluiten' ?></button>
      <button name="action" value="delete" class="knop-zacht" data-confirm="Wis je het hele onderwerp met alle berichten? Dat kan je niet terugdraaien."><?= icon('trash-2', 'size-4') ?> Wissen</button>
    </div>
    <div class="grid gap-2 sm:grid-cols-[minmax(0,18rem)_auto] sm:justify-start">
      <label class="sr-only" for="board">Bord</label>
      <select class="veld" id="board" name="board">
<?php foreach ($boards as $board): ?>
        <option value="<?= e($board['slug']) ?>" <?= $board['slug'] === $topic['slug'] ? 'selected' : '' ?>><?= e($board['name']) ?></option>
<?php endforeach ?>
      </select>
      <button name="action" value="move" class="knop-zacht"><?= icon('folder-input', 'size-4') ?> Verplaatsen</button>
    </div>
  </form>
</section>
<?php endif ?>
