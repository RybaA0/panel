<?php

return [
    'notices' => [
        'created' => 'Nowy nest, :name, został pomyślnie utworzony.',
        'deleted' => 'Pomyślnie usunięto żądany nest z panelu.',
        'updated' => 'Pomyślnie zaktualizowano opcje konfiguracji nest.',
    ],
    'eggs' => [
        'notices' => [
            'imported' => 'Pomyślnie zaimportowano ten Egg i powiązane z nim zmienne.',
            'updated_via_import' => 'Ten Egg został zaktualizowany przy użyciu dostarczonego pliku.',
            'deleted' => 'Pomyślnie usunięto żądany egg z panelu.',
            'updated' => 'Konfiguracja Egg została pomyślnie zaktualizowana.',
            'script_updated' => 'Skrypt instalacyjny Egg został zaktualizowany i będzie uruchamiany przy każdej instalacji serwerów.',
            'egg_created' => 'Nowy egg został pomyślnie utworzony. Będziesz musiał zrestartować wszystkie działające daemony, aby zastosować ten nowy egg.',
        ],
    ],
    'variables' => [
        'notices' => [
            'variable_deleted' => 'Zmienna ":variable" została usunięta i nie będzie już dostępna dla serwerów po przebudowie.',
            'variable_updated' => 'Zmienna ":variable" została zaktualizowana. Będziesz musiał przebudować wszystkie serwery używające tej zmiennej, aby zastosować zmiany.',
            'variable_created' => 'Nowa zmienna została pomyślnie utworzona i przypisana do tego egg.',
        ],
    ],
];