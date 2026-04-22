import React, { createContext, useContext, useState, useEffect, useCallback } from 'react';

interface ServerContextData {
    serverId: string;
    serverUuid: string;
    serverName?: string;
}

interface NavbarContextType {
    isCollapsed: boolean;
    setIsCollapsed: (val: boolean) => void;
    isMobileOpen: boolean;
    setIsMobileOpen: (val: boolean) => void;
    isMobile: boolean;
    serverContext: ServerContextData | null;
    setServerContext: (data: ServerContextData | null) => void;
}

const NavbarContext = createContext<NavbarContextType>({
    isCollapsed: false,
    setIsCollapsed: () => undefined,
    isMobileOpen: false,
    setIsMobileOpen: () => undefined,
    isMobile: false,
    serverContext: null,
    setServerContext: () => undefined,
});

export const useNavbar = () => useContext(NavbarContext);

export const NavbarProvider: React.FC = ({ children }) => {
    const [isCollapsed, setIsCollapsed] = useState(false);
    const [isMobileOpen, setIsMobileOpen] = useState(false);
    const [isMobile, setIsMobile] = useState(false);
    const [serverContext, setServerContextState] = useState<ServerContextData | null>(null);

    // Stabilna funkcja setServerContext używająca useCallback
    const setServerContext = useCallback((data: ServerContextData | null) => {
        setServerContextState(data);
    }, []);

    useEffect(() => {
        const checkMobile = () => {
            const mobile = window.innerWidth < 768;
            setIsMobile(mobile);
            if (!mobile) {
                setIsMobileOpen(false);
            }
        };

        checkMobile();
        window.addEventListener('resize', checkMobile);
        return () => window.removeEventListener('resize', checkMobile);
    }, []);

    return (
        <NavbarContext.Provider
            value={{
                isCollapsed,
                setIsCollapsed,
                isMobileOpen,
                setIsMobileOpen,
                isMobile,
                serverContext,
                setServerContext
            }}
        >
            {children}
        </NavbarContext.Provider>
    );
};

export default NavbarContext;