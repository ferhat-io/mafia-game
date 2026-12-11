<?php

/**
 * Meldingen over spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var list<array> $rows
 * @var App\Core\Pager $pager
 * @var bool $isOpen
 * @var array{reports: int, contact: int} $counts
 */

use App\Game\Admin\Reports;
use App\Game\Markup;

$states = ['handled' => ['Opgelost', 'text-money'], 'rejected' => ['Geen overtreding', 'text-ash']];
?>
<?= partial('partials/page-head', ['title' => 'Meldingen', 'intro' => 'Spelers die iets melden over een ander. De gemelde speler ziet niet wie het deed.']) ?>
<?= partial('pages/beheer/deel-meldtabs', ['counts' => $counts, 'isOpen' => $isOpen, 'path' => '/beheer/meldingen']) ?>
<?php if ($rows === []): ?>
<?= partial('partials/empty', ['icon' => 'circle-check', 'text' => $isOpen ? 'Geen open meldingen.' : 'Nog niets afgehandeld.']) ?>
<?php endif ?>
<div class="grid grid-cols-[minmax(0,1fr)] gap-4">
<?php foreach ($rows as $row): $refused = Reports::refused($player, $row['reported_id'], $row['reported_role']); ?>
  <article class="kaart p-5">
    <h2 class="text-xl"><?= e($row['reported'] ?? 'Verdwenen speler') ?></h2>
    <p class="text-sm text-ash">Gemeld door <?= $row['reporter'] === null ? 'een verdwenen speler' : player_link($row['reporter']) ?> op <?= day($row['created_at']) ?></p>
    <div class="opmaak mt-3 space-y-2"><?= Markup::html($row['body']) ?></div>
<?php if ($row['post_body'] !== null): ?>
    <blockquote class="mt-3 rounded-ui border-l-4 border-blood-600 bg-white/5 px-4 py-3 break-words text-ash"><?= e(Markup::plain($row['post_body'], 300)) ?> <a href="/forum/bericht/<?= (int) $row['post_id'] ?>" class="text-gold underline">Bekijk op het forum</a></blockquote>
<?php endif ?>
<?php if (!$isOpen): [$label, $color] = $states[$row['status']]; ?>
    <p class="mt-3 text-sm"><b class="<?= $color ?>"><?= $label ?></b> door <?= e($row['handler'] ?? 'iemand die weg is') ?> op <?= day($row['handled_at']) ?></p>
<?php endif ?>
    <div class="mt-4 flex flex-wrap gap-2">
<?php if ($row['reported_id'] !== null): ?>
      <a href="/beheer/speler/<?= (int) $row['reported_id'] ?>" class="knop-zacht max-sm:w-full"><?= icon('user', 'size-4') ?> Dossier</a>
<?php endif ?>
<?php if ($refused !== null): ?>
      <p class="knop-slot max-sm:w-full"><?= icon('lock', 'size-4') ?><?= e($refused) ?></p>
<?php else: ?>
<?php foreach ($isOpen ? ['handled' => ['Opgelost', 'check', 'knop'], 'rejected' => ['Geen overtreding', 'x', 'knop-zacht']] : ['open' => ['Weer openen', 'undo-2', 'knop-zacht']] as $status => [$label, $icon, $class]): ?>
      <form method="post" action="/beheer/meldingen/<?= (int) $row['id'] ?>" class="max-sm:grid max-sm:w-full"><?= csrf_field() ?><input type="hidden" name="status" value="<?= $status ?>"><button class="<?= $class ?>"><?= icon($icon, 'size-4') ?> <?= $label ?></button></form>
<?php endforeach ?>
<?php endif ?>
    </div>
  </article>
<?php endforeach ?>
</div>
<?= $pager->links() ?>
