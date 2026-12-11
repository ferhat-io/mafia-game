<?php

/**
 * Een bericht aanpassen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array $post
 */

?>
<?= partial('partials/page-head', ['title' => 'Bericht bewerken', 'intro' => "In het onderwerp {$post['topic']['title']}.", 'image' => 'straat']) ?>
<form method="post" action="/forum/bericht/<?= (int) $post['id'] ?>/bewerken" class="kaart grid gap-4 p-5">
  <?= csrf_field() ?>
<?php if ($post['is_first']): ?>
  <div>
    <label class="veld-label" for="title">Titel</label>
    <input class="veld" id="title" name="title" required minlength="3" maxlength="80" value="<?= e(old('title') ?: $post['topic']['title']) ?>">
  </div>
<?php endif ?>
  <?= partial('pages/gemeenschap/tekstveld', ['label' => 'Bericht', 'value' => old('body') ?: $post['body']]) ?>
  <div class="flex flex-wrap gap-2">
    <button class="knop"><?= icon('check', 'size-4') ?> Bewaren</button>
    <a href="/forum/bericht/<?= (int) $post['id'] ?>" class="knop-zacht">Annuleren</a>
  </div>
</form>
