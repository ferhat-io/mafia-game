<?php

/**
 * Na een gewonnen gevecht: wat doe je met de verliezer?
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Finish;

/** @var array $pending */
$seconds = max(1, strtotime($pending['created_at']) + (int) config('straat.fight.finish_minutes') * 60 - time());
?>
<section class="kaart-rood mb-5 p-5">
  <h2 class="kop text-xl">Wat doe je met <b><?= e($pending['defender']) ?></b>?</h2>
  <p class="mt-1 text-bone/90">Nog <b class="text-white"><?= countdown($seconds) ?></b> om te kiezen. Daarna ben je te laat.</p>
  <div class="mt-4 grid gap-3 md:grid-cols-3">
<?php foreach (Finish::cases() as $finish): ?>
    <form method="post" action="/gevecht/<?= (int) $pending['id'] ?>" class="flex flex-col rounded-ui bg-black/55 p-4">
      <?= csrf_field() ?>
      <input type="hidden" name="keuze" value="<?= $finish->value ?>">
      <p class="mb-4 text-bone/90"><?= e($finish->text()) ?></p>
      <button class="knop mt-auto w-full"><?= icon($finish->icon()) ?> <?= $finish->label() ?></button>
    </form>
<?php endforeach ?>
  </div>
</section>
