# System Powiadomień dla Pluginów

## Przegląd

System automatycznych powiadomień dla operacji na pluginach Minecraft (instalacja, aktualizacja, usuwanie) został zintegrowany z istniejącym systemem logowania serwera (ServerLog).

## Funkcjonalność

### Typy Powiadomień

System loguje następujące operacje:

1. **Plugin Zainstalowany** (`plugin_installed`)
   - Gdy nowy plugin jest instalowany na serwerze
   - Poziom: INFO
   
2. **Plugin Zaktualizowany** (`plugin_updated`)
   - Gdy istniejący plugin jest aktualizowany do nowszej wersji
   - Poziom: INFO
   
3. **Plugin Usunięty** (`plugin_removed`)
   - Gdy plugin jest usuwany z serwera
   - Poziom: INFO

### Zapisywane Informacje

Każde powiadomienie zawiera:

- **server_id**: ID serwera
- **level**: Poziom powiadomienia (INFO)
- **type**: Typ operacji (plugin_installed/plugin_updated/plugin_removed)
- **message**: Czytelny komunikat po polsku
- **details**: Szczegóły w formacie JSON:
  - `plugin_id`: ID pluginu
  - `plugin_name`: Nazwa pluginu
  - `version`: Wersja (dla instalacji/aktualizacji)
  - `provider`: Dostawca (Modrinth, SpigotMC, CurseForge, Hangar)
  - `file_name`: Nazwa pliku .jar
  - `user_id`: ID użytkownika wykonującego operację
  - `username`: Nazwa użytkownika
- **timestamp**: Data i czas operacji

## Implementacja Techniczna

### Zmodyfikowane Pliki

#### 1. Model ServerLog
**Plik**: `app/Models/ServerLog.php`

Dodano nowe stałe typów:
```php
public const TYPE_PLUGIN_INSTALLED = 'plugin_installed';
public const TYPE_PLUGIN_UPDATED = 'plugin_updated';
public const TYPE_PLUGIN_REMOVED = 'plugin_removed';
```

#### 2. Controller Pluginów
**Plik**: `app/Http/Controllers/Api/Client/Servers/MinecraftPluginInstallerController.php`

Dodano import:
```php
use Pterodactyl\Models\ServerLog;
```

Dodano logowanie w metodzie `install()` (po linii 373):
```php
// Log to ServerLog for notifications
try {
    ServerLog::create([
        'server_id' => $server->id,
        'level' => ServerLog::LEVEL_INFO,
        'type' => $isUpdate ? ServerLog::TYPE_PLUGIN_UPDATED : ServerLog::TYPE_PLUGIN_INSTALLED,
        'message' => $isUpdate 
            ? "Plugin '{$pluginName}' został zaktualizowany do wersji {$versionId}"
            : "Plugin '{$pluginName}' został zainstalowany (wersja {$versionId})",
        'details' => [
            'plugin_id' => $pluginId,
            'plugin_name' => $pluginName,
            'version' => $versionId,
            'provider' => $provider->value,
            'file_name' => $fileName,
            'user_id' => $request->user()->id,
            'username' => $request->user()->username,
        ],
        'timestamp' => now(),
    ]);
} catch (\Exception $e) {
    logger()->warning('Failed to create ServerLog entry for plugin installation', ['error' => $e->getMessage()]);
}
```

Dodano logowanie w metodzie `removePlugin()` (po linii 520):
```php
// Log to ServerLog for notifications
try {
    ServerLog::create([
        'server_id' => $server->id,
        'level' => ServerLog::LEVEL_INFO,
        'type' => ServerLog::TYPE_PLUGIN_REMOVED,
        'message' => "Plugin '{$pluginName}' został usunięty",
        'details' => [
            'plugin_id' => $pluginId,
            'plugin_name' => $pluginName,
            'provider' => $providerStr,
            'file_name' => $fileToDelete,
            'user_id' => $request->user()->id,
            'username' => $request->user()->username,
        ],
        'timestamp' => now(),
    ]);
} catch (\Exception $e) {
    logger()->warning('Failed to create ServerLog entry for plugin removal', ['error' => $e->getMessage()]);
}
```

