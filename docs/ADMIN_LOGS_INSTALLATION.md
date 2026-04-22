# 🔧 System Admin Logs - Instalacja i Testowanie

## Wymagania

- PHP 8.1+
- Laravel 10.x
- MySQL 5.7+ lub MariaDB 10.3+
- Panel GZTEAM zainstalowany i działający
- Dostęp do konta administratora (root_admin = 1)

## Instalacja Krok po Kroku

### 1. Weryfikacja Plików

Upewnij się, że wszystkie pliki zostały utworzone:

```bash
# Migracja
ls -la database/migrations/2026_04_13_233000_create_admin_logs_table.php

# Model i Observer
ls -la app/Models/AdminLog.php
ls -la app/Observers/AdminLogObserver.php

# Service i Middleware
ls -la app/Services/Admin/AdminLogService.php
ls -la app/Http/Middleware/AdminActivityLogger.php

# Controller
ls -la app/Http/Controllers/Admin/AdminLogsController.php

# Widok
ls -la resources/views/admin/logs/index.blade.php
```

### 2. Uruchomienie Migracji

```bash
# Uruchom migrację
php artisan migrate

# Oczekiwany output:
# Migrating: 2026_04_13_233000_create_admin_logs_table
# Migrated:  2026_04_13_233000_create_admin_logs_table (XX.XXms)
```

### 3. Sprawdzenie Tabeli

```bash
# Połącz się z MySQL
mysql -u [użytkownik] -p [baza_danych]

# Sprawdź strukturę tabeli
DESCRIBE admin_logs;

# Oczekiwany output:
# +------------------+-----------------+------+-----+-------------------+
# | Field            | Type            | Null | Key | Default           |
# +------------------+-----------------+------+-----+-------------------+
# | id               | bigint unsigned | NO   | PRI | NULL              |
# | admin_id         | int unsigned    | YES  | MUL | NULL              |
# | admin_username   | varchar(255)    | NO   |     | NULL              |
# | action           | varchar(100)    | NO   | MUL | NULL              |
# | action_category  | varchar(50)     | NO   | MUL | NULL              |
# | description      | text            | NO   |     | NULL              |
# | ip_address       | varchar(45)     | NO   |     | NULL              |
# | user_agent       | text            | YES  |     | NULL              |
# | url              | varchar(500)    | NO   |     | NULL              |
# | method           | varchar(10)     | NO   |     | NULL              |
# | details          | json            | YES  |     | NULL              |
# | created_at       | timestamp       | NO   | MUL | CURRENT_TIMESTAMP |
# +------------------+-----------------+------+-----+-------------------+
```

### 4. Czyszczenie Cache

```bash
# Wyczyść wszystkie cache
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

# Opcjonalnie: Zoptymalizuj
php artisan route:cache
php artisan config:cache
```

### 5. Weryfikacja Konfiguracji

Sprawdź czy middleware jest zarejestrowany:

```bash
# Sprawdź Kernel.php
grep -n "AdminActivityLogger" app/Http/Kernel.php

# Oczekiwany output (linie 19 i 71):
# 19:use Pterodactyl\Http\Middleware\AdminActivityLogger;
# 71:            AdminActivityLogger::class,
```

Sprawdź czy Observer jest zarejestrowany:

```bash
# Sprawdź AppServiceProvider.php
grep -n "AdminLogObserver" app/Providers/AppServiceProvider.php

# Oczekiwany output (linie 5 i 54):
# 5:use Pterodactyl\Observers\AdminLogObserver;
# 54:        Models\AdminLog::observe(AdminLogObserver::class);
```

## Testowanie Systemu

### Test 1: Dostęp do Strony Admin Logs

1. Zaloguj się jako administrator (root_admin = 1)
2. Otwórz menu **ADMIN** w sidebarze
3. Kliknij **Admin Logs**
4. Powinieneś zobaczyć stronę z pustą tabelą lub z logami jeśli już były akcje

**Oczekiwany rezultat:**
- Strona ładuje się bez błędów
- Widoczne są filtry na górze
- Tabela z nagłówkami jest wyświetlona

### Test 2: Automatyczne Logowanie Akcji

