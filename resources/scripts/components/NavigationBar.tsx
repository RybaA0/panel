import * as React from 'react';
import { useTranslation } from 'react-i18next';
import { Link, NavLink } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import {
    faCogs,
    faLayerGroup,
    faSignOutAlt,
    faShoppingCart,
    faBars,
    faChevronLeft,
    faChevronDown,
    faChevronUp,
    faTicketAlt,
    faGift,
    faTimes,
    faTerminal,
    faFolder,
    faDatabase,
    faClock,
    faUsers,
    faArchive,
    faNetworkWired,
    faRocket,
    faPuzzlePiece,
    faCog,
    faHistory,
    faArrowLeft,
    faBox,
    faRobot,
} from '@fortawesome/free-solid-svg-icons';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import SearchContainer from '@/components/dashboard/search/SearchContainer';
import tw, { theme } from 'twin.macro';
import styled from 'styled-components/macro';
import http from '@/api/http';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import Tooltip from '@/components/elements/tooltip/Tooltip';
import Avatar from '@/components/Avatar';
import { GzFreeServersModal } from '@/components/dashboard/gzfreeservers';
import { useState } from 'react';
import { useNavbar } from '@/context/NavbarContext';
import routes from '@/routers/routes';
import Can from '@/components/elements/Can';
import { useRouteMatch } from 'react-router';

const LeftSubbar = styled.div`
    & > div > a,
    & > div > button,
    & > a,
    & > button,
    & > .subbar-link {
        ${tw`flex items-center w-full no-underline py-4 px-6 cursor-pointer transition-all duration-150`};
        color: #9ca3af;

        &:active,
        &:hover {
            color: #ffffff;
            background: rgba(59, 130, 246, 0.1);
        }

        &:active,
        &:hover,
        &.active {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(139, 92, 246, 0.15));
            box-shadow: inset 3px 0 0 0 #3b82f6;
        }
    }

    & > div > button.logout-button,
    & > button.logout-button,
    & button.logout-button {
        ${tw`text-red-500`};

        &:active,
        &:hover {
            ${tw`text-red-400`};
            background: rgba(239, 68, 68, 0.1);
        }

        &:active,
        &:hover {
            box-shadow: inset 3px 0 0 0 ${theme`colors.red.600`.toString()};
        }
    }
`;

const SubmenuContainer = styled.div`
    ${tw`overflow-hidden transition-all duration-300`};
    max-height: 0;
    opacity: 0;

    &.expanded {
        max-height: 250px;
        opacity: 1;
    }
`;

const SubmenuItem = styled(NavLink)`
    ${tw`flex items-center w-full no-underline py-3 pl-12 pr-6 cursor-pointer transition-all duration-150`};
    color: #9ca3af;
    font-size: 0.9rem;

    &:active,
    &:hover {
        color: #ffffff;
        background: rgba(59, 130, 246, 0.08);
    }

    &:active,
    &:hover,
    &.active {
        color: #ffffff;
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.12), rgba(139, 92, 246, 0.12));
        box-shadow: inset 3px 0 0 0 #3b82f6;
    }
`;

const ShopMenuButton = styled.div<{ $isExpanded: boolean }>`
    ${tw`flex items-center w-full no-underline py-4 px-6 cursor-pointer transition-all duration-150 justify-between`};
    color: #9ca3af;

    &:active,
    &:hover {
        color: #ffffff;
        background: rgba(59, 130, 246, 0.1);
    }

    ${({ $isExpanded }) =>
        $isExpanded &&
        `
        color: #ffffff;
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(139, 92, 246, 0.15));
        box-shadow: inset 3px 0 0 0 #3b82f6;
    `}
`;

const Separator = styled.div`
    ${tw`my-4`};
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 0 1px 0 0 rgba(255, 255, 255, 0.02);
`;

// Mapowanie ikon dla zakładek serwera
const serverIconMap: Record<string, any> = {
    'Console': faTerminal,
    'Files': faFolder,
    'Databases': faDatabase,
    'Schedules': faClock,
    'Users': faUsers,
    'Backups': faArchive,
    'Network': faNetworkWired,
    'Startup': faRocket,
    'Plugins': faPuzzlePiece,
    'Subdomains': faNetworkWired,
    'Settings': faCog,
    'Activity': faHistory,
};

