<?php

/**
 * Tabbladen, kop en stijl van elk spel in het casino.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/**
 * @var string $title
 * @var string $intro
 * @var list<array> $tiles
 */
?>
<link rel="stylesheet" href="<?= asset('css/casino.css') ?>">
<?= partial('partials/tabs', ['tabs' => [['Casino', '/casino'], ['Gokkast', '/casino/gokkast'], ['Roulette', '/casino/roulette'], ['Blackjack', '/casino/blackjack'], ['Magische kasten', '/casino/magisch'], ['Geluksdoos', '/casino/geluksdoos']]]) ?>
<?= partial('partials/page-head', ['title' => $title, 'intro' => $intro, 'tiles' => $tiles]) ?>