1. Będąc zalogowanym jako admin, wykonaj dowolną akcję np.:
   - Przejdź do **Servers** → wejdź w dowolny serwer
   - Lub przejdź do **Settings** → otwórz ustawienia
   - Lub przejdź do **Users** → otwórz profil użytkownika

2. Wróć do **Admin Logs**

3. Powinieneś zobaczyć nowy wpis w tabeli z opisem akcji

**Oczekiwany rezultat:**
- Nowy log pojawił się w tabeli
- Log zawiera: twój username, kategorię, opis, IP, metodę, czas
- Czas wyświetla się jako "przed chwilą" lub "X minut temu"

### Test 3: Tworzenie Nowego Serwera

1. Przejdź do **Servers** → **Create New**
2. Wypełnij formularz i utwórz nowy serwer testowy
3. Wróć do **Admin Logs**

**Oczekiwany rezultat:**
- Pojawił się log: "Utworzył nowy serwer '[nazwa serwera]'"
- Kategoria: "Serwery"
- Metoda: POST
- Przycisk "Szczegóły" jest dostępny

### Test 4: Szczegóły Logu

1. Znajdź log z przyciskiem **"Szczegóły"**
2. Kliknij przycisk
3. Modal powinien się otworzyć

**Oczekiwany rezultat:**
- Modal wyświetla pełne informacje:
  - Administrator, Akcja, URL, Metoda HTTP, IP, User Agent, Data
  - Sekcja "Dodatkowe Szczegóły" z JSON (jeśli dostępne)

### Test 5: Filtrowanie po Administratorze

1. W filtrach wybierz **Administrator** → wybierz siebie
2. Kliknij **Filtruj**

**Oczekiwany rezultat:**
- Tabela pokazuje tylko twoje logi
- URL zawiera parametr `?admin_id=X`

### Test 6: Filtrowanie po Kategorii

1. W filtrach wybierz **Kategoria** → "Serwery"
2. Kliknij **Filtruj**

**Oczekiwany rezultat:**
- Tabela pokazuje tylko logi związane z serwerami
- URL zawiera parametr `?category=server`

### Test 7: Filtrowanie po Dacie

1. W filtrach:
   - **Data od**: ustaw na dzisiaj
   - **Data do**: ustaw na dzisiaj
2. Kliknij **Filtruj**

**Oczekiwany rezultat:**
- Tabela pokazuje tylko dzisiejsze logi
- URL zawiera parametry `?date_from=...&date_to=...`

### Test 8: Czyszczenie Filtrów

1. Po zastosowaniu filtrów, kliknij **Wyczyść filtry**

**Oczekiwany rezultat:**
- Strona odświeża się
- Wszystkie filtry są zresetowane
- Pokazane są wszystkie logi

### Test 9: Paginacja

1. Wykonaj więcej niż 25 akcji jako admin (lub poczekaj aż zgromadzą się logi)
2. Sprawdź czy pojawia się paginacja na dole tabeli

**Oczekiwany rezultat:**
- Paginacja jest widoczna gdy logów jest > 25
- Kliknięcie w numer strony działa poprawnie
- Filtry są zachowane przy zmianie strony

### Test 10: Automatyczne Czyszczenie (Limit 100)

**Uwaga:** Ten test wymaga 100+ logów. Możesz go pominąć lub symulować.

1. Wykonaj bardzo dużo akcji jako admin (> 100)
2. Sprawdź w bazie danych:
```sql
SELECT COUNT(*) FROM admin_logs;
```

**Oczekiwany rezultat:**
- Liczba logów nigdy nie przekracza 100
- Najstarsze logi są automatycznie usuwane

### Test 11: Czas Względny

1. Wykonaj akcję
2. Od razu sprawdź log → powinno być "przed chwilą"
3. Poczekaj kilka minut
4. Odśwież stronę → powinno być "X minut temu"

**Oczekiwany rezultat:**
- Czas aktualizuje się dynamicznie
- Tooltip pokazuje dokładną datę i czas

### Test 12: Różne Metody HTTP

Wykonaj różne akcje:
- **GET**: Wejdź w Settings
- **POST**: Utwórz nowy serwer
- **PATCH**: Edytuj użytkownika
- **DELETE**: Usuń serwer

