<?php

/**
 * Alle soorten spelinhoud.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array<string, list<App\Game\Admin\Sheet>> $groups
 */

?>
<?= partial('partials/page-head', ['title' => 'Spelinhoud', 'intro' => 'Alles wat er in het spel bestaat. Wat je hier verandert, geldt meteen voor iedereen.', 'image' => 'wapens']) ?>
<?php foreach ($groups as $head => $sheets): ?>
<section class="mb-5">
  <h2 class="mb-2 text-xl"><?= e($head) ?></h2>
  <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-4">
<?php foreach ($sheets as $sheet): ?>
    <a href="/beheer/inhoud/<?= $sheet->key ?>" class="kaart flex min-w-0 flex-col gap-1 p-4 transition hover:border-blood-500"><?= icon($sheet->icon, 'size-6 text-blood-400') ?><b class="mt-1 block text-white"><?= e($sheet->title) ?></b><span class="text-sm text-ash"><?= num($sheet->count()) ?> in het spel</span></a>
<?php endforeach ?>
  </div>
</section>
<?php endforeach ?>
