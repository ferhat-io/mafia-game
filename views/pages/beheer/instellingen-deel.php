<?php

/**
 * Instellingen van een onderdeel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string $part
 * @var array $info
 * @var array<string, array> $parts
 * @var array<string, list<App\Game\Admin\Field>> $groups
 * @var list<string> $changed
 */

use App\Game\Admin\GameSettings;

?>
<?= partial('partials/page-head', ['title' => $info['label'], 'intro' => $info['text'] . '.']) ?>
<?= partial('partials/tabs', ['tabs' => array_map(static fn (string $key): array => [$parts[$key]['label'], "/beheer/instellingen/{$key}"], array_keys($parts))]) ?>
<form method="post" action="/beheer/instellingen/<?= e($part) ?>" class="grid grid-cols-[minmax(0,1fr)] gap-4" novalidate>
  <?= csrf_field() ?><input type="hidden" name="kept" value="1">
  <button class="sr-only" tabindex="-1" aria-hidden="true">Bewaren</button>
<?php foreach ($groups as $head => $fields): ?>
  <section class="kaart p-5">
    <h2 class="mb-4 text-xl"><?= e($head) ?></h2>
    <div class="grid grid-cols-[minmax(0,1fr)] gap-4 sm:grid-cols-2 xl:grid-cols-3">
<?php foreach ($fields as $field): $isChanged = in_array($field->name, $changed, true); ?>
      <div class="min-w-0">
        <?= partial('pages/beheer/deel-veld', ['field' => $field, 'value' => config($field->name), 'name' => GameSettings::input($field->name)]) ?>
<?php if ($isChanged): ?>
        <p class="mt-1 text-sm text-gold">Standaard: <?= e($field->say(GameSettings::standard($field->name))) ?></p>
        <button class="knop-zacht mt-2 w-full" name="reset" value="<?= e($field->name) ?>" data-confirm="Zet je '<?= e($field->label) ?>' terug op <?= e($field->say(GameSettings::standard($field->name))) ?>?"><?= icon('undo-2', 'size-4') ?> Terug naar standaard</button>
<?php endif ?>
      </div>
<?php endforeach ?>
    </div>
  </section>
<?php endforeach ?>
  <div class="sticky bottom-20 z-10 lg:bottom-4"><button class="knop w-full shadow-xl"><?= icon('save', 'size-4') ?> Instellingen bewaren</button></div>
</form>
