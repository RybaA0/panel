# 🚀 Wings Monitor - Instalacja Real-Time Monitoring

## 📋 Spis treści

1. [Wymagania](#wymagania)
2. [Architektura systemu](#architektura-systemu)
3. [Instalacja Node.js bridge](#instalacja-nodejs-bridge)
4. [Konfiguracja Laravel webhook](#konfiguracja-laravel-webhook)
5. [Konfiguracja Wings](#konfiguracja-wings)
6. [Uruchamianie systemu](#uruchamianie-systemu)
7. [Testowanie](#testowanie)
8. [Troubleshooting](#troubleshooting)

---

## 📦 Wymagania

### Serwer z Node.js Bridge

- **Node.js**: v16.x lub nowszy
- **npm**: v7.x lub nowszy
- **Port**: 3001 (domyślnie) - musi być dostępny
- **Pamięć**: Minimum 256MB RAM

### Panel Pterodactyl

- **PHP**: 8.1+
- **Laravel**: v10.x
- **Application API Key**: Wymagany do komunikacji z Wings

### Wings Server

- **API dostęp**: Endpoint `/api/servers/:uuid/logs` musi być dostępny
- **Port**: 8080 (domyślnie Wings)

---

## 🏗️ Architektura systemu

```
┌─────────────────┐
│  Panel Frontend │  
│   (WebSocket)   │ ←─── Logi w czasie rzeczywistym
└────────┬────────┘
         │ WS: ws://IP:3001
         ↓
┌─────────────────┐
│  Node.js Bridge │  ←─── Middleware
│   (server.js)   │       - Odbiera logi z Wings
└────────┬────────┘       - Analizuje błędy
         │                - Wysyła do panelu
         │ HTTP GET (co 2s)
         ↓
┌─────────────────┐
│   Wings API     │  ←─── Źródło logów
│ /api/servers/   │       GET /logs endpoint
└────────┬────────┘
         │
         ↓
    Server Logs
```

**Przepływ danych:**
1. Frontend łączy się z Node.js przez WebSocket
2. Node.js odpytuje Wings API co 2 sekundy o logi
3. Node.js analizuje logi pod kątem błędów (EULA, OOM, Crash, itp.)
4. Wykryte błędy są wysyłane do Laravel webhook
5. Laravel zapisuje błędy do `server_logs` table
6. Frontend pokazuje błędy w zakładce "Server Log"

---

## 🔧 Instalacja Node.js Bridge

### Krok 1: Kopiowanie plików

```bash
# W głównym katalogu panelu masz już folder wings-monitor/
cd /twoja/sciezka/panel/wings-monitor
```

Struktura powinna wyglądać tak:
```
wings-monitor/
├── package.json        # Zależności Node.js
├── server.js          # Główny serwer WebSocket
└── .env.example       # Przykładowa konfiguracja
```

### Krok 2: Instalacja zależności

```bash
npm install
```

To zainstaluje:
- `ws` - WebSocket server
- `axios` - HTTP client do Wings API
- `dotenv` - Zarządzanie zmiennymi środowiskowymi

### Krok 3: Konfiguracja środowiska

```bash
cp .env.example .env
nano .env
```

**Edytuj `.env`:**

```env
# WebSocket Configuration
WS_PORT=3001
WS_HOST=0.0.0.0

# Wings API Configuration
WINGS_URL=http://89.144.32.89:8080
WINGS_API_KEY=ptla_TWOJ_APPLICATION_API_KEY

# Panel Webhook Configuration  
PANEL_WEBHOOK_URL=http://89.144.32.89/webhooks/wings-monitor
WEBHOOK_SECRET=WYGENERUJ_LOSOWY_CIAG_ZNAKOW

# Polling Configuration
POLL_INTERVAL=2000
LOG_RETENTION_LINES=100

# Security
ALLOWED_ORIGINS=http://89.144.32.89,https://89.144.32.89
```

**⚠️ WAŻNE - Uzyskanie Application API Key:**

1. Zaloguj się do panelu administratora: `http://89.144.32.89/admin`
2. Przejdź do: **Application API** → **Create New**
3. Nazwa: `Wings Monitor Bridge`
4. Uprawnienia:
   - ✅ `Servers` → **Read**
   - ✅ `Nodes` → **Read**
5. Skopiuj wygenerowany klucz (zaczyna się od `ptla_`)
6. Wklej do `WINGS_API_KEY` w `.env`

**🔐 Generowanie WEBHOOK_SECRET:**

```bash
# Linux/Mac
openssl rand -base64 32

# Windows (PowerShell)
[Convert]::ToBase64String((1..32|%{Get-Random -Maximum 256}))

# Lub po prostu użyj:
wings_monitor_secret_$(date +%s)_$(shuf -i 1000-9999 -n 1)
```

### Krok 4: Testowanie konfiguracji

```bash
node server.js
```

Powinieneś zobaczyć:
```
🚀 Wings Monitor WebSocket Server
================================
WebSocket Server: ws://0.0.0.0:3001
Wings API: http://89.144.32.89:8080
Panel Webhook: http://89.144.32.89/webhooks/wings-monitor
Poll Interval: 2000ms
================================
✅ Server started successfully
```

**Zatrzymaj serwer (Ctrl+C)** - uruchomimy go później jako usługę.

---

## ⚙️ Konfiguracja Laravel Webhook

### Krok 1: Dodanie WEBHOOK_SECRET do .env panelu

```bash
cd /twoja/sciezka/panel
nano .env
```

Dodaj na końcu:
```env
# Wings Monitor Webhook
WINGS_MONITOR_WEBHOOK_SECRET=TEN_SAM_SECRET_CO_W_NODEJS_ENV
```

**⚠️ WAŻNE:** Ten secret MUSI być identyczny jak w Node.js `.env`!

### Krok 2: Czyszczenie cache Laravel

```bash
php artisan config:clear
php artisan route:clear
php artisan cache:clear
```

### Krok 3: Weryfikacja endpointu

```bash
# Test endpointu
curl -X POST http://89.144.32.89/webhooks/wings-monitor \
  -H "Content-Type: application/json" \
  -H "X-Webhook-Secret: TWOJ_SECRET" \
  -d '{
    "server_uuid": "test-uuid",
    "type": "test",
    "level": "info",
    "message": "Test webhook"
  }'
```

Jeśli działa, powinieneś dostać:
```json
{"success": true, "message": "Log recorded successfully"}
```

---

## 🔧 Konfiguracja Wings

Wings **NIE wymaga** żadnych zmian konfiguracyjnych! Node.js bridge używa standardowego API Wings.

### Weryfikacja dostępu do Wings API

```bash
# Test dostępu do Wings API
curl -X GET "http://89.144.32.89:8080/api/servers/3febe331-9f04-461c-8499-1c17f8151e5c/logs" \
  -H "Authorization: Bearer ptla_TWOJ_API_KEY" \
  -H "Accept: application/json"
```

Jeśli działa, zobaczysz logi serwera w JSON.

---

## 🚀 Uruchamianie systemu

### Opcja 1: Uruchomienie manualne (do testów)

```bash
cd /twoja/sciezka/panel/wings-monitor
node server.js
```

**Zalety:** Proste, widać logi na żywo  
**Wady:** Zatrzymuje się po zamknięciu terminala

### Opcja 2: PM2 (Zalecane dla produkcji)

```bash
# Instalacja PM2 globalnie
npm install -g pm2

# Uruchomienie
cd /twoja/sciezka/panel/wings-monitor
pm2 start server.js --name "wings-monitor"

# Auto-restart po reboot serwera
pm2 startup
pm2 save

# Sprawdzanie statusu
pm2 status
pm2 logs wings-monitor

# Restart
pm2 restart wings-monitor

# Stop
pm2 stop wings-monitor
```

### Opcja 3: systemd (Linux)

Utwórz service file:
```bash
sudo nano /etc/systemd/system/wings-monitor.service
```

```ini
[Unit]
Description=Wings Monitor WebSocket Bridge
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/twoja/sciezka/panel/wings-monitor
ExecStart=/usr/bin/node server.js
Restart=always
RestartSec=10
StandardOutput=syslog
StandardError=syslog
SyslogIdentifier=wings-monitor
Environment=NODE_ENV=production

[Install]
WantedBy=multi-user.target
```

```bash
# Uruchomienie
sudo systemctl daemon-reload
sudo systemctl enable wings-monitor
sudo systemctl start wings-monitor

# Status
sudo systemctl status wings-monitor

# Logi
sudo journalctl -u wings-monitor -f
```

---

## 🧪 Testowanie

### Test 1: Połączenie WebSocket z frontendu

1. Otwórz panel: `http://89.144.32.89/server/171ab1eb/activity`
2. Otwórz DevTools (F12) → Console
3. Powinny pojawiać się logi WebSocket:
```
WebSocket connected to ws://89.144.32.89:3001
Received logs update...
```

### Test 2: Wykrywanie błędów

```bash
# Utwórz testowy log (w Laravel)
php artisan server:test-log 18 --type=eula_not_accepted

# Sprawdź w Node.js logs
pm2 logs wings-monitor
# Powinieneś zobaczyć:
# ⚠️ EULA Error detected on server 3febe331-...
# ✅ Error reported to webhook
```

### Test 3: Frontend real-time update

1. Otwórz zakładkę "Server Log" w panelu
2. Uruchom: `php artisan server:test-log 18 --type=out_of_memory`
3. Log powinien pojawić się automatycznie (bez odświeżania!)

### Test 4: Symulacja crashu serwera

W konsoli Wings (jeśli masz dostęp):
```bash
# Symuluj błąd Java
echo "Error: Could not find or load main class" > /tmp/test.log

# Lub użyj komendy:
php artisan server:test-log 18 --type=java_version_mismatch
```

---

## 🐛 Troubleshooting

### Problem: WebSocket nie łączy się

**Symptom:** Frontend pokazuje "Connecting..." bez końca

**Rozwiązanie:**
```bash
# 1. Sprawdź czy Node.js działa
pm2 status wings-monitor
# lub
sudo systemctl status wings-monitor

# 2. Sprawdź port
sudo netstat -tulpn | grep 3001

# 3. Sprawdź firewall
sudo ufw allow 3001/tcp

# 4. Sprawdź logi
pm2 logs wings-monitor
```

### Problem: "Authentication failed" w Wings API

**Symptom:** Node.js logi pokazują `401 Unauthorized`

**Rozwiązanie:**
```bash
# 1. Sprawdź API Key w .env
cat wings-monitor/.env | grep WINGS_API_KEY

# 2. Zweryfikuj klucz w panelu
# Admin → Application API → Sprawdź czy klucz istnieje

# 3. Test ręczny
curl -H "Authorization: Bearer ptla_TWOJ_KEY" \
  http://89.144.32.89:8080/api/system
```

### Problem: Webhook 403 Forbidden

**Symptom:** `Webhook secret mismatch`

**Rozwiązanie:**
```bash
# 1. Porównaj sekrety
echo "Node.js:"
cat wings-monitor/.env | grep WEBHOOK_SECRET

echo "Laravel:"
cat .env | grep WINGS_MONITOR_WEBHOOK_SECRET

# 2. Muszą być identyczne! Jeśli nie:
nano wings-monitor/.env  # Popraw
pm2 restart wings-monitor
```

### Problem: Brak logów w bazie danych

**Symptom:** Frontend pokazuje "No server logs yet"

**Rozwiązanie:**
```bash
# 1. Sprawdź tabelę server_logs
php artisan tinker --execute="
  echo \Pterodactyl\Models\ServerLog::count() . ' logs in DB';
"

# 2. Sprawdź logi Node.js
pm2 logs wings-monitor --lines 50

# 3. Test ręczny webhooka
curl -X POST http://89.144.32.89/webhooks/wings-monitor \
  -H "Content-Type: application/json" \
  -H "X-Webhook-Secret: TWOJ_SECRET" \
  -d '{
    "server_uuid": "3febe331-9f04-461c-8499-1c17f8151e5c",
    "type": "test",
    "level": "warning",
    "message": "Manual test"
  }'
```

### Problem: Wysokie zużycie CPU

**Symptom:** Node.js używa dużo procesora

**Rozwiązanie:**
```bash
# 1. Zwiększ POLL_INTERVAL w .env
nano wings-monitor/.env
# Zmień POLL_INTERVAL=2000 na 5000 (5 sekund)

# 2. Restart
pm2 restart wings-monitor
```

### Problem: CORS errors

**Symptom:** `CORS policy: No 'Access-Control-Allow-Origin' header`

**Rozwiązanie:**
```bash
# Sprawdź ALLOWED_ORIGINS w .env
nano wings-monitor/.env

# Dodaj wszystkie domeny panelu:
ALLOWED_ORIGINS=http://89.144.32.89,https://89.144.32.89,http://localhost:3000
```

---

## 📊 Monitorowanie produkcyjne

### PM2 Dashboard

```bash
# Zainstaluj PM2 monitoring
pm2 install pm2-logrotate

# Konfiguracja
pm2 set pm2-logrotate:max_size 10M
pm2 set pm2-logrotate:retain 7
```

### Logi systemowe

```bash
# Ostatnie 100 linii
pm2 logs wings-monitor --lines 100

# Live tail
pm2 logs wings-monitor --lines 0

# Tylko błędy
pm2 logs wings-monitor --err
```

### Metryki

```bash
# CPU i RAM
pm2 monit

# Szczegóły
pm2 show wings-monitor
```

---

## 🔄 Aktualizacja systemu

```bash
# 1. Zatrzymaj serwis
pm2 stop wings-monitor

# 2. Backup konfiguracji
cp wings-monitor/.env wings-monitor/.env.backup

# 3. Aktualizuj pliki (git pull lub kopiowanie)
git pull origin main

# 4. Reinstaluj zależności
cd wings-monitor
npm install

# 5. Restart
pm2 restart wings-monitor
pm2 save
```

---

## 📝 Najlepsze praktyki

### Bezpieczeństwo

1. **NIGDY** nie commituj `.env` do Git
2. Używaj silnych `WEBHOOK_SECRET` (min 32 znaki)
3. Ogranicz `ALLOWED_ORIGINS` tylko do zaufanych domen
4. Regularnie rotuj API keys

### Wydajność

1. Dopasuj `POLL_INTERVAL` do obciążenia (2-5 sekund)
2. Ogranicz `LOG_RETENTION_LINES` (50-200 linii)
3. Używaj PM2 dla auto-restart
4. Monitoruj zużycie zasobów

### Backup

1. Regularnie backupuj `.env`
2. Eksportuj konfigurację PM2: `pm2 save`
3. Dokumentuj zmiany w konfiguracji

---

## 📞 Wsparcie

Jeśli napotkasz problemy:

1. Sprawdź [DEBUG_SERVER_LOGS.md](DEBUG_SERVER_LOGS.md)
2. Sprawdź logi: `pm2 logs wings-monitor`
3. Przejrzyj sekcję Troubleshooting powyżej

---

## ✅ Checklist instalacji

- [ ] Node.js v16+ zainstalowany
- [ ] Folder `wings-monitor/` utworzony
- [ ] `npm install` wykonane
- [ ] `.env` skonfigurowany z prawidłowym API key
- [ ] `WEBHOOK_SECRET` identyczny w obu `.env`
- [ ] Laravel cache wyczyszczony
- [ ] PM2 zainstalowany i skonfigurowany
- [ ] Wings API dostępne i odpowiada
- [ ] Webhook endpoint działa (test curl)
- [ ] WebSocket łączy się z frontendu
- [ ] Testy błędów przechodzą pomyślnie
- [ ] PM2 auto-start skonfigurowany
- [ ] Firewall zezwala na port 3001

**Gratulacje! 🎉 Wings Monitor jest gotowy do użycia!**