<?php

/**
 * Tekst van spelers: alles veilig, regels blijven staan en adressen zijn klikbaar.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

final class PlainText
{
    /** Maakt veilige HTML van platte tekst. */
    public static function html(string $text): string
    {
        $parts = preg_split('~(\bhttps?://[^\s<>"\']+)~iu', self::clean($text), -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $html = '';
        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) {
                $html .= e($part);

                continue;
            }
            // Leestekens achter een adres horen bij de zin.
            $url = rtrim($part, '.,;:!?)]}');
            $html .= '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer nofollow ugc" class="wrap-anywhere text-gold underline">' . e($url) . '</a>' . e(substr($part, strlen($url)));
        }

        return nl2br($html);
    }

    /** Haalt onzichtbare rommel weg en beperkt lege regels. */
    public static function clean(string $text): string
    {
        $text = mb_scrub($text, 'UTF-8');
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        // Stuurtekens en tekens die de leesrichting omkeren.
        $text = (string) preg_replace('/[^\P{Cc}\n\t]+|[\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', '', $text);

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $text));
    }
}
