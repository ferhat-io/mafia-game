<?php

/**
 * Aankondigingen, krant en polls op een rij.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array> $announcements
 * @var list<array> $articles
 * @var list<App\Game\Poll> $polls
 * @var list<int> $totals
 */

$cards = [
    ['Aankondigingen', 'megaphone', 'Elke speler krijgt er een teller bij in het menu.', '/aankondigingen', 'Aankondiging schrijven', array_map(static fn (array $a): array => [$a['title'], day($a['created_at'])], $announcements), 'Nog geen aankondigingen.'],
    [(string) config('gemeenschap.paper_name'), 'newspaper', 'Artikels in de krant van de stad.', '/krant#crew', 'Artikel schrijven', array_map(static fn (array $a): array => [$a['title'], day($a['created_at'])], $articles), 'Nog geen artikels.'],
    ['Polls', 'vote', 'Vraag spelers naar hun mening. Deze lopen nu.', '/polls', 'Poll starten', array_map(static fn (App\Game\Poll $p): array => [$p->question, num($p->votes) . ($p->votes === 1 ? ' stem' : ' stemmen')], $polls), 'Er loopt nu geen poll.'],
];
?>
<?= partial('partials/page-head', ['title' => 'Nieuws', 'intro' => 'Wat de crew aan de spelers vertelt. Schrijven en wissen doe je op de pagina zelf, onderaan.', 'tiles' => [['Aankondigingen', num($totals[0]), 'megaphone'], ['Artikels', num($totals[1]), 'newspaper'], ['Lopende polls', num($totals[2]), 'vote']]]) ?>
<div class="grid grid-cols-[minmax(0,1fr)] gap-4 xl:grid-cols-3">
<?php foreach ($cards as [$title, $icon, $text, $href, $button, $rows, $empty]): ?>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kaart-kop flex items-center gap-2"><?= icon($icon, 'size-5 text-blood-400') ?><?= e($title) ?></h2>
    <p class="px-4 pt-3 text-bone/85"><?= e($text) ?></p>
<?php if ($rows === []): ?>
    <p class="p-4 text-ash"><?= e($empty) ?></p>
<?php endif ?>
    <ul>
<?php foreach ($rows as [$name, $info]): ?>
      <li class="rij"><b class="block break-words text-white"><?= e($name) ?></b><span class="text-sm text-ash"><?= e($info) ?></span></li>
<?php endforeach ?>
    </ul>
    <div class="mt-auto p-4"><a href="<?= e($href) ?>" class="knop w-full"><?= e($button) ?></a></div>
  </section>
<?php endforeach ?>
</div>
