<?php

/**
 * Tabbladen van de straat.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/** @var string $group vechten of tralies */
?>
<?= partial('partials/tabs', ['tabs' => [
    'vechten' => [['Aanvallen', '/aanvallen'], ['Huurmoordenaar', '/huurmoordenaar'], ['Lijfwacht', '/lijfwacht'], ['Vechttent', '/vechttent'], ['Vechtladder', '/ladder']],
    'tralies' => [['Gevangenis', '/gevangenis'], ['Ziekenhuis', '/ziekenhuis'], ['Federaal', '/gevangenis/federaal']],
][$group]]) ?>
<script>
  // Schuift het gekozen tabblad in beeld op een smal scherm.
  document.currentScript.previousElementSibling.querySelector('[aria-current]')?.scrollIntoView({ block: 'nearest', inline: 'center' });
</script>
