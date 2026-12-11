<?php

/**
 * Lijst met gebeurtenissen van de bende.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array{icon: string, message: string, created_at: string}> $events
 */

?>
<ul>
<?php foreach ($events as $event): ?>
  <li class="rij flex items-start gap-3"><?= icon($event['icon'], 'mt-1 size-4 text-gold') ?><span class="min-w-0 break-words"><?= e($event['message']) ?><span class="block text-sm text-ash"><?= day($event['created_at']) ?></span></span></li>
<?php endforeach ?>
<?php if ($events === []): ?>
  <li class="rij text-ash">Nog niets gebeurd.</li>
<?php endif ?>
</ul>
