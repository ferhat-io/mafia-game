<?php

/**
 * Berichten van het contactformulier.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array> $rows
 * @var App\Core\Pager $pager
 * @var bool $isOpen
 * @var array{reports: int, contact: int} $counts
 */

use App\Game\PlainText;

?>
<?= partial('partials/page-head', ['title' => 'Contactberichten', 'intro' => 'Vragen via het contactformulier. Antwoord via e-mail en zet het bericht daarna op afgehandeld.']) ?>
<?= partial('pages/beheer/deel-meldtabs', ['counts' => $counts, 'isOpen' => $isOpen, 'path' => '/beheer/contact']) ?>
<?php if ($rows === []): ?>
<?= partial('partials/empty', ['icon' => 'circle-check', 'text' => $isOpen ? 'Geen open berichten.' : 'Nog niets afgehandeld.']) ?>
<?php endif ?>
<div class="grid grid-cols-[minmax(0,1fr)] gap-4">
<?php foreach ($rows as $row): ?>
  <article class="kaart p-5">
    <h2 class="text-xl break-words"><?= e($row['subject']) ?></h2>
    <p class="text-sm break-words text-ash"><?= e($row['name']) ?>, <?= e($row['email']) ?><?= $row['username'] === null ? '' : ', speelt als <a class="text-white underline" href="/beheer/speler/' . (int) $row['user_id'] . '">' . e($row['username']) . '</a>' ?>, <?= day($row['created_at']) ?>, IP <a class="underline" href="/beheer/ip?ip=<?= e(rawurlencode($row['ip'])) ?>"><?= e($row['ip']) ?></a></p>
    <p class="mt-3 break-words"><?= PlainText::html($row['body']) ?></p>
<?php if (!$isOpen): ?>
    <p class="mt-3 text-sm text-ash">Afgehandeld door <?= e($row['handler'] ?? 'iemand die weg is') ?> op <?= day($row['handled_at']) ?></p>
<?php endif ?>
    <div class="mt-4 flex flex-wrap gap-2">
      <a href="mailto:<?= e($row['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $row['subject'])) ?>" class="knop max-sm:w-full"><?= icon('mail', 'size-4') ?> Antwoorden</a>
      <form method="post" action="/beheer/contact/<?= (int) $row['id'] ?>" class="max-sm:grid max-sm:w-full"><?= csrf_field() ?><input type="hidden" name="status" value="<?= $isOpen ? 'handled' : 'open' ?>"><button class="knop-zacht"><?= icon('check', 'size-4') ?> <?= $isOpen ? 'Afgehandeld' : 'Weer openen' ?></button></form>
    </div>
  </article>
<?php endforeach ?>
</div>
<?= $pager->links() ?>
