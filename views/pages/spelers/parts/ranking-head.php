<?php

/**
 * Kop van de toplijst met de keuze van de lijst.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string $intro
 * @var list<array> $tiles
 */

use App\Game\Ranking;

$tabs = [];
foreach (Ranking::LISTS as $key => [$label]) {
    $tabs[] = [$label, $key === 'level' ? '/toplijst' : "/toplijst/{$key}"];
}
$tabs[] = ['Bendes', '/toplijst/bendes'];
?>
<?= partial('partials/page-head', ['title' => 'Toplijst', 'intro' => $intro, 'image' => 'vastgoed', 'tiles' => $tiles]) ?>
<?= partial('partials/tabs', ['tabs' => $tabs]) ?>
<script type="module" src="<?= asset('js/spelers.js') ?>"></script>
