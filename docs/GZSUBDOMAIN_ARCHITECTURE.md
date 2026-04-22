# GZ Subdomain - Architecture Plan

## Przegląd Architektury

System GZ Subdomain został zaprojektowany jako w pełni zintegrowane rozwiązanie do zarządzania subdomenami w panelu Pterodactyl. Architektura opiera się na istniejących wzorcach projektu GZTEAM i zapewnia spójność z systemami Discord Notifications, Admin Logs oraz Activity Logs.

## Aktualny Stan Implementacji

### ✅ Ukończone Komponenty

1. **Modele Danych**
   - `GZSubdomainDomain` - zarządzanie domenami głównymi
   - `GZSubdomain` - zarządzanie subdomenami użytkowników

2. **Migracje Bazy Danych**
   - `2026_04_14_000001_create_gz_subdomain_domains_table.php`
   - `2026_04_14_000002_create_gz_subdomains_table.php`

3. **Serwisy**
   - `CloudflareService` - integracja z Cloudflare API
   - `GZSubdomainService` - logika biznesowa subdomen

4. **Klasy Cloudflare API**
   - Adapter (Guzzle, interfaces)
   - Auth (APIKey, APIToken)
   - Endpoints (DNS, Zones)
   - 50 plików skopiowanych z SubdomainManager-1.8.2

5. **Integracje**
   - Discord notifications (`sendSubdomainNotification`)
   - Konfiguracja w `config/pterodactyl.php`

## Komponenty do Implementacji

### 1. Kontrolery

#### A. Admin Controller: `GZSubdomainController`
**Ścieżka:** `app/Http/Controllers/Admin/GZSubdomainController.php`

**Odpowiedzialności:**
- Wyświetlanie ustawień systemu GZ Subdomain
- Zarządzanie domenami (CRUD)
- Konfiguracja Cloudflare credentials
- Zarządzanie limitami użytkowników
- Testowanie połączenia z Cloudflare
- Przeglądanie wszystkich subdomen w systemie

**Metody:**
```php
public function index(): View                              // Główna strona ustawień
public function updateSettings(Request): RedirectResponse  // Aktualizacja ustawień
public function testCloudflare(Request): JsonResponse      // Test połączenia

// Domain Management
public function domains(): View                            // Lista domen
public function createDomain(): View                       // Formularz tworzenia
public function storeDomain(Request): RedirectResponse     // Zapisz domenę
public function editDomain(int): View                      // Formularz edycji
public function updateDomain(Request, int): RedirectResponse // Aktualizuj domenę
public function destroyDomain(int): RedirectResponse       // Usuń domenę

// Subdomain Overview
public function subdomains(): View                         // Wszystkie subdomeny
public function syncSubdomain(int): RedirectResponse       // Synchronizuj z Cloudflare
```

**Wzorzec:** Zgodny z `GzteamController` i `GzFreeServersController`

#### B. Client API Controller: `SubdomainController`
**Ścieżka:** `app/Http/Controllers/Api/Client/Servers/SubdomainController.php`

**Odpowiedzialności:**
- API endpoint dla klientów do zarządzania subdomenami
- Walidacja uprawnień użytkownika
- CRUD operacje na subdomenach serwera

**Metody:**
```php
public function index(ClientApiRequest, Server): array     // Lista subdomen serwera
public function availableDomains(ClientApiRequest, Server): array // Dostępne domeny
public function store(StoreSubdomainRequest, Server): array // Utwórz subdomenę
public function destroy(ClientApiRequest, Server, GZSubdomain): Response // Usuń subdomenę
public function show(ClientApiRequest, Server, GZSubdomain): array // Szczegóły subdomeny
```

**Wzorzec:** Zgodny z `ServerLogController`

### 2. Request Validators

#### A. `StoreSubdomainRequest`
**Ścieżka:** `app/Http/Requests/Api/Client/StoreSubdomainRequest.php`

```php
public function rules(): array
{
    return [
        'domain_id' => 'required|integer|exists:gz_subdomain_domains,id',
        'subdomain' => [
            'required',
            'string',
            'min:3',
            'max:63',
            'regex:/^[a-z0-9]([a-z0-9-]{1,61}[a-z0-9])?$/',
            'unique:gz_subdomains,subdomain,NULL,id,domain_id,' . $this->input('domain_id'),
        ],
    ];
}

public function authorize(): bool
{
    // Sprawdź czy GZ Subdomain jest włączony
    // Sprawdź czy użytkownik nie przekroczył limitu
    // Sprawdź czy serwer nie przekroczył limitu
}
```

