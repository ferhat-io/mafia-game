<?php

/**
 * Korte hulpfuncties voor views en controllers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Core\{Config, Csrf, Flash, View};

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Getal met punten als duizendtal. */
function num(int|float|string $value): string
{
    return number_format((float) $value, 0, ',', '.');
}

function cash(int|float|string $value): string
{
    return '$' . num($value);
}

/** Adres van een bestand in assets, met versie zodat een nieuw beeld meteen verschijnt. */
function asset(string $path): string
{
    $file = PUBLIC_ROOT . '/assets/' . $path;

    return '/assets/' . $path . '?v=' . (is_file($file) ? dechex((int) filemtime($file)) : '0');
}

function img(string $name): string
{
    return asset("img/{$name}.webp");
}

/** Icoon uit de bundel die bin/build-icons.php maakt. */
function icon(string $name, string $class = 'size-5'): string
{
    return '<svg class="' . e($class) . ' shrink-0" aria-hidden="true"><use href="' . asset('icons.svg') . '#' . e($name) . '"/></svg>';
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . Csrf::token() . '">';
}

function input(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

function old(string $key): string
{
    return Flash::old($key);
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function partial(string $template, array $vars = []): string
{
    return View::partial($template, $vars);
}

/** Melding klaarzetten en doorsturen. */
function flash_to(string $path, string $type, string $text): never
{
    Flash::add($type, $text);
    redirect($path);
}

/** Bedrag uit een formulier (1.000, 1 000 of $1000); 0 als het geen getal is. */
function amount(string $key): int
{
    $raw = preg_replace('/[^0-9-]/', '', input($key));

    return preg_match('/^\d{1,15}$/', $raw) ? (int) $raw : 0;
}

/** Datum en uur in gewone taal: 11 dec om 13:05. */
function day(string $date): string
{
    $time = strtotime($date);
    $months = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];

    return date('j', $time) . ' ' . $months[(int) date('n', $time) - 1] . (date('Y', $time) === date('Y') ? '' : ' ' . date('Y', $time)) . ' om ' . date('H:i', $time);
}

function profile_url(string $name): string
{
    return '/profiel/' . rawurlencode($name);
}

/** Naam van een speler met een link naar het profiel. */
function player_link(string $name, string $class = 'font-semibold text-white hover:underline'): string
{
    return '<a href="' . e(profile_url($name)) . '" class="' . e($class) . '">' . e($name) . '</a>';
}

function avatar(?string $file): string
{
    return $file !== null && is_file(PUBLIC_ROOT . '/uploads/avatars/' . basename($file)) ? '/uploads/avatars/' . basename($file) : img('avatar');
}

/** Wachttijd als "1:05" of "12 sec". */
function wait_text(int $seconds): string
{
    return match (true) {
        $seconds < 60 => $seconds . ' sec',
        $seconds < 3600 => sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60),
        default => sprintf('%d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60),
    };
}

/** Aftelling die het script elke seconde bijwerkt. */
function countdown(int $seconds): string
{
    return '<span data-countdown="' . $seconds . '" class="tabular-nums">' . wait_text($seconds) . '</span>';
}

/** Hoe lang geleden, in gewone taal. */
function ago(string $date): string
{
    $s = max(0, time() - strtotime($date));

    return match (true) {
        $s < 60 => 'net',
        $s < 3600 => intdiv($s, 60) . ' min',
        $s < 86400 => intdiv($s, 3600) . ' uur',
        default => intdiv($s, 86400) . ' d',
    };
}

/** Nieuwsregel over een misdaad van een speler. */
function news_line(array $item): string
{
    $name = '<b class="text-white">' . e($item['username']) . '</b>';
    $crime = e($item['crime']);

    return match ($item['outcome']) {
        'success' => "{$name} verdiende <span class=\"font-semibold text-money\">" . cash($item['cash']) . "</span> met {$crime}",
        'jailed' => "{$name} werd opgepakt bij {$crime}",
        default => "{$name} faalde bij {$crime}",
    };
}
