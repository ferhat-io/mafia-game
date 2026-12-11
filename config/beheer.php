<?php

/**
 * Beheer: wie wat mag, straffen, instellingen en iconen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

return [
    // Recht => [laagste rol, wat het inhoudt].
    'rights' => [
        'players' => ['assistant', 'Dossiers van spelers bekijken en notities schrijven'],
        'reports' => ['assistant', 'Meldingen en contactberichten afhandelen'],
        'silence' => ['assistant', 'Post- en forumverbod geven en opheffen'],
        'jail' => ['assistant', 'Iemand in de cel of de federale gevangenis zetten'],
        'logs' => ['assistant', 'Logboeken lezen'],
        'forum' => ['assistant', 'Het forum en de prikborden netjes houden'],
        'credit' => ['secretary', 'Geld, kristallen en voorwerpen geven of afnemen'],
        'news' => ['secretary', 'Aankondigingen, krant en polls'],
        'groups' => ['secretary', 'Bendes en bedrijven bekijken, crediteren en aanpassen'],
        'edit' => ['admin', 'Stand, rol, VIP en naam van een speler aanpassen'],
        'ban' => ['admin', 'Spelers blokkeren en uitloggen'],
        'delete' => ['admin', 'Accounts, bendes en bedrijven verwijderen'],
        'mass' => ['admin', 'Iets doen voor alle spelers tegelijk'],
        'content' => ['admin', 'Spelinhoud toevoegen, wijzigen en verwijderen'],
        'settings' => ['admin', 'Instellingen en taken van het spel'],
        'mail' => ['admin', 'Post van spelers lezen'],
        'crewlog' => ['admin', 'Het logboek van de crew lezen'],
    ],

    'roles' => ['npc' => 'Figurant', 'member' => 'Lid', 'assistant' => 'Assistent', 'secretary' => 'Secretaris', 'admin' => 'Beheerder'],

    // Straf => naam, recht, icoon, uitleg voor de crew en wat de speler te lezen krijgt.
    'punishments' => [
        'cel' => ['label' => 'Celstraf', 'right' => 'jail', 'icon' => 'lock', 'text' => 'Zit in de gewone cel. Anderen kunnen hem bevrijden of vrijkopen.', 'told' => 'Je zit in de cel'],
        'federaal' => ['label' => 'Federale gevangenis', 'right' => 'jail', 'icon' => 'gavel', 'text' => 'Kan niets meer doen in het spel, en niemand krijgt hem vrij.', 'told' => 'Je zit in de federale gevangenis'],
        'post' => ['label' => 'Postverbod', 'right' => 'silence', 'icon' => 'mail-x', 'text' => 'Kan geen berichten sturen en niets op een prikbord zetten.', 'told' => 'Je mag geen post sturen'],
        'forum' => ['label' => 'Forumverbod', 'right' => 'silence', 'icon' => 'message-circle-off', 'text' => 'Kan niets schrijven op het forum.', 'told' => 'Je mag niets schrijven op het forum'],
        'blokkade' => ['label' => 'Spelverbod', 'right' => 'ban', 'icon' => 'ban', 'text' => 'Kan niet meer inloggen.', 'told' => 'Je account is geblokkeerd'],
    ],

    // Hoe lang een straf duurt, in uren; 0 is voor altijd en kan alleen bij een spelverbod.
    'terms' => [1 => '1 uur', 6 => '6 uur', 12 => '12 uur', 24 => '1 dag', 72 => '3 dagen', 168 => '7 dagen', 336 => '14 dagen', 720 => '30 dagen', 2160 => '90 dagen', 8760 => '1 jaar', 0 => 'Voor altijd'],

    // Iconen om uit te kiezen bij spelinhoud.
    'icons' => [
        'skull', 'wallet', 'hand-coins', 'banknote', 'coins', 'gem', 'landmark', 'pill', 'syringe', 'flask-conical', 'car', 'truck', 'ship', 'plane', 'train-front', 'bike', 'fuel',
        'sword', 'swords', 'crosshair', 'bomb', 'shield', 'hand-fist', 'axe', 'hammer', 'wrench', 'key-round', 'lock', 'siren', 'gavel', 'scale', 'venetian-mask', 'eye', 'footprints',
        'store', 'shopping-bag', 'shopping-cart', 'package', 'gift', 'shirt', 'hard-hat', 'watch', 'smartphone', 'gamepad-2', 'camera', 'server',
        'sandwich', 'utensils', 'beer', 'wine', 'coffee', 'cigarette', 'flower-2', 'cross', 'stethoscope', 'briefcase-medical', 'bandage', 'heart',
        'building-2', 'house', 'hotel', 'factory', 'church', 'tent', 'map', 'briefcase', 'calculator', 'graduation-cap', 'book-open', 'scissors', 'rocket', 'flame', 'zap', 'dumbbell', 'brain',
        'dices', 'spade', 'trophy', 'crown', 'star', 'flag', 'users', 'user', 'megaphone', 'messages-square', 'newspaper', 'music', 'sparkles', 'moon', 'box',
    ],

    // Elke instelling is [label, soort, minimum, maximum, uitleg]; bij tekst gaat het over de lengte.
    'settings' => [
        'spel' => ['Het spel', 'settings', 'Naam, herstel en inloggen', [
            'Naam' => [
                'name' => ['Naam van het spel', 'text', 3, 40],
                'slogan' => ['Slogan op de voorpagina', 'text', 3, 120],
            ],
            'Herstel van een gewone speler' => [
                'regen.seconds' => ['Seconden tussen twee beurten', 'int', 30, 3600, 'Geldt ook voor VIP'],
                'regen.normal.energy' => ['Energie per beurt', 'percent', 0.5, 100, 'Deel van de volle energie'],
                'regen.normal.brave' => ['Lef per beurt', 'percent', 0.5, 100, 'Deel van het volle lef'],
                'regen.normal.health' => ['Leven per beurt', 'percent', 0.5, 100, 'Deel van het volle leven'],
                'regen.normal.will' => ['Wil per beurt', 'int', 0, 1000, 'Vast aantal punten'],
            ],
            'Herstel met VIP' => [
                'regen.vip.energy' => ['Energie per beurt', 'percent', 0.5, 100],
                'regen.vip.brave' => ['Lef per beurt', 'percent', 0.5, 100],
                'regen.vip.health' => ['Leven per beurt', 'percent', 0.5, 100],
                'regen.vip.will' => ['Wil per beurt', 'int', 0, 1000],
            ],
            'Aanmelden' => [
                'online_minutes' => ['Minuten dat iemand online blijft staan', 'int', 1, 240],
                'login_attempts' => ['Foute wachtwoorden per kwartier', 'int', 3, 50, 'Daarna moet dat adres wachten'],
                'spelers.name_days' => ['Dagen tussen twee naamswijzigingen', 'int', 0, 365],
                'spelers.invite_crystals' => ['Kristallen per uitgenodigde speler', 'int', 0, 1000],
            ],
        ]],
        'straat' => ['De straat', 'swords', 'Vechten, cel, ziekenhuis en huurmoord', [
            'Vechten' => [
                'straat.fight.energy_part' => ['Energie per aanval', 'percent', 1, 100, 'Deel van de volle energie'],
                'straat.fight.target_health' => ['Leven dat een doelwit minstens heeft', 'percent', 0, 100],
                'straat.fight.repeat_minutes' => ['Minuten wachten per doelwit', 'int', 0, 1440],
                'straat.fight.newbie_hours' => ['Uren bescherming voor wie nieuw is', 'int', 0, 720],
                'straat.fight.hit_chance' => ['Raakkans bij gelijke snelheid', 'chance', 1, 100],
                'straat.fight.critical_chance' => ['Kans op een dubbele klap', 'chance', 0, 100],
                'straat.fight.lost_xp' => ['Ervaring die een verliezer kwijt is', 'percent', 0, 50],
                'straat.fight.mug_percent.0' => ['Bestolen, minstens', 'chance', 0, 100, 'Van het geld op zak'],
                'straat.fight.mug_percent.1' => ['Bestolen, hoogstens', 'chance', 0, 100, 'Van het geld op zak'],
            ],
            'Minuten ziekenhuis na een gevecht' => [
                'straat.fight.mug_minutes.0' => ['Bestolen, minstens', 'int', 1, 1440],
                'straat.fight.mug_minutes.1' => ['Bestolen, hoogstens', 'int', 1, 1440],
                'straat.fight.beat_minutes.0' => ['In elkaar geslagen, minstens', 'int', 1, 1440],
                'straat.fight.beat_minutes.1' => ['In elkaar geslagen, hoogstens', 'int', 1, 1440],
                'straat.fight.leave_minutes.0' => ['Laten liggen, minstens', 'int', 1, 1440],
                'straat.fight.leave_minutes.1' => ['Laten liggen, hoogstens', 'int', 1, 1440],
            ],
            'Cel en ziekenhuis' => [
                'straat.jail.bail_per_level' => ['Borg per level', 'money', 0, 10_000_000],
                'straat.jail.bust_energy' => ['Energie om iemand te bevrijden', 'int', 0, 1000],
                'straat.jail.bust_max_chance' => ['Hoogste kans om te bevrijden', 'chance', 1, 100],
                'straat.hospital.doctor_per_minute' => ['Dokter, per minuut en per level', 'money', 0, 1_000_000],
            ],
            'Huurmoord, brand en lijfwacht' => [
                'straat.hit.per_level' => ['Huurmoordenaar, per level', 'money', 0, 100_000_000],
                'straat.hit.anonymous' => ['Anoniem blijven', 'money', 0, 1_000_000_000],
                'straat.hit.rest_hours' => ['Uren rust na een huurmoord', 'int', 0, 720],
                'straat.arson.per_level' => ['Brandstichting, per level', 'money', 0, 100_000_000],
                'straat.arson.max_chance' => ['Hoogste kans op brand', 'chance', 1, 100],
                'straat.arson.rest_hours' => ['Uren rust na een brand', 'int', 0, 720],
                'straat.bodyguard.cash_per_level' => ['Lijfwacht, per uur en per level', 'money', 0, 100_000_000],
                'straat.bodyguard.crystals' => ['Lijfwacht, kristallen per uur', 'int', 0, 10000],
            ],
            'Achterbuurt en ladder' => [
                'straat.street.turns' => ['Beurten per dag in de achterbuurt', 'int', 0, 500],
                'straat.ladder.start_score' => ['Punten bij het begin van de ladder', 'int', 0, 10000],
                'straat.ladder.winners' => ['Plaatsen met een prijs', 'int', 1, 50],
            ],
        ]],
        'geld' => ['Werk en geld', 'landmark', 'Banken, reizen, huizen en bedrijven', [
            'Bank' => [
                'werk.bank.price' => ['Rekening openen', 'money', 0, 1_000_000_000],
                'werk.bank.fee' => ['Kost per storting', 'percent', 0, 100],
                'werk.bank.fee_max' => ['Hoogste kost', 'money', 0, 1_000_000_000],
                'werk.bank.interest' => ['Rente per nacht', 'percent', 0, 20],
                'werk.bank.interest_max' => ['Hoogste rente per nacht', 'money', 0, 1_000_000_000],
            ],
            'Cyberbank' => [
                'werk.cyber.price' => ['Rekening openen', 'money', 0, 10_000_000_000],
                'werk.cyber.fee' => ['Kost per storting', 'percent', 0, 100],
                'werk.cyber.fee_max' => ['Hoogste kost', 'money', 0, 1_000_000_000],
                'werk.cyber.interest' => ['Rente per nacht', 'percent', 0, 20],
                'werk.cyber.interest_max' => ['Hoogste rente per nacht', 'money', 0, 1_000_000_000],
            ],
            'Reizen en wonen' => [
                'werk.travel.plane.price' => ['Ticket voor het vliegtuig', 'money', 0, 1_000_000_000],
                'werk.travel.train.price' => ['Ticket voor de trein', 'money', 0, 1_000_000_000],
                'werk.travel.car.price' => ['Benzine voor de auto', 'money', 0, 1_000_000_000],
                'werk.house_resale' => ['Terug bij verkoop van een huis', 'percent', 0, 100, 'Deel van de koopprijs'],
            ],
            'Bedrijven' => [
                'werk.company.min_level' => ['Level om een bedrijf te beginnen', 'int', 1, 500],
                'werk.company.max_spots' => ['Hoogste aantal plaatsen', 'int', 1, 1000],
                'werk.company.spot_price' => ['Uitbreiden, per bestaande plaats', 'money', 0, 10_000_000_000],
                'werk.company.security_price' => ['Beveiligen, per plaats', 'money', 0, 10_000_000_000],
                'werk.company.max_wage' => ['Hoogste loon per dag', 'money', 1, 4_000_000_000],
                'werk.company.rob_jail.0' => ['Cel na een mislukte overval, minstens', 'int', 1, 1440, 'In minuten'],
                'werk.company.rob_jail.1' => ['Cel na een mislukte overval, hoogstens', 'int', 1, 1440, 'In minuten'],
            ],
        ]],
        'handel' => ['Handel en VIP', 'store', 'Markten, winkels en VIP-pakketten', [
            'Markten en winkels' => [
                'voorwerpen.max_quantity' => ['Hoogste aantal per aankoop', 'int', 1, 1_000_000],
                'voorwerpen.market.max_listings' => ['Plaatsen op de marktplaats per speler', 'int', 1, 500],
                'voorwerpen.crystal_market.max_listings' => ['Plaatsen op de kristalmarkt per speler', 'int', 1, 500],
                'voorwerpen.player_shop.open_price' => ['Een eigen winkel openen', 'money', 0, 1_000_000_000],
                'voorwerpen.player_shop.open_step' => ['Duurder per winkel die er al is', 'money', 0, 1_000_000_000],
                'voorwerpen.player_shop.max_size' => ['Hoogste aantal plaatsen in een winkel', 'int', 5, 10000],
            ],
            'Kristaltempel' => [
                'voorwerpen.temple.refill' => ['Kristallen om energie te vullen', 'int', 1, 10000],
                'voorwerpen.temple.iq' => ['IQ per kristal', 'int', 0, 10000],
                'voorwerpen.temple.cash' => ['Geld per kristal', 'money', 0, 1_000_000_000],
            ],
            'VIP: Starter' => [
                'voorwerpen.vip.starter.price' => ['Prijs', 'euro', 0.5, 500],
                'voorwerpen.vip.starter.days' => ['Dagen VIP', 'int', 1, 3650],
                'voorwerpen.vip.starter.cash' => ['Geld', 'money', 0, 10_000_000_000],
                'voorwerpen.vip.starter.crystals' => ['Kristallen', 'int', 0, 1_000_000],
                'voorwerpen.vip.starter.iq' => ['IQ', 'int', 0, 1_000_000],
            ],
            'VIP: Kristal' => [
                'voorwerpen.vip.kristal.price' => ['Prijs', 'euro', 0.5, 500],
                'voorwerpen.vip.kristal.days' => ['Dagen VIP', 'int', 1, 3650],
                'voorwerpen.vip.kristal.crystals' => ['Kristallen', 'int', 0, 1_000_000],
            ],
            'VIP: Brein' => [
                'voorwerpen.vip.brein.price' => ['Prijs', 'euro', 0.5, 500],
                'voorwerpen.vip.brein.days' => ['Dagen VIP', 'int', 1, 3650],
                'voorwerpen.vip.brein.iq' => ['IQ', 'int', 0, 1_000_000],
            ],
            'VIP: Capo' => [
                'voorwerpen.vip.capo.price' => ['Prijs', 'euro', 0.5, 500],
                'voorwerpen.vip.capo.days' => ['Dagen VIP', 'int', 1, 3650],
                'voorwerpen.vip.capo.cash' => ['Geld', 'money', 0, 10_000_000_000],
                'voorwerpen.vip.capo.crystals' => ['Kristallen', 'int', 0, 1_000_000],
                'voorwerpen.vip.capo.iq' => ['IQ', 'int', 0, 1_000_000],
            ],
            'VIP: Don' => [
                'voorwerpen.vip.don.price' => ['Prijs', 'euro', 0.5, 500],
                'voorwerpen.vip.don.days' => ['Dagen VIP', 'int', 1, 3650],
                'voorwerpen.vip.don.cash' => ['Geld', 'money', 0, 10_000_000_000],
                'voorwerpen.vip.don.crystals' => ['Kristallen', 'int', 0, 1_000_000],
                'voorwerpen.vip.don.iq' => ['IQ', 'int', 0, 1_000_000],
            ],
            'Losse wildranken' => [
                'voorwerpen.vip.wildrank.price' => ['Prijs van een wildrank', 'euro', 0.5, 500],
                'voorwerpen.vip.wildrank5.price' => ['Prijs van vijf wildranken', 'euro', 0.5, 500],
            ],
        ]],
        'casino' => ['Casino', 'dices', 'Inzetten, prijzen en potten', [
            'Hoogste inzet, per level' => [
                'casino.max_bet.gokkast' => ['Gokkast', 'money', 1, 1_000_000],
                'casino.max_bet.roulette' => ['Roulette', 'money', 1, 1_000_000],
                'casino.max_bet.blackjack' => ['Blackjack', 'money', 1, 1_000_000],
            ],
            'Gokkast: zoveel keer de inzet bij drie gelijke' => [
                'casino.slots.symbols.crown.pays' => ['Kroon', 'int', 0, 1000],
                'casino.slots.symbols.gem.pays' => ['Diamant', 'int', 0, 500],
                'casino.slots.symbols.clover.pays' => ['Klaver', 'int', 0, 100],
                'casino.slots.symbols.bell.pays' => ['Bel', 'int', 0, 50],
                'casino.slots.symbols.citrus.pays' => ['Citroen', 'int', 0, 20],
                'casino.slots.symbols.cherry.pays' => ['Kers', 'int', 0, 10],
            ],
            'Magische kasten' => [
                'casino.magic.machines.klein.stake' => ['Inzet kleine kast', 'money', 1, 1_000_000],
                'casino.magic.machines.groot.stake' => ['Inzet grote kast', 'money', 1, 10_000_000],
                'casino.magic.machines.don.stake' => ['Inzet kast van de Don', 'money', 1, 100_000_000],
                'casino.magic.pot_share' => ['Deel van de inzet naar de pot', 'percent', 0, 100],
            ],
            'Geluksdoos' => [
                'casino.box.price' => ['Prijs van een doos', 'money', 1, 100_000_000],
                'casino.box.per_day' => ['Dozen per dag', 'int', 0, 100],
            ],
        ]],
        'bendes' => ['Bendes', 'users', 'Oprichten, plaatsen, respect en misdaden', [
            'Oprichten en uitbreiden' => [
                'bendes.price' => ['Een bende oprichten', 'money', 0, 10_000_000_000],
                'bendes.slot_price' => ['Een plaats erbij', 'money', 0, 10_000_000_000],
                'bendes.capacity_start' => ['Plaatsen bij het begin', 'int', 1, 1000],
                'bendes.capacity_max' => ['Hoogste aantal plaatsen', 'int', 1, 1000],
                'bendes.max_applications' => ['Sollicitaties per speler', 'int', 1, 50],
            ],
            'Oorlog en misdaad' => [
                'bendes.respect_start' => ['Respect bij het begin', 'int', 1, 100000],
                'bendes.respect_per_win' => ['Respect per gewonnen gevecht', 'int', 0, 1000],
                'bendes.crime_hours' => ['Uren voorbereiding van een misdaad', 'int', 1, 168],
            ],
        ]],
        'gemeenschap' => ['Gemeenschap', 'messages-square', 'Forum, krant, post en meldpunt', [
            'Forum' => [
                'gemeenschap.topics_per_page' => ['Onderwerpen per pagina', 'int', 5, 100],
                'gemeenschap.posts_per_page' => ['Berichten per pagina', 'int', 5, 100],
                'gemeenschap.post_seconds' => ['Seconden tussen twee berichten', 'int', 0, 3600],
                'gemeenschap.post_max' => ['Langste bericht', 'int', 100, 15000, 'In tekens'],
            ],
            'Krant' => [
                'gemeenschap.paper_name' => ['Naam van de krant', 'text', 3, 40],
                'gemeenschap.ad_price' => ['Prijs van een advertentie', 'money', 0, 1_000_000_000],
                'gemeenschap.ad_days' => ['Dagen dat een advertentie loopt', 'int', 1, 365],
                'gemeenschap.ad_limit' => ['Advertenties per speler', 'int', 1, 50],
            ],
            'Post, meldpunt en contact' => [
                'spelers.message.per_minute' => ['Berichten per minuut', 'int', 1, 100],
                'gemeenschap.reports_per_hour' => ['Meldingen per uur', 'int', 1, 100],
                'gemeenschap.contact_per_hour' => ['Contactberichten per uur', 'int', 1, 100, 'Per IP-adres'],
                'spelers.top_size' => ['Spelers in de toplijst', 'int', 5, 100],
            ],
        ]],
    ],
];
