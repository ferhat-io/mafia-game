<?php

/**
 * Tabbladen van de spelerslijsten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<?= partial('partials/tabs', ['tabs' => [['Zoeken', '/spelers'], ['Online', '/online'], ['Toplijst', '/toplijst'], ['Statistieken', '/statistieken'], ['De crew', '/crew']]]) ?>
<script type="module" src="<?= asset('js/spelers.js') ?>"></script>
