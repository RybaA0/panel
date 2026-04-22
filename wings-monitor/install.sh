#!/bin/bash

# ============================================================================
# Wings Monitor - Automatyczny skrypt instalacyjny
# ============================================================================

set -e

# Kolory
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Konfiguracja (automatyczna dla Twojego serwera)
SERVER_IP="96.62.223.78"
WINGS_API_KEY="ptla_JIRjzZ8s1rvInH818tKNngMMoaVkEkvC5pdYZzoxRie"
WEBHOOK_SECRET="wings_monitor_secret_b4f8d3e2a1c9"
WS_PORT="3001"
WINGS_PORT="8080"
POLL_INTERVAL="3000"

# ============================================================================
# Funkcje pomocnicze
# ============================================================================

print_header() {
    echo -e "${BLUE}"
    echo "============================================================================"
    echo "  $1"
    echo "============================================================================"
    echo -e "${NC}"
}

print_success() {
    echo -e "${GREEN}✅ $1${NC}"
}

print_error() {
    echo -e "${RED}❌ $1${NC}"
}

print_warning() {
    echo -e "${YELLOW}⚠️  $1${NC}"
}

print_info() {
    echo -e "${BLUE}ℹ️  $1${NC}"
}

check_root() {
    if [[ $EUID -ne 0 ]]; then
       print_error "Ten skrypt musi być uruchomiony jako root!"
       echo "Użyj: sudo ./install.sh"
       exit 1
    fi
}

# ============================================================================
# Główny proces instalacji
# ============================================================================

print_header "Wings Monitor - Automatyczna instalacja"

echo "Konfiguracja dla serwera:"
echo "  • IP: $SERVER_IP"
echo "  • Wings Port: $WINGS_PORT"
echo "  • WebSocket Port: $WS_PORT"
echo ""
read -p "Czy kontynuować? (y/n): " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]; then
    print_warning "Instalacja anulowana"
    exit 1
fi

# Krok 1: Sprawdzenie Node.js
print_header "Krok 1/10: Sprawdzanie Node.js"

if command -v node &> /dev/null; then
    NODE_VERSION=$(node --version)
    print_success "Node.js jest zainstalowany: $NODE_VERSION"
else
    print_warning "Node.js nie jest zainstalowany. Instaluję..."
    
    curl -fsSL https://deb.nodesource.com/setup_18.x | bash -
    apt-get install -y nodejs
    
    if command -v node &> /dev/null; then
        print_success "Node.js zainstalowany: $(node --version)"
    else
        print_error "Nie udało się zainstalować Node.js"
        exit 1
    fi
fi

# Krok 2: Sprawdzenie npm
print_header "Krok 2/10: Sprawdzanie npm"

if command -v npm &> /dev/null; then
    NPM_VERSION=$(npm --version)
    print_success "npm jest zainstalowany: $NPM_VERSION"
else
    print_error "npm nie jest zainstalowany. Spróbuj ręcznej instalacji."
    exit 1
fi

# Krok 3: Instalacja PM2
print_header "Krok 3/10: Instalacja PM2"

if command -v pm2 &> /dev/null; then
    print_success "PM2 jest już zainstalowany"
else
    print_info "Instaluję PM2..."
    npm install -g pm2
    print_success "PM2 zainstalowany"
fi

# Krok 4: Instalacja zależności projektu
print_header "Krok 4/10: Instalacja zależności projektu"

print_info "Instaluję pakiety npm..."
npm install
print_success "Zależności zainstalowane"

# Krok 5: Tworzenie pliku .env
print_header "Krok 5/10: Konfiguracja .env dla Node.js bridge"

cat > .env << EOF
# WebSocket Configuration
WS_PORT=$WS_PORT
WS_HOST=0.0.0.0

# Wings API Configuration
WINGS_URL=http://$SERVER_IP:$WINGS_PORT
WINGS_TOKEN=$WINGS_API_KEY

# Panel Webhook Configuration
PANEL_WEBHOOK_URL=http://$SERVER_IP/api/webhooks/wings/server-error
PANEL_WEBHOOK_TOKEN=$WEBHOOK_SECRET

# Monitoring Settings
POLL_INTERVAL=$POLL_INTERVAL
LOG_LINES=50
EOF

print_success ".env utworzony"

# Krok 6: Aktualizacja Laravel .env
print_header "Krok 6/10: Aktualizacja Laravel .env"

# Znajdź katalog panelu
PANEL_DIR=""
if [ -d "/var/www/pterodactyl" ]; then
    PANEL_DIR="/var/www/pterodactyl"
elif [ -d "/xampp/htdocs/panel" ]; then
    PANEL_DIR="/xampp/htdocs/panel"
