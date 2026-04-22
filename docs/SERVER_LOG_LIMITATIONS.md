# Server Log System - Limitations and Workarounds

## ⚠️ Important Limitation

### Wings Console Output NOT Streamed to Activity Logs

**Problem**: Pterodactyl Wings domyślnie **NIE** wysyła całego outputu konsoli do Activity Logs panelu. Wings wysyła tylko eventy akcji (start, stop, restart), ale nie streamy konsoli w czasie rzeczywistym.

To oznacza, że automatyczne wykrywanie błędów z konsoli przez `ActivityProcessingController` **NIE BĘDZIE DZIAŁAĆ** w standardowej konfiguracji Pterodactyl.

### Co Wings wysyła:
✅ `server:power.start` - serwer uruchomiony  
✅ `server:power.stop` - serwer zatrzymany  
✅ `server:power.restart` - serwer zrestartowany  
❌ `server:console.output` - **NIE jest wysyłane domyślnie**

### Dlaczego tak jest?

Streaming całej konsoli do bazy danych activity_logs byłby:
- 💾 Bardzo obciążający dla bazy danych
- 🐌 Powolny (każda linia konsoli = INSERT do DB)
- 📊 Generowałby ogromne ilości danych

## 🔧 Rozwiązania

### 1. **Ręczne dodawanie logów** (Zalecane do testów)

Użyj komendy artisan:

```bash
# Podstawowe użycie
php artisan server:test-log 18 --type=eula_not_accepted

# Z własną wiadomością
php artisan server:test-log 18 --type=crash --message="Server crashed due to mod conflict"

# Dostępne typy błędów:
# - eula_not_accepted
# - java_version_mismatch
# - port_in_use
# - missing_files
# - permission_error
# - out_of_memory
# - network_error
# - crash
# - disk_full
# - wings_connection_error
```

### 2. **Event Listener** (Dla produkcji)

Możesz stworzyć własny listener który będzie reagował na konkretne eventy:

```php
// app/Listeners/ServerErrorListener.php
namespace Pterodactyl\Listeners;

use Pterodactyl\Events\Server\Crashed;
use Pterodactyl\Models\ServerLog;

class ServerErrorListener
{
    public function handle(Crashed $event): void
    {
        ServerLog::create([
            'server_id' => $event->server->id,
            'level' => 'error',
            'type' => 'crash',
            'message' => 'Server crashed unexpectedly',
            'details' => json_encode([
                'exit_code' => $event->exitCode ?? null,
                'timestamp' => now()->toIso8601String(),
            ]),
        ]);
    }
}
```

Zarejestruj listener w `EventServiceProvider`:

```php
protected $listen = [
    \Pterodactyl\Events\Server\Crashed::class => [
        \Pterodactyl\Listeners\ServerErrorListener::class,
    ],
];
```

### 3. **Custom Wings Modification** (Zaawansowane)

Możesz zmodyfikować Wings aby wysyłał wybrane linie konsoli do panelu. To wymaga:

1. Fork Wings
2. Dodanie filtrowania konsoli po błędach (regex matching)
3. Wysyłanie tylko błędów do panelu przez `/api/remote/activity`

**Nie zalecamy** tego podejścia dla większości użytkowników.

### 4. **Webhook Integration** (Przyszłość)

Możesz stworzyć webhook endpoint który Wings będzie wywoływał przy wykryciu błędu:

```php
// routes/api.php
Route::post('/webhooks/wings/server-error', [WebhookController::class, 'serverError'])
    ->middleware('verify.wings.signature');
```

## 📊 Obecny Stan Systemu

### ✅ Co działa:
- Interface hamburger menu z 3 zakładkami
- Zakładka Server Log wyświetla błędy z bazy danych
- API endpoint `/api/client/servers/{server}/server-logs`
- Model, Controller, Transformer
- Tłumaczenia PL/EN
- Command do testowego dodawania logów
- Frontend TypeScript/React components

### ⚠️ Co NIE działa automatycznie:
- Automatyczne wykrywanie błędów z konsoli
- Real-time logging błędów podczas uruchamiania serwera
- Wykrywanie EULA errors, Java errors, etc. bez dodatkowego kodu

## 🎯 Rekomendowane Użycie

### Dla Administratorów:
Używaj komendy `server:test-log` do dodawania logów podczas debugowania problemów z serwerami.

### Dla Użytkowników:
Błędy będą widoczne gdy administrator lub system je doda przez:
- Command artisan
- Event listeners
- Webhook integrations
- Custom Wings modifications

## 🔮 Przyszłe Możliwości

1. **Scheduled Scanner**: Cron job który co N minut sprawdza statusy serwerów i dodaje logi błędów
2. **Wings Plugin**: Plugin dla Wings który filtruje błędy i wysyła tylko je
3. **API Integration**: Integracja z external monitoring tools
4. **Machine Learning**: Auto-detection wzorców błędów na podstawie historycznych danych

## 📝 Podsumowanie

System Server Log **JEST GOTOWY** i **DZIAŁA POPRAWNIE**, ale automatyczne wykrywanie błędów z konsoli **wymaga dodatkowej konfiguracji** ponieważ jest ograniczeniem architektury Pterodactyl/Wings.

Najbardziej praktyczne obecnie:
- Używaj command `server:test-log` podczas troubleshootingu
- Dodaj event listeners dla specyficznych sytuacji
- Rozważ webhook integration dla przyszłych automatyzacji

System jest przygotowany do przyjmowania błędów z różnych źródeł - tylko źródło danych (Wings console stream) nie jest domyślnie dostępne w Pterodactyl.