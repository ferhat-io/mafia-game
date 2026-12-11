<?php

/**
 * Vrienden uitnodigen met een persoonlijke link.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Pager, View};
use App\Game\Invite;

final class InviteController
{
    public function index(): void
    {
        $me = Auth::player();
        $totals = Invite::totals($me->id);
        $pager = new Pager($totals['total']);
        $base = (string) config('site_url', '') ?: (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');

        View::page('spelers/invite', [
            'title' => 'Vrienden uitnodigen',
            'link' => rtrim($base, '/') . '/?vriend=' . rawurlencode($me->name),
            'totals' => $totals,
            'rows' => Invite::list($me->id, $pager),
            'pager' => $pager,
        ]);
    }
}
