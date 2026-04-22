# GZ Plugin Installer - Dokumentacja

## Przegląd

GZ Plugin Installer to system umożliwiający instalację pluginów Minecraft bezpośrednio z panelu Pterodactyl. System obsługuje wiele dostawców pluginów (Modrinth, CurseForge, Hangar, SpigotMC) i integruje się z systemem logowania aktywności oraz powiadomieniami Discord.

## Funkcjonalności

### Główne Funkcje
- ✅ Wyszukiwanie pluginów z wielu dostawców
- ✅ Instalacja pluginów z wybranymi wersjami
- ✅ Lista zainstalowanych pluginów
- ✅ Aktualizacja pluginów
- ✅ Usuwanie pluginów
- ✅ Automatyczne zarządzanie plikami
- ✅ Logowanie aktywności w dzienniku zdarzeń
- ✅ Powiadomienia Discord o instalacji/aktualizacji/usunięciu

### Panel Administracyjny
- Włączanie/wyłączanie systemu
- Wybór dozwolonych egg (typów serwerów)
- Włączanie/wyłączanie poszczególnych dostawców:
  - Modrinth
  - CurseForge
  - Hangar
  - SpigotMC

## Struktura Plików

### Backend (PHP/Laravel)

#### Kontrolery
```
app/Http/Controllers/Api/Client/Servers/MinecraftPluginInstallerController.php
```
Główny kontroler obsługujący API dla instalatora pluginów.

**Metody:**
- `getSettings()` - Zwraca ustawienia dla danego serwera
- `index()` - Wyszukiwanie pluginów
- `versions()` - Pobieranie wersji pluginu
- `install()` - Instalacja pluginu
- `getInstalledPlugins()` - Lista zainstalowanych pluginów
- `removePlugin()` - Usuwanie pluginu
- `getMinecraftVersions()` - Pobieranie wersji Minecraft
- `getPluginLoaders()` - Pobieranie loaderów pluginów

#### Admin Kontroler
```
app/Http/Controllers/Admin/GZPluginInstallerController.php
```
Panel administracyjny do zarządzania ustawieniami.

#### Serwisy
```
app/Services/Minecraft/Plugins/
├── MinecraftPluginProvider.php (enum)
├── ModrinthPluginService.php
├── CurseForgePluginService.php
├── HangarPluginService.php
└── SpigotMCPluginService.php
```

#### Migracje
```
database/migrations/2026_04_14_000001_create_gzplugin_installer_settings.php
```

#### Widoki Admin
```
resources/views/admin/gzplugin_installer/index.blade.php
```

### Frontend (React/TypeScript)

#### API Client
```
resources/scripts/api/server/plugins/pluginInstaller.ts
```
Definicje API i funkcje do komunikacji z backendem.

#### Komponenty
```
resources/scripts/components/server/plugins/PluginInstallerContainer.tsx
```
Główny komponent UI instalatora pluginów.

#### Integracja
```
resources/scripts/components/server/console/ServerConsoleContainer.tsx
```
Komponent wyświetlany jest pod konsolą serwera.

## Routing

### API Routes
```php
Route::group(['prefix' => '/minecraft'], function () {
    Route::get('/plugins/settings', 'getSettings');
    Route::get('/plugins', 'index');
    Route::get('/plugins/installed', 'getInstalledPlugins');
    Route::get('/plugins/{pluginId}/versions', 'versions');
    Route::get('/plugins/minecraft-versions', 'getMinecraftVersions');
    Route::get('/plugins/loaders', 'getPluginLoaders');
    Route::post('/plugins/install', 'install');
    Route::delete('/plugins/{pluginId}', 'removePlugin');
});
```

### Admin Routes
```php
Route::group(['prefix' => 'gzplugin-installer'], function () {
    Route::get('/', 'index')->name('admin.gzplugin_installer.index');
    Route::post('/settings', 'updateSettings')->name('admin.gzplugin_installer.settings');
});
```

## Baza Danych

### Tabela Settings
System używa tabeli `settings` do przechowywania konfiguracji:

```
settings::gzplugin_installer:enabled           - Włączenie/wyłączenie systemu (0/1)
settings::gzplugin_installer:allowed_eggs      - Lista dozwolonych egg ID (oddzielone przecinkami)
settings::gzplugin_installer:provider_modrinth - Włączenie dostawcy Modrinth (0/1)
settings::gzplugin_installer:provider_curseforge - Włączenie dostawcy CurseForge (0/1)
settings::gzplugin_installer:provider_hangar   - Włączenie dostawcy Hangar (0/1)
settings::gzplugin_installer:provider_spigotmc - Włączenie dostawcy SpigotMC (0/1)
```

### Manifest Zainstalowanych Pluginów
Plik `/plugins/.installed_plugins.json` na serwerze przechowuje informacje o zainstalowanych pluginach:

```json
[
  {
    "plugin_id": "xyz",
    "provider": "Modrinth",
    "version_id": "1.2.3",
    "plugin_name": "PluginName",
    "plugin_icon": "https://...",
    "plugin_author": "Author",
    "file_name": "plugin.jar",
    "installed_at": "2026-04-14T12:00:00Z"
  }
]
```

## Logowanie Aktywności

System loguje wszystkie działania w dzienniku zdarzeń:

### Eventy
- `plugin:installed` - Instalacja nowego pluginu
- `plugin:updated` - Aktualizacja istniejącego pluginu
- `plugin:removed` - Usunięcie pluginu

