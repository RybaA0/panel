# GZTEAM Discord - Powiadomienia o Rejestracji

## Opis

System powiadomień Discord automatycznie wysyła wiadomości na serwer Discord po każdej nowej rejestracji użytkownika w panelu Pterodactyl. System obsługuje dwa tryby: **Discord Bot API** oraz **Discord Webhook**.

## Funkcjonalności

- ✅ Automatyczne powiadomienia o nowych rejestracjach użytkowników
- ✅ Dwa tryby działania: Bot API i Webhook
- ✅ Szczegółowe informacje o użytkowniku w powiadomieniu
- ✅ Funkcja testowania połączenia przed zapisaniem
- ✅ Bezpieczne przechowywanie tokenów (szyfrowanie)
- ✅ Graceful degradation (rejestracja działa nawet przy błędzie Discord)
- ✅ Szczegółowe logowanie błędów

## Informacje w Powiadomieniu

Każde powiadomienie zawiera:

- 👤 **Username** - Nazwa użytkownika
- 📧 **Email** - Adres email
- 👨 **Imię i Nazwisko** - Pełne dane użytkownika
- 🆔 **UUID** - Unikalny identyfikator użytkownika
- 🌐 **Adres IP** - IP z jakiego nastąpiła rejestracja
- 🗣️ **Język** - Wybrany język interfejsu
- 🔗 **Polecony przez** - Informacje o afiliancie (jeśli dotyczy)
- 📅 **Data Rejestracji** - Timestamp rejestracji
- **User ID** - ID użytkownika w bazie danych

## Konfiguracja

### Panel Administracyjny

1. Przejdź do: **Admin Panel → Settings → GZTEAM**
2. Włącz powiadomienia Discord
3. Wybierz typ powiadomień (Bot lub Webhook)
4. Skonfiguruj odpowiednie dane dostępowe
5. Kliknij "Testuj Połączenie" aby sprawdzić konfigurację
6. Zapisz ustawienia

### Opcja 1: Discord Webhook (Prostsze)

**Zalety:**
- Łatwiejsza konfiguracja
- Nie wymaga tworzenia aplikacji Discord
- Idealne dla podstawowych potrzeb

**Jak utworzyć Webhook:**

1. Otwórz Discord i przejdź do ustawień serwera
2. Wybierz **Integracje** → **Webhooki**
3. Kliknij **Nowy Webhook**
4. Wybierz kanał docelowy
5. Skopiuj URL webhooka
6. Wklej URL w panelu GZTEAM

**Format URL:** `https://discord.com/api/webhooks/{webhook_id}/{webhook_token}`

### Opcja 2: Discord Bot API (Zaawansowane)

**Zalety:**
- Większa kontrola nad botem
- Możliwość dodania awatara i nazwy bota
- Lepsze dla zaawansowanych integracji

**Jak utworzyć bota:**

