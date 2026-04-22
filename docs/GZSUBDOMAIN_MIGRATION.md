# GZ Subdomain - Migracja do Systemu Settings

## Przegląd Zmian

Przeprowadzono pełną migrację systemu GZ Subdomain z plików konfiguracyjnych (`config/gzsubdomain.php`) do dynamicznego systemu ustawień w bazie danych (`settings` table). System został zintegrowany z panelem administracyjnym w zakładce **GZTEAM SETTINGS**.

## Co Zostało Zmienione

### 1. System Przechowywania Ustawień

#### Przed:
```php
// config/gzsubdomain.php
return [
    'enabled' => env('GZSUBDOMAIN_ENABLED', true),
    'cloudflare_api_token' => env('CLOUDFLARE_API_TOKEN'),
    'cloudflare_zone_id' => env('CLOUDFLARE_ZONE_ID'),
    'domains' => ['example.com', 'test.com'],
    // ...
];
```

#### Po:
```php
// Tabela settings w bazie danych
settings::gzsubdomain:enabled
settings::gzsubdomain:cloudflare_api_token
settings::gzsubdomain:cloudflare_zone_id
settings::gzsubdomain:domains
// ...
```

### 2. Panel Administracyjny

**Lokalizacja:** Settings → GZ Subdomain

**Funkcje:**
- ✅ Włączanie/wyłączanie systemu
- ✅ Konfiguracja Cloudflare (API token, Zone ID)
- ✅ Zarządzanie domenami (dodawanie/usuwanie)
- ✅ Ustawienia DNS (TTL, Proxy)
- ✅ Limitowanie subdomen na użytkownika/serwer
- ✅ Prefix/suffix subdomen
- ✅ Konfiguracja portów

### 3. Zmiany w Kodzie

#### GZSubdomainService
```php
// PRZED (config)
$enabled = config('gzsubdomain.enabled');

// PO (database)
$enabled = $this->settings->get('settings::gzsubdomain:enabled', '1');
```

#### SubdomainController
```php
// Sprawdzanie czy system jest włączony
private function checkSystemEnabled(): void
{
    $enabled = $this->settings->get('settings::gzsubdomain:enabled', '0');
    if ($enabled !== '1' && $enabled !== 1 && $enabled !== true) {
        throw new DisplayException('GZ Subdomain system is currently disabled.');
    }
}
```

## Struktura Plików

### Backend

#### Kontrolery
```
app/Http/Controllers/Admin/GZSubdomainController.php
app/Http/Controllers/Api/Client/Servers/SubdomainController.php
```

#### Serwisy
```
app/Services/GZSubdomain/GZSubdomainService.php
app/Services/GZSubdomain/CloudflareService.php
```

#### Modele
```
app/Models/Subdomain.php
```

#### Migracje
```
database/migrations/2026_04_14_000000_create_gzsubdomain_settings.php
database/migrations/[existing]_create_subdomains_table.php
```

#### Widoki
```
resources/views/admin/gzsubdomain/index.blade.php
```

### Frontend

#### API
```
resources/scripts/api/server/subdomains.ts
```

#### Komponenty
```
resources/scripts/components/server/subdomains/SubdomainContainer.tsx
```

## Klucze Settings

### Podstawowe Ustawienia
```
settings::gzsubdomain:enabled                    - Włączenie systemu (0/1)
settings::gzsubdomain:cloudflare_api_token       - Token API Cloudflare
settings::gzsubdomain:cloudflare_zone_id         - ID strefy Cloudflare
settings::gzsubdomain:domains                    - Domeny (JSON array)
```

### Limity
```
settings::gzsubdomain:max_subdomains_per_user    - Max subdomen na użytkownika
settings::gzsubdomain:max_subdomains_per_server  - Max subdomen na serwer
```

### Prefix/Suffix
```
settings::gzsubdomain:subdomain_prefix           - Prefix subdomen
settings::gzsubdomain:subdomain_suffix           - Suffix subdomen
```

### DNS
```
settings::gzsubdomain:default_ttl                - Domyślny TTL
settings::gzsubdomain:proxied                    - Proxy Cloudflare (0/1)
```

### Porty
```
settings::gzsubdomain:allowed_ports              - Dozwolone porty (JSON array)
settings::gzsubdomain:port_mapping               - Mapowanie portów (JSON object)
```

## Migracja Danych

### Automatyczna Migracja
System automatycznie tworzy domyślne ustawienia podczas pierwszego uruchomienia migracji:

```php
php artisan migrate
```

### Ręczna Konfiguracja
1. Przejdź do panelu admin: **Settings → GZ Subdomain**
2. Skonfiguruj wszystkie ustawienia
3. Kliknij **Save Settings**

## Logowanie i Powiadomienia

### Activity Log
Wszystkie działania są logowane:
- `subdomain:created` - Utworzenie subdomeny
- `subdomain:deleted` - Usunięcie subdomeny
- `subdomain:updated` - Aktualizacja subdomeny (jeśli implementowana)

