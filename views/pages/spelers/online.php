<?php

/**
 * Wie nu online is.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<?= partial('partials/page-head', [
    'title' => 'Wie is online',
    'intro' => 'Iedereen die het laatste kwartier iets deed. Tik op een speler voor zijn profiel.',
    'image' => 'straat',
    'tiles' => [['Nu online', num($pager->total), 'wifi'], ['Spelers in totaal', num($total), 'users']],
]) ?>
<?= partial('pages/spelers/parts/tabs-players') ?>
<section class="kaart overflow-hidden">
  <ul>
<?php foreach ($rows as $row): ?>
    <?= partial('pages/spelers/parts/player-row', ['row' => $row, 'mine' => (int) $row['id'] === $player->id]) ?>
<?php endforeach ?>
  </ul>
</section>
<?= $pager->links() ?>
