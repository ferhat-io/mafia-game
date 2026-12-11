<?php

/**
 * Veilige opmaak voor teksten van spelers: vet, cursief, citaat, link en lijst.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

final class Markup
{
    private const int MAX_DEPTH = 3;
    // Een adres in al geëscapete tekst: stopt bij spaties, haken en aanhalingstekens.
    private const string URL = 'https?://(?:(?!&(?:quot|lt|gt|\#039);)[^\s\[\]<>"\'])+';

    /** Maakt tekst van een speler schoon om te bewaren. */
    public static function clean(string $text, int $max): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", mb_scrub($text, 'UTF-8'));
        $text = (string) preg_replace('/(?![\n\t\x{200D}])[\p{Cc}\p{Cf}]/u', '', $text);

        return trim(mb_substr((string) preg_replace('/\n{3,}/', "\n\n", $text), 0, $max));
    }

    /** Opgemaakte tekst als veilige HTML. */
    public static function html(string $text): string
    {
        $parts = preg_split('~(\[(?:citaat|quote)(?:=[\w-]{1,20})?\]|\[/(?:citaat|quote)\])~i', e($text), -1, PREG_SPLIT_DELIM_CAPTURE) ?: [e($text)];
        $levels = [['', '']];
        foreach ($parts as $part) {
            $depth = count($levels) - 1;
            if (preg_match('~^\[(?:citaat|quote)(?:=([\w-]+))?\]$~i', $part, $m) && $depth < self::MAX_DEPTH) {
                $levels[] = [$m[1] ?? '', ''];
            } elseif (preg_match('~^\[/(?:citaat|quote)\]$~i', $part)) {
                if ($depth > 0) {
                    self::closeQuote($levels);
                }
            } else {
                $levels[$depth][1] .= self::blocks($part);
            }
        }
        while (count($levels) > 1) {
            self::closeQuote($levels);
        }

        return $levels[0][1];
    }

    /** Tekst zonder opmaak, voor een kort stukje. */
    public static function plain(string $text, int $max = 140): string
    {
        $text = (string) preg_replace('~\[(?:citaat|quote)(?:=[\w-]+)?\].*?\[/(?:citaat|quote)\]~is', ' ', $text);
        $text = (string) preg_replace('~\[/?(?:b|i|citaat|quote|link|url)(?:=[^\]]*)?\]~i', '', $text);
        $text = (string) preg_replace('/^[-*] +/m', '', $text);
        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        return mb_strlen($text) > $max ? rtrim((string) preg_replace('/\s\S*$/u', '', mb_substr($text, 0, $max)), ' .,;:') . '...' : $text;
    }

    /** Begin van een antwoord dat iemand citeert. */
    public static function quote(string $name, string $text): string
    {
        $own = trim((string) preg_replace('~\[(?:citaat|quote)(?:=[\w-]+)?\].*?\[/(?:citaat|quote)\]~is', '', $text));
        $own = (string) preg_replace('~\[/?(?:citaat|quote)(?:=[^\]]*)?\]~i', '', $own);
        $label = preg_match('/^[\w-]{1,20}$/', $name) ? "={$name}" : '';

        return "[citaat{$label}]" . mb_substr($own, 0, 600) . "[/citaat]\n";
    }

    /** @param list<array{string, string}> $levels */
    private static function closeQuote(array &$levels): void
    {
        [$name, $html] = array_pop($levels);
        $head = $name === '' ? '' : '<p class="text-sm font-semibold">' . $name . ' schreef:</p>';
        $levels[count($levels) - 1][1] .= $html === '' ? '' : '<blockquote class="space-y-2">' . $head . $html . '</blockquote>';
    }

    /** Alinea's en lijsten. */
    private static function blocks(string $escaped): string
    {
        $html = '';
        $lines = $items = [];
        $flush = static function () use (&$html, &$lines, &$items): void {
            if ($items !== []) {
                $html .= '<ul class="list-disc space-y-1 pl-5">' . implode('', array_map(static fn (string $i): string => '<li>' . self::inline($i) . '</li>', $items)) . '</ul>';
            }
            if ($lines !== []) {
                $html .= '<p>' . nl2br(self::inline(implode("\n", $lines)), false) . '</p>';
            }
            $lines = $items = [];
        };
        foreach (explode("\n", $escaped) as $line) {
            $line = trim($line);
            $isItem = preg_match('/^[-*] +(.+)$/u', $line, $m) === 1;
            if ($line === '' || ($isItem ? $lines : $items) !== []) {
                $flush();
            }
            if ($isItem) {
                $items[] = $m[1];
            } elseif ($line !== '') {
                $lines[] = $line;
            }
        }
        $flush();

        return $html;
    }

    /** Vet en cursief, altijd netjes gesloten. */
    private static function inline(string $escaped): string
    {
        $html = '';
        $open = [];
        foreach (preg_split('~(\[/?[bi]\])~i', self::links($escaped), -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $part) {
            if (!preg_match('~^\[(/?)([bi])\]$~i', $part, $m)) {
                $html .= $part;
                continue;
            }
            $tag = strtolower($m[2]) === 'b' ? 'strong' : 'em';
            if ($m[1] === '' && !in_array($tag, $open, true)) {
                $open[] = $tag;
                $html .= "<{$tag}>";
            } elseif ($m[1] === '/' && in_array($tag, $open, true)) {
                do {
                    $last = array_pop($open);
                    $html .= "</{$last}>";
                } while ($last !== $tag);
            }
        }

        return $html . implode('', array_map(static fn (string $t): string => "</{$t}>", array_reverse($open)));
    }

    /** Alleen http en https worden een link. */
    private static function links(string $escaped): string
    {
        $url = self::URL;
        $pattern = "~\\[(?:link|url)=({$url})\\]([^\\[\\]\\n]{1,200})\\[/(?:link|url)\\]|\\[(?:link|url)\\]({$url})\\[/(?:link|url)\\]|({$url})~i";

        return preg_replace_callback($pattern, static function (array $m): string {
            $tail = '';
            $href = $m[1] ?: ($m[3] ?? '');
            if ($href === '') {
                $href = rtrim($m[4], '.,!?:)');
                $tail = substr($m[4], strlen($href));
            }
            $label = ($m[2] ?? '') !== '' ? $m[2] : (mb_strlen($href) > 60 ? self::shorten($href) : $href);

            return '<a href="' . $href . '" target="_blank" rel="nofollow noopener ugc">' . $label . '</a>' . $tail;
        }, $escaped) ?? $escaped;
    }

    /** Kort een lang adres in zonder een HTML-teken door te knippen. */
    private static function shorten(string $escaped): string
    {
        return e(mb_substr(html_entity_decode($escaped, ENT_QUOTES, 'UTF-8'), 0, 57)) . '...';
    }
}