**Oczekiwany rezultat:**
- Każda metoda ma odpowiedni kolor badge'a:
  - GET = niebieski (info)
  - POST = zielony (success)
  - PATCH = żółty (warning)
  - DELETE = czerwony (danger)

## Weryfikacja w Bazie Danych

```sql
-- Sprawdź najnowsze logi
SELECT id, admin_username, action_category, description, created_at 
FROM admin_logs 
ORDER BY created_at DESC 
LIMIT 10;

-- Sprawdź logi konkretnego admina
SELECT * FROM admin_logs 
WHERE admin_username = 'twoj_username' 
ORDER BY created_at DESC;

-- Sprawdź liczbę logów
SELECT COUNT(*) as total FROM admin_logs;

-- Sprawdź logi po kategorii
SELECT action_category, COUNT(*) as count 
FROM admin_logs 
GROUP BY action_category;
```

## Typowe Problemy i Rozwiązania

### Problem: Strona Admin Logs nie ładuje się (404)

**Rozwiązanie:**
```bash
php artisan route:clear
php artisan route:cache
php artisan route:list | grep logs
```

Powinieneś zobaczyć:
```
GET|HEAD  admin/logs ................. admin.logs.index › Admin\AdminLogsController@index
```

### Problem: Logi nie są zapisywane

**Sprawdź:**
1. Czy middleware jest zarejestrowany w Kernel.php
2. Czy jesteś zalogowany jako admin (root_admin = 1)
3. Logi Laravel: `tail -f storage/logs/laravel.log`

**Debug:**
```bash
# Sprawdź czy middleware działa
php artisan route:list --columns=uri,name,middleware | grep admin
```

### Problem: Błąd "AdminLog not found"

**Rozwiązanie:**
```bash
# Zregeneruj autoload
composer dump-autoload
php artisan clear-compiled
```

### Problem: Observer nie działa (logi nie są czyszczone)

**Sprawdź:**
```bash
# Czy Observer jest zarejestrowany
grep "AdminLog::observe" app/Providers/AppServiceProvider.php
```

**Test manualny:**
```sql
-- Dodaj więcej niż 100 logów ręcznie (dla testu)
INSERT INTO admin_logs (admin_id, admin_username, action, action_category, description, ip_address, url, method)
VALUES (1, 'test_admin', 'test.action', 'admin', 'Test log', '127.0.0.1', '/admin/test', 'GET');
-- Powtórz 101 razy

-- Sprawdź czy jest tylko 100
SELECT COUNT(*) FROM admin_logs; -- Powinno być 100
```

## Checklist Instalacji

- [ ] Migracja wykonana (`php artisan migrate`)
- [ ] Tabela `admin_logs` istnieje w bazie
- [ ] Middleware zarejestrowany w `app/Http/Kernel.php`
- [ ] Observer zarejestrowany w `app/Providers/AppServiceProvider.php`
- [ ] Routing dodany w `routes/admin.php`
- [ ] Zakładka "Admin Logs" widoczna w menu ADMIN
- [ ] Cache wyczyszczony
- [ ] Strona Admin Logs ładuje się poprawnie
- [ ] Logi są automatycznie zapisywane
- [ ] Filtry działają
- [ ] Szczegóły logów wyświetlają się
- [ ] Czas względny działa
- [ ] Paginacja działa (jeśli > 25 logów)

## Następne Kroki

Po pomyślnej instalacji i testach:

1. **Monitoruj logi** regularnie aby śledzić akcje administratorów
2. **Użyj filtrów** aby znaleźć konkretne akcje
3. **Sprawdzaj szczegóły** dla pełnego audytu
4. **Edukuj team** o nowym systemie logowania

## Dokumentacja

- **Pełna dokumentacja**: `docs/ADMIN_LOGS_SYSTEM.md`
- **Szybki start**: `docs/ADMIN_LOGS_QUICK_START.md`
- **Instalacja**: Ten dokument

---

**Powodzenia z instalacją systemu Admin Logs!** 🚀

System został zaprojektowany aby działać automatycznie - po instalacji nie wymaga żadnej dodatkowej konfiguracji!