# Architektura Nawigacji Serwera w Lewym Pasku Bocznym

## Przegląd

Dokument ten opisuje architekturę przeniesienia nawigacji serwera z górnego paska SubNavigation do lewego paska bocznego (NavigationBar), z dynamicznym przełączaniem między zakładkami dashboardu a zakładkami serwera.

## Obecna Architektura

### NavigationBar (Lewy Pasek Boczny)
- Lokalizacja: `resources/scripts/components/NavigationBar.tsx`
- Wyświetla zakładki dashboardu:
  - Dashboard (Home)
  - Shop (z podmenu)
  - Admin Panel
  - Free Servers
  - Account
  - Tickets
  - Logout

### SubNavigation (Górny Pasek)
- Lokalizacja: `resources/scripts/components/elements/SubNavigation.tsx`
- Używany w: `resources/scripts/routers/ServerRouter.tsx`
- Wyświetla zakładki serwera:
  - Console
  - Files
  - Databases
  - Schedules
  - Users
  - Backups
  - Network
  - Startup
  - Plugins
  - Settings
  - Activity

## Nowa Architektura

### Diagram Struktury

```mermaid
graph TD
    A[App.tsx] --> B[NavbarProvider]
    B --> C[NavigationBar.tsx]
    B --> D[ServerRouter.tsx]
    
    C --> E{isServerPage?}
    E -->|Tak| F[Zakładki Serwera]
    E -->|Nie| G[Zakładki Dashboardu]
    
    F --> H[Console Icon]
    F --> I[Files Icon]
    F --> J[Databases Icon]
    F --> K[... inne zakładki]
    F --> L[Separator]
    F --> M[Tickets]
    F --> N[Logout]
    
    G --> O[Dashboard]
    G --> P[Shop]
    G --> Q[Admin]
    G --> R[Free Servers]
    G --> S[Account]
    G --> T[Tickets]
    G --> U[Logout]
    
    D --> V[Usuń SubNavigation]
    D --> W[ServerContext]
    W --> B
```

### Diagram Przepływu Danych

```mermaid
sequenceDiagram
    participant User
    participant ServerRouter
    participant NavbarContext
    participant NavigationBar
    
    User->>ServerRouter: Wchodzi na stronę serwera
    ServerRouter->>NavbarContext: setServerContext(serverId, serverName)
    NavbarContext->>NavigationBar: Aktualizacja kontekstu
    NavigationBar->>NavigationBar: Renderuje zakładki serwera
    
    User->>NavigationBar: Klika Dashboard
    NavigationBar->>NavbarContext: clearServerContext()
    NavbarContext->>NavigationBar: Aktualizacja kontekstu
    NavigationBar->>NavigationBar: Renderuje zakładki dashboardu
```

## Zmiany w Komponentach

### 1. NavbarContext (Rozszerzenie)

**Plik:** `resources/scripts/context/NavbarContext.tsx`

**Nowe właściwości:**
```typescript
interface NavbarContextType {
    isCollapsed: boolean;
    setIsCollapsed: (val: boolean) => void;
    isMobileOpen: boolean;
    setIsMobileOpen: (val: boolean) => void;
    isMobile: boolean;
    // NOWE:
    serverContext: ServerContextData | null;
    setServerContext: (data: ServerContextData | null) => void;
}

interface ServerContextData {
    serverId: string;
    serverUuid: string;
    serverName?: string;
}
```

**Funkcjonalność:**
- Przechowuje informacje o aktualnie wybranym serwerze
- Umożliwia wykrywanie czy użytkownik jest na stronie serwera
- Dostarcza dane serwera do renderowania zakładek

### 2. NavigationBar (Główne Zmiany)

**Plik:** `resources/scripts/components/NavigationBar.tsx`

**Nowe funkcjonalności:**

