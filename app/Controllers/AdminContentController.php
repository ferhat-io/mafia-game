<?php

/**
 * Spelinhoud bekijken, toevoegen, wijzigen en verwijderen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Game\Admin\{Catalog, Refusal, Sheet, StaffLog};
use App\Core\Flash;

final class AdminContentController extends AdminBaseController
{
    public function index(): void
    {
        $this->need('content');
        $this->screen('inhoud', 'Spelinhoud', ['groups' => Catalog::groups()]);
    }

    public function list(string $key): void
    {
        $sheet = $this->sheet($key);
        $search = self::query('zoek');
        $this->screen('inhoud-lijst', $sheet->title, ['sheet' => $sheet, 'groups' => $sheet->groups($search), 'search' => $search]);
    }

    public function create(string $key): void
    {
        $sheet = $this->sheet($key);
        $this->screen('inhoud-vorm', 'Nieuw', ['sheet' => $sheet, 'row' => null]);
    }

    public function edit(string $key, string $id): void
    {
        $sheet = $this->sheet($key);
        $row = $sheet->row((int) $id) ?? flash_to("/beheer/inhoud/{$key}", 'info', 'Dit bestaat niet meer.');
        $this->screen('inhoud-vorm', $row['name'], ['sheet' => $sheet, 'row' => $row]);
    }

    public function store(string $key): void
    {
        $this->save($this->sheet($key), null, "/beheer/inhoud/{$key}/nieuw");
    }

    public function update(string $key, string $id): void
    {
        $this->save($this->sheet($key), (int) $id, '/beheer/inhoud/' . $key . '/' . (int) $id);
    }

    public function remove(string $key, string $id): void
    {
        $sheet = $this->sheet($key);
        try {
            $name = $sheet->delete((int) $id, input('accept') === '1');
        } catch (Refusal $e) {
            flash_to('/beheer/inhoud/' . $key . '/' . (int) $id . '#verwijderen', 'info', $e->getMessage());
        }
        StaffLog::add($this->me(), 'inhoud', "verwijderde {$sheet->one} {$name}");
        flash_to("/beheer/inhoud/{$key}", 'good', "{$name} is verwijderd.");
    }

    private function save(Sheet $sheet, ?int $id, string $back): never
    {
        try {
            [$saved, $changes] = $sheet->save($id, $_POST);
        } catch (Refusal $e) {
            Flash::keepInput(...array_map(strval(...), array_keys($_POST)));
            flash_to($back, 'info', $e->getMessage());
        }
        $name = $sheet->row($saved)['name'];
        if ($id !== null && $changes === '') {
            flash_to("/beheer/inhoud/{$sheet->key}/{$saved}", 'info', 'Er is niets veranderd.');
        }
        StaffLog::add($this->me(), 'inhoud', $id === null ? "maakte {$sheet->one} {$name}" : "wijzigde {$sheet->one} {$name}. {$changes}");
        flash_to($id === null ? "/beheer/inhoud/{$sheet->key}" : "/beheer/inhoud/{$sheet->key}/{$saved}", 'good', $id === null ? "{$name} staat in het spel." : "{$name} is bewaard.");
    }

    private function sheet(string $key): Sheet
    {
        $this->need('content');

        return Catalog::find($key) ?? flash_to('/beheer/inhoud', 'info', 'Dat onderdeel bestaat niet.');
    }
}
