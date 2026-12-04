<?php

declare(strict_types=1);

/**
 * Definice otázek dotazníku.
 *
 * Podporované typy (`type`):
 * - radio    : výběr jedné možnosti (`options` => ['hodnota' => 'Popisek'])
 * - checkbox : výběr více možností (`options` => ['hodnota' => 'Popisek'])
 * - select   : rozbalovací seznam (`options` => ['hodnota' => 'Popisek'])
 * - scale    : číselná škála (`min`, `max`, `min_label`, `max_label`)
 * - text     : krátká otevřená odpověď (jednořádková, volitelně `max_length`, `placeholder`)
 * - textarea : dlouhá otevřená odpověď (víceřádková, volitelně `max_length`, `placeholder`)
 */
return [
    [
        'key' => 'usage_frequency',
        'type' => 'radio',
        'label' => '1. Jak často vyplňujete online dotazníky nebo zpětnou vazbu?',
        'help' => 'Vyberte jednu možnost, která vás nejlépe vystihuje.',
        'required' => true,
        'options' => [
            'daily' => 'Téměř denně',
            'weekly' => 'Několikrát týdně',
            'monthly' => 'Jednou až několikrát za měsíc',
            'rarely' => 'Výjimečně',
        ],
    ],
    [
        'key' => 'used_devices',
        'type' => 'checkbox',
        'label' => '2. Na jakých zařízeních nejčastěji prohlížíte webové stránky?',
        'help' => 'Můžete označit více možností.',
        'required' => true,
        'options' => [
            'desktop' => 'Stolní počítač / notebook',
            'mobile' => 'Mobilní telefon',
            'tablet' => 'Tablet',
            'other' => 'Jiné zařízení',
        ],
    ],
    [
        'key' => 'ux_rating',
        'type' => 'scale',
        'label' => '3. Jak hodnotíte přehlednost tohoto testovacího dotazníku?',
        'help' => 'Zvolte číslo na škále od 1 do 5.',
        'required' => true,
        'min' => 1,
        'max' => 5,
        'min_label' => 'Velmi nepřehledný',
        'max_label' => 'Maximálně přehledný',
    ],
    [
        'key' => 'age_group',
        'type' => 'select',
        'label' => '4. Do jaké věkové skupiny patříte?',
        'help' => 'Nepovinná demografická otázka.',
        'required' => false,
        'options' => [
            'under_18' => 'Méně než 18 let',
            '18_25' => '18–25 let',
            '26_40' => '26–40 let',
            '41_60' => '41–60 let',
            'over_60' => '61 a více let',
        ],
    ],
    [
        'key' => 'favorite_tool',
        'type' => 'text',
        'label' => '5. Jaká je vaše nejoblíbenější webová služba nebo aplikace?',
        'help' => 'Krátká otevřená odpověď (max. 120 znaků).',
        'required' => true,
        'max_length' => 120,
        'placeholder' => 'Např. GitHub, Notion, Mapy.cz...',
    ],
    [
        'key' => 'improvement_notes',
        'type' => 'textarea',
        'label' => '6. Máte nějaké doporučení nebo poznámku k tomuto dotazníku?',
        'help' => 'Delší otevřená odpověď (nepovinná, max. 1000 znaků).',
        'required' => false,
        'max_length' => 1000,
        'placeholder' => 'Napište své postřehy, nápady nebo připomínky...',
    ],
];