else
    print_warning "Nie znaleziono katalogu panelu. Podaj ścieżkę ręcznie:"
    read -p "Ścieżka do panelu: " PANEL_DIR
fi

if [ ! -f "$PANEL_DIR/.env" ]; then
    print_error "Nie znaleziono pliku .env w $PANEL_DIR"
    exit 1
fi

# Sprawdź czy konfiguracja już istnieje
if grep -q "WINGS_MONITOR_WEBHOOK_TOKEN" "$PANEL_DIR/.env"; then
    print_warning "Konfiguracja Wings Monitor już istnieje w .env"
    read -p "Czy nadpisać? (y/n): " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        sed -i '/WINGS_MONITOR_/d' "$PANEL_DIR/.env"
    fi
fi

# Dodaj konfigurację
cat >> "$PANEL_DIR/.env" << EOF

# Wings Monitor Webhook
WINGS_MONITOR_WEBHOOK_TOKEN=$WEBHOOK_SECRET
WINGS_MONITOR_ENABLED=true
WINGS_MONITOR_WS_URL=ws://$SERVER_IP:$WS_PORT
EOF

print_success "Laravel .env zaktualizowany"

# Krok 7: Czyszczenie cache Laravel
print_header "Krok 7/10: Czyszczenie cache Laravel"

cd "$PANEL_DIR"
php artisan config:clear
php artisan route:clear
php artisan cache:clear
print_success "Cache Laravel wyczyszczony"

# Krok 8: Konfiguracja firewall
print_header "Krok 8/10: Konfiguracja firewall"

if command -v ufw &> /dev/null; then
    print_info "Otwieranie portu $WS_PORT w ufw..."
    ufw allow $WS_PORT/tcp
    print_success "Port $WS_PORT otwarty w ufw"
elif command -v iptables &> /dev/null; then
    print_info "Otwieranie portu $WS_PORT w iptables..."
    iptables -A INPUT -p tcp --dport $WS_PORT -j ACCEPT
    if [ -f /etc/iptables/rules.v4 ]; then
        iptables-save > /etc/iptables/rules.v4
    fi
    print_success "Port $WS_PORT otwarty w iptables"
else
    print_warning "Firewall nie wykryty. Otwórz port $WS_PORT ręcznie."
fi

# Krok 9: Uruchomienie PM2
print_header "Krok 9/10: Uruchomienie serwisu PM2"

cd "$PANEL_DIR/wings-monitor"

# Zatrzymaj jeśli już działa
if pm2 list | grep -q "wings-monitor"; then
    print_info "Zatrzymuję istniejący serwis..."
    pm2 delete wings-monitor
fi

# Uruchom
print_info "Uruchamiam Wings Monitor..."
pm2 start server.js --name wings-monitor
pm2 save

print_success "Serwis uruchomiony"

# Krok 10: Konfiguracja auto-start
print_header "Krok 10/10: Konfiguracja auto-start"

pm2 startup systemd -u root --hp /root

print_success "Auto-start skonfigurowany"

# ============================================================================
# Podsumowanie
# ============================================================================

print_header "✅ Instalacja zakończona pomyślnie!"

echo ""
echo "📊 Status serwisu:"
pm2 status

echo ""
echo -e "${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo -e "${GREEN}  Wings Monitor jest gotowy do użycia! 🎉${NC}"
echo -e "${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo ""
echo "📍 Konfiguracja:"
echo "   • WebSocket URL: ws://$SERVER_IP:$WS_PORT"
echo "   • Wings API: http://$SERVER_IP:$WINGS_PORT"
echo "   • Panel URL: http://$SERVER_IP"
echo ""
echo "🧪 Przetestuj system:"
echo "   1. Otwórz: http://$SERVER_IP/server/171ab1eb/activity"
echo "   2. Kliknij zakładkę 'Server Log'"
echo "   3. Dodaj testowy log:"
echo "      cd $PANEL_DIR"
echo "      php artisan server:test-log 18 --type=eula_not_accepted"
echo ""
echo "📊 Zarządzanie:"
echo "   • Status:  pm2 status"
echo "   • Logi:    pm2 logs wings-monitor"
echo "   • Restart: pm2 restart wings-monitor"
echo "   • Stop:    pm2 stop wings-monitor"
echo ""
echo "📚 Dokumentacja:"
echo "   • Szybki start: $PANEL_DIR/wings-monitor/QUICK_SETUP.md"
echo "   • Pełna dok:    $PANEL_DIR/docs/WINGS_MONITOR_INSTALLATION.md"
echo ""
print_success "Wszystko gotowe! 🚀"