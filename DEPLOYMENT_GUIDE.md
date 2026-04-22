# 🚀 Przewodnik wdrożenia - Co uruchomić i gdzie?

## 📍 Ważne: Wszystko instaluje się NA SERWERZE Z PANELEM!

**⚠️ UWAGA:** Wings NIE wymaga żadnych zmian! Całość instaluje się tylko na serwerze gdzie masz panel Pterodactyl.

---

## 🏗️ Architektura systemu

```
┌─────────────────────────────────────────────────────────────┐
│  SERWER Z PANELEM (96.62.223.78)                           │
│                                                              │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   Laravel    │  │  Node.js WS  │  │   Frontend   │     │
│  │   Panel      │←→│   Bridge     │←→│   (React)    │     │
│  │  (Backend)   │  │  (Monitor)   │  │              │     │
│  └──────┬───────┘  └──────┬───────┘  └──────────────┘     │
│         │                  │                                 │
│         │                  │ HTTP GET                        │
│         │                  ↓                                 │
│         │          ┌──────────────┐                         │
│         └─────────→│  Wings API   │ (Port 8080)            │
│                    │  (Lokalnie)  │                         │
│                    └──────────────┘                         │
└─────────────────────────────────────────────────────────────┘
```

---

## 📦 Co instalujemy NA SERWERZE Z PANELEM (96.62.223.78):

### 1️⃣ Panel Laravel (już masz)
- ✅ Już zainstalowany
- ✅ Nowe pliki już dodane (backend, modele, kontrolery)
- 🔧 **Wymagane:** Tylko uruchomić migrację i wyczyścić cache

### 2️⃣ Node.js WebSocket Bridge (NOWY)
- 📍 Instalacja: **NA SERWERZE Z PANELEM** (96.62.223.78)
- 📂 Lokalizacja: `/var/www/pterodactyl/wings-monitor/`
- 🎯 Cel: Monitoruje Wings API i wykrywa błędy
- 🔌 Port: 3001

### 3️⃣ Frontend React (już masz)
- ✅ Już zainstalowany
- ✅ Nowe komponenty już dodane
- 🔧 **Wymagane:** Tylko przebudować: `npm run build`

---

## 🎯 INSTALACJA KROK PO KROKU

### 📍 Wszystko wykonujesz NA SERWERZE Z PANELEM!

```bash
# Połącz się z serwerem gdzie masz panel
ssh root@96.62.223.78
# Hasło: 7sj0j4qYeZyl
```

---

### KROK 1: Przejdź do katalogu panelu

```bash
# Znajdź gdzie masz zainstalowany panel, prawdopodobnie:
cd /var/www/pterodactyl
# lub
cd /xampp/htdocs/panel
# lub
cd /var/www/html/pterodactyl

# Sprawdź czy jesteś w dobrym miejscu (powinien być artisan)
ls -la artisan
```

---

### KROK 2: Uruchom migrację bazy danych

```bash
# To utworzy tabelę server_logs
php artisan migrate

# Powinieneś zobaczyć:
# ✓ 2026_04_05_110849_create_server_logs_table.php
```

---

### KROK 3: Wyczyść cache Laravel

```bash
php artisan config:clear
php artisan route:clear
php artisan cache:clear
php artisan view:clear
```

---

### KROK 4: Przebuduj frontend

```bash
npm run build

# To przebuduje React komponenty (hamburger menu, Server Log)
# Może potrwać 2-5 minut
```

---

### KROK 5: Zainstaluj Node.js Bridge (Wings Monitor)

**Opcja A: Automatyczna instalacja (ZALECANE)**

```bash
# Przejdź do katalogu wings-monitor
cd wings-monitor

# Uruchom skrypt instalacyjny
chmod +x install.sh
./install.sh

# Skrypt automatycznie:
# - Zainstaluje Node.js (jeśli nie ma)
# - Zainstaluje PM2
# - Zainstaluje zależności npm
# - Skonfiguruje .env z Twoimi danymi
# - Doda konfigurację do Laravel .env
# - Wyczyści cache
# - Uruchomi serwis PM2
# - Skonfiguruje auto-start

# Po zakończeniu zobaczysz:
# ✅ Wings Monitor jest gotowy do użycia! 🎉
```

**Opcja B: Ręczna instalacja**

Jeśli automatyczna nie zadziała, zobacz: `wings-monitor/QUICK_SETUP.md`

---

### KROK 6: Sprawdź status

```bash
# Sprawdź czy Wings Monitor działa
pm2 status

# Powinieneś zobaczyć:
# ┌─────┬────────────────┬─────────┬─────────┐
# │ id  │ name           │ status  │ restart │
# ├─────┼────────────────┼─────────┼─────────┤
# │ 0   │ wings-monitor  │ online  │ 0       │
# └─────┴────────────────┴─────────┴─────────┘

# Zobacz logi (na żywo)
pm2 logs wings-monitor
```

---

### KROK 7: Test systemu

```bash
# Dodaj testowy błąd dla serwera ID 18
php artisan server:test-log 18 --type=eula_not_accepted

# Otwórz w przeglądarce:
# http://96.62.223.78/server/171ab1eb/activity

# Kliknij zakładkę "Server Log"
# Powinieneś zobaczyć błąd EULA! ✅
```

---

## ❓ A co z Wings?

