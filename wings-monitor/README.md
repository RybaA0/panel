# 🚀 Wings Monitor - Real-Time Server Log Monitoring

System monitorowania błędów serwerów w czasie rzeczywistym dla Pterodactyl Panel.

## 📋 Co to jest?

Wings Monitor to rozszerzenie panelu Pterodactyl, które:

✅ **Automatycznie wykrywa błędy serwera** - EULA, OOM, Crash, Java errors, itp.  
✅ **Monitoruje w czasie rzeczywistym** - Błędy pojawiają się natychmiast w panelu  
✅ **Dwujęzyczne** - Polski i angielski  
✅ **Hamburger menu** - Zakładki: Activity, Console Log, Server Log  
✅ **WebSocket** - Żadnego odświeżania strony  

## 🏗️ Architektura

```
Frontend (React) ←→ WebSocket ←→ Node.js Bridge ←→ Wings API
                                      ↓
                              Panel Webhook ←→ Database (server_logs)
```

## 🚀 Szybki start

### Dla serwera 96.62.223.78 (Twoja konfiguracja)

```bash
# 1. SSH do serwera
ssh root@96.62.223.78

# 2. Przejdź do wings-monitor
cd /var/www/pterodactyl/wings-monitor
# lub
cd /xampp/htdocs/panel/wings-monitor

# 3. Uruchom automatyczną instalację
chmod +x install.sh
./install.sh

# Gotowe! 🎉
```

System automatycznie:
- Zainstaluje Node.js i PM2
- Skonfiguruje wszystkie pliki
- Otworzy porty w firewall
- Uruchomi serwis

### Testowanie

```bash
# Dodaj testowy błąd
php artisan server:test-log 18 --type=eula_not_accepted

# Otwórz w przeglądarce
http://96.62.223.78/server/171ab1eb/activity
```

Kliknij zakładkę **"Server Log"** - błąd powinien być widoczny! ✅

## 📚 Dokumentacja

### Dla użytkowników

- **[QUICK_SETUP.md](QUICK_SETUP.md)** - Szybka instalacja krok po kroku (370 linii)
- **[../docs/SERVER_LOG_README.md](../docs/SERVER_LOG_README.md)** - Pełny przewodnik użytkownika
- **[../docs/SERVER_LOG_LIMITATIONS.md](../docs/SERVER_LOG_LIMITATIONS.md)** - Ograniczenia systemu

### Dla administratorów

- **[../docs/WINGS_MONITOR_INSTALLATION.md](../docs/WINGS_MONITOR_INSTALLATION.md)** - Szczegółowa instalacja (627 linii)
- **[../docs/DEBUG_SERVER_LOGS.md](../docs/DEBUG_SERVER_LOGS.md)** - Debugging i troubleshooting

## 🔧 Zarządzanie

### Sprawdzanie statusu

```bash
pm2 status
```

### Logi (live)

```bash
pm2 logs wings-monitor
```

### Restart

```bash
pm2 restart wings-monitor
```

### Stop/Start

```bash
pm2 stop wings-monitor
pm2 start wings-monitor
```

## 📊 Wykrywane błędy

System automatycznie wykrywa:

| Typ błędu | Opis PL | Opis EN |
|-----------|---------|---------|
| `eula_not_accepted` | EULA nie zaakceptowana | EULA not accepted |
| `out_of_memory` | Brak pamięci RAM | Out of memory |
| `server_crash` | Crash serwera | Server crashed |
| `java_version_mismatch` | Nieprawidłowa wersja Java | Java version mismatch |
| `port_already_in_use` | Port już używany | Port already in use |
| `missing_files` | Brakujące pliki | Missing files |
| `permission_denied` | Brak uprawnień | Permission denied |
| `wings_connection_error` | Błąd połączenia z Wings | Wings connection error |
| `wings_network_error` | Błąd sieci Wings | Wings network error |

## 🌐 Konfiguracja dla Twojego serwera

### Panel Laravel

Plik: `/var/www/pterodactyl/.env`

```env
WINGS_MONITOR_WEBHOOK_TOKEN=wings_monitor_secret_b4f8d3e2a1c9
WINGS_MONITOR_ENABLED=true
WINGS_MONITOR_WS_URL=ws://96.62.223.78:3001
```

### Node.js Bridge

Plik: `/var/www/pterodactyl/wings-monitor/.env`

```env
WS_PORT=3001
WS_HOST=0.0.0.0
WINGS_URL=http://96.62.223.78:8080
WINGS_TOKEN=ptla_JIRjzZ8s1rvInH818tKNngMMoaVkEkvC5pdYZzoxRie
PANEL_WEBHOOK_URL=http://96.62.223.78/api/webhooks/wings/server-error
PANEL_WEBHOOK_TOKEN=wings_monitor_secret_b4f8d3e2a1c9
POLL_INTERVAL=3000
LOG_LINES=50
```

## 🔐 Bezpieczeństwo

⚠️ **WAŻNE:**

