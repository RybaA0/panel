# 🚀 Wings Monitor - Szybka instalacja dla serwera 96.62.223.78

## ⚡ Automatyczna instalacja (ZALECANE)

### Krok 1: Połącz się z serwerem przez SSH

```bash
ssh root@96.62.223.78
# Hasło: 7sj0j4qYeZyl
```

### Krok 2: Przejdź do katalogu panelu

```bash
cd /var/www/pterodactyl
# lub
cd /xampp/htdocs/panel
```

### Krok 3: Przejdź do katalogu wings-monitor

```bash
cd wings-monitor
```

### Krok 4: Uruchom automatyczny skrypt instalacyjny

```bash
chmod +x install.sh
./install.sh
```

Skrypt automatycznie:
- ✅ Zainstaluje Node.js (jeśli nie ma)
- ✅ Zainstaluje PM2
- ✅ Zainstaluje zależności npm
- ✅ Wygeneruje webhook secret
- ✅ Skonfiguruje `.env` z Twoimi danymi
- ✅ Doda konfigurację do Laravel `.env`
- ✅ Wyczyści cache Laravel
- ✅ Uruchomi serwis PM2
- ✅ Skonfiguruje auto-start

**To wszystko! System będzie gotowy do użycia! 🎉**

---

## 📋 Ręczna instalacja (jeśli automatyczna nie zadziała)

### 1. Zainstaluj Node.js (jeśli nie masz)

```bash
# Sprawdź czy masz Node.js
node --version

# Jeśli nie masz, zainstaluj:
curl -fsSL https://deb.nodesource.com/setup_18.x | bash -
apt-get install -y nodejs

# Weryfikacja
node --version  # powinno być v18.x lub nowsze
npm --version   # powinno być v9.x lub nowsze
```

### 2. Zainstaluj PM2

```bash
npm install -g pm2
```

### 3. Zainstaluj zależności projektu

```bash
cd /var/www/pterodactyl/wings-monitor
npm install
```

### 4. Skonfiguruj .env dla Node.js bridge

```bash
cp .env.example .env
nano .env
```

**Wklej tę gotową konfigurację:**

```env
# WebSocket Configuration
WS_PORT=3001
WS_HOST=0.0.0.0

# Wings API Configuration  
WINGS_URL=http://96.62.223.78:8080
WINGS_TOKEN=ptla_JIRjzZ8s1rvInH818tKNngMMoaVkEkvC5pdYZzoxRie

# Panel Webhook Configuration
PANEL_WEBHOOK_URL=http://96.62.223.78/api/webhooks/wings/server-error
PANEL_WEBHOOK_TOKEN=wings_monitor_secret_b4f8d3e2a1c9

# Monitoring Settings
POLL_INTERVAL=3000
LOG_LINES=50
```

**⚠️ WAŻNE:** Token `wings_monitor_secret_b4f8d3e2a1c9` będzie użyty w obu plikach `.env`

Zapisz (Ctrl+O, Enter, Ctrl+X)

### 5. Dodaj konfigurację do Laravel .env

```bash
cd /var/www/pterodactyl
nano .env
```

**Dodaj na końcu pliku:**

```env
# Wings Monitor Webhook
WINGS_MONITOR_WEBHOOK_TOKEN=wings_monitor_secret_b4f8d3e2a1c9
WINGS_MONITOR_ENABLED=true
WINGS_MONITOR_WS_URL=ws://96.62.223.78:3001
```

Zapisz (Ctrl+O, Enter, Ctrl+X)

### 6. Wyczyść cache Laravel

```bash
cd /var/www/pterodactyl
php artisan config:clear
php artisan route:clear
php artisan cache:clear
```

### 7. Uruchom Node.js bridge przez PM2

```bash
cd /var/www/pterodactyl/wings-monitor
pm2 start server.js --name wings-monitor
pm2 save
pm2 startup
```

Skopiuj komendę którą PM2 wyświetli i uruchom ją.

### 8. Otwórz port 3001 w firewall

```bash
# Jeśli używasz ufw
ufw allow 3001/tcp

# Jeśli używasz iptables
iptables -A INPUT -p tcp --dport 3001 -j ACCEPT
iptables-save > /etc/iptables/rules.v4
```

### 9. Sprawdź status

```bash
pm2 status
pm2 logs wings-monitor
```

Powinieneś zobaczyć:
```
🚀 Wings Monitor WebSocket Server
   Listening on: ws://0.0.0.0:3001
   Wings URL: http://96.62.223.78:8080
   Panel Webhook: http://96.62.223.78/api/webhooks/wings/server-error
✅ Server ready!
```