### Wings NIE wymaga ŻADNYCH zmian! 🎉

Wings działa normalnie i wystawia swoje API na porcie 8080. Node.js Bridge tylko **czyta** dane z Wings API - nie modyfikuje nic!

**Wings robi co zawsze robił:**
- Zarządza serwerami
- Wystawia API na porcie 8080
- Generuje logi serwerów

**Node.js Bridge tylko:**
- Odpytuje Wings API (GET request)
- Czyta logi
- Wykrywa błędy
- Wysyła błędy do panelu

**Nie trzeba:**
❌ Instalować nic na Wings  
❌ Modyfikować konfiguracji Wings  
❌ Restartować Wings  
❌ Otwierać dodatkowych portów na Wings  

---

## 🖥️ Podsumowanie: Co i gdzie?

| Komponent | Gdzie instalować? | Port | Status |
|-----------|------------------|------|--------|
| **Laravel Panel** | Serwer z panelem (96.62.223.78) | 80/443 | ✅ Już jest |
| **Node.js Bridge** | Serwer z panelem (96.62.223.78) | 3001 | 🆕 Do zainstalowania |
| **React Frontend** | Serwer z panelem (96.62.223.78) | - | ✅ Już jest (rebuild) |
| **Wings** | Może być ten sam lub inny serwer | 8080 | ✅ Bez zmian! |

---

## 🔧 Porty do otwarcia w firewall

**NA SERWERZE Z PANELEM (96.62.223.78):**

```bash
# Otwórz port 3001 (WebSocket)
ufw allow 3001/tcp

# Sprawdź
ufw status
```

**NA WINGS:** 
❌ Nic nie trzeba - port 8080 już jest otwarty dla panelu

---

## 📍 Struktura katalogów NA SERWERZE Z PANELEM

```
/var/www/pterodactyl/              ← Główny katalog panelu
├── app/                           ← Backend Laravel
│   ├── Models/ServerLog.php       (nowy)
│   ├── Http/Controllers/...       (nowe kontrolery)
│   └── ...
├── database/migrations/           
│   └── 2026_04_05_...server_logs  (nowa migracja)
├── resources/scripts/             ← Frontend React
│   └── components/server/activity/
│       ├── ServerActivityContainer.tsx  (nowy)
│       ├── ServerLogContainer.tsx       (nowy)
│       └── ...
├── wings-monitor/                 ← Node.js Bridge (NOWY FOLDER)
│   ├── server.js
│   ├── package.json
│   ├── .env
│   ├── install.sh
│   └── README.md
├── docs/                          ← Dokumentacja
│   ├── SERVER_LOG_README.md
│   ├── WINGS_MONITOR_INSTALLATION.md
│   └── ...
├── .env                           ← Konfiguracja Laravel (dodać Wings Monitor)
└── artisan
```

---

## ✅ Checklist instalacji

### Na serwerze z panelem (96.62.223.78):

- [ ] Połączyłem się przez SSH
- [ ] Przeszedłem do katalogu panelu
- [ ] Uruchomiłem migrację: `php artisan migrate`
- [ ] Wyczyściłem cache Laravel
- [ ] Przebudowałem frontend: `npm run build`
- [ ] Przeszedłem do `wings-monitor/`
- [ ] Uruchomiłem `./install.sh`
- [ ] PM2 pokazuje status "online"
- [ ] Port 3001 otwarty w firewall
- [ ] Testowy log pojawia się w panelu

### Na Wings:

- [ ] Nic! Wings działa bez zmian! ✅

---

## 🚨 Troubleshooting

### Problem: "pm2: command not found"

```bash
# Zainstaluj PM2
npm install -g pm2
```

### Problem: "node: command not found"

```bash
# Zainstaluj Node.js
curl -fsSL https://deb.nodesource.com/setup_18.x | bash -
apt-get install -y nodejs
```

### Problem: Port 3001 zajęty

```bash
# Sprawdź co używa portu
netstat -tulpn | grep 3001

# Zabij proces lub zmień port w .env
```

### Problem: Wings Monitor nie łączy się z Wings

```bash
# Sprawdź czy Wings działa
systemctl status wings

# Sprawdź Wings API (z serwera panelu)
curl http://96.62.223.78:8080/api/system
```

---

## 📞 Pytania?

**Dokumentacja:**
- `wings-monitor/QUICK_SETUP.md` - Ręczna instalacja
- `docs/WINGS_MONITOR_INSTALLATION.md` - Pełna dokumentacja
- `docs/SERVER_LOG_README.md` - Przewodnik użytkownika

**Sprawdź logi:**
```bash
# Node.js Bridge
pm2 logs wings-monitor

# Laravel
tail -f storage/logs/laravel.log
```

---

## 🎉 Podsumowanie

**Instalujesz WSZYSTKO na serwerze z panelem (96.62.223.78):**
1. ✅ Migracja bazy danych
2. ✅ Rebuild frontendu
3. ✅ Node.js Bridge (wings-monitor)
4. ✅ Cache clear

**Wings NIE wymaga ŻADNYCH zmian!** 🎊

Po instalacji system automatycznie:
- Monitoruje Wings API
- Wykrywa błędy serwerów
- Wyświetla je w czasie rzeczywistym w zakładce "Server Log"

**Gotowe! 🚀**