<?php

return [
    'daemon_connection_failed' => 'Wystąpił wyjątek podczas próby komunikacji z daemonem, co skutkowało kodem odpowiedzi HTTP/:code. Ten wyjątek został zarejestrowany.',
    'node' => [
        'servers_attached' => 'Node nie może mieć przypisanych serwerów, aby mógł zostać usunięty.',
        'daemon_off_config_updated' => 'Konfiguracja daemona została zaktualizowana, jednak wystąpił błąd podczas próby automatycznej aktualizacji pliku konfiguracyjnego na daemonie. Będziesz musiał ręcznie zaktualizować plik konfiguracyjny (config.yml) daemona, aby zastosować te zmiany.',
    ],
    'allocations' => [
        'server_using' => 'Serwer jest obecnie przypisany do tej alokacji. Alokacja może zostać usunięta tylko wtedy, gdy żaden serwer nie jest obecnie przypisany.',
        'too_many_ports' => 'Dodawanie więcej niż 1000 portów w jednym zakresie na raz nie jest obsługiwane.',
        'invalid_mapping' => 'Mapowanie podane dla :port było nieprawidłowe i nie mogło zostać przetworzone.',
        'cidr_out_of_range' => 'Notacja CIDR pozwala tylko na maski między /25 a /32.',
        'port_out_of_range' => 'Porty w alokacji muszą być większe niż 1024 i mniejsze lub równe 65535.',
    ],
    'nest' => [
        'delete_has_servers' => 'Nest z aktywnymi serwerami przypisanymi do niego nie może zostać usunięty z panelu.',
        'egg' => [
            'delete_has_servers' => 'Egg z aktywnymi serwerami przypisanymi do niego nie może zostać usunięty z panelu.',
            'invalid_copy_id' => 'Egg wybrany do skopiowania skryptu albo nie istnieje, albo sam kopiuje skrypt.',
            'must_be_child' => 'Dyrektywa "Kopiuj ustawienia z" dla tego Egg musi być opcją dziecka dla wybranego Nest.',
            'has_children' => 'Ten Egg jest rodzicem dla jednego lub więcej innych Egg. Usuń te Egg przed usunięciem tego Egg.',
        ],
        'variables' => [
            'env_not_unique' => 'Zmienna środowiskowa :name musi być unikalna dla tego Egg.',
            'reserved_name' => 'Zmienna środowiskowa :name jest chroniona i nie może być przypisana do zmiennej.',
            'bad_validation_rule' => 'Reguła walidacji ":rule" nie jest prawidłową regułą dla tej aplikacji.',
        ],
        'importer' => [
            'json_error' => 'Wystąpił błąd podczas próby parsowania pliku JSON: :error.',
            'file_error' => 'Podany plik JSON nie był prawidłowy.',
            'invalid_json_provided' => 'Podany plik JSON nie jest w formacie, który może zostać rozpoznany.',
        ],
    ],
    'subusers' => [
        'editing_self' => 'Edycja własnego konta podużytkownika nie jest dozwolona.',
        'user_is_owner' => 'Nie możesz dodać właściciela serwera jako podużytkownika dla tego serwera.',
        'subuser_exists' => 'Użytkownik z tym adresem email jest już przypisany jako podużytkownik dla tego serwera.',
    ],
    'databases' => [
        'delete_has_databases' => 'Nie można usunąć serwera hosta bazy danych, który ma aktywne bazy danych z nim powiązane.',
    ],
    'tasks' => [
        'chain_interval_too_long' => 'Maksymalny czas interwału dla zadania łańcuchowego to 15 minut.',
    ],
    'locations' => [
        'has_nodes' => 'Nie można usunąć lokalizacji, która ma aktywne node przypisane do niej.',
    ],
    'users' => [
        'node_revocation_failed' => 'Nie udało się odwołać kluczy na <a href=":link">Node #:node</a>. :error',
    ],
    'deployment' => [
        'no_viable_nodes' => 'Nie znaleziono node spełniających wymagania określone dla automatycznego wdrożenia.',
        'no_viable_allocations' => 'Nie znaleziono alokacji spełniających wymagania dla automatycznego wdrożenia.',
    ],
    'api' => [
        'resource_not_found' => 'Żądany zasób nie istnieje na tym serwerze.',
    ],
];