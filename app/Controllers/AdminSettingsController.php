<?php

/**
 * Instellingen van het spel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Game\Admin\{GameSettings, Refusal};
use App\Core\Flash;

final class AdminSettingsController extends AdminBaseController
{
    public function index(): void
    {
        $this->need('settings');
        $this->screen('instellingen', 'Instellingen', ['parts' => GameSettings::parts()]);
    }

    public function part(string $part): void
    {
        $this->need('settings');
        $groups = GameSettings::fields($part) ?? flash_to('/beheer/instellingen', 'info', 'Dat onderdeel bestaat niet.');
        $this->screen('instellingen-deel', GameSettings::parts()[$part]['label'], ['part' => $part, 'info' => GameSettings::parts()[$part], 'parts' => GameSettings::parts(), 'groups' => $groups, 'changed' => GameSettings::changed()]);
    }

    public function save(string $part): void
    {
        $this->need('settings');
        $reset = input('reset');
        try {
            if ($reset !== '') {
                Flash::add('good', GameSettings::reset($this->me(), $part, $reset));
            } else {
                $count = GameSettings::save($this->me(), $part, $_POST);
                Flash::add($count === 0 ? 'info' : 'good', match ($count) {
                    0 => 'Er is niets veranderd.',
                    1 => 'De instelling is bewaard.',
                    default => "{$count} instellingen zijn bewaard.",
                });
            }
        } catch (Refusal $e) {
            Flash::add('info', $e->getMessage());
            Flash::keepInput(...array_map(strval(...), array_keys($_POST)));
        }
        redirect(GameSettings::fields($part) === null ? '/beheer/instellingen' : "/beheer/instellingen/{$part}");
    }
}
