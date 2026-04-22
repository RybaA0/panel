# Debugging Server Log Detection

## Problem
Automatyczne logowanie błędów (np. EULA) nie działa gdy serwer się uruchamia.

## Kroki debugowania

### 1. Sprawdź czy Wings wysyła eventy do panelu

Włącz debug logging w Laravel:

```bash
# Edytuj .env
APP_DEBUG=true
LOG_LEVEL=debug
```

### 2. Monitoruj logi Laravel

```bash
# W czasie rzeczywistym
tail -f storage/logs/laravel.log

# Na Windows w PowerShell
Get-Content storage/logs/laravel.log -Wait -Tail 50
```

### 3. Uruchom serwer i sprawdź logi

Podczas uruchamiania serwera powinieneś zobaczyć w logach:
```
[DEBUG] Processing console output for server
server_id: 18
output_preview: "You need to agree to the EULA..."
```

### 4. Jeśli NIE widzisz logów - problem z Wings

Wings może nie wysyłać eventów do panelu. Sprawdź:

1. **Konfiguracja Wings** - czy Wings jest skonfigurowany do wysyłania activity logs?
2. **Połączenie** - czy Wings ma połączenie z panelem?
3. **Wings logs** - sprawdź logi Wings: `journalctl -u wings -f`

### 5. Jeśli WIDZISZ logi ale błąd się nie zapisuje

Sprawdź czy tekst błędu pasuje do wzorców. Dodaj tymczasowe logowanie:

```php
// W ActivityProcessingController.php, linia ~118
if (Str::contains($outputLower, 'eula')) {
    Log::info('EULA keyword detected!', ['output' => $output]);
}
```

### 6. Ręczne testowanie wzorców

```bash
php artisan tinker
```

```php
$output = "You need to agree to the EULA in order to run the server";
$outputLower = strtolower($output);

// Test EULA detection
if (Str::contains($outputLower, ['eula', 'you need to agree'])) {
    echo "EULA detected!\n";
}

// Test your specific server's output
$yourOutput = "paste your exact console output here";
$lower = strtolower($yourOutput);

echo "Contains 'eula': " . (Str::contains($lower, 'eula') ? 'YES' : 'NO') . "\n";
echo "Contains 'you need to agree': " . (Str::contains($lower, 'you need to agree') ? 'YES' : 'NO') . "\n";
```

### 7. Sprawdź bazę danych bezpośrednio

```bash
php artisan tinker
```

```php
// Sprawdź czy są jakiekolwiek logi
\Pterodactyl\Models\ServerLog::count();

// Sprawdź najnowsze logi
\Pterodactyl\Models\ServerLog::latest()->take(5)->get();

// Sprawdź logi dla konkretnego serwera
\Pterodactyl\Models\ServerLog::where('server_id', 18)->get();

// Sprawdź ostatnie activity logs (gdzie błędy powinny być wykrywane)
\Pterodactyl\Models\ActivityLog::where('event', 'server:console.output')
    ->latest()
    ->take(10)
    ->get()
    ->pluck('properties');
```

### 8. Włącz szczegółowe logowanie (temporary)

Dodaj do `ActivityProcessingController.php` w metodzie `logServerErrors()`:

```php
private function logServerErrors(Server $server, array $datum): void
{
    $event = $datum['event'] ?? '';
    $properties = json_decode($datum['properties'] ?? '{}', true);

    // TEMPORARY DEBUG
    Log::info('logServerErrors called', [
        'event' => $event,
        'has_output' => isset($properties['output']),
        'output_preview' => isset($properties['output']) ? substr($properties['output'], 0, 100) : null,
    ]);

    // ... rest of method
}
```

### 9. Sprawdź permissions

System potrzebuje uprawnień do zapisu w tabeli `server_logs`:

```sql
-- W MySQL
SHOW GRANTS FOR 'pterodactyl'@'localhost';

-- Sprawdź czy tabela istnieje
SHOW TABLES LIKE 'server_logs';

-- Sprawdź strukturę
DESCRIBE server_logs;
```

### 10. Test manualny

Stwórz testowy event ręcznie:

```bash
php artisan tinker
```

```php
$server = \Pterodactyl\Models\Server::find(18);

// Symuluj event z EULA error
$datum = [
    'event' => 'server:console.output',
    'properties' => json_encode([
        'output' => 'You need to agree to the EULA in order to run the server. Go to eula.txt for more info.'
    ])
];

// Test logowania
$controller = new \Pterodactyl\Http\Controllers\Api\Remote\ActivityProcessingController();
$reflection = new ReflectionClass($controller);
$method = $reflection->getMethod('logServerErrors');
$method->setAccessible(true);
$method->invoke($controller, $server, $datum);

// Sprawdź czy się zapisało
\Pterodactyl\Models\ServerLog::latest()->first();
```

## Najczęstsze problemy

### Problem 1: Wings nie wysyła eventów
**Rozwiązanie**: Sprawdź konfigurację Wings i połączenie z panelem

### Problem 2: Event przychodzi ale nie pasuje do wzorca
**Rozwiązanie**: Sprawdź dokładny tekst w logach i dostosuj wzorce

### Problem 3: Duplikat prevention blokuje logi
**Rozwiązanie**: Zmień czas w `createServerLog()` z 5 minut na np. 1 minutę podczas testów

### Problem 4: Permissions
**Rozwiązanie**: 
```bash
chmod -R 755 storage/
chown -R www-data:www-data storage/
```

## Wyłączanie debug logging

Po zakończeniu debugowania:

```bash
# .env
APP_DEBUG=false
LOG_LEVEL=warning
```

```bash
php artisan config:clear
php artisan cache:clear
```

## Kontakt

Jeśli problem nadal występuje, zbierz następujące informacje:
1. Output z `tail -f storage/logs/laravel.log` podczas uruchamiania serwera
2. Output konsoli serwera (dokładny tekst błędu)
3. Wersja Wings
4. Czy są jakieś błędy w `storage/logs/laravel.log`