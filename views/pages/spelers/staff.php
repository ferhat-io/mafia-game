<?php

/**
 * De medewerkers van het spel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array<string, list<array>> $groups
 */

use App\Game\PlayerSearch;

$roles = [
    'admin' => ['<b>Beheerders</b>', 'Zij leiden het spel en beslissen over de regels.'],
    'secretary' => ['<b>Secretarissen</b>', 'Zij kijken na wie vals speelt en lossen ruzies op.'],
    'assistant' => ['<b>Assistenten</b>', 'Zij helpen nieuwe spelers en houden het forum netjes.'],
];
$all = array_merge(...array_values($groups));
$online = count(array_filter($all, static fn (array $r): bool => PlayerSearch::isOnline($r['last_seen_at'])));
?>
<?= partial('partials/page-head', [
    'title' => 'De crew',
    'intro' => 'Vraag of probleem? Stuur een van deze mensen een bericht.',
    'image' => 'stad',
    'tiles' => [['Medewerkers', num(count($all)), 'shield'], ['Nu online', num($online), 'wifi']],
]) ?>
<?= partial('pages/spelers/parts/tabs-players') ?>
<?php if ($all === []): ?>
<?= partial('partials/empty', ['icon' => 'shield', 'text' => 'Er zijn nog geen medewerkers.', 'href' => '/hulp', 'label' => 'Naar de hulp']) ?>
<?php endif ?>
<div class="grid gap-5">
<?php foreach ($roles as $role => [$head, $explain]): ?>
<?php if (isset($groups[$role])): ?>
  <section class="kaart overflow-hidden">
    <div class="kaart-kop"><h2 class="kop"><?= $head ?></h2><p class="mt-0.5 font-sans text-sm text-ash"><?= $explain ?></p></div>
    <ul>
<?php foreach ($groups[$role] as $row): ?>
      <li class="rij flex flex-wrap items-center gap-3">
        <img src="<?= e(avatar($row['avatar'])) ?>" alt="" class="size-14 shrink-0 rounded-ui object-cover">
        <div class="min-w-0 flex-1"><p class="truncate"><?= player_link($row['username']) ?></p><p class="text-sm text-ash">Level <?= num($row['level']) ?></p><p class="text-sm <?= PlayerSearch::isOnline($row['last_seen_at']) ? 'text-money' : 'text-ash' ?>"><?= e(PlayerSearch::seen($row['last_seen_at'])) ?></p></div>
<?php if ((int) $row['id'] !== $player->id): ?>
        <a href="/postvak/nieuw?aan=<?= e(rawurlencode($row['username'])) ?>" class="knop-zacht max-sm:w-full"><?= icon('mail', 'size-4') ?> Bericht</a>
<?php endif ?>
      </li>
<?php endforeach ?>
    </ul>
  </section>
<?php endif ?>
<?php endforeach ?>
</div>
