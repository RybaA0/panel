# 📋 System Admin Logs - Dokumentacja

## Przegląd

System Admin Logs automatycznie rejestruje wszystkie akcje administratorów w panelu GZTEAM. Logi są wyświetlane w dedykowanej zakładce "Admin Logs" w menu ADMIN z zaawansowanym filtrowaniem i wyświetlaniem czasu względnego.

## Główne Funkcjonalności

### 1. **Automatyczne Logowanie**
- Każda akcja administratora jest automatycznie rejestrowana przez middleware
- Zbierane informacje:
  - Administrator (ID i username)
  - Akcja i kategoria
  - Opis akcji
  - URL i metoda HTTP
  - Adres IP i User Agent
  - Szczegóły dodatkowe (parametry, dane wejściowe)
  - Znacznik czasu

### 2. **Limit 100 Wpisów**
- System automatycznie przechowuje tylko 100 najnowszych logów
- Najstarsze logi są usuwane automatycznie po dodaniu nowego
- Zarządzane przez Observer AdminLogObserver

### 3. **Zaawansowane Filtrowanie**
- Filtrowanie po administratorze
- Filtrowanie po kategorii akcji
- Filtrowanie po zakresie dat (od-do)
- Możliwość czyszczenia filtrów

### 4. **Czas Względny**
- "przed chwilą" (< 60 sekund)
- "X minut temu" (< 1 godzina)
- "X godzin temu" (< 24 godziny)
- "wczoraj" (< 48 godzin)
- "X dni temu" (< 7 dni)
- Pełna data dla starszych logów

### 5. **Kategorie Akcji**
- `server` - Operacje na serwerach
- `user` - Zarządzanie użytkownikami
- `settings` - Ustawienia panelu
- `node` - Zarządzanie node'ami
- `database` - Hosty baz danych
- `location` - Lokalizacje
- `nest` - Nests
- `egg` - Eggs
- `mount` - Mounts
- `api` - API
- `shop` - Sklep
- `gzteam` - Ustawienia GZTEAM
- `gzfree` - Darmowe serwery
- `ticketpro` - System ticketów
- `admin` - Inne akcje administratora

## Struktura Bazy Danych

### Tabela: `admin_logs`

```sql
CREATE TABLE `admin_logs` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` int(10) UNSIGNED DEFAULT NULL,
  `admin_username` varchar(255) NOT NULL,
  `action` varchar(100) NOT NULL,
  `action_category` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `url` varchar(500) NOT NULL,
  `method` varchar(10) NOT NULL,
  `details` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `admin_logs_admin_id_foreign` (`admin_id`),
  KEY `admin_logs_action_index` (`action`),
  KEY `admin_logs_action_category_index` (`action_category`),
  KEY `admin_logs_created_at_index` (`created_at`),
  CONSTRAINT `admin_logs_admin_id_foreign` 
    FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## Komponenty Systemu

### 1. **Migracja**
- `database/migrations/2026_04_13_233000_create_admin_logs_table.php`
- Tworzy tabelę admin_logs z odpowiednimi indeksami

### 2. **Model**
- `app/Models/AdminLog.php`
- Relacje z User
- Scope'y do filtrowania (byAdmin, byCategory, dateRange)
- Atrybuty pomocnicze (time_ago, category_icon, method_badge)

### 3. **Observer**
- `app/Observers/AdminLogObserver.php`
- Automatycznie usuwa najstarsze logi po przekroczeniu limitu 100

### 4. **Service**
- `app/Services/Admin/AdminLogService.php`
- Zarządzanie logowaniem akcji
- Automatyczne określanie kategorii z URL
- Generowanie opisów akcji

### 5. **Middleware**
- `app/Http/Middleware/AdminActivityLogger.php`
- Automatyczne logowanie wszystkich akcji administratorów
- Wzbogacanie opisów o kontekst (nazwy serwerów, użytkowników, etc.)
- Zbieranie szczegółów z requestu

