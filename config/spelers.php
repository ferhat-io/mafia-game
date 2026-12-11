<?php

/**
 * Spelregels rond spelers: post, profiel, uitnodigen en herstel van het wachtwoord.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

return [
    'message' => ['subject_max' => 60, 'body_max' => 5000, 'per_minute' => 8],
    'comment' => ['max' => 500, 'wait_seconds' => 20],
    'bio_max' => 500,
    'note_max' => 120,

    // Wie van naam verandert, wacht daarna zoveel dagen; zo lang blijft de oude naam ook gereserveerd.
    'name_days' => 30,

    'avatar' => ['size' => 256, 'max_bytes' => 5 * 1024 * 1024, 'max_pixels' => 16_000_000],

    'invite_crystals' => 2,
    'top_size' => 20,

    'reset_minutes' => 60,
    'reset_per_ip' => 5,
    'reset_per_player' => 3,

    // Titel volgens level, woning en eigenschappen: grens => titel.
    'titles' => [
        0 => 'Groentje',
        100_000 => 'Loopjongen',
        400_000 => 'Straatrat',
        1_600_000 => 'Kruimeldief',
        6_400_000 => 'Handlanger',
        25_600_000 => 'Soldaat',
        102_400_000 => 'Vechtersbaas',
        409_600_000 => 'Huurling',
        819_200_000 => 'Capo',
        3_276_800_000 => 'Rechterhand',
        13_107_200_000 => 'Consigliere',
        52_428_800_000 => 'Onderbaas',
        209_715_200_000 => 'Baas',
        838_860_800_000 => 'Maffiabaas',
        3_355_443_200_000 => 'Levende legende',
        6_655_886_400_000 => 'Godfather',
    ],
];
