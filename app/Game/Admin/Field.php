<?php

/**
 * Een veld in een beheerformulier: leest de invoer, kijkt ze na en toont ze weer.
 *
 * Soorten: text, long, int, money, euro, percent (deel van een), chance (hele procenten), decimal, check, choice en icon.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Game\Markup;

final readonly class Field
{
    private const array WHOLE = ['int', 'money', 'chance'];

    /**
     * @param int|float                    $min      laagste waarde, of kleinste lengte bij tekst
     * @param bool                         $optional leeg laten mag
     * @param bool                         $once     alleen in te vullen bij het toevoegen
     * @param (\Closure(): array)|null     $options  waarde => label, of groep => [waarde => label]
     */
    public function __construct(
        public string $name,
        public string $label,
        public string $type = 'text',
        public int|float $min = 0,
        public int|float $max = 0,
        public string $help = '',
        public bool $optional = false,
        public bool $once = false,
        public ?\Closure $options = null,
        public mixed $default = null,
    ) {
    }

    /** Invoer als waarde om te bewaren; weigert wat buiten de grenzen valt. */
    public function read(string $input, mixed $current = null): string|int|float|null
    {
        $input = trim($input);
        if ($input === '' && $this->optional) {
            return $this->type === 'text' || $this->type === 'long' ? '' : null;
        }

        return match ($this->type) {
            'text' => $this->length(Markup::clean(str_replace("\n", ' ', $input), 5000)),
            'long' => $this->length(Markup::clean($input, 20000)),
            'check' => $input === '1' ? 1 : 0,
            'choice' => $this->choice($input),
            'icon' => in_array($input, config('beheer.icons'), true) || $input === $current ? $input : throw new Refusal("Kies een icoon bij {$this->label}."),
            default => $this->number($input),
        };
    }

    /** Waarde zoals ze in het invulveld staat. */
    public function show(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            $this->isWhole() => num($value),
            $this->type === 'euro' => number_format((float) $value, 2, ',', ''),
            $this->type === 'percent' => self::trim((float) $value * 100, 2),
            $this->type === 'decimal' => self::trim((float) $value, 5),
            default => (string) $value,
        };
    }

    /** Waarde in gewone taal, voor het logboek. */
    public function say(mixed $value): string
    {
        return match ($this->type) {
            'check' => $value ? 'ja' : 'nee',
            'choice' => $this->flat()[$value ?? ''] ?? 'niets',
            'money' => $value === null ? 'niets' : cash($value),
            'percent', 'chance' => $this->show($value) . '%',
            'euro' => '€ ' . $this->show($value),
            default => $value === null || $value === '' ? 'leeg' : $this->show($value),
        };
    }

    /** Grenzen van dit veld, in gewone taal. */
    public function range(): string
    {
        return match (true) {
            $this->type === 'money' => cash($this->min) . ' tot ' . cash($this->max),
            $this->type === 'percent' => self::trim((float) $this->min, 2) . ' tot ' . self::trim((float) $this->max, 2) . '%',
            $this->type === 'chance' => "{$this->min} tot {$this->max}%",
            $this->type === 'text', $this->type === 'long' => "{$this->min} tot {$this->max} tekens",
            $this->isNumber() => self::plain($this->min) . ' tot ' . self::plain($this->max),
            default => '',
        };
    }

    public function isNumber(): bool
    {
        return $this->isWhole() || in_array($this->type, ['euro', 'percent', 'decimal'], true);
    }

    public function isWhole(): bool
    {
        return in_array($this->type, self::WHOLE, true);
    }

    /** @return array<int|string, string> keuzes zonder groepen */
    public function flat(): array
    {
        $all = [];
        foreach ($this->options === null ? [] : ($this->options)() as $key => $label) {
            $all += is_array($label) ? $label : [$key => $label];
        }

        return $all;
    }

    private function length(string $text): string
    {
        $length = mb_strlen($text);
        if ($length < $this->min) {
            throw new Refusal($length === 0 ? "Vul {$this->lower()} in." : "{$this->label} is te kort: minstens {$this->min} tekens.");
        }
        if ($length > $this->max) {
            throw new Refusal("{$this->label} is te lang: hoogstens {$this->max} tekens.");
        }

        return $text;
    }

    private function number(string $input): int|float
    {
        $whole = $this->isWhole();
        $raw = (string) preg_replace('/[\s$€%]/u', '', $input);
        // Met een komma erin zijn de punten duizendtallen.
        $raw = $whole ? str_replace('.', '', $raw) : (str_contains($raw, ',') ? str_replace(['.', ','], ['', '.'], $raw) : $raw);
        if (!preg_match($whole ? '/^-?\d{1,15}$/' : '/^-?\d{1,12}(\.\d{1,8})?$/', $raw)) {
            throw new Refusal("Vul een getal in bij {$this->lower()}.");
        }
        $value = $whole ? (int) $raw : (float) $raw;
        if ($value < $this->min || $value > $this->max) {
            throw new Refusal("{$this->label}: kies een waarde van {$this->range()}.");
        }

        return $this->type === 'percent' ? round($value / 100, 6) : $value;
    }

    private function choice(string $input): string|int
    {
        $keys = array_keys($this->flat());

        return array_find($keys, static fn (int|string $key): bool => (string) $key === $input) ?? throw new Refusal("Maak een keuze bij {$this->lower()}.");
    }

    /** Label midden in een zin; afkortingen zoals IQ blijven staan. */
    public function lower(): string
    {
        return preg_match('/^\p{Lu}\p{Ll}/u', $this->label) ? lcfirst($this->label) : $this->label;
    }

    private static function trim(float $value, int $decimals): string
    {
        return str_replace('.', ',', rtrim(rtrim(number_format($value, $decimals, '.', ''), '0'), '.'));
    }

    private static function plain(int|float $value): string
    {
        return floor($value) == $value ? num($value) : self::trim((float) $value, 5);
    }
}
