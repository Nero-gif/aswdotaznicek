<?php

declare(strict_types=1);

/**
 * Definice otázek dotazníku podle otazky.docx.
 *
 * Podporované typy (`type`):
 * - radio        : výběr jedné možnosti (`options`, volitelně `other_option` => ['key' => 'other', 'label' => '...'])
 * - checkbox     : výběr více možností (`options`, volitelně `max_selections`, `other_option`)
 * - select       : rozbalovací seznam (`options`)
 * - scale        : číselná škála (`min`, `max`, `scale_labels` => [1 => '...', ...])
 * - matrix_scale : maticová škála 1–5 (`min`, `max`, `scale_labels`, `rows` => ['klic' => 'Popisek'])
 * - text         : krátká otevřená odpověď (`max_length`, `placeholder`)
 * - textarea     : dlouhá otevřená odpověď (`max_length`, `placeholder`)
 *
 * Volitelné vlastnosti:
 * - key          : unikátní identifikátor bez mezer a teček (pouze a-z, 0-9, _)
 * - section      : nadpis části zobrazený před danou otázkou
 * - skip_when    : ['question' => '...', 'equals' => '...'] (otázka je přeskočena a není povinná)
 * - optional_when: ['question' => '...', 'in' => [...]] (otázka není povinná při zvolené hodnotě)
 */
