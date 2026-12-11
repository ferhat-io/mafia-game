<?php

/**
 * Iets doen voor alle spelers tegelijk.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array<string, int> $sizes groep => aantal spelers
 * @var string $once
 */

use App\Game\Admin\Credit;

$groups = static function (string $name) use ($sizes): void { ?>
    <div><label class="veld-label" for="<?= $name ?>">Voor wie</label>
      <select class="veld" id="<?= $name ?>" name="<?= $name ?>">
<?php foreach (Credit::GROUPS as $key => [$label]): ?>
        <option value="<?= $key ?>" <?= old($name) === $key ? 'selected' : '' ?>><?= $label ?> (<?= num($sizes[$key]) ?>)</option>
<?php endforeach ?>
      </select>
    </div>
<?php };
?>
<?= partial('partials/page-head', ['title' => 'Iedereen', 'intro' => 'Geef alle spelers iets, of stuur ze een bericht.', 'tiles' => [['Spelers', num($sizes['alle']), 'users'], ['Speelden deze week', num($sizes['actief']), 'calendar']]]) ?>
<div class="grid grid-cols-[minmax(0,1fr)] gap-4 md:grid-cols-2">
  <form method="post" action="/beheer/iedereen/crediteren" class="kaart flex flex-col gap-3 p-5" data-zin="iedereen" data-confirm="Geef je al deze spelers het bedrag en de kristallen? Dat kan je niet terugdraaien.">
    <h2 class="kop text-xl">Iedereen <b>crediteren</b></h2>
    <?= csrf_field() ?><input type="hidden" name="once" value="<?= e($once) ?>">
    <?php $groups('group') ?>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="veld-label" for="cash">Bedrag</label><input class="veld" id="cash" name="cash" inputmode="numeric" autocomplete="off" placeholder="0" value="<?= e(old('cash')) ?>"></div>
      <div><label class="veld-label" for="crystals">Kristallen</label><input class="veld" id="crystals" name="crystals" inputmode="numeric" autocomplete="off" placeholder="0" value="<?= e(old('crystals')) ?>"></div>
    </div>
    <div><label class="veld-label" for="reason">Waarom</label><input class="veld" id="reason" name="reason" required minlength="3" maxlength="150" value="<?= e(old('reason')) ?>" placeholder="Zoals: gelukkig nieuwjaar!"></div>
    <button class="knop mt-auto"><?= icon('gift', 'size-4') ?> Aan iedereen geven</button>
  </form>

  <form method="post" action="/beheer/iedereen/bericht" class="kaart flex flex-col gap-3 p-5" data-zin="bericht" data-confirm="Stuur je dit naar al deze spelers?">
    <h2 class="kop text-xl">Iedereen een <b>bericht</b></h2>
    <?= csrf_field() ?><input type="hidden" name="once" value="<?= e($once) ?>">
    <?php $groups('to') ?>
    <div class="grid gap-2">
<?php foreach (['event' => ['bell', 'Gebeurtenis', 'Kort, tot 240 tekens, bij hun gebeurtenissen'], 'mail' => ['mail', 'Post', 'Een bericht in hun postvak, van jou']] as $way => [$icon, $label, $text]): ?>
      <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-ui border border-coal-600 bg-coal-800 px-4 py-3 has-checked:border-blood-500 has-checked:bg-blood-800 has-focus-visible:outline-2 has-focus-visible:outline-gold"><input type="radio" name="way" value="<?= $way ?>" class="sr-only" <?= (old('way') ?: 'event') === $way ? 'checked' : '' ?>><?= icon($icon, 'mt-0.5 size-5 text-blood-400') ?><span class="min-w-0"><b class="block text-white"><?= $label ?></b><span class="text-sm text-ash"><?= $text ?></span></span></label>
<?php endforeach ?>
    </div>
    <div><label class="veld-label" for="subject">Onderwerp, alleen bij post</label><input class="veld" id="subject" name="subject" maxlength="<?= (int) config('spelers.message.subject_max') ?>" value="<?= e(old('subject')) ?>"></div>
    <div class="flex flex-1 flex-col"><label class="veld-label" for="body">Bericht</label><textarea class="veld flex-1 py-2" id="body" name="body" rows="5" required minlength="3" maxlength="<?= (int) config('spelers.message.body_max') ?>"><?= e(old('body')) ?></textarea></div>
    <button class="knop"><?= icon('megaphone', 'size-4') ?> Versturen</button>
  </form>
</div>