export default () => {
    const { t } = useTranslation('strings');
    const name = useStoreState((state: ApplicationStore) => state.settings.data!.name);
    const rootAdmin = useStoreState((state: ApplicationStore) => state.user.data!.rootAdmin);
    const [isLoggingOut, setIsLoggingOut] = useState(false);
    const [shopExpanded, setShopExpanded] = useState(false);
    const [addonsExpanded, setAddonsExpanded] = useState(false);
    const [freeServersModalOpen, setFreeServersModalOpen] = useState(false);

    const { isCollapsed, setIsCollapsed, isMobileOpen, setIsMobileOpen, isMobile, serverContext } = useNavbar();
    const match = useRouteMatch<{ id: string }>();
    
    // Sprawdź czy jesteśmy na stronie serwera
    const isServerPage = !!serverContext;

    // Get GZ Free Servers settings from SiteConfiguration (passed from AssetComposer via wrapper.blade.php)
    const gzFreeServersEnabled = (window as any).SiteConfiguration?.gzfreeServers?.enabled || false;
    
    // Get GZ Subdomain settings
    const gzSubdomainEnabled = (window as any).SiteConfiguration?.gzsubdomain?.enabled || false;
    
    // Get GZ Plugin Installer settings
    const gzPluginInstallerEnabled = (window as any).SiteConfiguration?.gzpluginInstaller?.enabled || false;

    // Get GPanel AI settings from store
    const gpanelAiEnabled = useStoreState((state: ApplicationStore) => state.settings.data?.gpanelAi?.enabled) || false;

    // Debug logging
    React.useEffect(() => {
        console.log('🔍 GZ Systems DEBUG:');
        console.log('  window.SiteConfiguration:', (window as any).SiteConfiguration);
        console.log('  gzFreeServersEnabled:', gzFreeServersEnabled);
        console.log('  gzSubdomainEnabled:', gzSubdomainEnabled);
        console.log('  gzPluginInstallerEnabled:', gzPluginInstallerEnabled);
    }, [gzFreeServersEnabled, gzSubdomainEnabled, gzPluginInstallerEnabled]);

    const onTriggerLogout = () => {
        setIsLoggingOut(true);
        http.post('/auth/logout')
            .then(() => {
                window.location.href = '/';
            })
            .catch(() => {
                window.location.href = '/';
            });
    };

    // On mobile: full width sidebar slides in from left as overlay
    // On desktop: fixed sidebar, collapsible
    const navbarWidth = isMobile ? 'w-64' : isCollapsed ? 'w-16' : 'w-64';
    const navbarTranslate = isMobile ? (isMobileOpen ? 'translate-x-0' : '-translate-x-full') : 'translate-x-0';

    // Whether to show text labels (collapsed desktop icon-only mode hides them)
    const showLabels = isMobile || !isCollapsed;

    return (
        <>
            <SpinnerOverlay visible={isLoggingOut} />

            {/* Mobile backdrop overlay */}
            {isMobile && isMobileOpen && (
                <div
                    className={'fixed inset-0 z-40'}
                    style={{ background: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(2px)' }}
                    onClick={() => setIsMobileOpen(false)}
                />
            )}

            {/* Mobile hamburger button - shown when sidebar is closed on mobile */}
            {isMobile && !isMobileOpen && (
                <button
                    onClick={() => setIsMobileOpen(true)}
                    className={'fixed top-4 left-4 z-50 p-2 rounded-lg focus:outline-none'}
                    style={{
                        background: 'rgba(11, 15, 25, 0.95)',
                        border: '1px solid rgba(255,255,255,0.12)',
                        color: '#9ca3af',
                    }}
                    onMouseEnter={(e) => (e.currentTarget.style.color = '#ffffff')}
                    onMouseLeave={(e) => (e.currentTarget.style.color = '#9ca3af')}
                >
                    <FontAwesomeIcon icon={faBars} />
                </button>
            )}

            {/* Sidebar */}
            <div
                className={`fixed left-0 top-0 h-full overflow-y-auto flex flex-col transition-all duration-300 ${navbarWidth} ${navbarTranslate}`}
                style={{
                    background: '#0b0f19',
                    borderRight: '1px solid rgba(255,255,255,0.08)',
                    backdropFilter: 'blur(10px)',
                    zIndex: 50,
                }}
            >
                {/* Logo / header */}
                <div
                    id={'logo'}
                    className={'py-4 px-6 flex items-center justify-between'}
                    style={{ borderBottom: '1px solid rgba(255,255,255,0.08)' }}
                >
                    {showLabels && (
                        <Link
                            to={'/'}
                            className={'text-2xl font-header font-medium no-underline transition-colors duration-150'}
                            style={{
                                color: '#ffffff',
                                background: 'linear-gradient(135deg, #3b82f6, #8b5cf6)',
                                WebkitBackgroundClip: 'text',
                                WebkitTextFillColor: 'transparent',
                                backgroundClip: 'text',
                            }}
                        >
                            {name}
                        </Link>
                    )}
                    {isMobile ? (
                        /* Close button on mobile */
                        <button
                            onClick={() => setIsMobileOpen(false)}
                            className={'transition-colors duration-150 focus:outline-none ml-auto'}
                            style={{ color: '#9ca3af' }}
                            onMouseEnter={(e) => (e.currentTarget.style.color = '#ffffff')}
                            onMouseLeave={(e) => (e.currentTarget.style.color = '#9ca3af')}
                        >
                            <FontAwesomeIcon icon={faTimes} />
                        </button>
                    ) : (
                        /* Collapse toggle on desktop */
                        <button
                            onClick={() => setIsCollapsed(!isCollapsed)}
                            className={'transition-colors duration-150 focus:outline-none'}
                            style={{ color: '#9ca3af' }}
                            onMouseEnter={(e) => (e.currentTarget.style.color = '#ffffff')}
                            onMouseLeave={(e) => (e.currentTarget.style.color = '#9ca3af')}
                        >
                            <FontAwesomeIcon icon={isCollapsed ? faBars : faChevronLeft} />
                        </button>
                    )}
                </div>

                <LeftSubbar className={'flex flex-col flex-1'}>
                    {!isServerPage && showLabels && <SearchContainer />}

                    {isServerPage ? (
                        <>
                            {/* Przycisk powrotu do dashboardu */}
                            <Tooltip content={t('back_to_dashboard')} disabled={showLabels} placement={'right'}>
                                <NavLink to={'/'} exact onClick={() => isMobile && setIsMobileOpen(false)}>
                                    <FontAwesomeIcon icon={faArrowLeft} className={showLabels ? 'mr-3' : ''} />
                                    {showLabels && <span>{t('back_to_dashboard')}</span>}
                                </NavLink>
                            </Tooltip>

                            {/* Zakładki serwera */}
                            {!showLabels && (
                                <div>
                                    <ShopMenuButton
                                        $isExpanded={addonsExpanded}
                                        onClick={() => setAddonsExpanded(!addonsExpanded)}
                                    >
                                        <div className={'flex items-center'}>
                                            <FontAwesomeIcon icon={faBox} />
                                        </div>
                                        <FontAwesomeIcon
                                            icon={addonsExpanded ? faChevronUp : faChevronDown}
                                            className={'text-sm'}
                                        />
                                    </ShopMenuButton>
                                </div>
                            )}
                            {showLabels && (
                                <div>
                                    <ShopMenuButton
                                        $isExpanded={addonsExpanded}
                                        onClick={() => setAddonsExpanded(!addonsExpanded)}
                                    >
                                        <div className={'flex items-center'}>
                                            <FontAwesomeIcon icon={faBox} className={'mr-3'} />
                                            <span>Addons</span>
                                        </div>
                                        <FontAwesomeIcon
                                            icon={addonsExpanded ? faChevronUp : faChevronDown}
                                            className={'text-sm'}
                                        />
                                    </ShopMenuButton>
                                    <SubmenuContainer className={addonsExpanded ? 'expanded' : ''}>
                                        {gzPluginInstallerEnabled && (
                                            <SubmenuItem
                                                to={`/server/${serverContext?.serverId}/plugins`}
                                                exact
                                                onClick={() => isMobile && setIsMobileOpen(false)}
                                            >
                                                <FontAwesomeIcon icon={faPuzzlePiece} className={'mr-2'} />
                                                Plugins
                                            </SubmenuItem>
                                        )}
                                        {gzSubdomainEnabled && (
                                            <SubmenuItem
                                                to={`/server/${serverContext?.serverId}/subdomains`}
                                                exact
                                                onClick={() => isMobile && setIsMobileOpen(false)}
                                            >
                                                <FontAwesomeIcon icon={faNetworkWired} className={'mr-2'} />
                                                Subdomains
                                            </SubmenuItem>
                                        )}
                                        {gpanelAiEnabled && (
                                            <SubmenuItem
                                                to={`/server/${serverContext?.serverId}/ai`}
                                                exact
                                                onClick={() => isMobile && setIsMobileOpen(false)}
                                            >
                                                <FontAwesomeIcon icon={faRobot} className={'mr-2'} />
                                                AI Assistant
                                            </SubmenuItem>
                                        )}
                                    </SubmenuContainer>
                                </div>
                            )}

                            {/* Pozostałe zakładki serwera */}
                            {routes.server
                                .filter((route) => !!route.name && route.name !== 'Plugins' && route.name !== 'Subdomains' && route.name !== 'AI Assistant')
                                .map((route) => {
                                    const routeName = route.name!;
                                    
                                    // Pozostałe zakładki renderuj normalnie
                                    return route.permission ? (
                                        <Can key={route.path} action={route.permission} matchAny>
                                            <Tooltip content={routeName} disabled={showLabels} placement={'right'}>
                                                <NavLink
                                                    to={`/server/${serverContext?.serverId}${route.path}`}
                                                    exact={route.exact}
                                                    onClick={() => isMobile && setIsMobileOpen(false)}
                                                >
                                                    <FontAwesomeIcon
                                                        icon={serverIconMap[routeName] || faCog}
                                                        className={showLabels ? 'mr-3' : ''}
                                                    />
                                                    {showLabels && <span>{routeName}</span>}
                                                </NavLink>
                                            </Tooltip>
                                        </Can>
                                    ) : (
                                        <Tooltip key={route.path} content={routeName} disabled={showLabels} placement={'right'}>
                                            <NavLink
                                                to={`/server/${serverContext?.serverId}${route.path}`}
                                                exact={route.exact}
                                                onClick={() => isMobile && setIsMobileOpen(false)}
                                            >
                                                <FontAwesomeIcon
                                                    icon={serverIconMap[routeName] || faCog}
                                                    className={showLabels ? 'mr-3' : ''}
                                                />
                                                {showLabels && <span>{routeName}</span>}
                                            </NavLink>
                                        </Tooltip>
                                    );
                                })}
                            
                            {/* Separator */}
                            <Separator />
                        </>
                    ) : (
                        <>
                            {/* Dashboard */}
                            <Tooltip content={t('dashboard')} disabled={showLabels} placement={'right'}>
                                <NavLink to={'/'} exact onClick={() => isMobile && setIsMobileOpen(false)}>
                                    <FontAwesomeIcon icon={faLayerGroup} className={showLabels ? 'mr-3' : ''} />
                                    {showLabels && <span>{t('dashboard')}</span>}
                                </NavLink>
                            </Tooltip>

                            {/* Shop */}
                            {!showLabels ? (
                                <Tooltip content={t('shop')} disabled={showLabels} placement={'right'}>
                                    <NavLink to={'/shop'}>
                                        <FontAwesomeIcon icon={faShoppingCart} />
                                    </NavLink>
                                </Tooltip>
                            ) : (
                                <>
                                    <ShopMenuButton
                                        $isExpanded={shopExpanded}
                                        onClick={() => setShopExpanded(!shopExpanded)}
                                    >
                                        <div className={'flex items-center'}>
                                            <FontAwesomeIcon icon={faShoppingCart} className={'mr-3'} />
                                            <span>{t('shop')}</span>
                                        </div>
                                        <FontAwesomeIcon
                                            icon={shopExpanded ? faChevronUp : faChevronDown}
                                            className={'text-sm'}
                                        />
                                    </ShopMenuButton>
                                    <SubmenuContainer className={shopExpanded ? 'expanded' : ''}>
                                        <SubmenuItem to={'/shop'} exact onClick={() => isMobile && setIsMobileOpen(false)}>
                                            {t('shop')}
                                        </SubmenuItem>
                                        <SubmenuItem to={'/shop/payments'} exact onClick={() => isMobile && setIsMobileOpen(false)}>
                                            {t('payments')}
                                        </SubmenuItem>
                                        <SubmenuItem to={'/shop/personal'} exact onClick={() => isMobile && setIsMobileOpen(false)}>
                                            {t('personal')}
                                        </SubmenuItem>
                                        <SubmenuItem to={'/shop/affiliate'} exact onClick={() => isMobile && setIsMobileOpen(false)}>
                                            {t('affiliate')}
                                        </SubmenuItem>
                                    </SubmenuContainer>
                                </>
                            )}

                            {/* Admin */}
                            {rootAdmin && (
                                <Tooltip content={t('admin')} disabled={showLabels} placement={'right'}>
                                    <a href={'/admin'} rel={'noreferrer'} onClick={() => isMobile && setIsMobileOpen(false)}>
                                        <FontAwesomeIcon icon={faCogs} className={showLabels ? 'mr-3' : ''} />
                                        {showLabels && <span>{t('admin')}</span>}
                                    </a>
                                </Tooltip>
                            )}

                            {/* Free Servers */}
                            {gzFreeServersEnabled && (
                                <Tooltip content={t('free_servers')} disabled={showLabels} placement={'right'}>
                                    <button
                                        onClick={() => {
                                            setFreeServersModalOpen(true);
                                            if (isMobile) setIsMobileOpen(false);
                                        }}
                                        className={'subbar-link'}
                                        style={{
                                            background: 'linear-gradient(135deg, rgba(34, 197, 94, 0.15), rgba(16, 185, 129, 0.15))',
                                            borderLeft: '3px solid #10b981',
                                        }}
                                    >
                                        <FontAwesomeIcon
                                            icon={faGift}
                                            className={showLabels ? 'mr-3' : ''}
                                            style={{ color: '#10b981' }}
                                        />
                                        {showLabels && (
                                            <span style={{ color: '#10b981', fontWeight: 600 }}>{t('free_servers')}</span>
                                        )}
                                    </button>
                                </Tooltip>
                            )}

                            {/* Account */}
                            <Tooltip content={t('account')} disabled={showLabels} placement={'right'}>
                                <NavLink to={'/account'} className={'mt-auto'} onClick={() => isMobile && setIsMobileOpen(false)}>
                                    <span className={`flex items-center w-5 h-5 ${showLabels ? 'mr-3' : ''}`}>
                                        <Avatar.User />
                                    </span>
                                    {showLabels && <span>{t('account')}</span>}
                                </NavLink>
                            </Tooltip>
                        </>
                    )}

                    {/* Tickets */}
                    <Tooltip content={t('tickets')} disabled={showLabels} placement={'right'}>
                        <NavLink to={'/tickets'} onClick={() => isMobile && setIsMobileOpen(false)}>
                            <FontAwesomeIcon icon={faTicketAlt} className={showLabels ? 'mr-3' : ''} />
                            {showLabels && <span>{t('tickets')}</span>}
                        </NavLink>
                    </Tooltip>

                    {/* Logout */}
                    <Tooltip content={t('logout')} disabled={showLabels} placement={'right'}>
                        <button onClick={onTriggerLogout} className={'logout-button'}>
                            <FontAwesomeIcon icon={faSignOutAlt} className={showLabels ? 'mr-3' : ''} />
                            {showLabels && <span>{t('logout')}</span>}
                        </button>
                    </Tooltip>
                </LeftSubbar>

                <GzFreeServersModal
                    open={freeServersModalOpen}
                    onClose={() => setFreeServersModalOpen(false)}
                />
            </div>
        </>
    );
};
