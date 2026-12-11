<?php

/**
 * Tabbladen van je eigen bedrijf.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Company $company
 * @var App\Game\Player  $player
 */

$tabs = [['Overzicht', '/bedrijf']];
if ($company->isLedBy($player->id)) {
    array_push($tabs, ['Personeel', '/bedrijf/personeel'], ['Beheer', '/bedrijf/beheer']);
}
array_push($tabs, ['Punten', '/bedrijf/punten'], ['Alle bedrijven', '/bedrijven']);

echo partial('partials/tabs', ['tabs' => $tabs]);
