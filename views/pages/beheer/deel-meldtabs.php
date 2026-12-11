<?php

/**
 * Tabbladen van meldingen en contact.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array{reports: int, contact: int} $counts
 * @var bool $isOpen
 * @var string $path
 */

$tabs = [["Meldingen ({$counts['reports']})", '/beheer/meldingen'], ["Contact ({$counts['contact']})", '/beheer/contact']];
?>
<?= partial('partials/tabs', ['tabs' => $tabs]) ?>
<p class="mb-4"><?= $isOpen ? '<a class="text-gold underline" href="' . $path . '?toon=klaar">Toon wat al afgehandeld is</a>' : '<a class="text-gold underline" href="' . $path . '">Toon wat nog open staat</a>' ?></p>
