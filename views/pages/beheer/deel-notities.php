<?php

/**
 * Notities met een veld om er een bij te schrijven.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var list<array> $notes
 * @var string $action
 * @var string $back
 * @var string $empty
 */

use App\Game\{Markup, Role};

?>
  <form method="post" action="<?= e($action) ?>" class="grid gap-2 border-b border-coal-700 p-4">
    <?= csrf_field() ?>
    <label class="sr-only" for="notitie">Notitie</label>
    <textarea class="veld py-2" id="notitie" name="body" rows="2" maxlength="1000" required placeholder="Alleen de crew leest dit"><?= e(old('body')) ?></textarea>
    <button class="knop-zacht"><?= icon('plus', 'size-4') ?> Notitie bewaren</button>
  </form>
<?php if ($notes === []): ?>
  <p class="p-4 text-ash"><?= e($empty) ?></p>
<?php else: ?>
  <ul>
<?php foreach ($notes as $note): ?>
    <li class="rij">
      <div class="opmaak space-y-2"><?= Markup::html($note['body']) ?></div>
      <div class="mt-1 flex flex-wrap items-center justify-between gap-2 text-sm text-ash">
        <span><?= e($note['author_name']) ?>, <?= day($note['created_at']) ?></span>
<?php if ((int) $note['author_id'] === $player->id || $player->role === Role::Admin): ?>
        <form method="post" action="/beheer/notities/<?= (int) $note['id'] ?>/wissen" data-confirm="Wis je deze notitie van <?= e($note['author_name']) ?>?"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><button class="inline-flex min-h-11 items-center gap-2 font-semibold hover:text-white"><?= icon('trash-2', 'size-4') ?> Wissen</button></form>
<?php endif ?>
      </div>
    </li>
<?php endforeach ?>
  </ul>
<?php endif ?>
