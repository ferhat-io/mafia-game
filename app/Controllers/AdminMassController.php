<?php

/**
 * Iets doen voor alle spelers tegelijk: crediteren of een bericht sturen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Game\Admin\Credit;
use App\Game\Markup;

final class AdminMassController extends AdminBaseController
{
    public function index(): void
    {
        $this->need('mass');
        $sizes = [];
        foreach (array_keys(Credit::GROUPS) as $group) {
            $sizes[$group] = Credit::size($group);
        }
        $this->screen('iedereen', 'Iedereen', ['sizes' => $sizes]);
    }

    public function credit(): void
    {
        $this->need('mass');
        $this->onlyOnce('/beheer/iedereen');
        $this->attempt('/beheer/iedereen', fn (): string => Credit::everyone($this->me(), input('group'), amount('cash'), amount('crystals'), self::line('reason')));
    }

    public function message(): void
    {
        $this->need('mass');
        $this->onlyOnce('/beheer/iedereen');
        $mail = input('way') === 'mail';
        $body = $mail ? Markup::clean(input('body'), 5000) : self::line('body');
        $this->attempt('/beheer/iedereen', fn (): string => Credit::message($this->me(), input('to'), $mail, mb_substr(self::line('subject'), 0, (int) config('spelers.message.subject_max')), $body));
    }
}
