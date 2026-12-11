<?php

/**
 * Banen bekijken, solliciteren, promotie vragen en ontslag nemen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, View};
use App\Game\{Job, Player, Work};

final class JobController
{
    use RunsRule;

    public function index(): void
    {
        $player = Auth::player();
        $job = Job::of($player);

        $job === null
            ? View::page('werk/jobs', ['title' => 'Baan', 'jobs' => Job::all(), 'busy' => Work::busy($player)])
            : View::page('werk/job', ['title' => 'Baan', 'job' => $job, 'rank' => $job->rank($player), 'best' => $job->best($player), 'nextPay' => Job::nextPay($player)]);
    }

    public function apply(string $id): void
    {
        $job = Job::find((int) $id);
        $job === null ? redirect('/baan') : $this->run($job->apply(...), '/baan');
    }

    public function promote(): void
    {
        $this->run(Job::promote(...), '/baan');
    }

    public function quit(): void
    {
        $this->run(Job::quit(...), '/baan');
    }
}
