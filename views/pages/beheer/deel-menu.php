<?php

/**
 * Menu van het beheer; toont alleen wat je mag.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var int $open
 */

use App\Core\View;
use App\Game\Admin\Rights;

$items = [
    ['Overzicht', 'gauge', '/beheer', 'players', '#^/beheer$#'],
    ['Meldingen', 'flag', '/beheer/meldingen', 'reports', '#^/beheer/(meldingen|contact)#'],
    ['Spelers', 'users', '/beheer/spelers', 'players', '#^/beheer/(speler|ip)#'],
    ['Iedereen', 'megaphone', '/beheer/iedereen', 'mass', '#^/beheer/iedereen#'],
    ['Nieuws', 'newspaper', '/beheer/nieuws', 'news', '#^/beheer/nieuws#'],
    ['Bendes', 'swords', '/beheer/bendes', 'groups', '#^/beheer/bende#'],
    ['Bedrijven', 'building-2', '/beheer/bedrijven', 'groups', '#^/beheer/bedrij#'],
    ['Spelinhoud', 'boxes', '/beheer/inhoud', 'content', '#^/beheer/inhoud#'],
    ['Instellingen', 'settings', '/beheer/instellingen', 'settings', '#^/beheer/instellingen#'],
    ['Taken', 'clock', '/beheer/taken', 'settings', '#^/beheer/taken#'],
    ['Logboek', 'history', '/beheer/logboek/overdrachten', 'logs', '#^/beheer/logboek#'],
];
?>
<nav class="geen-balk -mx-4 mb-4 flex gap-2 overflow-x-auto px-4 lg:sticky lg:top-[calc(var(--kop)+5.75rem)] lg:mx-0 lg:mb-0 lg:flex-col lg:px-0" aria-label="Beheer">
<?php foreach ($items as [$label, $icon, $href, $right, $match]): ?>
<?php if (Rights::can($player, $right)): $on = preg_match($match, View::path()) === 1; ?>
  <a href="<?= $href ?>" <?= $on ? 'aria-current="page"' : '' ?> class="tab"><?= icon($icon) ?><?= $label ?><?= $href === '/beheer/meldingen' && $open > 0 ? '<span class="grid min-w-5 place-items-center rounded-full bg-blood-500 px-1.5 text-xs leading-5 font-bold text-white lg:ml-auto">' . num($open) . '</span>' : '' ?></a>
<?php endif ?>
<?php endforeach ?>
</nav>