1. Przejdź do [Discord Developer Portal](https://discord.com/developers/applications)
2. Kliknij **New Application**
3. Nadaj nazwę aplikacji (np. "Panel Notifications")
4. Przejdź do sekcji **Bot**
5. Kliknij **Add Bot**
6. W sekcji **Token** kliknij **Copy** aby skopiować token
7. Włącz uprawnienia:
   - ✅ Send Messages
   - ✅ Embed Links

**Jak dodać bota do serwera:**

1. W Developer Portal przejdź do **OAuth2** → **URL Generator**
2. Zaznacz scope: **bot**
3. Zaznacz uprawnienia:
   - Send Messages
   - Embed Links
4. Skopiuj wygenerowany URL
5. Otwórz URL w przeglądarce i dodaj bota do serwera

**Jak uzyskać Channel ID:**

1. W Discord włącz **Tryb deweloperski**:
   - Ustawienia → Zaawansowane → Tryb deweloperski
2. Kliknij prawym przyciskiem na kanał
3. Wybierz **Kopiuj ID**
4. Wklej ID w panelu GZTEAM

## Testowanie

### Test Połączenia

Panel GZTEAM zawiera funkcję testowania połączenia:

1. Wprowadź dane konfiguracyjne
2. Kliknij **Testuj Połączenie**
3. System wyśle testową wiadomość na Discord
4. Sprawdź czy wiadomość dotarła

**Testowa wiadomość zawiera:**
- ✅ Status: "Połączenie działa poprawnie"
- ⏰ Timestamp testu
- 📊 Informacje o panelu

## Rozwiązywanie Problemów

### Webhook nie działa

**Problem:** Webhook URL jest nieprawidłowy
- **Rozwiązanie:** Upewnij się, że URL zaczyna się od `https://discord.com/api/webhooks/`

**Problem:** 404 Not Found
- **Rozwiązanie:** Webhook został usunięty lub URL jest niepoprawny. Utwórz nowy webhook.

**Problem:** 401 Unauthorized
- **Rozwiązanie:** Token webhooka wygasł. Utwórz nowy webhook.

### Bot API nie działa

**Problem:** 401 Unauthorized
- **Rozwiązanie:** Token bota jest nieprawidłowy. Skopiuj nowy token z Developer Portal.

**Problem:** 403 Forbidden
- **Rozwiązanie:** Bot nie ma uprawnień do kanału. Sprawdź uprawnienia bota na serwerze.

**Problem:** 404 Not Found
- **Rozwiązanie:** Channel ID jest nieprawidłowy lub bot nie ma dostępu do kanału.

**Problem:** 429 Rate Limited
- **Rozwiązanie:** Zbyt wiele requestów. Poczekaj chwilę i spróbuj ponownie.

### Logi

Wszystkie błędy Discord są logowane w:
```
storage/logs/laravel.log
```

Szukaj wpisów zawierających:
- `Discord notification failed`
- `Discord Bot API request failed`
- `Discord Webhook request failed`

## Bezpieczeństwo

### Przechowywanie Danych

- **Bot Token:** Szyfrowany w bazie danych (Laravel encryption)
- **Webhook URL:** Przechowywany w bazie jako plain text
- **Channel ID:** Przechowywany w bazie jako plain text

### Najlepsze Praktyki

1. **Nie udostępniaj tokena bota** - Traktuj go jak hasło
2. **Regeneruj token** jeśli podejrzewasz wyciek
3. **Ogranicz uprawnienia bota** tylko do niezbędnych
4. **Używaj dedykowanego kanału** dla powiadomień
5. **Regularnie sprawdzaj logi** pod kątem błędów

## Graceful Degradation

System został zaprojektowany tak, aby:

- ✅ Rejestracja użytkownika **zawsze się powiedzie**
- ✅ Błędy Discord **nie blokują rejestracji**
- ✅ Błędy są **logowane** do dalszej analizy
- ✅ Użytkownik **nie widzi** błędów Discord

Jeśli Discord jest niedostępny, użytkownik zostanie poprawnie zarejestrowany, a błąd będzie widoczny tylko w logach.

## API Endpoints

### Admin Panel

```
GET  /admin/gzteam           - Panel konfiguracji
POST /admin/gzteam           - Zapisz ustawienia
POST /admin/gzteam/test      - Testuj połączenie
```

### Discord API

**Bot API:**
```
POST https://discord.com/api/v10/channels/{channel_id}/messages
Authorization: Bot {bot_token}
Content-Type: application/json
```

**Webhook:**
```
POST https://discord.com/api/webhooks/{webhook_id}/{webhook_token}
Content-Type: application/json
```

## Struktura Kodu

```
app/
├── Services/
│   └── Discord/
│       └── DiscordNotificationService.php    # Główna logika
├── Http/
│   └── Controllers/
│       ├── Admin/
│       │   └── GzteamController.php          # Panel admina
│       └── Auth/
│           └── RegisterController.php         # Integracja z rejestracją
resources/
└── views/
    └── admin/
        └── settings/
            └── gzteam.blade.php               # Interfejs UI
routes/
└── admin.php                                   # Trasy admin
```

## Wsparcie

W razie problemów:

1. Sprawdź logi: `storage/logs/laravel.log`
2. Użyj funkcji "Testuj Połączenie" w panelu
3. Sprawdź uprawnienia bota/webhooka
4. Zweryfikuj poprawność tokenów i ID

## Changelog

### v1.0.0 (2026-04-04)
- ✨ Pierwsza wersja systemu powiadomień Discord
- ✨ Obsługa Bot API i Webhook
- ✨ Funkcja testowania połączenia
- ✨ Szczegółowe informacje o rejestracji
- ✨ Informacje o afiliantach
- ✨ Szyfrowanie tokenów
- ✨ Graceful degradation