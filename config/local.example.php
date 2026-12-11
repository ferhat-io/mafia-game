<?php

/**
 * Voorbeeld van config/local.php; de installatie in de browser maakt dit bestand vanzelf.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

return [
    // Alleen aan zetten op je eigen computer: toont fouten op het scherm.
    'debug' => false,

    // Adres van je site, voor links in mails.
    'site_url' => 'https://jouwspel.nl',

    // 'mail' verstuurt echt, 'log' schrijft naar storage/logs/mail.log.
    'mail_driver' => 'mail',
    'mail_from' => 'noreply@jouwspel.nl',

    'db' => ['host' => 'localhost', 'port' => 3306, 'name' => '', 'user' => '', 'pass' => ''],
];