### 6. **Controller**
- `app/Http/Controllers/Admin/AdminLogsController.php`
- Obsługa strony logów z filtrowaniem i paginacją

### 7. **Widok**
- `resources/views/admin/logs/index.blade.php`
- Interfejs użytkownika z tabelą, filtrami i modalami szczegółów

## Instalacja

### 1. Uruchom migrację:
```bash
php artisan migrate
```

### 2. Wyczyść cache (opcjonalnie):
```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

## Dostęp do Logów

1. Zaloguj się jako administrator (root_admin = 1)
2. W menu ADMIN kliknij zakładkę **"Admin Logs"**
3. Przeglądaj logi z możliwością filtrowania

## Przykładowe Logi

```
#342 | admin_user | server | Utworzył nowy serwer "MinecraftPL" | 192.168.1.1 | POST | 2 minuty temu
#341 | admin_user | user   | Edytował użytkownika "jan_kowalski" | 192.168.1.1 | PATCH | 15 minut temu
#340 | admin_user | settings | Zaktualizował ustawienia panelu | 192.168.1.1 | POST | godzinę temu
```

## Szczegóły Techniczne

### Jak to działa:

1. Administrator wykonuje akcję w panelu admin (np. tworzy serwer)
2. Middleware `AdminActivityLogger` przechwytuje request
3. Sprawdza czy użytkownik jest administratorem
4. Zbiera informacje o akcji (URL, metoda, parametry)
5. Generuje opis akcji używając `AdminLogService`
6. Zapisuje log do bazy danych
7. Observer `AdminLogObserver` sprawdza liczbę logów
8. Jeśli > 100, usuwa najstarsze logi

### Wydajność:

- Indeksy na: admin_id, action, action_category, created_at
- Automatyczne czyszczenie zapobiega rozrostowi tabeli
- Paginacja na stronie logów (25 na stronę)
- Lazy loading relacji z User

### Bezpieczeństwo:

- Ukrywanie wrażliwych danych (hasła) z logów
- Przechowywanie IP i User Agent dla audytu
- Tylko administratorzy mogą przeglądać logi
- Middleware pomija stronę /admin/logs (zapobiega pętli)

## FAQ

### Q: Czy logi są logowane dla zwykłych użytkowników?
**A:** Nie, tylko akcje administratorów (root_admin = 1) są logowane.

### Q: Co się stanie jeśli administrator zostanie usunięty?
**A:** admin_id zostanie ustawiony na NULL, ale username pozostanie w logach.

### Q: Czy mogę zwiększyć limit logów?
**A:** Tak, edytuj `AdminLogObserver::created()` i zmień wartość z 100 na inną.

### Q: Czy logi są eksportowane?
**A:** Obecnie nie ma funkcji eksportu, ale można je łatwo dodać w przyszłości.

### Q: Czy system wpływa na wydajność?
**A:** Minimalnie. Logowanie odbywa się asynchronicznie po przetworzeniu requestu.

## Rozszerzanie Systemu

### Dodawanie nowej kategorii:

1. Dodaj kategorię w `AdminLogService::getCategoryFromUrl()`
2. Dodaj kategorię w `AdminLogsController::index()` ($categories)
3. Dodaj ikonę w `AdminLog::getCategoryIconAttribute()`

### Dodawanie własnych opisów akcji:

Edytuj `AdminLogService::generateDescription()` i dodaj własną logikę dla route'ów.

## Wsparcie

W przypadku problemów:
1. Sprawdź logi Laravel: `storage/logs/laravel.log`
2. Upewnij się że migracja została uruchomiona
3. Sprawdź czy middleware jest zarejestrowany w Kernel.php
4. Zweryfikuj czy Observer jest zarejestrowany w AppServiceProvider

---

**Autor:** GZTEAM Panel  
**Wersja:** 1.0.0  
**Data:** 2026-04-13