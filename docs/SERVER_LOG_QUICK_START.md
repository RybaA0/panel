# Server Log System - Quick Start Guide

## Szybki Start / Quick Start

### 🇵🇱 Polski

#### Co to jest?
System Server Log to nowa funkcja w Pterodactyl Panel, która:
- ✅ Wyświetla błędy i crashe serwera
- ✅ Śledzi problemy z uruchomieniem (EULA, Java, porty)
- ✅ Pokazuje błędy Wings (brak sieci, timeout)
- ✅ Dostępny w menu hamburger na stronie Activity

#### Jak używać?

1. **Otwórz stronę Activity serwera:**
   ```
   http://your-panel.com/server/{server-uuid}/activity
   ```

2. **Zobaczysz 3 zakładki:**
   - 📋 **Activity Log** - Normalne logi aktywności
   - ⚠️ **Server Log** - Błędy i crashe serwera (NOWE!)
   - 💻 **Console Log** - Logi konsoli (wkrótce)

3. **Kliknij "Server Log"** aby zobaczyć błędy serwera

#### Przykładowe błędy, które są łapane:

| Typ błędu | Co oznacza |
|-----------|------------|
| ❌ EULA Not Accepted | Minecraft EULA nie została zaakceptowana |
| ☕ Java Version Mismatch | Niewłaściwa wersja Java |
| 🔌 Port In Use | Port jest już używany |
| 🌐 Wings Network Error | Serwer Wings nie ma sieci |
| 📁 Missing Files | Brakuje ważnych plików |
| 🔒 Permission Denied | Brak uprawnień |

#### Jak dodać własne logi?

```php
use Pterodactyl\Models\ServerLog;

ServerLog::create([
    'server_id' => $server->id,
    'level' => 'error', // 'error', 'warning', 'info'
    'type' => 'startup_failed',
    'message' => 'Serwer nie uruchomił się',
    'details' => [
        'reason' => 'Brak pamięci RAM',
    ],
]);
```

---

### 🇬🇧 English

#### What is it?
The Server Log System is a new feature in Pterodactyl Panel that:
- ✅ Displays server errors and crashes
- ✅ Tracks startup issues (EULA, Java, ports)
- ✅ Shows Wings errors (no network, timeout)
- ✅ Available in hamburger menu on Activity page

#### How to use?

1. **Open your server's Activity page:**
   ```
   http://your-panel.com/server/{server-uuid}/activity
   ```

2. **You'll see 3 tabs:**
   - 📋 **Activity Log** - Normal activity logs
   - ⚠️ **Server Log** - Server errors and crashes (NEW!)
   - 💻 **Console Log** - Console logs (coming soon)

3. **Click "Server Log"** to view server errors

#### Example errors that are captured:

| Error Type | What it means |
|-----------|---------------|
| ❌ EULA Not Accepted | Minecraft EULA hasn't been accepted |
| ☕ Java Version Mismatch | Wrong Java version |
| 🔌 Port In Use | Port is already being used |
| 🌐 Wings Network Error | Wings server has no network |
| 📁 Missing Files | Important files are missing |
| 🔒 Permission Denied | No permissions |

#### How to add custom logs?

```php
use Pterodactyl\Models\ServerLog;

ServerLog::create([
    'server_id' => $server->id,
    'level' => 'error', // 'error', 'warning', 'info'
    'type' => 'startup_failed',
    'message' => 'Server failed to start',
    'details' => [
        'reason' => 'Out of RAM',
    ],
]);
```

---

## 🚀 Installation / Instalacja

### Already Installed! / Już zainstalowane!

System jest już w pełni zainstalowany i gotowy do użycia:
- ✅ Baza danych (tabela `server_logs`)
- ✅ Backend API (`/api/client/servers/{server}/server-logs`)
- ✅ Frontend UI (hamburger menu z 3 zakładkami)
- ✅ Tłumaczenia (EN/PL)
- ✅ Automatyczne logowanie błędów z Wings

The system is already fully installed and ready to use:
- ✅ Database (table `server_logs`)
- ✅ Backend API (`/api/client/servers/{server}/server-logs`)
- ✅ Frontend UI (hamburger menu with 3 tabs)
- ✅ Translations (EN/PL)
- ✅ Automatic error logging from Wings

---

## 📊 Testing / Testowanie

### Add Test Logs / Dodaj testowe logi:

```bash
php artisan tinker
```

```php
// Find your server / Znajdź swój serwer
$server = \Pterodactyl\Models\Server::first();

// Create test log / Stwórz testowy log
\Pterodactyl\Models\ServerLog::create([
    'server_id' => $server->id,
    'level' => 'error',
    'type' => 'eula_not_accepted',
    'message' => 'EULA must be accepted',
    'details' => ['info' => 'Test log'],
]);
```

### View in browser / Zobacz w przeglądarce:
```
http://89.144.32.89/server/3febe331/activity
```

Kliknij zakładkę "Server Log" / Click "Server Log" tab

---

## 📖 Full Documentation / Pełna dokumentacja

Zobacz / See: `docs/SERVER_LOG_SYSTEM.md`

## 🆘 Support / Wsparcie

Jeśli masz pytania lub problemy / If you have questions or issues:
1. Sprawdź pełną dokumentację / Check full documentation
2. Zobacz logi Laravel / Check Laravel logs: `storage/logs/laravel.log`
3. Sprawdź konsole przeglądarki / Check browser console (F12)

---

**Version:** 1.0.0  
**Created:** April 5, 2026  
**Language:** Polish / English (Bilingual)