return [
    [
        'section' => 'Část A: Charakteristika respondenta a online návyky',
        'key' => 'daily_social_time',
        'type' => 'radio',
        'label' => '1. Kolik času denně v průměru strávíte prohlížením obsahu na sociálních sítích a videoplatformách?',
        'required' => true,
        'options' => [
            'under_1h' => 'Méně než 1 hodinu',
            '1_2h' => '1–2 hodiny',
            '3_4h' => '3–4 hodiny',
            'over_4h' => 'Více než 4 hodiny',
        ],
    ],
    [
        'key' => 'platforms',
        'type' => 'checkbox',
        'label' => '2. Na kterých online platformách nejčastěji sledujete aktuální dění a konzumujete obrazový či audiovizuální obsah?',
        'help' => 'Označte nejvýše 3 možnosti.',
        'required' => true,
        'max_selections' => 3,
        'options' => [
            'instagram' => 'Instagram',
            'tiktok' => 'TikTok',
            'youtube' => 'YouTube',
            'facebook' => 'Facebook',
            'twitter' => 'Twitter',
            'news_portals' => 'Zpravodajské webové portály (např. iDNES.cz, Seznam Zprávy, ČT24)',
        ],
        'other_option' => [
            'key' => 'other',
            'label' => 'Jiné (uveďte):',
            'placeholder' => 'Např. Reddit, Telegram...',
        ],
    ],
    [
        'key' => 'media_literacy',
        'type' => 'scale',
        'label' => '3. Jak hodnotíte svou vlastní úroveň mediální gramotnosti při posuzování pravdivosti informací na internetu?',
        'required' => true,
        'min' => 1,
        'max' => 5,
        'scale_labels' => [
            1 => 'Velmi nízká',
            2 => 'Spíše nízká',
            3 => 'Průměrná',
            4 => 'Spíše vysoká',
            5 => 'Velmi vysoká',
        ],
    ],
    [
        'section' => 'Část B: Zkušenosti se syntetickými médii a deepfake obsahem',
        'key' => 'encountered_ai_content',
        'type' => 'radio',
        'label' => '4. Setkal(a) jste se v posledních 12 měsících na internetu s obrazovým, zvukovým nebo audiovizuálním obsahem, u kterého jste měl(a) podezření, že byl vytvořen nebo upraven pomocí generativní umělé inteligence?',
        'required' => true,
        'options' => [
            'yes_repeatedly' => 'Ano, opakovaně',
            'yes_rarely' => 'Ano, výjimečně (jednou či dvakrát)',
            'no' => 'Ne, nesetkal(a)',
            'unsure' => 'Nejsem si jistý/á',
        ],
    ],
    [
        'key' => 'synthetic_media_types',
        'type' => 'checkbox',
        'label' => '5. O jaký typ syntetických médií (včetně deepfake obsahu) se ve Vašem případě jednalo?',
        'help' => 'Můžete vybrat více možností. Pokud jste v otázce č. 4 zvolil(a) „Ne“, přeskočte na otázku č. 7.',
        'required' => true,
        'skip_when' => [
            'question' => 'encountered_ai_content',
            'equals' => 'no',
        ],
        'optional_when' => [
            'question' => 'encountered_ai_content',
            'in' => ['unsure'],
        ],
        'options' => [
            'ai_image' => 'Obrázek nebo fotografie vytvořená či upravená umělou inteligencí',
            'deepfake_video' => 'Video se záměnou obličeje nebo úpravou mimiky konkrétní osoby (deepfake video)',
            'audio_deepfake' => 'Klonovaný hlas nebo uměle vytvořená zvuková nahrávka (audio deepfake)',
            'combined_scam' => 'Kombinovaný multimediální příspěvek (např. podvodná reklama s upraveným hlasem i obrazem)',
        ],
        'other_option' => [
            'key' => 'other',
            'label' => 'Jiné (uveďte):',
            'placeholder' => 'Upřesněte typ obsahu...',
        ],
    ],
    [
        'key' => 'suspicious_topic',
        'type' => 'radio',
        'label' => '6. V jaké tematické oblasti jste na podezřelý obsah vytvořený umělou inteligencí narazil(a) nejčastěji?',
        'required' => true,
        'skip_when' => [
            'question' => 'encountered_ai_content',
            'equals' => 'no',
        ],
        'options' => [
            'politics' => 'Politika, veřejné dění a společenské dezinformace',
            'entertainment' => 'Zábava, satira a internetové memy',
            'scams' => 'Podvodné reklamy a finanční nabídky (tzv. scamy)',
            'celebrities' => 'Svět celebrit, hudby a popkultury',
            'none' => 'S tímto obsahem jsem se nesetkal(a)',
        ],
        'other_option' => [
            'key' => 'other',
            'label' => 'Jiné (uveďte):',
            'placeholder' => 'Např. sport, věda...',
        ],
    ],
    [
        'key' => 'doubt_frequency',
        'type' => 'scale',
        'label' => '7. Jak často máte při prohlížení obsahu na sociálních sítích pochybnosti, zda jde o autentický záznam, nebo o produkt generativní umělé inteligence?',
        'required' => true,
        'min' => 1,
        'max' => 5,
        'scale_labels' => [
            1 => 'Nikdy',
            2 => 'Zřídka',
            3 => 'Občas',
            4 => 'Často',
            5 => 'Velmi často',
        ],
    ],
    [
        'key' => 'concrete_example',
        'type' => 'textarea',
        'label' => '8. Popište stručně konkrétní příklad příspěvku, videa nebo zvukové nahrávky, u kterých jste pojal(a) podezření na využití deepfake technologie nebo jiné úpravy pomocí umělé inteligence.',
        'help' => 'Nepovinná otázka.',
        'required' => false,
        'max_length' => 1000,
        'placeholder' => 'Např. falešná reklama s politikem nebo upravená fotka na Instagramu...',
    ],
    [
        'section' => 'Část C: Znaky rozpoznávání pravosti a metody ověřování informací',
        'key' => 'detection_cues',
        'type' => 'checkbox',
        'label' => '9. Podle jakých konkrétních znaků nejčastěji posuzujete, zda je digitální obsah autentický, nebo uměle vytvořený či zmanipulovaný?',
        'help' => 'Můžete vybrat více možností.',
        'required' => true,
        'options' => [
            'visual_glitches' => 'Vizuální nesrovnalosti (nepřirozené prsty, zuby, textury pozadí, rozmazané okraje obličeje)',
            'lip_sync' => 'Nesoulad mezi pohybem rtů mluvčího a zvukovou stopou',
            'voice_artifacts' => 'Nepřirozená intonace, rytmus řeči nebo robotický nádech hlasu',
            'source_credibility' => 'Chybějící informace o autorovi nebo nízká důvěryhodnost zdroje',
            'emotional_tone' => 'Silně emotivní, šokující nebo senzacechtivé vyznění příspěvku',
        ],
        'other_option' => [
            'key' => 'other',
            'label' => 'Jiné znaky (uveďte):',
            'placeholder' => 'Další znaky, kterých si všímáte...',
        ],
    ],
    [
        'key' => 'verification_methods',
        'type' => 'checkbox',
        'label' => '10. Jaké metody nejčastěji používáte při ověřování informací a posuzování pravosti podezřelého digitálního obsahu?',
        'help' => 'Můžete vybrat více možností.',
        'required' => true,
        'options' => [
            'independent_media' => 'Ověření informace v dalších nezávislých a zavedených médiích',
            'author_check' => 'Kontrola autora příspěvku a posouzení, jaká je důvěryhodnost zdroje',
            'reverse_search' => 'Zpětné vyhledávání obrázků nebo ověření původního kontextu videa',
            'fact_checking_sites' => 'Využití specializovaných platforem pro fact-checking (např. Demagog.cz, Manipulátoři.cz)',
            'comments_check' => 'Čtení komentářů a diskuse ostatních uživatelů pod příspěvkem',
            'no_verification' => 'Podezřelý obsah nijak aktivně neověřuji',
        ],
        'other_option' => [
            'key' => 'other',
            'label' => 'Jiné metody (uveďte):',
            'placeholder' => 'Např. kontrola metadat, AI detektory...',
        ],
    ],
    [
        'key' => 'verification_frequency',
        'type' => 'scale',
        'label' => '11. Jak často si aktivně ověřujete pravdivost online příspěvku předtím, než jej sdílíte dál nebo na jeho základě utvoříte vlastní názor?',
        'required' => true,
        'min' => 1,
        'max' => 5,
        'scale_labels' => [
            1 => 'Nikdy',
            2 => 'Zřídka',
            3 => 'Občas',
            4 => 'Často',
            5 => 'Vždy',
        ],
    ],
    [
        'key' => 'reason_no_factcheck',
        'type' => 'radio',
        'label' => '12. Co je pro Vás nejčastějším důvodem, proč u podezřelého obsahu neprovedete důkladnější fact-checking?',
        'required' => true,
        'options' => [
            'lack_of_time' => 'Nedostatek času při rychlém procházení sociálních sítí',
            'lack_of_tools' => 'Neznalost konkrétních nástrojů a postupů pro ověřování informací',
            'intuition_confidence' => 'Přesvědčení, že pravost obsahu dokážu spolehlivě odhadnout intuitivně',
            'low_importance' => 'Téma daného příspěvku pro mě není natolik důležité, abych jej ověřoval(a)',
        ],
    ],
    [
        'key' => 'helpful_tools',
        'type' => 'textarea',
        'label' => '13. Jaké nástroje, webové stránky nebo dovednosti by Vám osobně nejvíce pomohly při rozpoznávání syntetických médií a ověřování digitálního obsahu?',
        'help' => 'Nepovinná otázka.',
        'required' => false,
        'max_length' => 1000,
        'placeholder' => 'Např. rozšíření do prohlížeče, povinné štítky, návody...',
    ],
    [
        'section' => 'Část D: Vliv deepfake obsahu na důvěru v digitální informace',
        'key' => 'trust_impact',
        'type' => 'matrix_scale',
        'label' => '14. Do jaké míry existence deepfake obsahu a generativní umělé inteligence snižuje Vaši důvěru v následující typy online obsahu?',
        'help' => '1 = vůbec nesnižuje důvěru, 2 = spíše nesnižuje, 3 = středně ovlivňuje, 4 = spíše snižuje, 5 = zásadně snižuje důvěru.',
        'required' => true,
        'min' => 1,
        'max' => 5,
        'scale_labels' => [
            1 => 'Vůbec nesnižuje',
            2 => 'Spíše nesnižuje',
            3 => 'Středně ovlivňuje',
            4 => 'Spíše snižuje',
            5 => 'Zásadně snižuje',
        ],
        'rows' => [
            'news' => 'a) Zpravodajské články a online zpravodajství',
            'photos' => 'b) Fotografie zveřejněné na internetu',
            'videos' => 'c) Videa zveřejněná na internetu',
            'user_posts' => 'd) Příspěvky běžných uživatelů na sociálních sítích',
        ],
    ],
    [
        'key' => 'disinformation_agreement',
        'type' => 'scale',
        'label' => '15. Do jaké míry souhlasíte s tvrzením, že rozvoj deepfake technologií výrazně usnadňuje šíření dezinformací a ztěžuje orientaci ve veřejném prostoru?',
        'required' => true,
        'min' => 1,
        'max' => 5,
        'scale_labels' => [
            1 => 'Rozhodně nesouhlasím',
            2 => 'Spíše nesouhlasím',
            3 => 'Nevím / neutrální postoj',
            4 => 'Spíše souhlasím',
            5 => 'Rozhodně souhlasím',
        ],
    ],
    [
        'key' => 'behavior_change',
        'type' => 'radio',
        'label' => '16. Jakým způsobem rozvoj syntetických médií nejvíce ovlivnil Váš celkový přístup k informacím na internetu?',
        'required' => true,
        'options' => [
            'more_cautious' => 'Jsem výrazně obezřetnější a častěji sleduji důvěryhodnost zdroje',
            'general_skepticism' => 'Ztrácím důvěru v digitální obsah obecně a stávám se skeptickým téměř ke všemu',
            'no_change' => 'Můj přístup ke konzumaci online informací se nijak nezměnil',
            'limit_social' => 'Omezuji čas strávený na sociálních sítích a vyhledávám pouze ověřené zdroje',
        ],
    ],
    [
        'key' => 'effective_measures',
        'type' => 'checkbox',
        'label' => '17. Jaká opatření považujete za nejúčinnější pro omezení negativního dopadu deepfake obsahu na důvěryhodnost informací?',
        'help' => 'Označte nejvýše 2 možnosti.',
        'required' => true,
        'max_selections' => 2,
        'options' => [
            'mandatory_labeling' => 'Povinné a viditelné označování obsahu vytvořeného umělou inteligencí (vodoznaky, štítky)',
            'school_education' => 'Systematický rozvoj mediální gramotnosti a kritického myšlení ve školní výuce',
            'platform_filters' => 'Technologické filtry sociálních sítí pro automatickou detekci syntetických médií',
            'legal_penalties' => 'Přísnější právní postih za záměrné vytváření a šíření škodlivých deepfake dezinformací',
        ],
        'other_option' => [
            'key' => 'other',
            'label' => 'Jiné opatření (uveďte):',
            'placeholder' => 'Vlastní návrh opatření...',
        ],
    ],
    [
        'key' => 'future_impact',
        'type' => 'textarea',
        'label' => '18. Jaký dopad bude mít podle Vašeho názoru další zdokonalování generativní umělé inteligence na důvěryhodnost informací na internetu v příštích pěti letech?',
        'help' => 'Nepovinná otázka.',
        'required' => false,
        'max_length' => 1000,
        'placeholder' => 'Krátce napište svůj odhad nebo názor...',
    ],
    [
        'key' => 'survey_deepfake',
        'type' => 'radio',
        'label' => 'Byl tento dotazník vytvořen pomocí umělé inteligence a jedná se tedy o deepfake?',
        'required' => true,
        'options' => [
            'true' => 'Ano',
            'false' => 'Ne',
        ],
    ],
];
