<?php

/**
 * Een speler melden bij de crew.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string      $name
 * @var array|null  $post
 * @var list<array> $reports
 */

use App\Game\Markup;

$states = ['open' => ['In behandeling', 'text-gold'], 'handled' => ['Opgelost', 'text-money'], 'rejected' => ['Geen overtreding', 'text-ash']];
?>
<?= partial('partials/page-head', [
    'title' => 'Meldpunt',
    'intro' => 'Breekt iemand de regels? Vertel het de crew. De speler die je meldt, krijgt niet te zien wie dat deed.',
    'image' => 'cel',
]) ?>
<form method="post" action="/meldpunt" class="kaart grid gap-4 p-5">
  <?= csrf_field() ?>
  <div>
    <label class="veld-label" for="name">Wie wil je melden?</label>
    <input class="veld" id="name" name="name" required maxlength="20" placeholder="Naam van de speler" value="<?= e($name) ?>">
  </div>
<?php if ($post !== null): ?>
  <div>
    <p class="veld-label">Het bericht op het forum</p>
    <blockquote class="rounded-ui border-l-4 border-blood-600 bg-white/5 px-4 py-3 break-words text-ash"><?= e(Markup::plain($post['body'], 300)) ?></blockquote>
    <input type="hidden" name="post" value="<?= (int) $post['id'] ?>">
  </div>
<?php endif ?>
  <div>
    <label class="veld-label" for="body">Wat is er gebeurd?</label>
    <textarea class="veld py-2.5" id="body" name="body" rows="6" required minlength="10" maxlength="3000" placeholder="Schrijf wat de speler deed, en waar en wanneer."><?= e(old('body')) ?></textarea>
  </div>
  <div class="flex flex-wrap gap-2">
    <button class="knop"><?= icon('flag', 'size-4') ?> Melden</button>
    <a href="/regels" class="knop-zacht"><?= icon('scale', 'size-4') ?> Lees de regels</a>
  </div>
</form>
<?php if ($reports !== []): ?>
<section class="kaart mt-4">
  <h2 class="kop kaart-kop">Jouw <b>meldingen</b></h2>
  <ul>
<?php foreach ($reports as $report): [$label, $color] = $states[$report['status']]; ?>
    <li class="rij">
      <p class="break-words"><b class="text-white"><?= e($report['username'] ?? 'Speler bestaat niet meer') ?></b>: <?= e(Markup::plain($report['body'], 160)) ?></p>
      <p class="mt-1 text-sm text-ash"><span class="font-semibold <?= $color ?>"><?= $label ?></span>, gemeld op <?= day($report['created_at']) ?></p>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?php endif ?>
