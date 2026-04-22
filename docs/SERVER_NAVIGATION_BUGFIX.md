# Naprawa Błędu "Too Many Attempts"

## Problem

Po implementacji nawigacji serwera w lewym pasku, aplikacja zgłaszała błąd:
```
Error: Too Many Attempts.
```

## Przyczyna

Błąd był spowodowany nieskończoną pętlą re-renderowania w komponencie ServerRouter.tsx. Problem wynikał z nieprawidłowych dependencies w useEffect:

```typescript
// BŁĘDNY KOD - powodował nieskończoną pętlę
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
}, [id, uuid, name, setServerContext]); // ❌ setServerContext w dependencies
```

Funkcja `setServerContext` była tworzona na nowo przy każdym renderze NavbarProvider, co powodowało:
1. ServerRouter wykrywał zmianę `setServerContext` w dependencies
2. Uruchamiał useEffect
3. Wywoływał `setServerContext()`
4. NavbarProvider re-renderował się
5. Tworzył nową funkcję `setServerContext`
6. Wracało do punktu 1 → **nieskończona pętla**

## Rozwiązanie

### 1. Stabilizacja funkcji setServerContext w NavbarContext

**Plik:** [`resources/scripts/context/NavbarContext.tsx`](../resources/scripts/context/NavbarContext.tsx)

```typescript
import React, { createContext, useContext, useState, useEffect, useCallback } from 'react';

export const NavbarProvider: React.FC = ({ children }) => {
    const [isCollapsed, setIsCollapsed] = useState(false);
    const [isMobileOpen, setIsMobileOpen] = useState(false);
    const [isMobile, setIsMobile] = useState(false);
    const [serverContext, setServerContextState] = useState<ServerContextData | null>(null);

    // ✅ Stabilna funkcja używająca useCallback
    const setServerContext = useCallback((data: ServerContextData | null) => {
        setServerContextState(data);
    }, []); // Pusta tablica dependencies - funkcja tworzona tylko raz

    return (
        <NavbarContext.Provider 
            value={{ 
                isCollapsed, 
                setIsCollapsed, 
                isMobileOpen, 
                setIsMobileOpen, 
                isMobile, 
                serverContext, 
                setServerContext // ✅ Teraz stabilna referencja
            }}
        >
            {children}
        </NavbarContext.Provider>
    );
};
```

**Korzyści:**
- `useCallback` z pustą tablicą dependencies zapewnia, że funkcja jest tworzona tylko raz
- Referencja do `setServerContext` pozostaje stała między renderami
- Eliminuje problem z pętlą re-renderowania

### 2. Usunięcie setServerContext z dependencies w ServerRouter

**Plik:** [`resources/scripts/routers/ServerRouter.tsx`](../resources/scripts/routers/ServerRouter.tsx)

```typescript
// ✅ POPRAWIONY KOD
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
}, [id, uuid, name]); // ✅ Brak setServerContext w dependencies
```

**Wyjaśnienie:**
- Dzięki `useCallback` w NavbarContext, `setServerContext` jest teraz stabilne
- Nie musimy go dodawać do dependencies
- useEffect uruchamia się tylko gdy zmienia się `id`, `uuid` lub `name`
- Eliminuje niepotrzebne re-rendery

## Zmienione Pliki

1. **resources/scripts/context/NavbarContext.tsx**
   - Dodano import `useCallback`
   - Zmieniono `setServerContext` na `setServerContextState`
   - Utworzono stabilną funkcję `setServerContext` z `useCallback`

2. **resources/scripts/routers/ServerRouter.tsx**
   - Usunięto `setServerContext` z dependencies array w useEffect
   - Pozostawiono tylko `[id, uuid, name]`

## Weryfikacja Naprawy

### Przed naprawą:
```
❌ Error: Too Many Attempts
❌ Aplikacja nie ładuje się
❌ Console pełna błędów re-renderowania
```

### Po naprawie:
```
✅ Aplikacja ładuje się poprawnie
✅ Brak błędów w console
✅ Nawigacja działa płynnie
✅ Przejścia między dashboard a serwerem bez problemów
```

## Lekcje na Przyszłość

### 1. Zawsze używaj useCallback dla funkcji w Context
```typescript
// ❌ ZŁE
const [state, setState] = useState(value);

// ✅ DOBRE
const setState = useCallback((value) => {
    setStateInternal(value);
}, []);
```

### 2. Uważaj na functions w useEffect dependencies
```typescript
// ❌ ZŁE - może powodować pętle
useEffect(() => {
    someFunction();
}, [someFunction]);

// ✅ DOBRE - stabilna funkcja
const someFunction = useCallback(() => {
    // kod
}, []);

useEffect(() => {
    someFunction();
}, [someFunction]);
```

### 3. ESLint warnings o dependencies są ważne
- Jeśli ESLint sugeruje dodanie dependency, zastanów się dlaczego
- Jeśli celowo pomijasz dependency, dodaj komentarz wyjaśniający
- Rozważ użycie `useCallback` lub `useMemo` dla stabilnych referencji

## Dodatkowe Zasoby

- [React useCallback Documentation](https://react.dev/reference/react/useCallback)
- [React useEffect Dependencies](https://react.dev/learn/synchronizing-with-effects#specifying-reactive-dependencies)
- [Common useEffect Mistakes](https://react.dev/learn/synchronizing-with-effects#removing-unnecessary-dependencies)

## Status

✅ **NAPRAWIONE** - Aplikacja działa poprawnie bez błędów "Too Many Attempts"

Data naprawy: 2026-04-15