# 🚀 GZ FREE SERVERS - Quick Start Guide

## Problem: Przycisk "Darmowe Serwery" nie jest widoczny w nawigacji

Jeśli nie widzisz przycisku "Odbierz Darmowy Serwer" w nawigacji, wykonaj poniższe kroki:

---

## ✅ Krok 1: Włącz System w Konfiguracji

### Opcja A: Przez Bazę Danych (Najszybsza)

```sql
-- Włącz system GZ Free Servers
INSERT INTO settings (`key`, `value`) VALUES ('gzfreeservers_enabled', 'true')
ON DUPLICATE KEY UPDATE `value` = 'true';

-- Ustaw domyślny limit serwerów na użytkownika
INSERT INTO settings (`key`, `value`) VALUES ('gzfreeservers_limit', '1')
ON DUPLICATE KEY UPDATE `value` = '1';

-- Ustaw czas trwania serwera (168 godzin = 7 dni)
INSERT INTO settings (`key`, `value`) VALUES ('gzfreeservers_duration', '168')
ON DUPLICATE KEY UPDATE `value` = '168';
```

### Opcja B: Przez Plik Konfiguracyjny

Edytuj `config/pterodactyl.php`:

```php
'gzteam' => [
    'gzfree_servers' => [
        'enabled' => true,                    // MUSI BYĆ true
        'limit_per_user' => 1,
        'server_duration_hours' => 168,       // 7 dni
        'delete_after_hours' => 24,
        'max_renewals' => 3,
        'show_free_badge' => true,
    ],
],
```

Po edycji:
```bash
php artisan config:cache
```

---

## ✅ Krok 2: Uruchom Migracje

```bash
cd /path/to/panel
php artisan migrate
```

To utworzy:
- Tabelę `free_packages`
- Kolumny w `users`: `free_servers_limit`, `free_servers_used`
- Kolumny w `servers`: `is_free_server`, `free_package_id`, `free_server_expires_at`

---

## ✅ Krok 3: Przebuduj Frontend

```bash
cd /path/to/panel
npm run build
```

Lub dla developmentu:
```bash
npm run dev
```

**WAŻNE:** Musisz przebudować frontend po każdej zmianie w kodzie React/TypeScript!

---

## ✅ Krok 4: Wyczyść Cache

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Lub wyczyść wszystko:
```bash
php artisan optimize:clear
```

---

## ✅ Krok 5: Utwórz Pierwszy Pakiet

1. Przejdź do: **Admin Panel → GZ Free Servers**
2. Kliknij **"Create New Package"**
3. Wypełnij formularz:
   - **Name:** "Minecraft Basic" (przykład)
   - **Description:** "Darmowy serwer Minecraft na 7 dni"
   - **Image URL:** `https://example.com/minecraft.png`
   - **Eggs:** Wybierz jeden lub więcej (Ctrl/Cmd + klik)
   - **Nodes:** Wybierz jeden lub więcej (Ctrl/Cmd + klik)
   - **Resources:**
     - CPU: 100%
     - Memory: 1024 MB
     - Disk: 2048 MB
     - Swap: 512 MB
     - IO: 500
   - **Limits:**
     - Databases: 1
     - Allocations: 1
     - Backups: 0
   - **Active:** ✅ Zaznaczone
4. Kliknij **"Create Package"**

---

## ✅ Krok 6: Ustaw Limit dla Użytkownika

### Opcja A: Globalnie dla wszystkich nowych użytkowników

Użyj ustawienia `gzfreeservers_limit` z Kroku 1.

### Opcja B: Dla konkretnego użytkownika

```bash
php artisan tinker
```

Następnie w konsoli:
```php
$user = App\Models\User::find(USER_ID); // Zamień USER_ID na ID użytkownika
$user->free_servers_limit = 2;          // Ustaw limit
$user->save();
```

---

## 🔍 Weryfikacja

### Sprawdź czy system jest włączony:

```bash
php artisan tinker
```

```php
// Sprawdź ustawienia
DB::table('settings')->where('key', 'gzfreeservers_enabled')->value('value');
// Powinno zwrócić: "true"

// Sprawdź aktywne pakiety
App\Models\FreePackage::where('is_active', true)->count();
// Powinno zwrócić: liczbę > 0
```

### Sprawdź API endpoint:

Otwórz w przeglądarce (po zalogowaniu):
```
https://twoja-domena.pl/api/client/gzfreeservers/user-info
```

Powinieneś zobaczyć JSON podobny do:
```json
{
    "system_enabled": true,
    "can_create": true,
    "free_servers_limit": 1,
    "free_servers_used": 0,
    "remaining": 1,
    "duration_hours": 168,
    "max_renewals": 3
}
```

---

## 🐛 Rozwiązywanie Problemów

### Przycisk nadal nie widoczny?

1. **Sprawdź konsolę przeglądarki (F12):**
   - Szukaj błędów JavaScript
   - Sprawdź zakładkę Network → XHR
   - Czy `/api/client/gzfreeservers/user-info` zwraca status 200?

2. **Wyczyść cache przeglądarki:**
   - Ctrl + F5 (Windows/Linux)
   - Cmd + Shift + R (Mac)

3. **Sprawdź czy frontend został przebudowany:**
   ```bash
   ls -la public/assets/
   # Powinny być świeże pliki .js i .css
   ```

4. **Sprawdź logi:**
   ```bash
   tail -f storage/logs/laravel.log
   ```

5. **Sprawdź czy routes są zarejestrowane:**
   ```bash
   php artisan route:list | grep gzfreeservers
   ```
   
   Powinny być widoczne:
   ```
   GET|HEAD  api/client/gzfreeservers/packages
   GET|HEAD  api/client/gzfreeservers/user-info
   POST      api/client/gzfreeservers/create
   POST      api/client/gzfreeservers/renew/{server}
   DELETE    api/client/gzfreeservers/delete/{server}
   ```

---

## 📝 Checklist

- [ ] System włączony (`gzfreeservers_enabled = true`)
- [ ] Migracje uruchomione (`php artisan migrate`)
- [ ] Frontend przebudowany (`npm run build`)
- [ ] Cache wyczyszczony (`php artisan optimize:clear`)
- [ ] Utworzony przynajmniej 1 aktywny pakiet
- [ ] Użytkownik ma `free_servers_limit > 0`
- [ ] API endpoint `/api/client/gzfreeservers/user-info` działa
- [ ] Przycisk widoczny w nawigacji ✅

---

## 🎯 Po Uruchomieniu

Gdy wszystko działa:

1. **Użytkownik** klika przycisk "Odbierz Darmowy Serwer" w górnym menu
2. Otwiera się modal z dostępnymi pakietami
3. Użytkownik wybiera pakiet i typ gry
4. System automatycznie tworzy serwer
5. Serwer otrzymuje badge "DARMOWY"
6. Po określonym czasie serwer wygasa i jest automatycznie usuwany

---

## 📞 Wsparcie

Jeśli nadal masz problemy:

1. Sprawdź wszystkie logi: `storage/logs/laravel.log`
2. Sprawdź konsolę przeglądarki (F12)
3. Zweryfikuj uprawnienia do plików i katalogów
4. Upewnij się, że wszystkie zależności są zainstalowane (`composer install`, `npm install`)

---

**Developed by GZTEAM** 🚀