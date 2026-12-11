<?php

/**
 * Kop en tabbladen van de eigen bende.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Gang $gang
 * @var int           $waiting sollicitaties die wachten
 * @var string        $intro
 */

use App\Core\View;

$path = View::path();
?>
<?= partial('partials/page-head', ['title' => $gang->title(), 'intro' => $intro, 'image' => 'gangster', 'tiles' => [
    ['Leden', "{$gang->size} van {$gang->capacity}", 'users'],
    ['Respect', num($gang->respect), 'trophy'],
    ['In de kas', cash($gang->cash), 'banknote'],
    ['Kristallen', num($gang->crystals), 'gem'],
]]) ?>
<nav class="mb-4 grid grid-cols-4 gap-2 sm:grid-cols-8 lg:flex lg:flex-wrap" aria-label="Onderdelen van de bende">
<?php foreach ([
    ['Overzicht', 'house', '/bende', 0],
    ['Leden', 'users', '/bende/leden', 0],
    ['Kas', 'banknote', '/bende/kas', 0],
    ['Wapens', 'sword', '/bende/wapens', 0],
    ['Misdaad', 'skull', '/bende/misdaad', 0],
    ['Oorlog', 'swords', '/bende/oorlog', $gang->wars],
    ['Leiding', 'crown', '/bende/leiding', $waiting],
    ['Bendes', 'flag', '/bendes', 0],
] as [$label, $icon, $href, $count]): $on = $href === $path || ($href !== '/bende' && str_starts_with($path, "{$href}/")); ?>
  <a href="<?= $href ?>" <?= $on ? 'aria-current="page"' : '' ?> class="tab relative max-lg:min-h-14 max-lg:flex-col max-lg:justify-center max-lg:gap-1 max-lg:px-1 max-lg:py-2 max-lg:text-[13px] max-lg:leading-tight"><?= icon($icon, 'size-5 lg:hidden') ?><?= $label ?><?= $count > 0 ? '<span class="stip max-lg:top-1 max-lg:right-1 lg:static">' . num($count) . '</span>' : '' ?></a>
<?php endforeach ?>
</nav>
