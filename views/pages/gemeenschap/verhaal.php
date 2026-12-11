<?php

/**
 * Het verhaal van de stad.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player|null $player
 */

$chapters = [
    ['Honderd <b>dollar</b>', 'straat', 'object-[50%_70%]', [
        'Je wordt wakker op een betonnen vloer. Boven je hoofd drupt er water door het dak, en in je jas zit niets meer. Geen geld, geen sleutels, geen naam die nog iets waard is. Gisteren had je plannen. Vandaag heb je honger.',
        'Buiten loopt een man in een duur pak. Je vraagt hem om geld, misschien iets te luid. Hij kijkt je aan, slikt en geeft je alles wat hij bij zich heeft. Honderd dollar. Dan loopt hij weg zonder om te kijken.',
        'Zo makkelijk was het dus. En vanaf nu kan je niet meer doen alsof je dat niet weet.',
    ]],
    ['Het <b>syndicaat</b>', 'gangster', 'object-top', [
        'In deze stad werkt niemand zich eerlijk omhoog. De agenten nemen geld aan, de rechters nemen meer geld aan, en wie weigert, drijft een week later in de haven.',
        'Ooit waren alle straten netjes verdeeld. Vijf families aan een tafel, een fles in het midden, en niemand die zijn stem verhief. Ze noemden het een bedrijf. Het bloed veegden ze op voor de kinderen wakker werden.',
        'Die tafel staat er nog. Alleen zijn de stoelen leeg.',
    ]],
    ['De <b>vete</b>', 'dame', 'object-top', [
        'Niemand weet nog wie de eerste kogel afvuurde. Iedereen weet wel wie hij raakte. In een zomer begroeven de families meer zonen dan in dertig jaar daarvoor.',
        'Sindsdien kies je in de stad je vrienden met zorg. Wie je vandaag in een steeg achterlaat, heeft morgen misschien een broer aan je deur staan. Vraag dus altijd eerst wie iemand kent, en dan pas wat hij op zak heeft.',
        'Een man alleen houdt het hier een week vol. Met een bende achter je word je misschien oud.',
    ]],
    ['De <b>kroning</b>', 'stad', '', [
        'Ergens boven de daken wacht een stoel op iemand met genoeg geld, genoeg vrienden en net iets te weinig geweten. Elke baas die hier ooit zat, begon waar jij nu staat, met lege zakken en koude handen.',
        'Alleen aan de crew raak je niet. Die hielden de boeken bij voor er families waren, en ze doen dat nog altijd. Al wie hen ooit wou vermoorden, slaapt nu bij de vissen.',
        'De rest van de stad is van wie ze durft te nemen.',
    ]],
];
?>
<?= partial('partials/page-head', [
    'title' => 'Het verhaal',
    'intro' => config('slogan'),
    'image' => 'wapens',
]) ?>
<div class="grid gap-5">
<?php foreach ($chapters as $i => [$title, $image, $position, $paragraphs]): ?>
  <section class="kaart overflow-hidden md:grid md:grid-cols-2">
    <div class="noir min-h-56 md:min-h-96 <?= $i % 2 ? 'md:order-2' : '' ?>"><img src="<?= img($image) ?>" alt="" class="<?= $position ?>"></div>
    <div class="flex flex-col justify-center p-5 sm:p-8">
      <h2 class="kop text-3xl font-semibold sm:text-4xl"><?= $title ?></h2>
<?php foreach ($paragraphs as $paragraph): ?>
      <p class="mt-4 font-serif text-lg leading-relaxed text-bone/90"><?= e($paragraph) ?></p>
<?php endforeach ?>
    </div>
  </section>
<?php endforeach ?>
</div>
<section class="kaart-rood mt-5 px-5 py-8 text-center">
<?php if ($player === null): ?>
  <h2 class="kop text-2xl font-semibold">De stoel is nog <b>vrij</b></h2>
  <p class="mt-1 text-bone/85">Je begint met honderd dollar. De rest steel je zelf.</p>
  <a href="/?meedoen" class="knop mt-4"><?= icon('play', 'size-4') ?> Speel gratis</a>
<?php else: ?>
  <h2 class="kop text-2xl font-semibold">De stad <b>wacht</b></h2>
  <p class="mt-1 text-bone/85">Je bent level <?= num($player->level) ?> en hebt <?= cash($player->cash) ?> op zak. Daar kan nog wat bij.</p>
  <a href="/misdaden" class="knop mt-4"><?= icon('skull', 'size-4') ?> Aan het werk</a>
<?php endif ?>
</section>
