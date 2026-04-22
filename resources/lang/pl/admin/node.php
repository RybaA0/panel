<?php

return [
    'validation' => [
        'fqdn_not_resolvable' => 'Podany FQDN lub adres IP nie rozwiązuje się do prawidłowego adresu IP.',
        'fqdn_required_for_ssl' => 'W pełni kwalifikowana nazwa domeny, która rozwiązuje się do publicznego adresu IP, jest wymagana, aby używać SSL dla tego node.',
    ],
    'notices' => [
        'allocations_added' => 'Alokacje zostały pomyślnie dodane do tego node.',
        'node_deleted' => 'Node został pomyślnie usunięty z panelu.',
        'location_required' => 'Musisz mieć skonfigurowaną co najmniej jedną lokalizację, zanim będziesz mógł dodać node do tego panelu.',
        'node_created' => 'Pomyślnie utworzono nowy node. Możesz automatycznie skonfigurować daemona na tej maszynie, odwiedzając zakładkę \'Konfiguracja\'. Zanim będziesz mógł dodać jakiekolwiek serwery, musisz najpierw przydzielić co najmniej jeden adres IP i port.',
        'node_updated' => 'Informacje o node zostały zaktualizowane. Jeśli jakiekolwiek ustawienia daemona zostały zmienione, będziesz musiał go zrestartować, aby te zmiany zaczęły obowiązywać.',
        'unallocated_deleted' => 'Usunięto wszystkie nieprzydzielone porty dla <code>:ip</code>.',
    ],
];