### Właściwości Logów
```php
[
    'plugin' => [
        'id' => 'plugin_id',
        'name' => 'Plugin Name',
        'version' => '1.2.3',
        'provider' => 'Modrinth',
        'file_name' => 'plugin.jar'
    ]
]
```

## Powiadomienia Discord

System wysyła powiadomienia na Discord o działaniach na pluginach:

### Typy Powiadomień
- **installed** - Nowy plugin został zainstalowany
- **updated** - Plugin został zaktualizowany
- **removed** - Plugin został usunięty

### Implementacja
```php
app(DiscordNotificationService::class)->sendPluginNotification(
    'installed', // typ akcji
    $server,     // obiekt serwera
    $user,       // użytkownik wykonujący akcję
    $pluginName, // nazwa pluginu
    $version,    // wersja (opcjonalna dla removed)
    $provider    // dostawca
);
```

## Użycie

### Panel Administracyjny

1. Przejdź do **Settings → GZ Plugin Installer**
2. Włącz system: `Enabled: Yes`
3. Wybierz dozwolone typy serwerów (egg IDs)
4. Włącz/wyłącz poszczególnych dostawców
5. Zapisz ustawienia

### Panel Użytkownika

1. Przejdź do konsoli serwera
2. Przewiń w dół do sekcji **Plugin Installer**
3. Wybierz dostawcę (Modrinth, CurseForge, itp.)
4. Wyszukaj plugin po nazwie
5. Kliknij **Install** przy wybranym pluginie
6. Wybierz wersję do instalacji
7. Potwierdź instalację

### Zarządzanie Pluginami

- **Aktualizacja**: System pokazuje, czy dostępna jest nowsza wersja. Kliknij Install przy pluginie aby zaktualizować.
- **Usuwanie**: Kliknij Remove przy zainstalowanym pluginie.
- **Lista**: Wszystkie zainstalowane pluginy są wyświetlane w sekcji "Installed Plugins".

## Bezpieczeństwo

### Uprawnienia
- Instalacja pluginów wymaga uprawnienia `file.create`
- Usuwanie pluginów wymaga uprawnienia `file.delete`
- Przeglądanie pluginów wymaga uprawnienia `file.read`

### Walidacja
- System sprawdza, czy serwer ma dozwolony egg
- System sprawdza, czy dostawca jest włączony
- Wszystkie parametry są walidowane przed wykonaniem akcji

## Rozwiązywanie Problemów

### Plugin nie pojawia się w liście zainstalowanych
- Sprawdź czy plik `.installed_plugins.json` istnieje w folderze `/plugins`
- Sprawdź czy plik plugin został faktycznie pobrany

### Nie można wyszukać pluginów
- Sprawdź czy dostawca jest włączony w panelu admin
- Sprawdź czy system jest włączony globalnie
- Sprawdź czy egg serwera jest na liście dozwolonych

### Błąd instalacji
- Sprawdź logi serwera w `/storage/logs`
- Sprawdź czy Wings może pobierać pliki z zewnątrz
- Sprawdź uprawnienia użytkownika

## API Reference

### GET `/api/client/servers/{uuid}/minecraft/plugins/settings`
Zwraca ustawienia instalatora dla serwera.

**Response:**
```json
{
  "enabled": true,
  "allowed_eggs": [1, 2, 3],
  "providers": [
    {"name": "Modrinth", "enabled": true},
    {"name": "CurseForge", "enabled": false}
  ]
}
```

### GET `/api/client/servers/{uuid}/minecraft/plugins`
Wyszukuje pluginy.

**Query Parameters:**
- `provider` - Dostawca (required)
- `page` - Numer strony (required)
- `page_size` - Rozmiar strony (required, max 50)
- `search_query` - Zapytanie wyszukiwania (optional)
- `minecraft_version` - Wersja Minecraft (optional)
- `plugin_loader` - Loader pluginów (optional)
- `sort` - Sortowanie (optional)

### POST `/api/client/servers/{uuid}/minecraft/plugins/install`
Instaluje plugin.

**Body:**
```json
{
  "provider": "Modrinth",
  "plugin_id": "plugin-id",
  "version": "version-id",
  "plugin_name": "Plugin Name",
  "plugin_icon": "https://...",
  "plugin_author": "Author"
}
```

### GET `/api/client/servers/{uuid}/minecraft/plugins/installed`
Zwraca listę zainstalowanych pluginów.

**Response:**
```json
{
  "data": [
    {
      "plugin_id": "xyz",
      "provider": "Modrinth",
      "version_id": "1.2.3",
      "plugin_name": "Plugin",
      "has_update": false
    }
  ]
}
```

### DELETE `/api/client/servers/{uuid}/minecraft/plugins/{pluginId}`
Usuwa plugin.

**Query Parameters:**
- `provider` - Dostawca (optional)

## Integracja z Innymi Systemami

### Activity Log
Wszystkie działania są automatycznie logowane w systemie Activity Log.

### Discord Notifications
Powiadomienia są wysyłane przez `DiscordNotificationService` jeśli Discord jest włączony globalnie.

### Wings Integration
System używa `DaemonFileRepository` do zarządzania plikami na serwerze przez Wings.

## Dalszy Rozwój

Możliwe przyszłe ulepszenia:
- Automatyczne aktualizacje pluginów
- Zarządzanie zależnościami pluginów
- Importowanie konfiguracji z pliku
- Backup pluginów przed aktualizacją
- Scheduling aktualizacji

## Wsparcie

Jeśli napotkasz problemy:
1. Sprawdź logi w `/storage/logs`
2. Sprawdź uprawnienia użytkownika
3. Sprawdź konfigurację w panelu admin
4. Sprawdź czy Wings działa prawidłowo