#### A. Mapowanie Ikon dla Zakładek Serwera
```typescript
import {
    faTerminal,      // Console
    faFolder,        // Files
    faDatabase,      // Databases
    faClock,         // Schedules
    faUsers,         // Users
    faArchive,       // Backups
    faNetworkWired,  // Network
    faRocket,        // Startup
    faPuzzlePiece,   // Plugins
    faCog,           // Settings
    faHistory,       // Activity
} from '@fortawesome/free-solid-svg-icons';

const serverIconMap = {
    'Console': faTerminal,
    'Files': faFolder,
    'Databases': faDatabase,
    'Schedules': faClock,
    'Users': faUsers,
    'Backups': faArchive,
    'Network': faNetworkWired,
    'Startup': faRocket,
    'Plugins': faPuzzlePiece,
    'Settings': faCog,
    'Activity': faHistory,
};
```

#### B. Warunkowe Renderowanie
```typescript
const { serverContext } = useNavbar();
const isServerPage = !!serverContext;

// W komponencie:
{isServerPage ? (
    <ServerNavigationLinks />
) : (
    <DashboardNavigationLinks />
)}
```

#### C. Komponent Zakładek Serwera
```typescript
const ServerNavigationLinks = () => {
    const { serverContext, isMobile, setIsMobileOpen } = useNavbar();
    const match = useRouteMatch<{ id: string }>();
    
    return (
        <>
            {/* Przycisk powrotu do dashboardu */}
            <NavLink to="/" exact onClick={() => isMobile && setIsMobileOpen(false)}>
                <FontAwesomeIcon icon={faArrowLeft} className={showLabels ? 'mr-3' : ''} />
                {showLabels && <span>Back to Dashboard</span>}
            </NavLink>
            
            {/* Zakładki serwera z routes.ts */}
            {routes.server
                .filter(route => !!route.name)
                .map(route => (
                    <Can key={route.path} action={route.permission} matchAny>
                        <Tooltip content={route.name} disabled={showLabels} placement="right">
                            <NavLink 
                                to={`/server/${serverContext.serverId}${route.path}`}
                                exact={route.exact}
                                onClick={() => isMobile && setIsMobileOpen(false)}
                            >
                                <FontAwesomeIcon 
                                    icon={serverIconMap[route.name]} 
                                    className={showLabels ? 'mr-3' : ''} 
                                />
                                {showLabels && <span>{route.name}</span>}
                            </NavLink>
                        </Tooltip>
                    </Can>
                ))
            }
            
            {/* Separator */}
            <div style={{ 
                borderTop: '1px solid rgba(255,255,255,0.08)', 
                margin: '16px 0' 
            }} />
            
            {/* Tickets i Logout pozostają */}
            <Tooltip content="Tickets" disabled={showLabels} placement="right">
                <NavLink to="/tickets">
                    <FontAwesomeIcon icon={faTicketAlt} className={showLabels ? 'mr-3' : ''} />
                    {showLabels && <span>Tickets</span>}
                </NavLink>
            </Tooltip>
            
            <Tooltip content="Logout" disabled={showLabels} placement="right">
                <button onClick={onTriggerLogout} className="logout-button">
                    <FontAwesomeIcon icon={faSignOutAlt} className={showLabels ? 'mr-3' : ''} />
                    {showLabels && <span>Logout</span>}
                </button>
            </Tooltip>
        </>
    );
};
```

### 3. ServerRouter (Uproszczenie)

**Plik:** `resources/scripts/routers/ServerRouter.tsx`

**Zmiany:**
1. Usunięcie importu SubNavigation
2. Usunięcie renderowania SubNavigation (linie 83-109)
3. Dodanie aktualizacji kontekstu serwera

