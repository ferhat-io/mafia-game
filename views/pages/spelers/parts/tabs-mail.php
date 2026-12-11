<?php

/**
 * Tabbladen van het postvak.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<?= partial('partials/tabs', ['tabs' => [['Ontvangen', '/postvak'], ['Verzonden', '/postvak/verzonden'], ['Schrijven', '/postvak/nieuw']]]) ?>
