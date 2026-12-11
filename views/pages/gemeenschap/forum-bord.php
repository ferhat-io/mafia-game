<?php

/**
 * Een bord van het forum met zijn onderwerpen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array          $board
 * @var list<array>    $topics
 * @var App\Core\Pager $pager
 * @var string|null    $locked
 */

?>
<?= partial('partials/page-head', [
    'title' => $board['name'],
    'intro' => $board['description'],
    'image' => 'straat',
    'tiles' => [['Onderwerpen', num($board['topics']), 'messages-square'], ['Berichten', num($board['posts']), 'message-circle']],
]) ?>
<div class="mb-4 flex flex-wrap gap-2">
<?php if ($locked === null): ?>
  <a href="/forum/bord/<?= e($board['slug']) ?>/nieuw" class="knop"><?= icon('message-square-plus') ?> Nieuw onderwerp</a>
<?php else: ?>
  <p class="knop-slot"><?= icon('lock', 'size-4') ?><?= e($locked) ?></p>
<?php endif ?>
  <a href="/forum" class="knop-zacht"><?= icon('arrow-left', 'size-4') ?> Alle borden</a>
</div>
<?php if ($topics === []): ?>
<?= partial('partials/empty', ['icon' => 'messages-square', 'text' => 'Hier staat nog niets. Open jij het eerste onderwerp?']) ?>
<?php else: ?>
<ul class="kaart">
<?php foreach ($topics as $topic): ?>
  <li class="rij">
    <div class="grid gap-x-6 gap-y-1 md:grid-cols-[minmax(0,1fr)_minmax(0,13rem)] md:items-center">
      <div class="min-w-0">
        <a href="/forum/onderwerp/<?= (int) $topic['id'] ?>" class="flex items-start gap-2.5 py-1 text-base font-semibold text-white hover:underline"><?= icon($topic['is_pinned'] ? 'pin' : ($topic['is_locked'] ? 'lock' : 'message-square'), 'mt-1 size-4 ' . ($topic['is_pinned'] ? 'text-gold' : 'text-blood-400')) ?><span class="min-w-0 break-words"><?= e($topic['title']) ?></span></a>
        <p class="pl-6.5 text-sm text-ash">door <?= e($topic['author_name']) ?>, <?= num($topic['replies']) ?> <?= (int) $topic['replies'] === 1 ? 'antwoord' : 'antwoorden' ?><?= $topic['is_locked'] ? ', gesloten' : '' ?></p>
      </div>
      <p class="max-md:pl-6.5 text-sm text-ash"><a href="/forum/bericht/<?= (int) $topic['last_id'] ?>" class="inline-block py-1 hover:text-white hover:underline">Laatste: <?= e($topic['last_name']) ?>, <?= ago($topic['last_post_at']) ?></a></p>
    </div>
  </li>
<?php endforeach ?>
</ul>
<?= $pager->links() ?>
<?php endif ?>
