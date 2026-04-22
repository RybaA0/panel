# Server Log System - Kompletny Przewodnik

## 📋 Spis Treści

1. [Przegląd Systemu](#przegląd-systemu)
2. [Instalacja](#instalacja)
3. [Użycie](#użycie)
4. [Ograniczenia](#ograniczenia)
5. [API Reference](#api-reference)
6. [Troubleshooting](#troubleshooting)

---

## 🎯 Przegląd Systemu

System Server Log to rozszerzenie panelu Pterodactyl które dodaje:

### ✅ Funkcje
- **Hamburger menu** z 3 zakładkami (Activity Log, Server Log, Console Log)
- **Rejestrowanie błędów serwera** (EULA, Java, Port, Memory, etc.)
- **Dwujęzyczność** (Polski/Angielski)
- **Kolorowe ikony** dla różnych poziomów błędów
- **Filtrowanie i paginacja** logów
- **RESTful API** dla integracji

### 📍 Lokalizacja
```
http://89.144.32.89/server/{server_uuid}/activity
```

### 🖼️ Interface
```
┌─────────────────────────────────────────┐
│ [Activity Log] [Server Log] [Console]   │  ← Hamburger menu
├─────────────────────────────────────────┤
│ 🔴 EULA not accepted                    │
│    EULA must be accepted to start...    │
│    2 minutes ago                         │
├─────────────────────────────────────────┤
│ ⚠️ Server ran out of memory             │
│    Server ran out of memory             │
│    5 minutes ago                         │
└─────────────────────────────────────────┘
```

---

## 🚀 Instalacja

### 1. Wykonaj migrację bazy danych

```bash
php artisan migrate
```

To stworzy tabelę `server_logs`.

### 2. Zbuduj frontend

```bash
npm run build
# lub
npm run watch  # dla development
```

### 3. Wyczyść cache

```bash
php artisan config:clear
php artisan route:clear
php artisan cache:clear
```

### 4. Gotowe!

Odwiedź stronę serwera: `http://panel/server/{uuid}/activity`

---

## 💻 Użycie

### Metoda 1: Command Artisan (Zalecane)

Najłatwiejszy sposób do testowania i ręcznego dodawania logów:

```bash
# Podstawowe użycie
php artisan server:test-log {server_id} --type={error_type}

# Przykłady
php artisan server:test-log 18 --type=eula_not_accepted
php artisan server:test-log 18 --type=java_version_mismatch
php artisan server:test-log 18 --type=port_in_use
php artisan server:test-log 18 --type=out_of_memory

# Z własną wiadomością
php artisan server:test-log 18 --type=crash --message="Server crashed due to mod conflict"

# Możesz użyć UUID zamiast ID
php artisan server:test-log 3febe331 --type=eula_not_accepted
```

### Dostępne typy błędów:

| Typ | Level | Opis |
|-----|-------|------|
| `eula_not_accepted` | error | EULA nie zaakceptowana |
| `java_version_mismatch` | error | Nieprawidłowa wersja Java |
| `port_in_use` | error | Port już zajęty |
| `missing_files` | error | Brakujące pliki |
| `permission_error` | error | Błąd uprawnień |
| `out_of_memory` | warning | Brak pamięci RAM |
| `network_error` | warning | Problem z siecią |
| `crash` | error | Crash serwera |
| `disk_full` | error | Pełny dysk |
| `wings_connection_error` | error | Błąd połączenia z Wings |

### Metoda 2: Programatycznie (PHP)

```php
use Pterodactyl\Models\ServerLog;
use Pterodactyl\Models\Server;

$server = Server::find(18);

ServerLog::create([
    'server_id' => $server->id,
    'level' => 'error',  // 'error', 'warning', 'info'
    'type' => 'eula_not_accepted',
    'message' => 'EULA must be accepted to start the server',
    'details' => json_encode([
        'console_output' => 'Full console output here...',
        'timestamp' => now()->toIso8601String(),
    ]),
]);
```

### Metoda 3: Event Listeners

Przykład automatycznego logowania przy crash:

```php
// app/Listeners/ServerCrashListener.php
namespace Pterodactyl\Listeners;

use Pterodactyl\Events\Server\Crashed;
use Pterodactyl\Models\ServerLog;

class ServerCrashListener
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
            ]),
        ]);
    }
}
```

Zarejestruj w `app/Providers/EventServiceProvider.php`:

```php
protected $listen = [
    \Pterodactyl\Events\Server\Crashed::class => [
        \Pterodactyl\Listeners\ServerCrashListener::class,
    ],
];
```

### Metoda 4: API (External Integration)

```bash
curl -X POST "http://panel/api/client/servers/{uuid}/server-logs" \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "level": "error",
    "type": "custom_error",
    "message": "Custom error message",
    "details": {"key": "value"}
  }'
```

---

## ⚠️ Ograniczenia

### Automatyczne Wykrywanie NIE Działa Domyślnie

Wings **NIE wysyła** console output do activity logs. Oznacza to:

❌ Automatyczne wykrywanie błędów EULA z konsoli **NIE działa**  
❌ Real-time monitoring konsoli **NIE jest dostępny**  
❌ `ActivityProcessingController` **NIE otrzymuje** eventów `server:console.output`

### Dlaczego?

Streaming całej konsoli do bazy danych byłby zbyt obciążający.

### Co DZIAŁA?

✅ Ręczne dodawanie logów przez command  
✅ Event listeners (crash, restart, etc.)  
✅ API integrations  
✅ Custom monitoring solutions  

Więcej w: [`docs/SERVER_LOG_LIMITATIONS.md`](./SERVER_LOG_LIMITATIONS.md)

---

## 📡 API Reference

### GET `/api/client/servers/{server}/server-logs`

Pobierz logi błędów serwera.

**Query Parameters:**
- `page` - Numer strony (default: 1)
- `per_page` - Ilość na stronę (default: 25)

**Response:**
```json
{
  "object": "list",
  "data": [
    {
      "object": "server_log",
      "attributes": {
        "id": 1,
        "level": "error",
        "type": "eula_not_accepted",
        "message": "EULA must be accepted to start the server",
        "details": {},
        "created_at": "2026-04-05T16:00:00Z"
      }
    }
  ],
  "meta": {
    "pagination": {
      "total": 10,
      "count": 10,
      "per_page": 25,
      "current_page": 1,
      "total_pages": 1
    }
  }
}
```

### POST `/api/client/servers/{server}/server-logs` (Przyszłość)

Dodaj nowy log błędu (wymaga uprawnień).

---

## 🐛 Troubleshooting

### Problem: Logi się nie wyświetlają

**Rozwiązanie:**

1. Sprawdź czy są w bazie danych:
```bash
php artisan tinker --execute="\Pterodactyl\Models\ServerLog::count();"
```

2. Sprawdź route:
```bash
php artisan route:list | grep server-logs
```

3. Wyczyść cache:
```bash
php artisan config:clear
php artisan route:clear
php artisan cache:clear
```

4. Przebuduj frontend:
```bash
npm run build
```

### Problem: Błąd 404 na API endpoint

**Rozwiązanie:**

```bash
php artisan route:clear
php artisan cache:clear
```

Sprawdź czy route istnieje:
```bash
php artisan route:list | grep server-logs
```

### Problem: Automatyczne logowanie nie działa

To **normalne**! Zobacz [`docs/SERVER_LOG_LIMITATIONS.md`](./SERVER_LOG_LIMITATIONS.md).

Wings nie wysyła console output do panelu. Użyj command `server:test-log` zamiast tego.

### Problem: Brak tłumaczeń

**Rozwiązanie:**

Sprawdź czy pliki językowe istnieją:
```bash
ls resources/lang/en/server_log.php
ls resources/lang/pl/server_log.php
```

Wyczyść cache:
```bash
php artisan config:clear
```

---

## 📚 Dokumentacja Pełna

- [`SERVER_LOG_SYSTEM.md`](./SERVER_LOG_SYSTEM.md) - Pełna dokumentacja techniczna
- [`SERVER_LOG_QUICK_START.md`](./SERVER_LOG_QUICK_START.md) - Szybki start
- [`SERVER_LOG_LIMITATIONS.md`](./SERVER_LOG_LIMITATIONS.md) - Ograniczenia i workarounds
- [`DEBUG_SERVER_LOGS.md`](./DEBUG_SERVER_LOGS.md) - Debug guide

---

## 🎉 Przykłady Użycia

### Dodaj różne typy błędów:

```bash
# EULA error
php artisan server:test-log 18 --type=eula_not_accepted

# Java version mismatch
php artisan server:test-log 18 --type=java_version_mismatch

# Port już zajęty
php artisan server:test-log 18 --type=port_in_use

# Brak pamięci (warning)
php artisan server:test-log 18 --type=out_of_memory

# Custom message
php artisan server:test-log 18 --type=crash --message="Server crashed after loading 150 mods"
```

### Sprawdź logi w bazie:

```bash
php artisan tinker
```

```php
// Wszystkie logi serwera 18
$logs = \Pterodactyl\Models\ServerLog::where('server_id', 18)->get();

// Tylko błędy
$errors = \Pterodactyl\Models\ServerLog::where('server_id', 18)
    ->where('level', 'error')
    ->get();

// Ostatnie 5 logów
$recent = \Pterodactyl\Models\ServerLog::where('server_id', 18)
    ->orderBy('id', 'desc')
    ->take(5)
    ->get();

// Wyświetl
foreach($recent as $log) {
    echo "{$log->level} | {$log->type} | {$log->message}\n";
}
```

---

## ✅ Status

System jest **w pełni funkcjonalny** ale automatyczne wykrywanie błędów z konsoli wymaga dodatkowej konfiguracji (event listeners, webhooks, lub custom Wings modifications).

Najlepsze obecnie do użycia:
- Command `server:test-log` dla testów i debugowania
- Event listeners dla automatyzacji specyficznych przypadków
- API dla external integrations

---

**Wersja dokumentacji**: 1.0  
**Data**: 2026-04-05  
**Autor**: Server Log System