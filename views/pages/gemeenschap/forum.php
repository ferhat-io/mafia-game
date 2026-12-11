<?php

/**
 * Forum: alle borden.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var list<array>     $boards
 */

use App\Game\Forum;

$written = (int) App\Core\Db::value('SELECT COUNT(*) FROM forum_posts WHERE user_id = ?', [$player->id]);
?>
<?= partial('partials/page-head', [
    'title' => 'Forum',
    'intro' => 'Praat met andere spelers, zoek een bende of doe zaken.',
    'image' => 'straat',
    'tiles' => [
        ['Onderwerpen', num(array_sum(array_column($boards, 'topics'))), 'messages-square'],
        ['Berichten', num(array_sum(array_column($boards, 'posts'))), 'message-circle'],
        ['Jouw berichten', num($written), 'pencil'],
        ['Jouw titel', Forum::rank($written)],
    ],
]) ?>
<ul class="kaart">
<?php foreach ($boards as $board): ?>
  <li class="rij !py-4">
    <div class="grid gap-x-6 gap-y-3 md:grid-cols-[minmax(0,1fr)_minmax(0,15rem)] md:items-center">
      <div class="flex items-start gap-4">
        <span class="grid size-11 shrink-0 place-items-center rounded-ui bg-blood-900 text-blood-400"><?= icon($board['icon'], 'size-5') ?></span>
        <div class="min-w-0">
          <h2 class="text-xl font-semibold"><a href="/forum/bord/<?= e($board['slug']) ?>" class="hover:text-blood-400"><?= e($board['name']) ?></a></h2>
          <p class="text-ash"><?= e($board['description']) ?></p>
          <p class="mt-1 text-sm text-ash"><?= num($board['topics']) ?> <?= (int) $board['topics'] === 1 ? 'onderwerp' : 'onderwerpen' ?>, <?= num($board['posts']) ?> <?= (int) $board['posts'] === 1 ? 'bericht' : 'berichten' ?></p>
        </div>
      </div>
<?php if ($board['last_id'] !== null): ?>
      <div class="min-w-0 max-md:pl-15 text-sm">
        <a href="/forum/bericht/<?= (int) $board['last_id'] ?>" class="block truncate py-1 font-semibold text-white hover:underline"><?= e($board['last_title']) ?></a>
        <p class="text-ash">Laatste: <?= e($board['last_name']) ?>, <?= ago($board['last_at']) ?></p>
      </div>
<?php endif ?>
    </div>
  </li>
<?php endforeach ?>
</ul>