#### B. `StoreDomainRequest` (Admin)
**Ścieżka:** `app/Http/Requests/Admin/Subdomains/StoreDomainRequest.php`

```php
public function rules(): array
{
    return [
        'domain' => 'required|string|unique:gz_subdomain_domains,domain',
        'cloudflare_zone_id' => 'nullable|string',
        'record_type' => 'required|in:A,CNAME,SRV',
        'protocol' => 'nullable|string',
        'allowed_egg_ids' => 'nullable|array',
        'allowed_egg_ids.*' => 'integer|exists:eggs,id',
        'is_active' => 'boolean',
    ];
}
```

### 3. Transformers

#### A. Client Transformer: `SubdomainTransformer`
**Ścieżka:** `app/Transformers/Api/Client/SubdomainTransformer.php`

```php
public function transform(GZSubdomain $model): array
{
    return [
        'id' => $model->id,
        'subdomain' => $model->subdomain,
        'full_domain' => $model->full_domain,
        'target' => $model->full_target,
        'status' => $model->status,
        'error_message' => $model->error_message,
        'created_at' => $model->created_at->toIso8601String(),
    ];
}

public function includeServer(GZSubdomain $model)
{
    return $this->item($model->server, new ServerTransformer());
}

public function includeDomain(GZSubdomain $model)
{
    return $this->item($model->domain, new SubdomainDomainTransformer());
}
```

#### B. Admin Transformer: `SubdomainDomainTransformer`
**Ścieżka:** `app/Transformers/Api/Application/SubdomainDomainTransformer.php`

```php
public function transform(GZSubdomainDomain $model): array
{
    return [
        'id' => $model->id,
        'domain' => $model->domain,
        'record_type' => $model->record_type,
        'cloudflare_zone_id' => $model->cloudflare_zone_id,
        'is_active' => $model->is_active,
        'allowed_eggs' => $model->allowed_egg_ids,
        'subdomains_count' => $model->subdomains_count ?? 0,
        'created_at' => $model->created_at->toIso8601String(),
    ];
}
```

### 4. Event Listeners

#### A. `ServerDeletedListener`
**Ścieżka:** `app/Listeners/Server/ServerDeletedListener.php`

```php
class ServerDeletedListener
{
    public function __construct(private GZSubdomainService $subdomainService) {}

    public function handle(ServerDeleted $event): void
    {
        // Automatyczne usuwanie wszystkich subdomen serwera
        $this->subdomainService->deleteServerSubdomains($event->server);
    }
}
```

**Rejestracja w:** `app/Providers/EventServiceProvider.php`

### 5. Admin Logs Integration

**Kategoria:** `gzsubdomain`

**Akcje do logowania:**
- `domain.created` - Utworzenie nowej domeny
- `domain.updated` - Aktualizacja domeny
- `domain.deleted` - Usunięcie domeny
- `settings.updated` - Zmiana ustawień GZ Subdomain
- `subdomain.synced` - Ręczna synchronizacja subdomeny
- `subdomain.deleted` - Usunięcie subdomeny przez admina

**Implementacja w kontrolerze:**
```php
use Pterodactyl\Models\AdminLog;

AdminLog::create([
    'user_id' => auth()->id(),
    'category' => 'gzsubdomain',
    'action' => 'domain.created',
    'metadata' => [
        'domain_id' => $domain->id,
        'domain' => $domain->domain,
    ],
]);
```

### 6. Activity Logs Integration

**Event:** `server:subdomain.*`

**Akcje do logowania:**
- `server:subdomain.created` - Użytkownik utworzył subdomenę
- `server:subdomain.deleted` - Użytkownik usunął subdomenę

**Implementacja w serwisie:**
```php
use Pterodactyl\Models\ActivityLog;

$server->activityLogs()->create([
    'event' => 'server:subdomain.created',
    'ip' => request()->ip(),
    'description' => "Created subdomain: {$subdomain->full_domain}",
    'properties' => [
        'subdomain_id' => $subdomain->id,
        'full_domain' => $subdomain->full_domain,
        'target' => $subdomain->full_target,
    ],
]);
```

### 7. Routes

#### A. Admin Routes
**Plik:** `routes/admin.php`

