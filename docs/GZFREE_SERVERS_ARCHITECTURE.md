# GZFREE SERVERS - Architektura Systemu

## Przegląd

System GZFREE SERVERS umożliwia użytkownikom tworzenie darmowych serwerów z określonym czasem trwania. Administrator ma pełną kontrolę przez panel administracyjny w sekcji GZTEAM SETTINGS.

## Funkcjonalności

### Dla użytkowników
- Przycisk "ODBIERZ DARMOWY SERWER" w NavigationBar
- Wybór z dostępnych pakietów
- Automatyczne tworzenie serwera z czasem wygaśnięcia
- Odnowienie serwera przed wygaśnięciem
- Usuwanie darmowych serwerów
- Interfejs PL/EN

### Dla administratorów
- Włączanie/wyłączanie systemu
- Limit serwerów na użytkownika
- Czas trwania serwerów (godziny)
- Czas odnowienia
- Auto-usuwanie po wygaśnięciu
- Zarządzanie pakietami
- Sekcja GZTEAM SETTINGS

## Struktura bazy danych

### Tabela: free_packages
- id, name, description, image
- memory, disk, cpu, swap, io
- database_limit, allocation_limit, backup_limit
- node_ids (CSV), egg_ids (CSV)
- is_active, timestamps

### Rozszerzenie: users
- free_servers_used (default: 0)
- last_free_server_created_at (nullable)

### Rozszerzenie: servers
- is_free_server (default: false)
- free_package_id (nullable FK)
- expire_date (nullable)
- renew_count (default: 0)

## Backend (Laravel/PHP)

### Modele
- app/Models/FreePackage.php
- Rozszerzenia: Server.php, User.php

### Kontrolery
- app/Http/Controllers/Admin/GzFreeServersController.php
- app/Http/Controllers/Api/Client/GzFreeServersController.php
- Rozszerzenie: Admin/GzteamController.php

### Console Command
- app/Console/Commands/Server/ManageGzFreeServersCommand.php

## Frontend (React/TypeScript)

### API Calls
- resources/scripts/api/gzfreeservers/

### Komponenty
- components/dashboard/gzfreeservers/GzFreeServersContainer.tsx
- components/dashboard/gzfreeservers/PackageCard.tsx
- components/dashboard/gzfreeservers/CreateServerModal.tsx
- NavigationBar.tsx (dodanie przycisku)

## Routes

### Admin: /admin/gzfreeservers
- index, create, edit, store, update, destroy

### API Client: /api/client/gzfreeservers
- packages, user-info, create, renew, delete

## Konfiguracja (config/pterodactyl.php)

```php
'gzteam' => [
    'gzfree_servers' => [
        'enabled' => env('GZFREE_SERVERS_ENABLED', false),
        'limit_per_user' => env('GZFREE_SERVERS_LIMIT', 1),
        'server_duration_hours' => env('GZFREE_SERVERS_DURATION', 5),
        'delete_after_hours' => env('GZFREE_SERVERS_DELETE_AFTER', 24),
        'max_renewals' => env('GZFREE_SERVERS_MAX_RENEWALS', 0),
        'show_badge' => env('GZFREE_SERVERS_SHOW_BADGE', true),
    ],
],
```

## Tłumaczenia

Pełne wsparcie PL/EN w:
- resources/lang/pl/strings.php
- resources/lang/en/strings.php

## Przepływ danych

1. Użytkownik klika przycisk w navbar
2. System sprawdza czy enabled=true
3. Pobiera pakiety i limity użytkownika
4. Użytkownik wybiera pakiet i egg
5. POST create → tworzy serwer z expire_date
6. Cron co minutę sprawdza wygasłe serwery
7. Auto-zawieszenie lub usunięcie po czasie

## Deployment

1. Migracje: php artisan migrate
2. Frontend: yarn build
3. Cache: php artisan optimize:clear
4. Konfiguracja .env
5. Queue restart: php artisan queue:restart

Wersja: 1.0.0 | Data: 2026-04-05