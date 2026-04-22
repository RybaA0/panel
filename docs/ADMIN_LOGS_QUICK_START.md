# 🚀 Admin Logs - Szybki Start

## Czym jest System Admin Logs?

System Admin Logs automatycznie śledzi wszystkie akcje administratorów w panelu GZTEAM. Każda akcja (tworzenie serwera, edycja użytkownika, zmiana ustawień) jest rejestrowana z pełnymi szczegółami:
- Kto wykonał akcję (administrator)
- Co zostało zrobione (opis akcji)
- Kiedy (czas względny + dokładna data)
- Gdzie (URL)
- Jak (metoda HTTP)
- Szczegóły dodatkowe (IP, parametry)

System automatycznie przechowuje tylko **100 najnowszych logów** - najstarsze są usuwane automatycznie.

## Instalacja (3 kroki)

### Krok 1: Uruchom migrację
```bash
php artisan migrate
```

To utworzy tabelę `admin_logs` w bazie danych.

### Krok 2: Wyczyść cache (opcjonalnie)
```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

### Krok 3: Gotowe!
System jest już aktywny. Middleware automatycznie loguje wszystkie akcje administratorów.

## Jak używać?

### Dostęp do logów:
1. Zaloguj się jako **administrator** (root_admin = 1)
2. W menu bocznym kliknij **ADMIN** (rozwinie się)
3. Kliknij **Admin Logs**
4. Zobaczysz listę wszystkich akcji administratorów

### Filtrowanie logów:

**Panel filtrów na górze strony:**
- **Administrator** - wybierz konkretnego administratora
- **Kategoria** - wybierz typ akcji (serwery, użytkownicy, ustawienia, etc.)
- **Data od** - początek zakresu czasowego
- **Data do** - koniec zakresu czasowego
- Kliknij **Filtruj** aby zastosować
- Kliknij **Wyczyść filtry** aby zresetować

### Przeglądanie szczegółów:

W tabeli każdy log zawiera:
- **#** - ID logu
- **Administrator** - kto wykonał akcję (kliknij aby zobaczyć profil)
- **Kategoria** - typ akcji z ikoną
- **Opis Akcji** - co zostało zrobione
  - Jeśli są dodatkowe szczegóły, zobaczysz przycisk **"Szczegóły"**
  - Kliknij aby zobaczyć pełne informacje (URL, parametry, JSON)
- **IP** - adres IP administratora
- **Metoda** - GET/POST/PATCH/DELETE
- **Czas** - czas względny (np. "2 minuty temu") z pełną datą w tooltip

### Czas względny:

System wyświetla czas w przyjazny sposób:
- "przed chwilą" (mniej niż minutę temu)
- "5 minut temu"
- "2 godziny temu"
- "wczoraj"
- "3 dni temu"
- Dla starszych: pełna data "13.04.2026 15:30"

## Przykładowe Logi

```
#145 | admin_user | 🖥️ Serwery      | Utworzył nowy serwer "MinecraftPL"        | 192.168.1.1 | POST   | 2 minuty temu
#144 | admin_user | 👤 Użytkownicy  | Edytował użytkownika "jan_kowalski"       | 192.168.1.1 | PATCH  | 15 minut temu
#143 | admin_user | ⚙️ Ustawienia   | Zaktualizował ustawienia panelu           | 192.168.1.1 | POST   | godzinę temu
#142 | admin_user | 🗄️ Bazy danych  | Utworzył nowy host bazy danych            | 192.168.1.1 | POST   | 2 godziny temu
#141 | admin_user | 🌐 Lokalizacje  | Edytował lokalizację "EU-West"            | 192.168.1.1 | PATCH  | wczoraj
```

## Kategorie Akcji

System rozpoznaje następujące kategorie:

| Ikona | Kategoria | Przykłady akcji |
|-------|-----------|-----------------|
| 🖥️ | Serwery | Tworzenie, edycja, usuwanie, zawieszanie serwerów |
| 👤 | Użytkownicy | Dodawanie, edycja, usuwanie użytkowników |
| ⚙️ | Ustawienia | Zmiana ustawień panelu |
| 🌐 | Node | Zarządzanie node'ami |
| 🗄️ | Bazy danych | Zarządzanie hostami baz danych |
| 📍 | Lokalizacje | Zarządzanie lokalizacjami |
| 📦 | Nests | Zarządzanie nests |
| 🥚 | Eggs | Zarządzanie eggs |
| ✨ | Mounts | Zarządzanie mounts |
| 🎮 | API | Application API |
| 🛒 | Sklep | Ustawienia sklepu |
| 📦 | GZTEAM | Ustawienia GZTEAM (Discord, etc.) |
| 🎁 | Darmowe Serwery | System darmowych serwerów |
| 🎫 | TicketPro | System ticketów |

## Automatyczne Czyszczenie

System **automatycznie** usuwa najstarsze logi, gdy liczba przekroczy 100:
- Administrator dodaje nowy serwer → nowy log (#101)
- System wykrywa 101 logów
- Automatycznie usuwa najstarszy log (#1)
- Zostaje 100 logów (#2-#101)

**Nie musisz się o to martwić!** Dzieje się to automatycznie w tle.

## Co jest logowane?

### ✅ Logowane akcje:
- Wszystkie akcje w sekcji `/admin/*`
- Tylko gdy użytkownik jest administratorem (root_admin = 1)
- Wszystkie metody: GET, POST, PATCH, PUT, DELETE

### ❌ NIE logowane:
- Akcje zwykłych użytkowników (nie-adminów)
- Przeglądanie strony Admin Logs (zapobieganie pętli)
- API calls (obecnie)

## Bezpieczeństwo

- **Hasła NIE są logowane** - automatycznie wykluczane
- **IP administratora** jest zapisywane (audyt)
- **User Agent** jest zapisywany (identyfikacja przeglądarki)
- Tylko administratorzy mogą przeglądać logi
- Dane wrażliwe są maskowane w szczegółach

## Rozwiązywanie Problemów

### Problem: Nie widzę zakładki "Admin Logs"
**Rozwiązanie:** Upewnij się, że jesteś zalogowany jako administrator (root_admin = 1)

### Problem: Logi nie są zapisywane
**Rozwiązania:**
1. Sprawdź czy migracja została wykonana: `php artisan migrate:status`
2. Sprawdź logi Laravel: `storage/logs/laravel.log`
3. Wyczyść cache: `php artisan config:clear && php artisan route:clear`

### Problem: Błąd 500 na stronie logów
**Rozwiązania:**
1. Sprawdź czy wszystkie pliki zostały utworzone
2. Sprawdź `storage/logs/laravel.log` dla szczegółów
3. Upewnij się że Observer jest zarejestrowany w AppServiceProvider

### Problem: Nie widzę szczegółów logu
**Rozwiązanie:** Niektóre akcje GET mogą nie mieć szczegółów (to normalne)

## Wskazówki

### 💡 Jak znaleźć akcje konkretnego admina?
Użyj filtra "Administrator" na górze strony.

### 💡 Jak sprawdzić co admin robił wczoraj?
Ustaw "Data od" na wczoraj i "Data do" na wczoraj.

### 💡 Jak znaleźć wszystkie zmiany w serwerach?
Wybierz kategorię "Serwery" w filtrze.

### 💡 Jak zobaczyć dokładne parametry akcji?
Kliknij przycisk "Szczegóły" przy logu.

### 💡 Jak sprawdzić IP administratora?
Kolumna "IP" pokazuje adres IP dla każdej akcji.

## Pełna Dokumentacja

Dla zaawansowanych informacji (struktura bazy, API, rozszerzanie) zobacz:
- **docs/ADMIN_LOGS_SYSTEM.md** - Pełna dokumentacja techniczna

## Potrzebujesz Pomocy?

1. Sprawdź pełną dokumentację: `docs/ADMIN_LOGS_SYSTEM.md`
2. Sprawdź logi Laravel: `storage/logs/laravel.log`
3. Skontaktuj się z zespołem GZTEAM

---

**Miłego korzystania z systemu Admin Logs!** 🎉

System został zaprojektowany aby być prosty w użyciu i automatyczny - po instalacji działa sam!