```php
// GZ Subdomain Management
Route::group(['prefix' => 'gzsubdomain'], function () {
    Route::get('/', [GZSubdomainController::class, 'index'])->name('admin.gzsubdomain.index');
    Route::post('/settings', [GZSubdomainController::class, 'updateSettings'])->name('admin.gzsubdomain.settings');
    Route::post('/test', [GZSubdomainController::class, 'testCloudflare'])->name('admin.gzsubdomain.test');
    
    // Domain Management
    Route::get('/domains', [GZSubdomainController::class, 'domains'])->name('admin.gzsubdomain.domains');
    Route::get('/domains/create', [GZSubdomainController::class, 'createDomain'])->name('admin.gzsubdomain.domains.create');
    Route::post('/domains', [GZSubdomainController::class, 'storeDomain'])->name('admin.gzsubdomain.domains.store');
    Route::get('/domains/{id}/edit', [GZSubdomainController::class, 'editDomain'])->name('admin.gzsubdomain.domains.edit');
    Route::patch('/domains/{id}', [GZSubdomainController::class, 'updateDomain'])->name('admin.gzsubdomain.domains.update');
    Route::delete('/domains/{id}', [GZSubdomainController::class, 'destroyDomain'])->name('admin.gzsubdomain.domains.destroy');
    
    // Subdomain Overview
    Route::get('/subdomains', [GZSubdomainController::class, 'subdomains'])->name('admin.gzsubdomain.subdomains');
    Route::post('/subdomains/{id}/sync', [GZSubdomainController::class, 'syncSubdomain'])->name('admin.gzsubdomain.subdomains.sync');
});
```

#### B. Client API Routes
**Plik:** `routes/api-client.php`

```php
Route::group(['prefix' => '/servers/{server}'], function () {
    Route::group(['prefix' => '/subdomains'], function () {
        Route::get('/', [SubdomainController::class, 'index']);
        Route::get('/available-domains', [SubdomainController::class, 'availableDomains']);
        Route::post('/', [SubdomainController::class, 'store']);
        Route::get('/{subdomain}', [SubdomainController::class, 'show']);
        Route::delete('/{subdomain}', [SubdomainController::class, 'destroy']);
    });
});
```

### 8. Widoki (Views)

#### A. Admin Views (Blade)

**1. Main Settings Page**
- **Plik:** `resources/views/admin/gzsubdomain/index.blade.php`
- **Sekcje:**
  - Enable/Disable system
  - Cloudflare credentials (email, API key)
  - Limits configuration (per_user, per_server)
  - Discord notifications toggle
  - Test connection button
  - Links do zarządzania domenami i subdomenami

**2. Domain Management**
- **Lista:** `resources/views/admin/gzsubdomain/domains/index.blade.php`
- **Tworzenie:** `resources/views/admin/gzsubdomain/domains/create.blade.php`
- **Edycja:** `resources/views/admin/gzsubdomain/domains/edit.blade.php`

**3. Subdomain Overview**
- **Plik:** `resources/views/admin/gzsubdomain/subdomains/index.blade.php`
- **Funkcje:**
  - Tabela wszystkich subdomen
  - Filtry (status, użytkownik, serwer)
  - Akcje (sync, delete)

#### B. Client Views (React/TypeScript)

**1. Subdomain Management Component**
- **Plik:** `resources/scripts/components/server/subdomains/SubdomainContainer.tsx`
- **Funkcje:**
  - Lista subdomen serwera
  - Formularz tworzenia nowej subdomeny
  - Przycisk usuwania subdomeny
  - Status indicators (active, pending, failed)

**2. API Integration**
- **Plik:** `resources/scripts/api/server/subdomains.ts`
- **Funkcje:**
  ```typescript
  export const getSubdomains = (uuid: string): Promise<PaginatedResult<Subdomain>>
  export const getAvailableDomains = (uuid: string): Promise<SubdomainDomain[]>
  export const createSubdomain = (uuid: string, data: CreateSubdomainData): Promise<Subdomain>
  export const deleteSubdomain = (uuid: string, subdomainId: number): Promise<void>
  ```

### 9. Menu Integration

**Plik:** `resources/views/templates/admin.blade.php`

Dodaj w sekcji GZTEAM SETTINGS:

```html
<li class="{{ ! starts_with(Route::currentRouteName(), 'admin.gzsubdomain') ?: 'active' }}">
    <a href="{{ route('admin.gzsubdomain.index') }}">
        <i class="fa fa-globe"></i> <span>GZ Subdomain</span>
    </a>
</li>
```

