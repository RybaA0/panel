<?php

return [
    'title' => 'Logi Serwera',
    'no_logs' => 'Brak logów błędów serwera.',
    
    'levels' => [
        'info' => 'Info',
        'warning' => 'Ostrzeżenie',
        'error' => 'Błąd',
        'critical' => 'Krytyczny',
    ],
    
    'types' => [
        'crash' => 'Awaria Serwera',
        'missing_files' => 'Brak Plików',
        'wings_error' => 'Błąd Demona Wings',
        'network_error' => 'Błąd Sieci',
        'startup_failed' => 'Nieudane Uruchomienie',
        'out_of_memory' => 'Brak Pamięci',
        'disk_full' => 'Pełny Dysk',
        'eula_not_accepted' => 'EULA Nie Zaakceptowana',
        'java_version_mismatch' => 'Niezgodna Wersja Java',
        'port_in_use' => 'Port Już Zajęty',
        'permission_error' => 'Błąd Uprawnień',
        'config_error' => 'Błąd Konfiguracji',
        'plugin_installed' => 'Plugin Zainstalowany',
        'plugin_updated' => 'Plugin Zaktualizowany',
        'plugin_removed' => 'Plugin Usunięty',
    ],
    
    'messages' => [
        'crash' => 'Serwer nieoczekiwanie się zawieszał',
        'missing_files' => 'Brakuje wymaganych plików',
        'wings_error' => 'Nie udało się połączyć z demonem Wings',
        'network_error' => 'Wykryto problem z połączeniem sieciowym',
        'startup_failed' => 'Serwer nie uruchomił się',
        'out_of_memory' => 'Serwerowi zabrakło pamięci',
        'disk_full' => 'Dysk serwera jest pełny',
        'eula_not_accepted' => 'Musisz zaakceptować EULA aby uruchomić serwer. Edytuj eula.txt i ustaw eula=true',
        'java_version_mismatch' => 'Serwer wymaga innej wersji Java. Zainstaluj właściwą wersję',
        'port_in_use' => 'Port serwera jest już zajęty. Sprawdź czy inny proces nie używa tego portu',
        'permission_error' => 'Wykryto błąd uprawnień plików. Sprawdź uprawnienia na swoim serwerze',
        'config_error' => 'Wykryto błąd konfiguracji. Sprawdź konfigurację swojego serwera',
    ],
];