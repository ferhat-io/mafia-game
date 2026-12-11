<?php

/**
 * Verdeelt een lange lijst over pagina's (?p=2).
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

final readonly class Pager
{
    public int $page;
    public int $pages;
    public int $offset;

    public function __construct(public int $total, public int $perPage = 25)
    {
        $this->pages = max(1, (int) ceil($total / $perPage));
        $this->page = max(1, min($this->pages, (int) ($_GET['p'] ?? 1)));
        $this->offset = ($this->page - 1) * $perPage;
    }

    /** SQL-stukje voor achter de ORDER BY. */
    public function limit(): string
    {
        return "LIMIT {$this->perPage} OFFSET {$this->offset}";
    }

    /** Links naar vorige en volgende, of niets bij een enkele pagina. */
    public function links(): string
    {
        return $this->pages === 1 ? '' : View::partial('partials/pager', ['pager' => $this]);
    }

    public function url(int $page): string
    {
        return '?' . http_build_query(['p' => $page] + $_GET);
    }
}