```typescript
import { useNavbar } from '@/context/NavbarContext';

export default () => {
    const { setServerContext } = useNavbar();
    const id = ServerContext.useStoreState(state => state.server.data?.id);
    const uuid = ServerContext.useStoreState(state => state.server.data?.uuid);
    const name = ServerContext.useStoreState(state => state.server.data?.name);
    
    useEffect(() => {
        if (id && uuid) {
            setServerContext({
                serverId: id,
                serverUuid: uuid,
                serverName: name,
            });
        }
        
        return () => {
            setServerContext(null);
        };
    }, [id, uuid, name]);
    
    return (
        <React.Fragment key="server-router">
            <NavigationBar />
            <div style={{ marginLeft, transition: 'margin-left 0.3s' }}>
                {/* SubNavigation USUNIĘTE */}
                
                {/* Reszta komponentu bez zmian */}
                <InstallListener />
                <TransferListener />
                <WebsocketHandler />
                {/* ... */}
            </div>
        </React.Fragment>
    );
};
```

## Specyfikacja Wizualna

### Tryb Desktop - Expanded

```
┌─────────────────────────┐
│ Logo          [Collapse]│
├─────────────────────────┤
│                         │
│ ZAKŁADKI SERWERA:       │
│                         │
│ ← Back to Dashboard     │
│ 🖥️  Console             │
│ 📁  Files               │
│ 🗄️  Databases           │
│ 🕐  Schedules           │
│ 👥  Users               │
│ 📦  Backups             │
│ 🌐  Network             │
│ 🚀  Startup             │
│ 🧩  Plugins             │
│ ⚙️  Settings            │
│ 📊  Activity            │
│ ─────────────────────── │
│ 🎫  Tickets             │
│ 🚪  Logout              │
└─────────────────────────┘
```

### Tryb Desktop - Collapsed

```
┌───┐
│[=]│
├───┤
│   │
│ ← │ (tooltip: Back to Dashboard)
│ 🖥️ │ (tooltip: Console)
│ 📁 │ (tooltip: Files)
│ 🗄️ │ (tooltip: Databases)
│ 🕐 │ (tooltip: Schedules)
│ 👥 │ (tooltip: Users)
│ 📦 │ (tooltip: Backups)
│ 🌐 │ (tooltip: Network)
│ 🚀 │ (tooltip: Startup)
│ 🧩 │ (tooltip: Plugins)
│ ⚙️ │ (tooltip: Settings)
│ 📊 │ (tooltip: Activity)
│ ─ │
│ 🎫 │ (tooltip: Tickets)
│ 🚪 │ (tooltip: Logout)
└───┘
```

### Tryb Mobile

```
[≡] <- Hamburger (otwiera overlay)

Po kliknięciu:
┌─────────────────────────┐
│ Logo              [✕]   │
├─────────────────────────┤
│ ← Back to Dashboard     │
│ 🖥️  Console             │
│ 📁  Files               │
│ 🗄️  Databases           │
│ 🕐  Schedules           │
│ 👥  Users               │
│ 📦  Backups             │
│ 🌐  Network             │
│ 🚀  Startup             │
│ 🧩  Plugins             │
│ ⚙️  Settings            │
│ 📊  Activity            │
│ ─────────────────────── │
│ 🎫  Tickets             │
│ 🚪  Logout              │
└─────────────────────────┘
```

## Style i Animacje

### Separator
```typescript
const Separator = styled.div`
    ${tw`my-4`};
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 0 1px 0 0 rgba(255, 255, 255, 0.02);
`;
```

### Przycisk Powrotu
```typescript
const BackButton = styled(NavLink)`
    ${tw`flex items-center w-full py-4 px-6 cursor-pointer transition-all duration-150`};
    color: #9ca3af;
    border-left: 3px solid transparent;
    
    &:hover {
        color: #ffffff;
        background: rgba(59, 130, 246, 0.1);
        border-left-color: #3b82f6;
    }
`;
```

### Animacja Przejścia
```css
.navigation-fade-enter {
    opacity: 0;
    transform: translateX(-10px);
}

.navigation-fade-enter-active {
    opacity: 1;
    transform: translateX(0);
    transition: opacity 200ms, transform 200ms;
}

.navigation-fade-exit {
    opacity: 1;
    transform: translateX(0);
}

.navigation-fade-exit-active {
    opacity: 0;
    transform: translateX(-10px);
    transition: opacity 200ms, transform 200ms;
}
```

