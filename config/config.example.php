<?php

declare(strict_types=1);

/**
 * Konfigurační šablona aplikace.
 *
 * Před nasazením zkopírujte tento soubor jako `config/config.php`
 * a vyplňte přístupové údaje k databázi z CloudPanelu.
 */
return [
    'app' => [
        'title' => 'Deepfakes a AI obsah na internetu',
        'subtitle' => 'Krátký anonymní dotazník pro náš školní projekt (cca 4 minuty).',
        'timezone' => 'Europe/Prague',
        // Nastavte na false v produkci, true pouze při ladění chyb
        'debug' => false,
        // Náhodný řetězec pro anonymizaci IP adres (změňte na vlastní náhodný text)
        'ip_salt' => 'zmente-tento-nahodny-retezec-v-produkci',
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'dotaznik_db',
        'user' => 'dotaznik_user',
        'password' => 'SILNE_HESLO_Z_CLOUDPANELU',
        'charset' => 'utf8mb4',
    ],
    'admin' => [
        // Pro aktivaci přehledu výsledků (results.php) nastavte hash hesla vygenerovaný např. přes:
        // php -r "echo password_hash('MojeHeslo123', PASSWORD_DEFAULT) . PHP_EOL;"
        // Pokud zůstane prázdné '', stránka /results.php bude uzamčena.
        'password_hash' => '',
    ],
];
