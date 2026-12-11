<?php

/**
 * Polls die nog lopen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player       $player
 * @var list<App\Game\Poll>   $polls
 */

$todo = count(array_filter($polls, static fn (App\Game\Poll $p): bool => $p->mine === null));
?>
<?= partial('partials/page-head', [
    'title' => 'Polls',
    'intro' => 'De crew wil weten wat jij denkt. Je stemt een keer per poll, daarna zie je de uitslag.',
    'image' => 'stad',
    'tiles' => [['Lopende polls', num(count($polls)), 'vote'], ['Nog te stemmen', num($todo), 'circle-help']],
]) ?>
<?= partial('partials/tabs', ['tabs' => [['Nu bezig', '/polls'], ['Afgelopen', '/polls/afgelopen']]]) ?>
<?php if ($polls === []): ?>
<?= partial('partials/empty', ['icon' => 'vote', 'text' => 'Er loopt nu geen poll. Kom later nog eens kijken.', 'href' => '/polls/afgelopen', 'label' => 'Afgelopen polls']) ?>
<?php endif ?>
<div class="grid gap-4">
<?php foreach ($polls as $poll): ?>
  <section class="<?= $poll->mine === null ? 'kaart-rood' : 'kaart' ?> p-5">
    <h2 class="text-xl font-semibold break-words"><?= e($poll->question) ?></h2>
<?php if ($poll->mine === null): ?>
    <form method="post" action="/polls/<?= $poll->id ?>" class="mt-4 grid gap-2">
      <?= csrf_field() ?>
<?php foreach ($poll->options as $option): ?>
      <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-ui border border-white/15 bg-black/50 px-4 py-2 has-checked:border-gold has-checked:bg-black/80 has-focus-visible:outline-2 has-focus-visible:outline-gold">
        <input type="radio" name="option" value="<?= $option['id'] ?>" required class="size-5 shrink-0 appearance-none rounded-full border-2 border-ash bg-black checked:border-[6px] checked:border-gold focus-visible:outline-none"><span class="min-w-0 break-words"><?= e($option['label']) ?></span>
      </label>
<?php endforeach ?>
      <button class="knop mt-2 sm:justify-self-start"><?= icon('vote', 'size-4') ?> Stemmen</button>
    </form>
<?php elseif ($poll->isHidden): ?>
    <p class="mt-3 text-bone/85">Je stemde <b class="text-gold"><?= e($poll->label($poll->mine)) ?></b>. De uitslag zie je als de poll sluit.</p>
<?php else: ?>
    <div class="mt-4"><?= partial('pages/gemeenschap/poll-uitslag', ['poll' => $poll]) ?></div>
<?php endif ?>
    <p class="mt-4 text-sm text-ash"><?= num($poll->votes) ?> <?= $poll->votes === 1 ? 'stem' : 'stemmen' ?>, gestart op <?= day($poll->createdAt) ?></p>
<?php if (App\Game\Admin\Rights::can($player, 'news')): ?>
    <form method="post" action="/polls/<?= $poll->id ?>/sluiten" class="mt-3" data-confirm="Sluit je deze poll? Daarna kan niemand nog stemmen."><?= csrf_field() ?><button class="knop-zacht"><?= icon('lock', 'size-4') ?> Poll sluiten</button></form>
<?php endif ?>
  </section>
<?php endforeach ?>
</div>
<?php if (App\Game\Admin\Rights::can($player, 'news')): ?>
<form method="post" action="/polls" class="kaart mt-4 grid gap-4 p-5">
  <h2 class="kop text-xl">Nieuwe <b>poll</b></h2>
  <?= csrf_field() ?>
  <div>
    <label class="veld-label" for="question">Vraag</label>
    <input class="veld" id="question" name="question" required minlength="5" maxlength="200" value="<?= e(old('question')) ?>">
  </div>
  <div>
    <label class="veld-label" for="options">Antwoorden, elk op een eigen regel</label>
    <textarea class="veld py-2.5" id="options" name="options" rows="5" required><?= e(old('options')) ?></textarea>
  </div>
  <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="hidden" value="1" class="size-5 accent-gold"> Hou de uitslag geheim tot de poll sluit</label>
  <div><button class="knop max-sm:w-full"><?= icon('plus', 'size-4') ?> Poll starten</button></div>
</form>
<?php endif ?>
