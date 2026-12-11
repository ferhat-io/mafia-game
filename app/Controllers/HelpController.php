<?php

/**
 * Handleiding, spelregels en het verhaal, ook voor wie niet ingelogd is.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Game\Guide;

final class HelpController
{
    public function index(): void
    {
        $query = trim(is_string($_GET['zoek'] ?? null) ? mb_substr(mb_scrub($_GET['zoek']), 0, 60) : '');
        View::page('gemeenschap/hulp', ['title' => 'Hulp', 'query' => $query, 'found' => $query === '' ? [] : Guide::search($query)]);
    }

    public function topic(string $slug): void
    {
        $topic = Guide::find($slug) ?? flash_to('/hulp', 'info', 'Dit onderwerp staat niet in de handleiding.');
        View::page('gemeenschap/hulp-onderwerp', ['title' => $topic['title'], 'topic' => $topic, 'next' => Guide::after($slug)]);
    }

    public function rules(): void
    {
        View::page('gemeenschap/regels', ['title' => 'Spelregels']);
    }

    public function story(): void
    {
        View::page('gemeenschap/verhaal', ['title' => 'Het verhaal']);
    }
}
