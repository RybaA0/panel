# 🎮 GZ FREE SERVERS - Przewodnik Instalacji i Konfiguracji

## 📋 Spis Treści
1. [Przegląd Systemu](#przegląd-systemu)
2. [Wymagania](#wymagania)
3. [Instalacja](#instalacja)
4. [Konfiguracja](#konfiguracja)
5. [Struktura Plików](#struktura-plików)
6. [Funkcjonalności](#funkcjonalności)
7. [Użytkowanie](#użytkowanie)
8. [Zarządzanie](#zarządzanie)

---

## 🎯 Przegląd Systemu

GZ FREE SERVERS to zaawansowany system zarządzania darmowymi serwerami gier w Pterodactyl Panel. System został zaprojektowany od podstaw z myślą o:
- ✅ Pełnej kontroli administracyjnej
- ✅ Wielojęzyczności (PL/EN)
- ✅ Automatycznym zarządzaniu cyklem życia serwerów
- ✅ Elastycznej konfiguracji pakietów
- ✅ Przyjaznym interfejsie użytkownika

---

## ⚙️ Wymagania

- Pterodactyl Panel (aktualny)
- PHP 8.1+
- MySQL/MariaDB
- Composer
- Node.js & NPM

---

## 🚀 Instalacja

### Krok 1: Uruchom Migracje Bazy Danych

```bash
php artisan migrate
```

To utworzy następujące tabele:
- `free_packages` - Pakiety darmowych serwerów
- Kolumny w `users`: `free_servers_used`, `free_servers_limit`
- Kolumny w `servers`: `is_free_server`, `free_package_id`, `expire_date`, `renew_count`

### Krok 2: Dodaj Konfigurację

Plik konfiguracyjny znajduje się w `config/pterodactyl.php` w sekcji `gzteam.gzfree_servers`:

```php
'gzfree_servers' => [
    'enabled' => true,
    'limit_per_user' => 2,
    'server_duration_hours' => 5,
    'delete_after_hours' => 24,
    'max_renewals' => 3,
    'show_free_badge' => true,
],
```

### Krok 3: Zbuduj Frontend

```bash
npm run build
# lub dla developmentu
npm run dev
```

### Krok 4: Skonfiguruj Cron (automatyczne zarządzanie)

System automatycznie zarządza wygasłymi serwerami przez scheduled task:

```bash
# Cron już skonfigurowany w app/Console/Kernel.php
# Komenda uruchamia się co minutę
```

---

## 🎛️ Konfiguracja

### Parametry Systemu

| Parametr | Typ | Domyślnie | Opis |
|----------|-----|-----------|------|
| `enabled` | boolean | `true` | Włącza/wyłącza cały system |
| `limit_per_user` | integer | `2` | Maksymalna liczba darmowych serwerów na użytkownika |
| `server_duration_hours` | integer | `5` | Czas życia serwera w godzinach |
| `delete_after_hours` | integer | `24` | Czas po wygaśnięciu do usunięcia (0 = natychmiast) |
| `max_renewals` | integer | `3` | Maksymalna liczba odnowień (0 = nielimitowane) |
| `show_free_badge` | boolean | `true` | Wyświetla odznakę "DARMOWY" |

---

## 📁 Struktura Plików

### Backend (PHP/Laravel)

```
app/
├── Models/
│   ├── FreePackage.php                    # Model pakietu
│   ├── User.php                           # Rozszerzony o metody free servers
│   └── Server.php                         # Rozszerzony o metody free servers
│
├── Http/Controllers/
│   ├── Api/Client/
│   │   └── GzFreeServersController.php    # API dla klientów
│   └── Admin/
│       └── GzFreeServersController.php    # Panel admina
│
├── Transformers/Api/Client/
│   └── FreePackageTransformer.php         # Transformacje API
│
└── Console/Commands/Server/
    └── ManageGzFreeServersCommand.php     # Automatyczne zarządzanie

database/migrations/
├── 2026_04_05_200000_create_free_packages_table.php
├── 2026_04_05_200001_add_free_server_columns_to_users_table.php
└── 2026_04_05_200002_add_free_server_columns_to_servers_table.php

resources/lang/
├── pl/gzfreeservers.php                   # Tłumaczenia polskie
└── en/gzfreeservers.php                   # Tłumaczenia angielskie

routes/
├── api-client.php                         # API routes (już dodane)
└── admin.php                              # Admin routes (do dodania)
```

### Frontend (React/TypeScript)

```
resources/scripts/
├── api/
│   └── gzfreeservers/
│       ├── getPackages.ts
│       ├── getUserInfo.ts
│       ├── createFreeServer.ts
│       ├── renewFreeServer.ts
│       └── deleteFreeServer.ts
│
└── components/
    ├── NavigationBar.tsx                  # Przycisk "Odbierz Darmowy Serwer"
    └── dashboard/
        └── gzfreeservers/
            ├── GzFreeServersModal.tsx
            ├── PackageCard.tsx
            ├── ServerCreationForm.tsx
            └── FreeServerBadge.tsx
```

---

## 🎮 Funkcjonalności

### Dla Użytkowników

1. **Tworzenie Darmowego Serwera**
   - Wybór spośród dostępnych pakietów
   - Wybór typu gry (egg)
   - Opcjonalne nadanie nazwy
   - Automatyczna alokacja zasobów

2. **Zarządzanie Serwerami**
   - Odnowienie serwera przed wygaśnięciem
   - Podgląd czasu wygaśnięcia
   - Licznik odnowień
   - Usuwanie serwerów

3. **Informacje**
   - Widoczny limit serwerów
   - Wykorzystane sloty
   - Czas pozostały do wygaśnięcia
   - Odznaka "DARMOWY" na liście serwerów

### Dla Administratorów

1. **Zarządzanie Pakietami**
   - Tworzenie nowych pakietów
   - Edycja istniejących
   - Aktywacja/deaktywacja
   - Usuwanie (z zabezpieczeniem)

2. **Konfiguracja Pakietu**
   - Nazwa i opis
   - Zasoby (RAM, CPU, Disk, SWAP, I/O)
   - Limity (bazy danych, porty, kopie)
   - Wybór węzłów
   - Wybór dostępnych gier (eggs)
   - Obraz Docker

3. **Ustawienia Globalne**
   - Włączanie/wyłączanie systemu
   - Limit na użytkownika
   - Czas trwania serwerów
   - Polityka usuwania
   - Limity odnowień

---

## 👥 Użytkowanie

### Dla Użytkownika

#### Utworzenie Darmowego Serwera

1. Kliknij przycisk **"Odbierz Darmowy Serwer"** w górnym menu
2. Wybierz pakiet z dostępnych opcji
3. Wybierz typ gry (Minecraft, Counter-Strike, etc.)
4. Opcjonalnie nadaj nazwę serwerowi
5. Kliknij **"Utwórz Serwer"**

#### Odnowienie Serwera

1. Przejdź do listy serwerów
2. Znajdź serwer z odznakę "DARMOWY"
3. Sprawdź pozostały czas
4. Kliknij **"Odnów Serwer"** przed wygaśnięciem
5. Serwer otrzyma dodatkowe godziny

### Dla Administratora

#### Tworzenie Pakietu

1. Przejdź do **Admin Panel → GZTEAM SETTINGS → Free Servers**
2. Kliknij **"Utwórz Pakiet"**
3. Wypełnij formularz:
   - Podstawowe informacje (nazwa, opis)
   - Zasoby serwera
   - Wybierz węzły
   - Wybierz dostępne gry
   - Ustaw obraz Docker
4. Zaznacz **"Aktywny"**
5. Zapisz pakiet

#### Konfiguracja Systemu

1. Przejdź do **Admin Panel → GZTEAM SETTINGS → Free Servers Settings**
2. Dostosuj parametry:
   - Włącz/wyłącz system
   - Ustaw limit na użytkownika
   - Określ czas życia serwera
   - Skonfiguruj politykę usuwania
   - Ustaw limity odnowień
3. Zapisz zmiany

---

## 🔧 Zarządzanie

### Automatyczne Zadania

System automatycznie wykonuje następujące zadania co minutę:

1. **Wykrywanie Wygasłych Serwerów**
   - Znajdź serwery po dacie wygaśnięcia
   - Zawieś lub usuń w zależności od konfiguracji

2. **Usuwanie Zawieszonych Serwerów**
   - Jeśli `delete_after_hours > 0`
   - Usuń serwery zawieszone dłużej niż określony czas

3. **Aktualizacja Statystyk Użytkowników**
   - Automatyczna synchronizacja liczników

### Ręczne Zarządzanie

#### Komenda Konsoli

```bash
# Ręczne uruchomienie zarządzania
php artisan p:gzfreeservers:manage

# Wyświetli:
# - Liczbę zawieszonych serwerów
# - Liczbę usuniętych serwerów
# - Ewentualne błędy
```

### Monitorowanie

#### Sprawdzanie Statusu Systemu

```bash
# Sprawdź czy system jest włączony
php artisan tinker
>>> config('pterodactyl.gzteam.gzfree_servers.enabled')
```

#### Statystyki

```php
// Liczba aktywnych pakietów
FreePackage::where('is_active', true)->count()

// Liczba darmowych serwerów
Server::where('is_free_server', true)->count()

// Serwery wygasające w ciągu godziny
Server::where('is_free_server', true)
    ->where('expire_date', '>', now())
    ->where('expire_date', '<', now()->addHour())
    ->count()
```

---

## 🐛 Rozwiązywanie Problemów

### System nie działa

1. Sprawdź konfigurację:
```bash
php artisan config:cache
php artisan config:clear
```

2. Zweryfikuj migracje:
```bash
php artisan migrate:status
```

3. Sprawdź logi:
```bash
tail -f storage/logs/laravel.log
```

### Przycisk "Odbierz Darmowy Serwer" nie wyświetla się

1. Zweryfikuj ustawienia w bazie danych:
```sql
SELECT * FROM settings WHERE `key` LIKE 'gzfreeservers%';
```

2. Sprawdź czy system jest włączony:
```bash
php artisan tinker
>>> DB::table('settings')->where('key', 'gzfreeservers_enabled')->value('value')
```

3. Przebuduj frontend:
```bash
npm run build
```

### Użytkownik nie może utworzyć serwera

1. Sprawdź limit użytkownika:
```php
php artisan tinker
$user = App\Models\User::find(USER_ID);
echo "Limit: {$user->free_servers_limit}, Użyte: {$user->free_servers_used}";
```

2. Zweryfikuj dostępność pakietów:
```php
php artisan tinker
App\Models\FreePackage::where('is_active', true)->count()
```

3. Sprawdź czy pakiet ma przypisane nodes i eggs:
```php
$package = App\Models\FreePackage::find(PACKAGE_ID);
$package->getNodes()->count(); // Powinno być > 0
$package->getEggs()->count();  // Powinno być > 0
```

### Serwery nie są automatycznie zarządzane

1. Sprawdź cron:
```bash
# Powinien zawierać:
* * * * * cd /path/to/panel && php artisan schedule:run >> /dev/null 2>&1
```

2. Sprawdź scheduled tasks:
```bash
php artisan schedule:list
```

3. Uruchom ręcznie:
```bash
php artisan gzfreeservers:manage
```

### Błąd przy tworzeniu pakietu (Admin Panel)

1. **Problem:** "No sufficiently similar eggs/nodes"
   - **Rozwiązanie:** Upewnij się, że wybrałeś przynajmniej jeden egg i jeden node w formularzu

2. **Problem:** "Image field is required"
   - **Rozwiązanie:** Podaj pełny URL do obrazu pakietu (np. `https://example.com/image.png`)

3. **Problem:** "Wielokrotny wybór nie działa"
   - **Rozwiązanie:** Trzymaj przycisk Ctrl (Windows/Linux) lub Cmd (Mac) podczas klikania opcji

### Migracja bazy danych zakończona błędem

1. Sprawdź czy nie ma konfliktów:
```bash
php artisan migrate:status
```

2. Jeśli kolumny już istnieją, możesz pominąć konkretną migrację:
```bash
# W ostateczności (użyj ostrożnie!)
php artisan migrate --path=database/migrations/2026_04_05_200000_create_free_packages_table.php
```

3. Sprawdź logi błędów MySQL w `storage/logs/laravel.log`

---

## 📚 API Endpoints

### Client API

```
GET    /api/client/gzfreeservers/packages        # Pobierz dostępne pakiety
GET    /api/client/gzfreeservers/user-info       # Info o użytkowniku
POST   /api/client/gzfreeservers/create          # Utwórz serwer
POST   /api/client/gzfreeservers/renew/{uuid}    # Odnów serwer
DELETE /api/client/gzfreeservers/delete/{uuid}   # Usuń serwer
```

### Admin Routes (do dodania w routes/admin.php)

```
GET    /admin/gzfreeservers                      # Lista pakietów
GET    /admin/gzfreeservers/create               # Formularz tworzenia
POST   /admin/gzfreeservers                      # Zapisz pakiet
GET    /admin/gzfreeservers/{id}/edit            # Formularz edycji
PUT    /admin/gzfreeservers/{id}                 # Aktualizuj pakiet
DELETE /admin/gzfreeservers/{id}                 # Usuń pakiet
```

---

## ✅ Lista Kontrolna Implementacji

### Backend ✅
- [x] Migracje bazy danych
- [x] Model FreePackage
- [x] Rozszerzenie modelu User
- [x] Rozszerzenie modelu Server
- [x] API Client Controller
- [x] Admin Controller
- [x] Transformer
- [x] Console Command
- [x] Rejestracja w Kernel
- [x] API Routes
- [x] Tłumaczenia PL/EN

### Frontend ✅
- [x] API TypeScript functions
- [x] React komponenty
- [x] Modal darmowych serwerów
- [x] Przycisk w NavigationBar
- [x] Admin Panel Blade views
- [x] Nawigacja GZTEAM SETTINGS
- [x] Wielokrotny wybór Eggs/Nodes w formularzach
- [x] Tłumaczenia frontend (i18n)

### Dokumentacja ✅
- [x] Architektura systemu
- [x] Przewodnik instalacji
- [x] Instrukcje użytkowania

---

## 🎨 Następne Kroki

1. **Dodaj Admin Routes**
   - Edytuj `routes/admin.php`
   - Dodaj routes dla GzFreeServersController

2. **Utwórz Blade Views**
   - `resources/views/admin/gzfreeservers/index.blade.php`
   - `resources/views/admin/gzfreeservers/create.blade.php`
   - `resources/views/admin/gzfreeservers/edit.blade.php`

3. **Dodaj do Admin Navbar**
   - Edytuj plik nawigacji admin
   - Dodaj menu "GZTEAM SETTINGS" z podmenu

4. **Implementuj Frontend**
   - TypeScript API calls
   - React komponenty
   - Modal darmowych serwerów

5. **Testowanie**
   - Testy jednostkowe
   - Testy integracyjne
   - Testy E2E

---

## 📞 Wsparcie

W przypadku problemów:
1. Sprawdź logi Laravel
2. Zweryfikuj konfigurację
3. Przeczytaj dokumentację
4. Skontaktuj się z GZTEAM

---

## 📝 Changelog

### v1.0.0 (2026-04-05)
- ✅ Pełna implementacja backend
- ✅ System pakietów z wieloma eggs/nodes
- ✅ Automatyczne zarządzanie serwerami
- ✅ Tłumaczenia PL/EN (backend + frontend)
- ✅ API Endpoints (Client + Admin)
- ✅ Console Commands
- ✅ Frontend kompletny (React + TypeScript)
- ✅ Admin Panel (Blade views)
- ✅ NavigationBar z przyciskiem
- ✅ Wielojęzyczny interfejs użytkownika

---

**Developed by GZTEAM** 🚀