<?php

/**
 * Een nieuw onderwerp openen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array $board
 */

?>
<?= partial('partials/page-head', ['title' => 'Nieuw onderwerp', 'intro' => "Je schrijft op het bord {$board['name']}. Een duidelijke titel krijgt meer antwoorden.", 'image' => 'straat']) ?>
<form method="post" action="/forum/bord/<?= e($board['slug']) ?>" class="kaart grid gap-4 p-5">
  <?= csrf_field() ?>
  <div>
    <label class="veld-label" for="title">Titel</label>
    <input class="veld" id="title" name="title" required minlength="3" maxlength="80" value="<?= e(old('title')) ?>">
  </div>
  <?= partial('pages/gemeenschap/tekstveld', ['label' => 'Bericht', 'value' => old('body')]) ?>
  <div class="flex flex-wrap gap-2">
    <button class="knop"><?= icon('send', 'size-4') ?> Plaatsen</button>
    <a href="/forum/bord/<?= e($board['slug']) ?>" class="knop-zacht">Annuleren</a>
  </div>
</form>