### Discord Notifications
System wysyła powiadomienia na Discord:
- Utworzenie subdomeny
- Usunięcie subdomeny
- Aktualizacje (opcjonalnie)

Implementacja przez `DiscordNotificationService`:
```php
app(DiscordNotificationService::class)->sendSubdomainNotification(
    'created', // lub 'deleted'
    $server,
    $user,
    $subdomain->name,
    $subdomain->domain
);
```

## API Endpoints

### Client API
```
GET    /api/client/servers/{uuid}/subdomains          - Lista subdomen
GET    /api/client/servers/{uuid}/subdomains/domains  - Dostępne domeny
POST   /api/client/servers/{uuid}/subdomains          - Utworzenie subdomeny
GET    /api/client/servers/{uuid}/subdomains/{id}     - Szczegóły subdomeny
DELETE /api/client/servers/{uuid}/subdomains/{id}     - Usunięcie subdomeny
```

### Admin API
```
GET  /admin/settings/gzsubdomain        - Panel ustawień
POST /admin/settings/gzsubdomain/save   - Zapis ustawień
```

## Bezpieczeństwo

### Walidacja
- Sprawdzanie czy system jest włączony
- Weryfikacja limitów użytkownika/serwera
- Walidacja nazw subdomen (regex)
- Sprawdzanie dostępności domeny

### Uprawnienia
- Tworzenie: wymaga uprawnienia server
- Usuwanie: wymaga uprawnienia server owner lub admin
- Przeglądanie: dostęp dla użytkowników z dostępem do serwera

## Kompatybilność Wsteczna

### Usunięte Pliki
- ❌ `config/gzsubdomain.php` - nie jest już używany
- ❌ Zmienne ENV - można usunąć (ale nie wymagane)

### Zachowana Funkcjonalność
- ✅ Wszystkie funkcje działają jak poprzednio
- ✅ API pozostaje niezmienione
- ✅ Frontend pozostaje niezmieniony
- ✅ Cloudflare integration działa identycznie

## Rozwiązywanie Problemów

### System nie działa po migracji
1. Sprawdź czy migracja została wykonana: `php artisan migrate:status`
2. Sprawdź ustawienia w panelu admin
3. Upewnij się że `enabled` jest ustawione na `1`

### Brak dostępu do panelu admin
1. Sprawdź uprawnienia użytkownika
2. Sprawdź routing w `routes/admin.php`
3. Sprawdź czy widok blade istnieje

### Cloudflare nie działa
1. Sprawdź czy API token jest poprawny w ustawieniach
2. Sprawdź czy Zone ID jest poprawny
3. Sprawdź logi w `/storage/logs`

### Discord powiadomienia nie działają
1. Sprawdź czy Discord jest włączony globalnie
2. Sprawdź konfigurację webhook URL
3. Sprawdź logi aplikacji

## Testowanie

### Testowanie Panelu Admin
1. Zaloguj się jako admin
2. Przejdź do Settings → GZ Subdomain
3. Zmień ustawienia i zapisz
4. Sprawdź czy zmiany są zapisane w bazie

### Testowanie Client API
1. Utwórz serwer
2. Przejdź do panelu serwera
3. Znajdź sekcję Subdomains
4. Utwórz subdomenę
5. Sprawdź czy subdomena została utworzona w Cloudflare

### Testowanie Logowania
1. Wykonaj akcję (create/delete subdomain)
2. Sprawdź Activity Log w panelu serwera
3. Sprawdź Discord channel (jeśli włączony)

## Następne Kroki

Po wdrożeniu migracji:
1. ✅ Przetestuj wszystkie funkcje
2. ✅ Skonfiguruj ustawienia w panelu admin
3. ✅ Usuń stary plik `config/gzsubdomain.php` (opcjonalnie)
4. ✅ Zaktualizuj dokumentację dla użytkowników
5. ✅ Przeprowadź testy końcowe

## Wsparcie

W przypadku problemów:
1. Sprawdź logi: `/storage/logs/laravel.log`
2. Sprawdź migracje: `php artisan migrate:status`
3. Sprawdź ustawienia w bazie: tabela `settings`
4. Sprawdź dokumentację Cloudflare API

## Podsumowanie

Migracja GZ Subdomain do systemu settings została ukończona pomyślnie. System jest teraz:
- ✅ Bardziej elastyczny (zmiany bez przeładowania)
- ✅ Łatwiejszy w zarządzaniu (panel admin)
- ✅ Lepiej zintegrowany (GZTEAM SETTINGS)
- ✅ Pełne logowanie (Activity Log + Discord)
- ✅ Bezpieczniejszy (walidacja w kontrolerze)

Wszystkie dotychczasowe funkcje zostały zachowane, a system zyskał nowe możliwości zarządzania przez interfejs webowy.