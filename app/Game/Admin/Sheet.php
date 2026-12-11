<?php

/**
 * Een soort spelinhoud die de crew kan beheren: lijst, formulier, bewaren en verwijderen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\Db;

final readonly class Sheet
{
    /**
     * @param string        $one     enkelvoud met lidwoord: "het voorwerp"
     * @param list<Field>   $fields
     * @param \Closure      $line    rij => korte uitleg onder de naam
     * @param string        $extra   extra kolommen; "head" wordt een tussenkop in de lijst
     * @param bool          $unique  de naam mag maar een keer voorkomen
     * @param string        $panel   view met extra velden in het formulier
     * @param \Closure|null $ties    rij => list met redenen waarom verwijderen niet kan
     * @param \Closure|null $lost    rij => wat er verloren gaat bij het verwijderen, of null
     * @param \Closure|null $check   (waarden, rij of null): weigert met een Refusal
     * @param \Closure|null $fill    waarden => extra kolommen bij het toevoegen
     * @param \Closure|null $saved   (nummer, waarden, rij of null, invoer): nawerk; geeft eventueel een zin voor het logboek
     * @param \Closure|null $wipe    nummer: opkuis voor het verwijderen
     */
    public function __construct(
        public string $key,
        public string $title,
        public string $one,
        public string $icon,
        public string $intro,
        private string $table,
        public array $fields,
        private \Closure $line,
        private string $order,
        private string $extra = '',
        private string $join = '',
        private bool $unique = true,
        public string $panel = '',
        private ?\Closure $ties = null,
        private ?\Closure $lost = null,
        private ?\Closure $check = null,
        private ?\Closure $fill = null,
        private ?\Closure $saved = null,
        private ?\Closure $wipe = null,
    ) {
    }

    public function count(): int
    {
        return (int) Db::value("SELECT COUNT(*) FROM {$this->table}");
    }

    /** @return array<string, list<array>> tussenkop => rijen */
    public function groups(string $search = ''): array
    {
        $groups = [];
        foreach (Db::all("SELECT t.*{$this->extra} FROM {$this->table} t {$this->join} WHERE t.name LIKE ? ORDER BY {$this->order}", ['%' . addcslashes($search, '%_\\') . '%']) as $row) {
            $groups[$row['head'] ?? ''][] = $row;
        }

        return $groups;
    }

    public function row(int $id): ?array
    {
        return Db::row("SELECT t.*{$this->extra} FROM {$this->table} t {$this->join} WHERE t.id = ?", [$id]);
    }

    public function line(array $row): string
    {
        return ($this->line)($row);
    }

    /** Naam zonder lidwoord: "voorwerp". */
    public function noun(): string
    {
        return substr($this->one, strpos($this->one, ' ') + 1);
    }

    /** @return list<string> redenen waarom dit niet weg kan */
    public function ties(array $row): array
    {
        return $this->ties === null ? [] : array_values(array_filter(($this->ties)($row)));
    }

    public function lost(array $row): ?string
    {
        return $this->lost === null ? null : ($this->lost)($row);
    }

    /**
     * Bewaart een rij.
     *
     * @return array{int, string} nummer en wat er veranderde
     */
    public function save(?int $id, array $input): array
    {
        return Db::transaction(function () use ($id, $input): array {
            $old = $id === null ? null : (Db::row("SELECT * FROM {$this->table} WHERE id = ? FOR UPDATE", [$id]) ?? throw new Refusal('Dit bestaat niet meer.'));
            $values = [];
            foreach ($this->fields as $field) {
                if ($old === null || !$field->once) {
                    $sent = $input[$field->name] ?? '';
                    $values[$field->name] = $field->read(is_string($sent) ? $sent : '', $old[$field->name] ?? null);
                }
            }
            if ($this->unique && Db::value("SELECT 1 FROM {$this->table} WHERE name = ? AND id <> ?", [$values['name'], $id ?? 0]) !== null) {
                throw new Refusal("Er is al iets met de naam {$values['name']}.");
            }
            $this->check === null || ($this->check)($values + ($old ?? []), $old);
            if ($old === null) {
                $row = $values + ($this->fill === null ? [] : ($this->fill)($values));
                $id = Db::insert("INSERT INTO {$this->table} (" . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')', array_values($row));
            } else {
                Db::run("UPDATE {$this->table} SET " . implode(', ', array_map(static fn (string $c): string => "{$c} = ?", array_keys($values))) . ' WHERE id = ?', [...array_values($values), $id]);
            }
            $more = $this->saved === null ? null : ($this->saved)($id, $values, $old, $input);

            return [$id, $old === null ? '' : implode(', ', array_filter([$this->changes($values, $old), is_string($more) ? $more : '']))];
        });
    }

    /** Verwijdert een rij; wat verloren gaat, moet eerst aangevinkt zijn. */
    public function delete(int $id, bool $accepted): string
    {
        return Db::transaction(function () use ($id, $accepted): string {
            $row = $this->row($id) ?? throw new Refusal('Dit bestaat niet meer.');
            $ties = $this->ties($row);
            if ($ties !== []) {
                throw new Refusal("{$row['name']} kan niet weg. " . implode(' ', $ties));
            }
            $lost = $this->lost($row);
            if ($lost !== null && !$accepted) {
                throw new Refusal("Vink eerst aan dat dit mee mag verdwijnen. {$lost}");
            }
            try {
                $this->wipe === null || ($this->wipe)($id);
                Db::run("DELETE FROM {$this->table} WHERE id = ?", [$id]);
            } catch (\PDOException $e) {
                throw (string) $e->getCode() === '23000' ? new Refusal("{$row['name']} kan niet weg: er hangt nog iets aan vast.") : $e;
            }

            return $row['name'];
        });
    }

    /** Wat er veranderde, in gewone taal. */
    private function changes(array $values, array $old): string
    {
        $parts = [];
        foreach ($this->fields as $field) {
            if (!array_key_exists($field->name, $values) || (string) $field->show($values[$field->name]) === (string) $field->show($old[$field->name])) {
                continue;
            }
            $parts[] = $field->lower() . ($field->type === 'long' || mb_strlen((string) $values[$field->name]) > 60 ? ' herschreven' : ": {$field->say($old[$field->name])} werd {$field->say($values[$field->name])}");
        }

        return implode(', ', $parts);
    }
}
