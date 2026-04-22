<?php

return [
    'exceptions' => [
        'no_new_default_allocation' => 'Próbujesz usunąć domyślną alokację dla tego serwera, ale nie ma zapasowej alokacji do użycia.',
        'marked_as_failed' => 'Ten serwer został oznaczony jako mający nieudaną poprzednią instalację. Bieżący status nie może być przełączony w tym stanie.',
        'bad_variable' => 'Wystąpił błąd walidacji ze zmienną :name.',
        'daemon_exception' => 'Wystąpił wyjątek podczas próby komunikacji z daemonem, co skutkowało kodem odpowiedzi HTTP/:code. Ten wyjątek został zarejestrowany. (id żądania: :request_id)',
        'default_allocation_not_found' => 'Żądana domyślna alokacja nie została znaleziona w alokacjach tego serwera.',
    ],
    'alerts' => [
        'startup_changed' => 'Konfiguracja startowa dla tego serwera została zaktualizowana. Jeśli nest lub egg tego serwera zostały zmienione, ponowna instalacja nastąpi teraz.',
        'server_deleted' => 'Serwer został pomyślnie usunięty z systemu.',
        'server_created' => 'Serwer został pomyślnie utworzony w panelu. Pozwól daemonowi kilka minut na całkowitą instalację tego serwera.',
        'build_updated' => 'Szczegóły budowy dla tego serwera zostały zaktualizowane. Niektóre zmiany mogą wymagać restartu, aby zaczęły obowiązywać.',
        'suspension_toggled' => 'Status zawieszenia serwera został zmieniony na :status.',
        'rebuild_on_boot' => 'Ten serwer został oznaczony jako wymagający przebudowy kontenera Docker. Nastąpi to przy następnym uruchomieniu serwera.',
        'install_toggled' => 'Status instalacji dla tego serwera został przełączony.',
        'server_reinstalled' => 'Ten serwer został umieszczony w kolejce do ponownej instalacji rozpoczynającej się teraz.',
        'details_updated' => 'Szczegóły serwera zostały pomyślnie zaktualizowane.',
        'docker_image_updated' => 'Pomyślnie zmieniono domyślny obraz Docker do użycia dla tego serwera. Wymagany jest restart, aby zastosować tę zmianę.',
        'node_required' => 'Musisz mieć skonfigurowany co najmniej jeden node, zanim będziesz mógł dodać serwer do tego panelu.',
        'transfer_nodes_required' => 'Musisz mieć skonfigurowane co najmniej dwa node, zanim będziesz mógł przenosić serwery.',
        'transfer_started' => 'Transfer serwera został rozpoczęty.',
        'transfer_not_viable' => 'Wybrany node nie ma wymaganego miejsca na dysku lub pamięci dostępnej do pomieszczenia tego serwera.',
    ],
];