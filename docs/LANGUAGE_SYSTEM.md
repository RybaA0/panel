# System Wielojęzyczności Panelu

## Przegląd

System wielojęzyczności pozwala użytkownikom na wybór preferowanego języka interfejsu panelu. Obecnie dostępne są następujące języki:

- 🇬🇧 **English (en)** - Język domyślny
- 🇵🇱 **Polski (pl)** - Język polski

## Dla Administratorów

### Włączanie/Wyłączanie Wyboru Języka

1. Zaloguj się do panelu administracyjnego
2. Przejdź do **Admin → GZTEAM Settings**
3. Kliknij zakładkę **Language**
4. Przełącz opcję **Language Selection** na:
   - **Enabled** - Użytkownicy mogą wybierać język
   - **Disabled** - Wszyscy użytkownicy widzą panel w języku angielskim

### Ustawienia w Bazie Danych

Ustawienie jest przechowywane w tabeli `settings` pod kluczem:
```
settings::gzteam:language:enabled
```

Wartości:
- `1` lub `true` - Wybór języka włączony
- `0` lub `false` - Wybór języka wyłączony

## Dla Użytkowników

### Zmiana Języka Panelu

1. Zaloguj się do panelu
2. Przejdź do **Account** (Ikona użytkownika w prawym górnym rogu)
3. Przewiń do sekcji **Language Preference**
4. Wybierz preferowany język z listy rozwijanej
5. Kliknij **Update Language**
6. Strona zostanie automatycznie przeładowana z nowym językiem

### Dostępne Języki

| Flaga | Język | Kod |
|-------|-------|-----|
| 🇬🇧 | English | en |
| 🇵🇱 | Polski | pl |

## Dla Deweloperów

### Struktura Plików Językowych

Pliki tłumaczeń znajdują się w katalogu:
```
resources/lang/{kod_języka}/
```

Przykładowa struktura dla języka polskiego:
```
resources/lang/pl/
├── activity.php          # Aktywności użytkownika
├── auth.php             # Autoryzacja i logowanie
├── command/             # Komendy CLI
│   └── messages.php
├── dashboard/           # Pulpit główny
│   └── account.php
├── exceptions.php       # Komunikaty błędów
├── pagination.php       # Paginacja
├── passwords.php        # Resetowanie hasła
├── server/              # Zarządzanie serwerami
│   ├── allocations.php
│   ├── config.php
│   ├── console.php
│   ├── databases.php
│   ├── files.php
│   ├── schedules.php
│   ├── settings.php
│   ├── startup.php
│   ├── subusers.php
│   └── users.php
├── strings.php          # Ogólne teksty
└── validation.php       # Walidacja formularzy
```

### API Endpoints

#### Zmiana Języka Użytkownika

**Endpoint:** `PUT /api/client/account/language`

**Parametry:**
```json
{
  "language": "pl"
}
```

**Odpowiedź sukcesu:**
```json
{
  "message": "Language preference updated successfully.",
  "language": "pl"
}
```

**Odpowiedź błędu (wybór języka wyłączony):**
```json
{
  "message": "Language selection is currently disabled."
}
```

### Middleware

System wykorzystuje dwa middleware:

1. **SetUserLocale** (`app/Http/Middleware/SetUserLocale.php`)
   - Automatycznie ustawia język użytkownika z bazy danych
   - Sprawdza czy wybór języka jest włączony
   - Waliduje czy wybrany język istnieje

2. **LanguageMiddleware** (istniejący)
   - Obsługuje podstawowe ustawienia językowe

### Dodawanie Nowego Języka

1. **Utwórz katalog językowy:**
   ```bash
   mkdir resources/lang/{kod_języka}
   ```

2. **Skopiuj pliki z języka angielskiego:**
   ```bash
   cp -r resources/lang/en/* resources/lang/{kod_języka}/
   ```

3. **Przetłumacz zawartość plików**

