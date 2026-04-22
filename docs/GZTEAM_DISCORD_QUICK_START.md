# GZTEAM Discord - Szybki Start

## 🚀 Szybka Instalacja

System powiadomień Discord dla rejestracji użytkowników jest już zainstalowany i gotowy do użycia!

## ⚡ Konfiguracja w 3 Krokach

### Krok 1: Utwórz Webhook Discord (Najprostsze)

1. Otwórz Discord → Ustawienia Serwera → Integracje → Webhooki
2. Kliknij "Nowy Webhook"
3. Wybierz kanał dla powiadomień
4. Skopiuj URL webhooka

### Krok 2: Skonfiguruj Panel

1. Zaloguj się do panelu admina
2. Przejdź do: **Admin → Settings → GZTEAM**
3. Włącz powiadomienia Discord
4. Wybierz "Discord Webhook"
5. Wklej URL webhooka

### Krok 3: Testuj i Zapisz

1. Kliknij "Testuj Połączenie"
2. Sprawdź czy wiadomość dotarła na Discord
3. Kliknij "Zapisz Ustawienia"

## ✅ Gotowe!

Teraz przy każdej nowej rejestracji otrzymasz automatyczne powiadomienie na Discord z danymi użytkownika:

```
🎉 Nowa Rejestracja Użytkownika

👤 Username: jan_kowalski
📧 Email: jan@example.com
👨 Imię i Nazwisko: Jan Kowalski
🆔 UUID: 550e8400-e29b-41d4...
🌐 Adres IP: 192.168.1.100
🗣️ Język: Polski (pl)
📅 Data Rejestracji: 2026-04-04 01:52:00

User ID: #1234
```

## 🔧 Opcja Zaawansowana: Bot Discord

Jeśli chcesz użyć bota zamiast webhooka:

1. Utwórz aplikację w [Discord Developer Portal](https://discord.com/developers/applications)
2. Dodaj bota i skopiuj token
3. Zaproś bota na serwer (uprawnienia: Send Messages, Embed Links)
4. Skopiuj ID kanału (włącz tryb deweloperski w Discord)
5. W panelu wybierz "Discord Bot API" i wprowadź dane

## 📚 Pełna Dokumentacja

Zobacz szczegółową dokumentację: [GZTEAM_DISCORD_NOTIFICATIONS.md](GZTEAM_DISCORD_NOTIFICATIONS.md)

## 🆘 Pomoc

**Problem:** Wiadomość nie dochodzi
- Sprawdź URL/token
- Użyj "Testuj Połączenie"
- Sprawdź logi: `storage/logs/laravel.log`

**Problem:** 401/403 błąd
- Zregeneruj webhook/token
- Sprawdź uprawnienia bota

## 📋 Pliki Systemu

```
✅ app/Services/Discord/DiscordNotificationService.php
✅ app/Http/Controllers/Admin/GzteamController.php
✅ resources/views/admin/settings/gzteam.blade.php
✅ routes/admin.php (trasy /admin/gzteam)
✅ app/Http/Controllers/Auth/RegisterController.php (integracja)
```

## 🎉 Funkcje

- ✅ Automatyczne powiadomienia o rejestracji
- ✅ Bot API lub Webhook (do wyboru)
- ✅ Szczegółowe dane użytkownika
- ✅ Informacje o afiliantach
- ✅ Test połączenia przed zapisem
- ✅ Bezpieczne przechowywanie tokenów
- ✅ Nie blokuje rejestracji przy błędach
- ✅ Szczegółowe logowanie

## 🔒 Bezpieczeństwo

- Bot token jest **szyfrowany** w bazie danych
- Błędy Discord **nie blokują rejestracji**
- Wszystkie błędy są **logowane**
- Dane są **walidowane** przed wysłaniem

---

**Potrzebujesz pomocy?** Sprawdź pełną dokumentację lub logi systemowe!