## Zarządzanie Uprawnieniami

Zakładki serwera będą używać komponentu `Can` do sprawdzania uprawnień:

```typescript
{routes.server
    .filter(route => !!route.name)
    .map(route => (
        route.permission ? (
            <Can key={route.path} action={route.permission} matchAny>
                <ServerNavLink route={route} />
            </Can>
        ) : (
            <ServerNavLink key={route.path} route={route} />
        )
    ))
}
```

## Internacjonalizacja (i18n)

Zakładki będą używać tłumaczeń:

```typescript
import { useTranslation } from 'react-i18next';

const { t } = useTranslation('strings');

// Użycie:
{showLabels && <span>{t(route.name.toLowerCase())}</span>}
```

## Testy

### Przypadki Testowe

1. **Przełączanie kontekstu**
   - Wejście na stronę serwera → zakładki serwera widoczne
   - Wyjście ze strony serwera → zakładki dashboardu widoczne

2. **Uprawnienia**
   - Zakładki niedostępne dla użytkownika są ukryte
   - Admin widzi wszystkie zakładki

3. **Responsywność**
   - Desktop expanded: pełne etykiety
   - Desktop collapsed: tylko ikony + tooltips
   - Mobile: overlay z pełnymi etykietami

4. **Nawigacja**
   - Kliknięcie zakładki → przejście do odpowiedniej strony
   - Aktywna zakładka → odpowiednie podświetlenie
   - Back to Dashboard → powrót do strony głównej

## Pliki do Modyfikacji

### Utworzenie/Modyfikacja
1. ✏️ `resources/scripts/context/NavbarContext.tsx` - rozszerzenie o serverContext
2. ✏️ `resources/scripts/components/NavigationBar.tsx` - główne zmiany
3. ✏️ `resources/scripts/routers/ServerRouter.tsx` - usunięcie SubNavigation
4. 📝 `docs/SERVER_NAVIGATION_ARCHITECTURE.md` - ten dokument

### Do Testowania
1. `resources/scripts/components/server/*` - wszystkie komponenty serwera
2. `resources/scripts/routers/DashboardRouter.tsx` - nawigacja dashboardu
3. `resources/scripts/components/elements/SubNavigation.tsx` - można usunąć jeśli nieużywane

## Migracja Krok po Kroku

1. ✅ Utworzenie dokumentacji architektury
2. ⏳ Rozszerzenie NavbarContext
3. ⏳ Dodanie mapowania ikon
4. ⏳ Implementacja warunkowego renderowania w NavigationBar
5. ⏳ Utworzenie komponentu ServerNavigationLinks
6. ⏳ Modyfikacja ServerRouter
7. ⏳ Usunięcie SubNavigation z ServerRouter
8. ⏳ Dodanie stylów i animacji
9. ⏳ Testy funkcjonalności
10. ⏳ Testy responsywności
11. ⏳ Weryfikacja uprawnień
12. ⏳ Finalna weryfikacja UX

## Potencjalne Problemy i Rozwiązania

### Problem 1: Konflikty routingu
**Rozwiązanie:** Użycie `useRouteMatch` do budowania ścieżek relatywnych

### Problem 2: Stan kontekstu po odświeżeniu strony
**Rozwiązanie:** Automatyczna detekcja na podstawie URL w ServerRouter

### Problem 3: Wydajność przy wielu zakładkach
**Rozwiązanie:** Memoizacja komponentów zakładek z `React.memo`

### Problem 4: Tooltips w trybie mobile
**Rozwiązanie:** Wyłączenie tooltipów na urządzeniach mobilnych

## Podsumowanie

Ta architektura zapewnia:
- ✅ Czytelny i intuicyjny interfejs
- ✅ Spójne doświadczenie użytkownika
- ✅ Łatwe zarządzanie kontekstem nawigacji
- ✅ Pełną responsywność
- ✅ Zachowanie istniejącej funkcjonalności
- ✅ Łatwość w rozbudowie i utrzymaniu