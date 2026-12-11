<?php

/**
 * Getallen van de straat: vechten, achterbuurt, cel, ziekenhuis en ladder.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

return [
    'fight' => [
        'energy_part' => 0.5,       // deel van de volle energie dat een gevecht kost
        'target_health' => 0.5,     // zoveel leven moet het doelwit minstens hebben
        'own_health' => 0.1,        // en de aanvaller zelf
        'repeat_minutes' => 60,     // wachttijd per doelwit
        'newbie_hours' => 24,       // bescherming voor nieuwe spelers
        'finish_minutes' => 10,     // tijd om te kiezen wat er met de verliezer gebeurt
        'max_rounds' => 25,
        'hit_damage' => 0.16,       // gemiddelde klap bij gelijke kracht, als deel van het leven
        'hit_chance' => 65,         // raakkans bij gelijke snelheid, in procent
        'hit_min' => 15,
        'hit_max' => 95,
        'critical_chance' => 5,     // kans op een dubbele klap, in procent
        'bare_power' => 10,         // telt bij elk wapen en elk pantser op
        'second_weapon' => 0.25,    // deel van het tweede wapen dat meetelt
        'guard_minutes' => [10, 30],
        'lost_minutes' => [5, 15],
        'lost_xp' => 0.05,
        'mug_percent' => [2, 6],
        'mug_minutes' => [20, 40],
        'beat_minutes' => [50, 100],
        'leave_minutes' => [10, 20],
    ],

    'tent' => [
        'lost_minutes' => [5, 10],
    ],

    'ladder' => [
        'start_score' => 100,
        'points' => [12, 24],
        'winners' => 10,            // zoveel plaatsen krijgen een prijs
    ],

    'hit' => [
        'per_level' => 10000,
        'anonymous' => 50000,
        'minutes' => [70, 160],
        'rest_hours' => 12,         // zo lang blijft een doelwit daarna met rust
    ],

    'arson' => [
        'energy' => 10,
        'per_level' => 200,
        'max_chance' => 60,
        'will_part' => 0.5,         // deel van de wil dat overblijft
        'burn_chance' => 25,        // kans op brandwonden in plaats van de cel bij een mislukking
        'jail_minutes' => [10, 30],
        'burn_minutes' => [10, 20],
        'rest_hours' => 12,
    ],

    'bodyguard' => [
        'cash_per_level' => 10000,  // per uur
        'crystals' => 10,           // per uur
        'hours' => [1, 3, 8],
        'max_hours' => 24,
    ],

    'jail' => [
        'bail_per_level' => 2000,
        'bust_energy' => 10,
        'bust_max_chance' => 95,
        'caught_per_level' => 3,    // minuten cel als het bevrijden mislukt
        'caught_max' => 60,
        'bust_xp_per_level' => 5,
    ],

    'hospital' => [
        'doctor_per_minute' => 50,  // maal het level
        'minutes_per_percent' => 0.5, // minuten vroeger buiten per procent leven van een medisch voorwerp
    ],

    'street' => [
        'turns' => 25,
        'cash_level' => ['steeg' => 3, 'markt' => 5, 'kelder' => 15], // extra geld per level
        'jail_minutes' => [2, 8],
        'hospital_minutes' => [2, 10],
        'items' => [                // voorwerp => gewicht
            'Snoepslang' => 20, 'Hamburger' => 18, 'Verband' => 16, 'Honkbalknuppel' => 10, 'Dikke jas' => 8, 'Vuilnisbakdeksel' => 8,
            'Bos rozen' => 8, 'Zilveren dollar' => 6, 'Spelcomputer' => 5, 'Zippo van de brandstichter' => 3, 'Nachtkijker' => 1,
        ],
        'places' => [
            'steeg' => [
                'name' => 'De stille steeg',
                'icon' => 'footprints',
                'text' => 'Weinig te rapen, maar de politie komt hier zelden.',
                'loot' => 'Kleingeld',
                'cash' => [10, 60],
                'odds' => ['nothing' => 44, 'cash' => 42, 'item' => 7, 'crystals' => 1, 'jail' => 3, 'hospital' => 3],
            ],
            'markt' => [
                'name' => 'Achter de markt',
                'icon' => 'package-search',
                'text' => 'Containers vol spullen die van een vrachtwagen vielen.',
                'loot' => 'Voorwerpen',
                'cash' => [20, 90],
                'odds' => ['nothing' => 34, 'cash' => 22, 'item' => 27, 'crystals' => 2, 'jail' => 9, 'hospital' => 6],
            ],
            'kelder' => [
                'name' => 'De gokkelder',
                'icon' => 'dices',
                'text' => 'Hier ligt het echte geld, maar je bent er nooit alleen.',
                'loot' => 'Geld en kristallen',
                'cash' => [80, 250],
                'odds' => ['nothing' => 24, 'cash' => 36, 'item' => 8, 'crystals' => 8, 'jail' => 12, 'hospital' => 12],
            ],
        ],
        // Wat er gebeurt, per plek en afloop.
        'stories' => [
            'steeg' => [
                'nothing' => ['Een kat, een plas en een kapotte paraplu. Meer is hier niet.', 'Je keert elke vuilniszak om. Niets waard om te houden.', 'Iemand was je voor. De dozen staan al open.'],
                'cash' => ['In een oude jas aan een spijker zit nog geld.', 'Een dronkaard verloor zijn portefeuille in de goot.', 'Onder een losse steen zit een opgerold briefje.'],
                'item' => ['Achter een regenpijp ligt iets in een krant gewikkeld.', 'Op een trap staat een doos die niemand mist.'],
                'crystals' => ['Er glinstert iets tussen de scherven, en het is geen glas.'],
                'jail' => ['Een agent vraagt wat je hier zoekt. Je antwoord klinkt niet goed.'],
                'hospital' => ['Een waakhond had je eerder gezien dan jij hem.'],
            ],
            'markt' => [
                'nothing' => ['Rotte tomaten tot aan je ellebogen. Verder niets.', 'De containers zijn vanochtend leeggemaakt.', 'Een marktkramer jaagt je weg met een bezem.'],
                'cash' => ['In een leeg visbakje ligt de wisselkas van iemand die haast had.', 'Je verkoopt een kist druiven die niet van jou is.'],
                'item' => ['Een kist viel van de vrachtwagen. Jij stond er toevallig naast.', 'Tussen het karton ligt iets dat nog prima is.', 'De nachtwaker slaapt. Zijn voorraad niet.'],
                'crystals' => ['In de voering van een weggegooide koffer zit een zakje.'],
                'jail' => ['De kist die je optilt, hoort bij een politieactie.', 'De nachtwaker sliep toch niet.'],
                'hospital' => ['Een stapel paletten valt om, met jou eronder.', 'De vorkheftruck zag je niet staan.'],
            ],
            'kelder' => [
                'nothing' => ['De tafels zijn leeg. Iemand heeft ze gewaarschuwd.', 'De deurwachter kijkt je aan. Je kiest eieren voor je geld.', 'Je vindt enkel lege glazen en een verloren dobbelsteen.'],
                'cash' => ['Het licht valt uit. Jij grijpt als eerste naar de pot.', 'Een gokker viel in slaap boven zijn winst.', 'De kassa stond op een kier.'],
                'item' => ['Iemand liet zijn onderpand op tafel liggen.', 'In de kleedkamer hangt een jas met volle zakken.'],
                'crystals' => ['Achter de toog zit een valse wand met een zakje erin.', 'De bankier betaalt zijn schuld met wat hij nog heeft.'],
                'jail' => ['Inval. Iedereen rent, jij struikelt.', 'De man naast je aan tafel was een agent.'],
                'hospital' => ['De huisbaas houdt niet van pottenkijkers.', 'Er vliegt een fles door de lucht, recht naar jou.'],
            ],
        ],
    ],
];