---

## 🧪 Testowanie

### Test 1: Sprawdź czy Node.js działa

```bash
pm2 status
```

Powinno pokazać `wings-monitor` ze statusem `online`.

### Test 2: Sprawdź WebSocket

```bash
curl http://96.62.223.78:3001
```

Jeśli zwróci błąd - to OK (WebSocket nie obsługuje HTTP GET).

### Test 3: Test webhook endpoint

```bash
curl -X POST "http://96.62.223.78/api/webhooks/wings/server-error" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer wings_monitor_secret_b4f8d3e2a1c9" \
  -d '{
    "server_id": "3febe331",
    "level": "error",
    "type": "test",
    "message": "Test webhook",
    "details": {}
  }'
```

Jeśli zwróci `{"message":"Error logged successfully"}` - działa! ✅

### Test 4: Dodaj testowy log

```bash
cd /var/www/pterodactyl
php artisan server:test-log 18 --type=eula_not_accepted
```

### Test 5: Sprawdź w panelu

1. Otwórz: `http://96.62.223.78/server/171ab1eb/activity`
2. Kliknij zakładkę **"Server Log"**
3. Powinieneś zobaczyć testowy błąd EULA! 🎉

---

## 📊 Zarządzanie serwisem

### Sprawdź status
```bash
pm2 status
```

### Zobacz logi (live)
```bash
pm2 logs wings-monitor
```

### Restart serwisu
```bash
pm2 restart wings-monitor
```

### Stop serwisu
```bash
pm2 stop wings-monitor
```

### Start serwisu
```bash
pm2 start wings-monitor
```

### Usuń serwis
```bash
pm2 delete wings-monitor
pm2 save
```

---

## 🐛 Rozwiązywanie problemów

### Problem: PM2 pokazuje status "errored"

```bash
# Zobacz szczegóły błędu
pm2 logs wings-monitor --err

# Restart
pm2 restart wings-monitor

# Jeśli dalej nie działa, sprawdź .env
cd /var/www/pterodactyl/wings-monitor
cat .env
```

### Problem: "ECONNREFUSED" w logach

To znaczy że Wings API nie odpowiada. Sprawdź:

```bash
# Czy Wings działa?
systemctl status wings

# Czy port 8080 jest otwarty?
curl http://96.62.223.78:8080/api/system
```

### Problem: "Webhook secret mismatch"

Sekrety w obu `.env` muszą być identyczne!

```bash
# Sprawdź Node.js .env
cat /var/www/pterodactyl/wings-monitor/.env | grep WEBHOOK

# Sprawdź Laravel .env  
cat /var/www/pterodactyl/.env | grep WINGS_MONITOR

# Muszą być takie same!
```

### Problem: Port 3001 zajęty

```bash
# Sprawdź co używa portu
lsof -i :3001

# Zabij proces jeśli trzeba
kill -9 <PID>

# Lub zmień port w .env na inny (np. 3002)
```

---

## ✅ Checklist

- [ ] Node.js v18+ zainstalowany
- [ ] PM2 zainstalowany globalnie
- [ ] `npm install` wykonane w `wings-monitor/`
- [ ] `.env` skonfigurowany w `wings-monitor/`
- [ ] `.env` zaktualizowany w głównym katalogu panelu
- [ ] Laravel cache wyczyszczony
- [ ] PM2 serwis uruchomiony i pokazuje "online"
- [ ] Port 3001 otwarty w firewall
- [ ] Webhook endpoint odpowiada (test curl)
- [ ] Testowy log pojawia się w panelu

**Jeśli wszystko zaznaczone - system działa! 🚀**

---

## 📞 Potrzebujesz pomocy?

1. Sprawdź logi PM2: `pm2 logs wings-monitor`
2. Sprawdź logi Laravel: `tail -f /var/www/pterodactyl/storage/logs/laravel.log`
3. Sprawdź dokumentację: [`WINGS_MONITOR_INSTALLATION.md`](../docs/WINGS_MONITOR_INSTALLATION.md)

---

**Konfiguracja dla Twojego serwera:**
- 🌐 IP: 96.62.223.78
- 🔑 API Key: ptla_JIRjzZ8s1rvInH818tKNngMMoaVkEkvC5pdYZzoxRie
- 🔐 Webhook Token: wings_monitor_secret_b4f8d3e2a1c9
- 📡 WebSocket Port: 3001
- 🐦 Wings Port: 8080