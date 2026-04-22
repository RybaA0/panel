# Instalacja Systemu Wielojęzyczności

## Wymagania

- PHP >= 8.1
- Laravel >= 10.x
- Pterodactyl Panel (zainstalowany i działający)
- Node.js >= 16.x (do kompilacji frontendu)
- Composer
- NPM lub Yarn

## Kroki Instalacji

### 1. Uruchomienie Migracji Bazy Danych

Migracja doda kolumnę `language` do tabeli `users`:

```bash
cd /var/www/pterodactyl  # lub inna ścieżka do panelu
php artisan migrate
```

Oczekiwany output:
```
Migrating: 2026_04_04_182400_add_language_column_to_users_table
Migrated:  2026_04_04_182400_add_language_column_to_users_table (XX.XXms)
```

### 2. Dodanie Domyślnego Ustawienia

Dodaj domyślną wartość dla ustawienia wyboru języka:

```bash
php artisan tinker
```

W konsoli Tinker:
```php
DB::table('settings')->insert([
    'key' => 'settings::gzteam:language:enabled',
    'value' => '1'
]);
exit
```

Lub bezpośrednio przez SQL:
```sql
INSERT INTO settings (`key`, `value`) VALUES ('settings::gzteam:language:enabled', '1');
```

### 3. Wyczyszczenie Cache

```bash
php artisan cache:clear
php artisan config:clear
php artisan view:clear
php artisan route:clear
```

### 4. Restart Queue Workers (jeśli używasz)

```bash
php artisan queue:restart
```

### 5. Kompilacja Frontendu

Skompiluj zasoby frontend z nowymi komponentami React:

```bash
# Zainstaluj zależności (jeśli jeszcze nie zostały zainstalowane)
npm install
# lub
yarn install

# Kompilacja dla produkcji
npm run build
# lub
yarn build

# Dla developmentu (z watch mode)
npm run dev
# lub
yarn dev
```

### 6. Ustawienie Uprawnień

Upewnij się że pliki mają odpowiednie uprawnienia:

```bash
# Dla użytkownika www-data (Nginx/Apache)
chown -R www-data:www-data /var/www/pterodactyl
chmod -R 755 /var/www/pterodactyl

# Specjalne uprawnienia dla storage i cache
chmod -R 775 /var/www/pterodactyl/storage
chmod -R 775 /var/www/pterodactyl/bootstrap/cache
```

## Weryfikacja Instalacji

### 1. Sprawdź Panel Administracyjny

1. Zaloguj się jako administrator
2. Przejdź do **Admin → GZTEAM Settings**
3. Powinieneś zobaczyć nową zakładkę **Language**
4. Sprawdź czy przełącznik **Language Selection** jest widoczny

### 2. Sprawdź Panel Użytkownika

1. Zaloguj się jako zwykły użytkownik
2. Przejdź do **Account** (ikona użytkownika)
3. Przewiń do dołu - powinieneś zobaczyć sekcję **Language Preference**
4. Sprawdź czy lista rozwijana zawiera języki: English i Polski

### 3. Test Zmiany Języka

1. W sekcji **Language Preference** wybierz **Polski**
2. Kliknij **Update Language**
3. Strona powinna się przeładować
4. Interfejs powinien wyświetlać się po polsku

### 4. Sprawdź Logi

Sprawdź czy nie ma błędów w logach:

```bash
tail -f storage/logs/laravel.log
```

### 5. Test API

Przetestuj endpoint API:

```bash
# Uzyskaj token API z panelu (Account → API Credentials)
curl -X PUT http://your-panel.com/api/client/account/language \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"language":"pl"}'
```

Oczekiwana odpowiedź:
```json
{
  "message": "Language preference updated successfully.",
  "language": "pl"
}
```

## Rozwiązywanie Problemów Instalacji

### Problem: Migracja się nie wykonuje

**Możliwe przyczyny:**
- Migracja już została uruchomiona
- Brak uprawnień do bazy danych
- Kolumna już istnieje

**Rozwiązanie:**
```bash
# Sprawdź status migracji
php artisan migrate:status

# Jeśli migracja jest oznaczona jako wykonana, możesz ją pominąć
# Jeśli nie, spróbuj ponownie:
php artisan migrate --force
```

### Problem: Błąd "Column not found: language"

