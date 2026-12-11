<?php

/**
 * Onderdelen met instellingen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array<string, array> $parts
 */

?>
<?= partial('partials/page-head', ['title' => 'Instellingen', 'intro' => 'Prijzen, kansen en grenzen van het spel. Een wijziging geldt meteen.']) ?>
<div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
<?php foreach ($parts as $key => $part): ?>
  <a href="/beheer/instellingen/<?= $key ?>" class="kaart flex items-start gap-4 p-4 transition hover:border-blood-500"><?= icon($part['icon'], 'mt-1 size-6 text-blood-400') ?><span class="min-w-0"><b class="block text-white"><?= e($part['label']) ?></b><span class="block text-sm text-ash"><?= e($part['text']) ?></span><?= $part['changed'] > 0 ? '<span class="block text-sm font-semibold text-gold">' . num($part['changed']) . ' aangepast</span>' : '' ?></span></a>
<?php endforeach ?>
</div>