4. **Dodaj język do komponentu React:**
   ```typescript
   // resources/scripts/components/dashboard/forms/UpdateLanguageForm.tsx
   const availableLanguages: Language[] = [
       { code: 'en', name: 'English', flag: '🇬🇧' },
       { code: 'pl', name: 'Polski', flag: '🇵🇱' },
       { code: 'de', name: 'Deutsch', flag: '🇩🇪' }, // Nowy język
   ];
   ```

5. **Zaktualizuj trait AvailableLanguages:**
   ```php
   // app/Traits/Helpers/AvailableLanguages.php
   public function getAvailableLanguages(): array
   {
       return [
           'en' => 'English',
           'pl' => 'Polski',
           'de' => 'Deutsch', // Nowy język
       ];
   }
   ```

### Migracja Bazy Danych

Tabela `users` została rozszerzona o kolumnę `language`:

```php
Schema::table('users', function (Blueprint $table) {
    $table->string('language', 5)->default('en')->after('use_totp');
});
```

Aby uruchomić migrację:
```bash
php artisan migrate
```

Aby cofnąć:
```bash
php artisan migrate:rollback
```

### Komponenty Frontend

**API Client:**
```typescript
// resources/scripts/api/account/updateAccountLanguage.ts
export default (language: string): Promise<void> => {
    return new Promise((resolve, reject) => {
        http.put('/api/client/account/language', { language })
            .then(() => resolve())
            .catch(reject);
    });
};
```

**Formularz React:**
```typescript
// resources/scripts/components/dashboard/forms/UpdateLanguageForm.tsx
// Komponent zawiera dropdown z dostępnymi językami
// oraz obsługę zapisu preferencji użytkownika
```

## Testowanie

### Test Manualny

1. **Test zmiany języka:**
   - Zaloguj się jako użytkownik
   - Przejdź do Account → Language Preference
   - Zmień język na Polski
   - Sprawdź czy interfejs wyświetla się po polsku

2. **Test wyłączenia funkcji:**
   - Zaloguj się jako admin
   - Przejdź do GZTEAM Settings → Language
   - Wyłącz Language Selection
   - Zaloguj się jako zwykły użytkownik
   - Sprawdź czy opcja zmiany języka zniknęła

3. **Test API:**
   ```bash
   curl -X PUT https://panel.example.com/api/client/account/language \
     -H "Authorization: Bearer YOUR_API_KEY" \
     -H "Content-Type: application/json" \
     -d '{"language":"pl"}'
   ```

## Rozwiązywanie Problemów

### Język nie zmienia się po zapisie

1. Wyczyść cache aplikacji:
   ```bash
   php artisan cache:clear
   php artisan config:clear
   php artisan view:clear
   ```

2. Sprawdź czy middleware SetUserLocale jest zarejestrowany w `app/Http/Kernel.php`

3. Upewnij się że migracja została uruchomiona:
   ```bash
   php artisan migrate:status
   ```

### Brakujące tłumaczenia

Jeśli widzisz klucze zamiast tłumaczeń (np. `auth.failed`):

1. Sprawdź czy plik językowy istnieje
2. Sprawdź czy klucz jest poprawnie zdefiniowany
3. Sprawdź logi Laravel: `storage/logs/laravel.log`

### Wybór języka nie jest dostępny

1. Sprawdź ustawienie w Admin → GZTEAM Settings → Language
2. Sprawdź wartość w bazie danych:
   ```sql
   SELECT * FROM settings WHERE `key` = 'settings::gzteam:language:enabled';
   ```

## Bezpieczeństwo

- Walidacja języka odbywa się po stronie serwera
- Akceptowane są tylko kody języków zdefiniowane w systemie
- Middleware sprawdza uprawnienia przed zmianą języka
- Activity log rejestruje zmiany języka użytkownika

## Wydajność

- Język użytkownika jest cachowany w sesji
- Pliki językowe są kompilowane przez Laravel
- Middleware jest zoptymalizowany do szybkiego działania
- Brak dodatkowych zapytań do bazy po pierwszym załadowaniu

## Wsparcie

W razie problemów:
1. Sprawdź logi Laravel (`storage/logs/laravel.log`)
2. Sprawdź logi przeglądarki (Console)
3. Sprawdź ustawienia w panelu administracyjnym
4. Skontaktuj się z administratorem systemu