#### 3. Tłumaczenia - Angielski
**Plik**: `resources/lang/en/server_log.php`

Dodano do sekcji `types`:
```php
'plugin_installed' => 'Plugin Installed',
'plugin_updated' => 'Plugin Updated',
'plugin_removed' => 'Plugin Removed',
```

#### 4. Tłumaczenia - Polski
**Plik**: `resources/lang/pl/server_log.php`

Dodano do sekcji `types`:
```php
'plugin_installed' => 'Plugin Zainstalowany',
'plugin_updated' => 'Plugin Zaktualizowany',
'plugin_removed' => 'Plugin Usunięty',
```

## Integracja z Istniejącymi Systemami

### Activity Logs
System ServerLog działa **równolegle** z istniejącym systemem Activity Logs:
- Activity Logs: Dla historii działań użytkownika
- ServerLog: Dla powiadomień i monitoringu serwera

### Discord Notifications
Powiadomienia Discord **pozostają aktywne** i działają niezależnie od ServerLog.

### Wyświetlanie w Interfejsie

Powiadomienia są dostępne przez istniejący endpoint:
```
GET /api/client/servers/{uuid}/logs
```

Filtrowanie po typie:
```
GET /api/client/servers/{uuid}/logs?filter[type]=plugin_installed
GET /api/client/servers/{uuid}/logs?filter[type]=plugin_updated
GET /api/client/servers/{uuid}/logs?filter[type]=plugin_removed
```

## Dostęp do Powiadomień

Użytkownik może zobaczyć powiadomienia o pluginach w sekcji:
- **Server Activity Logs** - zakładka na stronie serwera
- URL: `http://89.144.32.89/server/{uuid}/activity`

## Przykłady Powiadomień

### Instalacja Pluginu
```
Poziom: INFO
Typ: Plugin Zainstalowany
Wiadomość: Plugin 'EssentialsX' został zainstalowany (wersja 2.20.1)
Szczegóły: 
  - Plugin: EssentialsX
  - Wersja: 2.20.1
  - Dostawca: Modrinth
  - Użytkownik: admin
```

### Aktualizacja Pluginu
```
Poziom: INFO
Typ: Plugin Zaktualizowany
Wiadomość: Plugin 'WorldEdit' został zaktualizowany do wersji 7.3.0
Szczegóły:
  - Plugin: WorldEdit
  - Wersja: 7.3.0
  - Dostawca: SpigotMC
  - Użytkownik: moderator
```

### Usunięcie Pluginu
```
Poziom: INFO
Typ: Plugin Usunięty
Wiadomość: Plugin 'LuckPerms' został usunięty
Szczegóły:
  - Plugin: LuckPerms
  - Dostawca: Modrinth
  - Użytkownik: admin
```

## Bezpieczeństwo

- Wszystkie operacje są logowane z informacją o użytkowniku
- Try-catch bloki zapobiegają awariom przy błędach logowania
- Automatyczne czyszczenie starych logów po 30 dniach (zgodnie z ustawieniami ServerLog)

## Troubleshooting

### Powiadomienia nie pojawiają się

1. Sprawdź czy tabela `server_logs` istnieje w bazie danych
2. Sprawdź logi aplikacji: `storage/logs/laravel.log`
3. Upewnij się że użytkownik ma uprawnienia `activity:read` dla serwera

### Błędy w logach

Jeśli widzisz błędy typu "Failed to create ServerLog entry", sprawdź:
- Połączenie z bazą danych
- Czy wszystkie wymagane pola są wypełnione
- Uprawnienia do zapisu w tabeli `server_logs`

## Podsumowanie

System powiadomień dla pluginów jest w pełni zintegrowany z infrastrukturą panelu i dostarcza kompleksowe informacje o wszystkich operacjach na pluginach, umożliwiając łatwe monitorowanie i audyt działań użytkowników.