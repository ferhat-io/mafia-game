<?php

/**
 * Dossier van een speler.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var App\Game\Player $target
 * @var array $account
 * @var array<string, int> $counts
 * @var array<string, array> $addresses
 * @var list<array> $notes
 * @var list<array> $logs
 */

use App\Game\Admin\{Dossier, Rights};

$flags = Dossier::flags(['banned_until' => $account['banned_until'], 'fed_jail_until' => $target->fedJailUntil, 'mail_ban_until' => $target->mailBanUntil, 'forum_ban_until' => $target->forumBanUntil]);
$number = static fn (float $value): string => number_format($value, floor($value) == $value ? 0 : 1, ',', '.');
$life = [
    'Stad' => e($target->city),
    'Huis' => e($target->house),
    'Baan' => $account['job'] === null ? 'Geen' : e("{$account['job_rank']}, {$account['job']}"),
    'Opleiding' => e($account['course'] ?? 'Geen'),
    'Bende' => $target->gangId === null ? 'Geen' : (Rights::can($player, 'groups') ? '<a class="text-gold underline" href="/beheer/bende/' . $target->gangId . '">' . e($account['gang']) . '</a>' : e($account['gang'])),
    'Bedrijf' => $account['company_id'] === null ? 'Geen' : (Rights::can($player, 'groups') ? '<a class="text-gold underline" href="/beheer/bedrijf/' . (int) $account['company_id'] . '">' . e($account['company']) . '</a>' : e($account['company'])) . ($account['is_director'] ? ', directeur' : ''),
];
?>
<?= partial('pages/beheer/deel-dossier', ['player' => $player, 'target' => $target]) ?>
<?php if ($flags !== [] || $target->blocked !== null): ?>
<p class="kaart-rood mb-4 flex items-center gap-3 p-4"><?= icon('gavel', 'size-5 text-gold') ?><span><?= e(ucfirst(implode(', ', [...$flags, ...($target->blocked === null ? [] : [['cross' => 'ligt in het ziekenhuis', 'lock' => 'zit in de cel', 'plane' => 'is op reis'][$target->blocked['icon']]])]))) ?>. <a href="/beheer/speler/<?= $target->id ?>/straffen" class="text-gold underline">Bekijk de straffen</a></span></p>
<?php endif ?>
<div class="grid grid-cols-[minmax(0,1fr)] gap-4 md:grid-cols-2">
  <section class="kaart p-5">
    <h2 class="kop text-xl">De <b>stand</b></h2>
    <dl class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-2 xl:grid-cols-3">
<?php foreach (['Kracht' => $target->strength, 'Snelheid' => $target->agility, 'Verdediging' => $target->guardSkill, 'Werkkracht' => $target->labour, 'IQ' => $target->iq, 'Roofkunst' => $target->robSkill] as $label => $value): ?>
      <div class="tegel"><dd class="font-bold tabular-nums"><?= $number($value) ?></dd><dt class="text-sm text-ash"><?= $label ?></dt></div>
<?php endforeach ?>
<?php foreach ($target->meters as $label => [$now, $max]): ?>
      <div class="tegel"><dd class="font-bold tabular-nums"><?= num($now) ?> <span class="text-sm font-normal text-ash">/ <?= num($max) ?></span></dd><dt class="text-sm text-ash"><?= $label ?></dt></div>
<?php endforeach ?>
      <div class="tegel"><dd class="font-bold tabular-nums"><?= num($target->crimeXp) ?></dd><dt class="text-sm text-ash">Misdaadervaring</dt></div>
    </dl>
  </section>

  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Het <b>leven</b></h2>
    <dl>
<?php foreach ($life as $label => $value): ?>
      <div class="rij flex justify-between gap-4 !py-2.5"><dt class="text-ash"><?= $label ?></dt><dd class="min-w-0 text-right break-words"><?= $value ?></dd></div>
<?php endforeach ?>
<?php if (Rights::can($player, 'edit')): ?>
      <div class="rij flex flex-wrap justify-between gap-x-4 !py-2.5"><dt class="text-ash">E-mail</dt><dd class="min-w-0 break-all"><?= e($account['email']) ?></dd></div>
<?php endif ?>
    </dl>
    <p class="px-4 pt-1 pb-4"><?= player_link($target->name, 'text-gold underline') ?> <span class="text-ash">zoals anderen het profiel zien</span></p>
  </section>

  <section class="kaart p-5">
    <h2 class="kop text-xl">Wat er al <b>gebeurde</b></h2>
    <dl class="mt-3 grid grid-cols-2 gap-2">
<?php foreach ($counts as $label => $value): ?>
      <div class="tegel"><dd class="font-bold tabular-nums"><?= num($value) ?></dd><dt class="text-sm text-ash"><?= $label ?></dt></div>
<?php endforeach ?>
    </dl>
  </section>

  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">IP-<b>adressen</b></h2>
<?php if ($addresses === []): ?>
    <p class="p-4 text-ash">Nog geen adres bekend.</p>
<?php endif ?>
    <ul>
<?php foreach ($addresses as $ip => ['last' => $last, 'others' => $others]): ?>
      <li class="rij">
        <a href="/beheer/ip?ip=<?= e(rawurlencode((string) $ip)) ?>" class="font-semibold break-all text-white hover:underline"><?= e($ip) ?></a>
        <p class="text-sm text-ash"><?= $last === null ? 'Datum onbekend' : 'Laatst op ' . day($last) ?></p>
<?php if ($others !== []): ?>
        <p class="mt-1 text-sm"><b class="text-gold">Ook gebruikt door</b> <?= implode(', ', array_map(static fn (array $u): string => '<a class="text-white underline" href="/beheer/speler/' . (int) $u['id'] . '">' . e($u['username']) . '</a>', array_slice($others, 0, 8))) ?><?= count($others) > 8 ? ' en ' . num(count($others) - 8) . ' anderen' : '' ?></p>
<?php endif ?>
      </li>
<?php endforeach ?>
    </ul>
  </section>

  <section class="kaart overflow-hidden" id="notities">
    <h2 class="kop kaart-kop">Notities van de <b>crew</b></h2>
    <?= partial('pages/beheer/deel-notities', ['player' => $player, 'notes' => $notes, 'action' => "/beheer/speler/{$target->id}/notitie", 'back' => "/beheer/speler/{$target->id}", 'empty' => 'Nog geen notities over deze speler.']) ?>
  </section>

  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Wat de crew <b>deed</b></h2>
<?php if ($logs === []): ?>
    <p class="p-4 text-ash">Nog niets met deze speler.</p>
<?php else: ?>
    <?= partial('pages/beheer/deel-crewlog', ['logs' => $logs]) ?>
<?php endif ?>
  </section>
</div>
