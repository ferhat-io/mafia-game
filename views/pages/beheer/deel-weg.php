<?php

/**
 * Iets voorgoed weghalen; de naam moet overgetypt worden.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string $action
 * @var string $text wat er gebeurt
 * @var string $name
 * @var string $button
 * @var bool $ask vraag ook een reden
 */

?>
<section class="kaart p-5">
  <h2 class="kop text-xl"><?= e($button) ?>: <b><?= e($name) ?></b></h2>
  <p class="mt-1 text-bone/85"><?= e($text) ?></p>
  <form method="post" action="<?= e($action) ?>" class="mt-4 grid gap-3" data-confirm="<?= e("{$button}: {$name}? Dat kan je niet terugdraaien.") ?>">
    <?= csrf_field() ?>
<?php if ($ask): ?>
    <div><label class="veld-label" for="reden-weg">Waarom</label><input class="veld" id="reden-weg" name="reason" required minlength="3" maxlength="150" placeholder="De betrokken spelers krijgen dit te lezen"></div>
<?php endif ?>
    <div><label class="veld-label" for="typed">Typ de naam over</label><input class="veld" id="typed" name="typed" required autocomplete="off" autocapitalize="off" placeholder="<?= e($name) ?>"></div>
    <button class="knop-zacht"><?= icon('trash-2', 'size-4') ?> <?= e($button) ?></button>
  </form>
</section>
