<?php

/**
 * Tekstveld met knoppen voor vet, cursief, citaat, link en lijst.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string $label
 * @var string $value
 */

$tools = [
    ['Vet', 'bold', '[b]|[/b]'],
    ['Cursief', 'italic', '[i]|[/i]'],
    ['Citaat', 'quote', '[citaat]|[/citaat]'],
    ['Link', 'link', '[link=https://|]tekst[/link]'],
    ['Lijst', 'list', '- |'],
];
?>
<div>
  <label class="veld-label" for="body"><?= e($label) ?></label>
  <div data-markup="body" hidden class="mb-2 flex flex-wrap gap-2">
<?php foreach ($tools as [$name, $icon, $wrap]): ?>
    <button type="button" data-wrap="<?= e($wrap) ?>" title="<?= $name ?>" class="grid size-11 place-items-center rounded-ui border border-coal-600 bg-coal-800 text-bone hover:border-ash"><?= icon($icon, 'size-4') ?><span class="sr-only"><?= $name ?></span></button>
<?php endforeach ?>
  </div>
  <textarea class="veld py-2.5" id="body" name="body" rows="8" required maxlength="<?= (int) config('gemeenschap.post_max') ?>"><?= e($value) ?></textarea>
  <p class="mt-1 text-sm text-ash">Selecteer een stuk tekst en druk op een knop om het op te maken. Een regel die met een streepje begint, wordt een lijst.</p>
</div>
<script type="module" src="<?= asset('js/opmaak.js') ?>"></script>
