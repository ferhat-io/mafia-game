<?php

/**
 * Polls: stemmen, uitslagen en beheer door de crew.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, Pager, View};
use App\Game\{Markup, Poll};

final class PollController
{
    public function index(): void
    {
        View::page('gemeenschap/polls', ['title' => 'Polls', 'polls' => Poll::running(Auth::player()->id)]);
    }

    public function closed(): void
    {
        $pager = new Pager(Poll::countClosed(), 10);
        View::page('gemeenschap/polls-afgelopen', ['title' => 'Afgelopen polls', 'polls' => Poll::closed(Auth::player()->id, $pager->limit()), 'pager' => $pager]);
    }

    public function vote(string $id): void
    {
        $error = Poll::vote(Auth::player()->id, (int) $id, (int) input('option'));
        flash_to('/polls', $error === null ? 'good' : 'info', ($error ?? 'Je stem is geteld') . '.');
    }

    public function create(): void
    {
        $result = Poll::create(Auth::player()->id, Markup::clean(str_replace("\n", ' ', input('question')), 200), explode("\n", input('options')), input('hidden') === '1');
        if (is_string($result)) {
            Flash::keepInput('question', 'options');
        }
        flash_to('/polls', is_string($result) ? 'info' : 'good', is_string($result) ? $result . '.' : 'De poll staat online.');
    }

    public function close(string $id): void
    {
        Poll::close((int) $id);
        flash_to('/polls/afgelopen', 'good', 'De poll is gesloten.');
    }
}
