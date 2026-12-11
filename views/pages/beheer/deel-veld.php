<?php

/**
 * Een invulveld uit een beschrijving.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Admin\Field $field
 * @var mixed $value huidige waarde
 * @var string|null $name naam van het veld, als die anders is
 * @var string|null $note extra uitleg
 * @var bool|null $was onthoudt wat er stond, om te zien wat er veranderde
 */

$name ??= $field->name;
$id = "veld-{$name}";
$shown = old('kept') === '1' ? old($name) : $field->show($value ?? ($field->optional ? null : $field->default));
$unit = ['money' => '$', 'euro' => '€', 'percent' => '%', 'chance' => '%'][$field->type] ?? '';
$side = $unit === '%' ? ['pr-9', 'right-3'] : ['pl-8', 'left-3'];
$wide = in_array($field->type, ['long', 'icon'], true);
?>
<div class="min-w-0 <?= $wide ? 'sm:col-span-full' : '' ?>">
<?php if ($field->type === 'check'): ?>
  <label class="flex min-h-11 items-center gap-3 sm:mt-6"><input type="checkbox" name="<?= e($name) ?>" value="1" class="size-5 scheme-dark accent-blood-500" <?= $shown === '1' ? 'checked' : '' ?>> <?= e($field->label) ?></label>
<?php elseif ($field->type === 'icon'): $icons = array_unique([...($shown === '' ? [] : [$shown]), ...config('beheer.icons')]); ?>
  <p class="veld-label" id="<?= e($id) ?>"><?= e($field->label) ?></p>
  <div class="max-h-40 overflow-y-auto rounded-ui border border-coal-600 bg-black/60 p-2" role="radiogroup" aria-labelledby="<?= e($id) ?>">
    <div class="grid grid-cols-[repeat(auto-fill,minmax(2.75rem,1fr))] gap-2">
<?php foreach ($icons as $icon): ?>
      <label class="grid size-11 place-items-center rounded-ui bg-white/5 text-ash hover:text-white has-checked:bg-blood-600 has-checked:text-white has-focus-visible:outline-2 has-focus-visible:outline-gold"><input type="radio" name="<?= e($name) ?>" value="<?= e($icon) ?>" class="sr-only" <?= $icon === $shown ? 'checked' : '' ?>><span class="sr-only"><?= e($icon) ?></span><?= icon($icon) ?></label>
<?php endforeach ?>
    </div>
  </div>
<?php else: ?>
  <label class="veld-label" for="<?= e($id) ?>"><?= e($field->label) ?></label>
<?php if ($field->type === 'long'): ?>
  <textarea class="veld py-2" id="<?= e($id) ?>" name="<?= e($name) ?>" rows="<?= $field->max > 300 ? 4 : 2 ?>" maxlength="<?= $field->max ?>"><?= e($shown) ?></textarea>
<?php elseif ($field->type === 'choice'): $options = $field->options === null ? [] : ($field->options)(); ?>
  <select class="veld" id="<?= e($id) ?>" name="<?= e($name) ?>">
<?php if ($field->optional || $shown === ''): ?>
    <option value=""><?= $field->optional ? 'Geen' : 'Kies' ?></option>
<?php endif ?>
<?php foreach ($options as $key => $label): ?>
<?php if (is_array($label)): ?>
    <optgroup label="<?= e($key) ?>">
<?php foreach ($label as $sub => $text): ?>
      <option value="<?= e($sub) ?>" <?= (string) $sub === $shown ? 'selected' : '' ?>><?= e($text) ?></option>
<?php endforeach ?>
    </optgroup>
<?php else: ?>
    <option value="<?= e($key) ?>" <?= (string) $key === $shown ? 'selected' : '' ?>><?= e($label) ?></option>
<?php endif ?>
<?php endforeach ?>
  </select>
<?php else: ?>
  <div class="relative">
    <input class="veld <?= $unit === '' ? '' : $side[0] ?>" id="<?= e($id) ?>" name="<?= e($name) ?>" value="<?= e($shown) ?>" autocomplete="off" <?= $field->isNumber() ? 'inputmode="' . ($field->isWhole() ? 'numeric' : 'decimal') . '"' : 'maxlength="' . $field->max . '"' ?> <?= $field->optional ? '' : ($field->min > 0 || $field->isNumber() ? 'required' : '') ?>>
<?php if ($unit !== ''): ?>
    <span class="pointer-events-none absolute top-1/2 <?= $side[1] ?> -translate-y-1/2 text-ash"><?= $unit ?></span>
<?php endif ?>
  </div>
<?php endif ?>
<?php endif ?>
<?php if (!empty($was)): ?>
  <input type="hidden" name="was_<?= e($name) ?>" value="<?= e($field->show($value)) ?>">
<?php endif ?>
<?php if ($field->help !== '' || !empty($note)): ?>
  <p class="mt-1 text-sm text-ash"><?= e($field->help) ?><?= $field->help !== '' && !empty($note) ? '. ' : '' ?><?= $note ?? '' ?></p>
<?php endif ?>
</div>
