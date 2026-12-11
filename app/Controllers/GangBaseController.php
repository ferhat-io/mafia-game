<?php

/**
 * Wat alle pagina's van een bende delen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{Gang, GangCrime, GangMembers, GangRefusal, GangRight, Player};

abstract class GangBaseController
{
    protected function me(): Player
    {
        return Auth::player();
    }

    /** De bende van de speler, of null; klussen die klaar zijn worden eerst afgerond. */
    protected function gangOrNull(): ?Gang
    {
        $id = $this->me()->gangId;
        if ($id === null) {
            return null;
        }
        GangCrime::settle($id);

        return Gang::find($id);
    }

    /** De bende van de speler; wie er geen heeft, gaat naar het begin. */
    protected function gang(): Gang
    {
        return $this->gangOrNull() ?? flash_to('/bende', 'info', 'Je zit niet in een bende.');
    }

    /** Toont een tabblad van de eigen bende. */
    protected function tab(string $view, string $title, Gang $gang, array $vars = []): void
    {
        $rights = $gang->rights($this->me()->id);
        View::page("bendes/{$view}", $vars + [
            'title' => $title,
            'gang' => $gang,
            'rights' => $rights,
            'waiting' => in_array(GangRight::Applications, $rights, true) ? count(GangMembers::applicationsFor($gang->id)) : 0,
        ]);
    }

    /** Voert een actie uit, zet de melding klaar en stuurt door. */
    protected function attempt(string $path, callable $fn): never
    {
        try {
            Flash::add('good', $fn());
        } catch (GangRefusal $e) {
            Flash::add('info', $e->getMessage());
        } catch (\PDOException $e) {
            // Dubbele rij of botsing: iemand deed op hetzelfde moment hetzelfde.
            if (!in_array((string) $e->getCode(), ['23000', '40001'], true)) {
                throw $e;
            }
            Flash::add('info', 'Iemand was je net voor. Probeer het nog eens.');
        }
        redirect($path);
    }
}
