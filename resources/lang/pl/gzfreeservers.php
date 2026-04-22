<?php

return [
    // Ogólne
    'title' => 'Darmowe Serwery',
    'free_servers' => 'Darmowe Serwery',
    'get_free_server' => 'Odbierz Darmowy Serwer',
    'manage_packages' => 'Zarządzaj Pakietami',
    
    // Pakiety
    'packages' => 'Pakiety',
    'package' => 'Pakiet',
    'no_packages' => 'Brak dostępnych pakietów',
    'select_package' => 'Wybierz Pakiet',
    'package_details' => 'Szczegóły Pakietu',
    'available_packages' => 'Dostępne Pakiety',
    
    // Tworzenie serwera
    'create_server' => 'Utwórz Serwer',
    'creating_server' => 'Tworzenie serwera...',
    'server_name' => 'Nazwa Serwera',
    'server_name_optional' => 'Nazwa Serwera (opcjonalnie)',
    'select_egg' => 'Wybierz Typ Gry',
    'select_egg_placeholder' => 'Wybierz typ serwera...',
    
    // Akcje
    'renew_server' => 'Odnów Serwer',
    'delete_server' => 'Usuń Serwer',
    'renewing' => 'Odnawianie...',
    'deleting' => 'Usuwanie...',
    
    // Informacje o serwerze
    'expires_in' => 'Wygasa za',
    'expired' => 'Wygasł',
    'expire_date' => 'Data Wygaśnięcia',
    'renew_count' => 'Liczba Odnowień',
    'time_remaining' => 'Pozostały Czas',
    'free_server_badge' => 'DARMOWY',
    
    // Limity
    'limit_reached' => 'Osiągnąłeś limit darmowych serwerów (:limit)',
    'servers_used' => 'Wykorzystane Serwery',
    'servers_remaining' => 'Pozostałe Serwery',
    'limit_info' => 'Limit: :used / :limit',
    
    // Status systemu
    'system_enabled' => 'System Włączony',
    'system_disabled' => 'System Wyłączony',
    'system_disabled_message' => 'System darmowych serwerów jest obecnie wyłączony.',
    
    // Zasoby
    'resources' => 'Zasoby',
    'memory' => 'RAM',
    'disk' => 'Dysk',
    'cpu' => 'CPU',
    'swap' => 'SWAP',
    'io' => 'I/O',
    'databases' => 'Bazy Danych',
    'allocations' => 'Porty',
    'backups' => 'Kopie Zapasowe',
    
    // Wiadomości sukcesu
    'server_created' => 'Darmowy serwer został utworzony pomyślnie!',
    'server_renewed' => 'Serwer został odnowiony pomyślnie!',
    'server_deleted' => 'Serwer został usunięty pomyślnie!',
    
    // Błędy
    'cannot_create' => 'Nie możesz utworzyć więcej darmowych serwerów.',
    'cannot_renew' => 'Ten serwer nie może być już odnowiony.',
    'not_free_server' => 'To nie jest darmowy serwer.',
    'package_not_available' => 'Wybrany pakiet nie jest dostępny.',
    'egg_not_available' => 'Wybrany typ gry nie jest dostępny w tym pakiecie.',
    'no_nodes_available' => 'Brak dostępnych węzłów dla tego pakietu.',
    'no_ports_available' => 'Brak dostępnych portów na wybranym węźle.',
    'creation_failed' => 'Nie udało się utworzyć darmowego serwera.',
    'renewal_failed' => 'Nie udało się odnowić serwera.',
    'deletion_failed' => 'Nie udało się usunąć serwera.',
    
    // Admin Panel
    'admin' => [
        'title' => 'Zarządzanie Darmowymi Serwerami',
        'packages_list' => 'Lista Pakietów',
        'create_package' => 'Utwórz Pakiet',
        'edit_package' => 'Edytuj Pakiet',
        'delete_package' => 'Usuń Pakiet',
        'package_name' => 'Nazwa Pakietu',
        'package_description' => 'Opis Pakietu',
        'docker_image' => 'Obraz Docker',
        'select_nodes' => 'Wybierz Węzły',
        'select_eggs' => 'Wybierz Typy Gier',
        'is_active' => 'Aktywny',
        'active_servers' => 'Aktywne Serwery',
        'package_created' => 'Pakiet został utworzony pomyślnie.',
        'package_updated' => 'Pakiet został zaktualizowany pomyślnie.',
        'package_deleted' => 'Pakiet został usunięty pomyślnie.',
        'cannot_delete_package' => 'Nie można usunąć pakietu. Istnieją aktywne serwery używające tego pakietu (:count).',
        
        // Ustawienia
        'settings' => 'Ustawienia GZ Free Servers',
        'enable_system' => 'Włącz System',
        'limit_per_user' => 'Limit Na Użytkownika',
        'server_duration' => 'Czas Trwania Serwera (godziny)',
        'delete_after' => 'Usuń Po (godziny)',
        'delete_after_help' => 'Ustaw 0 dla natychmiastowego usunięcia po wygaśnięciu',
        'max_renewals' => 'Maksymalna Liczba Odnowień',
        'max_renewals_help' => 'Ustaw 0 dla nielimitowanych odnowień',
        'show_badge' => 'Pokaż Odznakę "DARMOWY"',
        'settings_updated' => 'Ustawienia zostały zaktualizowane pomyślnie.',
    ],
    
    // Helpery czasu
    'hours' => 'godzin(y)',
    'minutes' => 'minut(y)',
    'days' => 'dni',
    'time_format' => ':value :unit',
];