## Diagram Przepływu Danych

```
User (Client Panel)
    ↓
SubdomainController (API)
    ↓
StoreSubdomainRequest (Validation)
    ↓
GZSubdomainService
    ↓
CloudflareService → Cloudflare API
    ↓
GZSubdomain Model (Database)
    ↓
ActivityLog + Discord Notification
```

## Diagram Architektury Admina

```
Admin Panel
    ↓
GZSubdomainController
    ↓
AdminLog (wszystkie akcje)
    ↓
GZSubdomainDomain Model
    ↓
CloudflareService (test connection)
```

## Bezpieczeństwo i Walidacja

### Walidacja Subdomeny
1. Sprawdzenie regex: `^[a-z0-9]([a-z0-9-]{1,61}[a-z0-9])?$`
2. Sprawdzenie unikalności (subdomain + domain_id)
3. Sprawdzenie limitu użytkownika
4. Sprawdzenie limitu serwera
5. Sprawdzenie czy domena jest aktywna
6. Sprawdzenie czy domena jest dozwolona dla egg serwera

### Autoryzacja
- Admin: Wymagane uprawnienie administratora
- Client: Wymagane uprawnienie `server.subdomain` (nowe)

### Encryption
- Cloudflare API Key: Szyfrowany w bazie danych
- Przechowywany w `settings` table z `encrypt()`

## Integracja z Istniejącymi Systemami

### 1. Discord Notifications
- Wysyłanie powiadomień przy tworzeniu/usuwaniu subdomeny
- Konfigurowane przez `config.pterodactyl.gzteam.gzsubdomain.discord_notifications`

### 2. Admin Logs
- Kategoria: `gzsubdomain`
- Logowanie wszystkich akcji administracyjnych
- Wyświetlanie w Admin Logs viewer

### 3. Activity Logs
- Event prefix: `server:subdomain.*`
- Integracja z istniejącym systemem activity logs
- Wyświetlanie w Server Activity Log

### 4. Server Deletion
- Event Listener na `ServerDeleted`
- Automatyczne czyszczenie subdomen
- Usuwanie rekordów DNS z Cloudflare

## Testy

### Unit Tests
1. `GZSubdomainServiceTest` - testowanie logiki biznesowej
2. `CloudflareServiceTest` - testowanie integracji z API
3. `SubdomainValidationTest` - testowanie walidacji

### Integration Tests
1. `SubdomainCreationTest` - pełny przepływ tworzenia
2. `SubdomainDeletionTest` - pełny przepływ usuwania
3. `CloudflareIntegrationTest` - testowanie z mock API

## Dokumentacja dla Użytkowników

### Installation Guide
- Plik: `docs/GZSUBDOMAIN_INSTALLATION.md`
- Zawiera: Konfiguracja Cloudflare, migracje, ustawienia

### User Guide
- Plik: `docs/GZSUBDOMAIN_USER_GUIDE.md`
- Zawiera: Jak tworzyć subdomeny, limity, troubleshooting

## Kolejność Implementacji

1. ✅ Modele i migracje
2. ✅ Serwisy (CloudflareService, GZSubdomainService)
3. ✅ Discord integration
4. ✅ Konfiguracja
5. **→ Request Validators** (następny krok)
6. **→ Transformers**
7. **→ Admin Controller + Views**
8. **→ Client API Controller**
9. **→ Event Listeners**
10. **→ Admin Logs integration**
11. **→ Activity Logs integration**
12. **→ Routes**
13. **→ Client React Components**
14. **→ Menu integration**
15. **→ Dokumentacja**
16. **→ Testy**

## Uwagi Techniczne

1. **Cloudflare Rate Limiting**: Implementować throttling dla API calls
2. **DNS Propagation**: Informować użytkowników o czasie propagacji (do 24h)
3. **Error Handling**: Graceful handling błędów Cloudflare API
4. **Cleanup Jobs**: Periodic job do synchronizacji z Cloudflare
5. **Caching**: Cache listy dostępnych domen (5 min TTL)

## Podsumowanie

Architektura GZ Subdomain jest zaprojektowana tak, aby:
- Zachować spójność z istniejącym kodem GZTEAM
- Wykorzystać wszystkie istniejące systemy (Discord, Logs, Activity)
- Być łatwa w utrzymaniu i rozbudowie
- Zapewnić bezpieczeństwo i walidację na każdym poziomie
- Oferować doskonałe UX dla użytkowników i administratorów