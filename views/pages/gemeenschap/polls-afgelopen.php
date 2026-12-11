<?php

/**
 * Polls die gesloten zijn, met de winnaar.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<App\Game\Poll> $polls
 * @var App\Core\Pager      $pager
 */

?>
<?= partial('partials/page-head', [
    'title' => 'Afgelopen polls',
    'intro' => 'Hier zie je wat de stad koos.',
    'image' => 'stad',
    'tiles' => [['Afgelopen polls', num($pager->total), 'vote']],
]) ?>
<?= partial('partials/tabs', ['tabs' => [['Nu bezig', '/polls'], ['Afgelopen', '/polls/afgelopen']]]) ?>
<?php if ($polls === []): ?>
<?= partial('partials/empty', ['icon' => 'vote', 'text' => 'Er is nog geen poll afgelopen.', 'href' => '/polls', 'label' => 'Lopende polls']) ?>
<?php endif ?>
<div class="grid gap-4">
<?php foreach ($polls as $poll): ?>
  <section class="kaart p-5">
    <h2 class="mb-4 text-xl font-semibold break-words"><?= e($poll->question) ?></h2>
    <?= partial('pages/gemeenschap/poll-uitslag', ['poll' => $poll]) ?>
    <p class="mt-4 text-sm text-ash"><?= num($poll->votes) ?> <?= $poll->votes === 1 ? 'stem' : 'stemmen' ?>, gesloten op <?= day($poll->closedAt) ?></p>
  </section>
<?php endforeach ?>
</div>
<?= $pager->links() ?>
