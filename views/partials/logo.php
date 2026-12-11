<?php

/**
 * Woordmerk in twee kleuren: het eerste woord wit, de rest rood.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string $size
 */

[$first, $rest] = explode(' ', trim((string) config('name')), 2) + [1 => ''];
?>
<span class="font-logo leading-none tracking-wide break-words text-white uppercase <?= e($size ?? 'text-3xl') ?>"><?= e($first) ?><?= $rest === '' ? '' : ' <span class="text-blood-400">' . e($rest) . '</span>' ?></span>