1. Token `PANEL_WEBHOOK_TOKEN` musi być identyczny w obu plikach `.env`
2. Nigdy nie commituj `.env` do Git
3. Używaj silnych tokenów (min 32 znaki)
4. Ogranicz `ALLOWED_ORIGINS` do zaufanych domen

## 🐛 Troubleshooting

### WebSocket nie łączy się

```bash
# Sprawdź status
pm2 status

# Sprawdź port
netstat -tulpn | grep 3001

# Sprawdź firewall
ufw status
```

### "401 Unauthorized" w logach

```bash
# Porównaj tokeny - muszą być identyczne!
cat wings-monitor/.env | grep WEBHOOK
cat .env | grep WINGS_MONITOR_WEBHOOK
```

### Wysokie zużycie CPU

```bash
# Zwiększ POLL_INTERVAL
nano wings-monitor/.env
# Zmień na: POLL_INTERVAL=5000

pm2 restart wings-monitor
```

Więcej w: [WINGS_MONITOR_INSTALLATION.md](../docs/WINGS_MONITOR_INSTALLATION.md#troubleshooting)

## 📦 Struktura projektu

```
wings-monitor/
├── server.js           # Główny serwer WebSocket
├── package.json        # Zależności Node.js
├── .env                # Konfiguracja (NIE COMMITOWAĆ!)
├── .env.example        # Przykładowa konfiguracja
├── install.sh          # Automatyczny skrypt instalacyjny
├── README.md           # Ten plik
└── QUICK_SETUP.md      # Szybka instalacja
```

## 🔄 Aktualizacja

```bash
cd /var/www/pterodactyl/wings-monitor

# Zatrzymaj
pm2 stop wings-monitor

# Backup
cp .env .env.backup

# Aktualizuj pliki (git pull lub kopiowanie)
git pull

# Reinstaluj zależności
npm install

# Restart
pm2 restart wings-monitor
pm2 save
```

## 🤝 Wsparcie

### Sprawdź najpierw

1. ✅ PM2 status: `pm2 status wings-monitor`
2. ✅ Logi Node.js: `pm2 logs wings-monitor`
3. ✅ Logi Laravel: `tail -f storage/logs/laravel.log`
4. ✅ Porty: `netstat -tulpn | grep 3001`

### Dokumentacja

- [Troubleshooting](../docs/WINGS_MONITOR_INSTALLATION.md#troubleshooting)
- [Debug Guide](../docs/DEBUG_SERVER_LOGS.md)
- [Limitations](../docs/SERVER_LOG_LIMITATIONS.md)

## 📝 Licencja

Część projektu Pterodactyl Panel.

## ✨ Features

### Obecne

✅ Real-time monitoring przez WebSocket  
✅ Automatyczne wykrywanie błędów  
✅ Hamburger menu z 3 zakładkami  
✅ Dwujęzyczność (PL/EN)  
✅ Filtrowanie po typie i poziomie  
✅ Anti-spam (deduplikacja)  
✅ PM2 auto-restart  
✅ Automatyczna instalacja  

### Planowane

🔜 Email notifications dla critical errors  
🔜 Discord webhooks integration  
🔜 Metryki wydajności  
🔜 Dashboard administratora  
🔜 Export logów do CSV  

## 🎯 Wymagania

- **Node.js**: v16.x+ (auto-instalowane przez `install.sh`)
- **PM2**: Globalnie (auto-instalowane)
- **PHP**: 8.1+
- **Laravel**: v10.x
- **Wings**: Standardowa instalacja Pterodactyl

## 💡 Tips

### Dla lepszej wydajności

1. Dostosuj `POLL_INTERVAL` (3-5 sekund optymalnie)
2. Ogranicz `LOG_LINES` (50-100 linii)
3. Używaj PM2 z `--max-memory-restart 200M`

### Dla bezpieczeństwa

1. Regularnie rotuj tokeny
2. Monitoruj logi pod kątem nieautoryzowanych prób
3. Używaj HTTPS w produkcji

### Dla debugowania

```bash
# Włącz verbose logging
export NODE_ENV=development
pm2 restart wings-monitor

# Zobacz szczegółowe logi
pm2 logs wings-monitor --lines 100
```

---

## 🎉 Gotowe!

System Wings Monitor jest teraz skonfigurowany i działa!

**Co dalej?**

1. Otwórz panel: `http://96.62.223.78/server/171ab1eb/activity`
2. Kliknij zakładkę **"Server Log"**
3. Zobacz błędy w czasie rzeczywistym! 🚀

**Potrzebujesz pomocy?**

→ [QUICK_SETUP.md](QUICK_SETUP.md) - Szybki start  
→ [WINGS_MONITOR_INSTALLATION.md](../docs/WINGS_MONITOR_INSTALLATION.md) - Pełna dokumentacja  
→ [DEBUG_SERVER_LOGS.md](../docs/DEBUG_SERVER_LOGS.md) - Troubleshooting  

**Miłego użytkowania! 🎊**