**Rozwiązanie:**
```bash
# Upewnij się że migracja została wykonana
php artisan migrate

# Jeśli nadal występuje błąd, dodaj kolumnę ręcznie:
php artisan tinker
```

W Tinker:
```php
DB::statement('ALTER TABLE users ADD COLUMN language VARCHAR(5) DEFAULT "en" AFTER use_totp');
exit
```

### Problem: Komponent React nie jest widoczny

**Rozwiązanie:**
```bash
# Wyczyść cache przeglądarki (Ctrl+Shift+R)
# Przebuduj frontend:
npm run build

# Sprawdź czy nie ma błędów kompilacji:
npm run dev
```

### Problem: Zakładka Language nie pojawia się w GZTEAM Settings

**Rozwiązanie:**
```bash
# Wyczyść cache widoków
php artisan view:clear

# Sprawdź czy plik istnieje
ls -la resources/views/admin/gzteam/index.blade.php

# Sprawdź uprawnienia
chmod 644 resources/views/admin/gzteam/index.blade.php
```

### Problem: "Language selection is currently disabled"

**Rozwiązanie:**
```bash
# Sprawdź wartość w bazie danych
php artisan tinker
```

W Tinker:
```php
DB::table('settings')->where('key', 'settings::gzteam:language:enabled')->first();

// Jeśli null lub 0, ustaw na 1:
DB::table('settings')->updateOrInsert(
    ['key' => 'settings::gzteam:language:enabled'],
    ['value' => '1']
);
exit
```

## Aktualizacja Istniejącej Instalacji

Jeśli aktualizujesz z wcześniejszej wersji:

1. **Backup bazy danych:**
   ```bash
   mysqldump -u username -p database_name > backup_$(date +%Y%m%d).sql
   ```

2. **Uruchom nowe migracje:**
   ```bash
   php artisan migrate
   ```

3. **Przebuduj frontend:**
   ```bash
   npm install
   npm run build
   ```

4. **Wyczyść wszystkie cache:**
   ```bash
   php artisan optimize:clear
   ```

## Konfiguracja dla Produkcji

### 1. Optymalizacja

```bash
# Cache konfiguracji
php artisan config:cache

# Cache routingu
php artisan route:cache

# Cache widoków
php artisan view:cache

# Optymalizacja autoloadera
composer dump-autoload --optimize
```

### 2. Konfiguracja Serwera WWW

#### Nginx
Upewnij się że masz poprawną konfigurację cache:

```nginx
location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg)$ {
    expires 1y;
    add_header Cache-Control "public, immutable";
}
```

#### Apache
W pliku `.htaccess` dodaj:

```apache
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css "access plus 1 year"
    ExpiresByType application/javascript "access plus 1 year"
</IfModule>
```

### 3. Monitoring

Dodaj monitoring dla nowego endpointu:

```bash
# Sprawdź czy endpoint odpowiada
curl -I http://your-panel.com/api/client/account/language
```

## Rollback (Cofnięcie Zmian)

Jeśli potrzebujesz cofnąć instalację:

```bash
# Cofnij migrację
php artisan migrate:rollback --step=1

# Usuń ustawienie z bazy
php artisan tinker
```

W Tinker:
```php
DB::table('settings')->where('key', 'settings::gzteam:language:enabled')->delete();
exit
```

```bash
# Przywróć oryginalny kod frontend
git checkout resources/scripts/components/dashboard/AccountOverviewContainer.tsx

# Przebuduj frontend
npm run build

# Wyczyść cache
php artisan optimize:clear
```

## Wsparcie

W razie problemów:

1. Sprawdź dokumentację: `docs/LANGUAGE_SYSTEM.md`
2. Przejrzyj logi: `storage/logs/laravel.log`
3. Sprawdź console przeglądarki (F12)
4. Zweryfikuj konfigurację w panelu administracyjnym

## Checklist Instalacji

- [ ] Migracja bazy danych wykonana
- [ ] Domyślne ustawienie dodane
- [ ] Cache wyczyszczony
- [ ] Frontend skompilowany
- [ ] Uprawnienia ustawione
- [ ] Panel administracyjny - zakładka Language widoczna
- [ ] Panel użytkownika - sekcja Language Preference widoczna
- [ ] Test zmiany języka - działa poprawnie
- [ ] API endpoint - odpowiada poprawnie
- [ ] Logi - brak błędów
- [ ] Dokumentacja - przeczytana i zrozumiana