import React, { useState, useEffect, useCallback } from 'react';
import { ServerContext } from '@/state/server';
import Spinner from '@/components/elements/Spinner';
import {
    getPluginInstallerSettings,
    searchPlugins,
    getInstalledPlugins,
    installPlugin,
    removePlugin,
    getPluginVersions,
    getServerMinecraftVersion,
    getMinecraftVersions,
    PluginSearchResult,
    InstalledPlugin,
    PluginVersion,
} from '@/api/server/plugins/pluginInstaller';
import { Dialog } from '@/components/elements/dialog';
import FlashMessageRender from '@/components/FlashMessageRender';
import useFlash from '@/plugins/useFlash';

// Sort options per provider – styled like SpigotMC resource listing
const SORT_OPTIONS: Record<string, { value: string; label: string }[]> = {
    SpigotMC: [
        { value: 'relevance',       label: '🔍 Relevance' },
        { value: 'downloads',       label: '⬇ Most Downloaded' },
        { value: 'rating',          label: '⭐ Highest Rated' },
        { value: 'tested_versions', label: '🔄 Last Updated' },
        { value: 'newest',          label: '🆕 Newest' },
    ],
    Hangar: [
        { value: 'relevance', label: '🔍 Relevance' },
        { value: 'downloads', label: '⬇ Most Downloaded' },
        { value: 'newest',    label: '🆕 Newest' },
        { value: 'updated',   label: '🔄 Recently Updated' },
        { value: 'stars',     label: '⭐ Most Stars' },
        { value: 'views',     label: '👁 Most Viewed' },
    ],
    Modrinth: [
        { value: 'relevance', label: '🔍 Relevance' },
        { value: 'downloads', label: '⬇ Most Downloaded' },
        { value: 'newest',    label: '🆕 Newest' },
        { value: 'updated',   label: '🔄 Recently Updated' },
        { value: 'follows',   label: '❤ Most Followed' },
    ],
    CurseForge: [
        { value: 'relevance', label: '🔍 Relevance' },
        { value: 'downloads', label: '⬇ Most Downloaded' },
        { value: 'updated',   label: '🔄 Recently Updated' },
        { value: 'newest',    label: '🆕 Newest' },
        { value: 'rating',    label: '⭐ Highest Rated' },
    ],
};

// Platform/loader options per provider
const PLATFORM_OPTIONS: Record<string, { value: string; label: string }[]> = {
    SpigotMC: [
        { value: '',            label: 'All Platforms' },
        { value: 'spigot',     label: 'Spigot' },
        { value: 'paper',      label: 'Paper' },
        { value: 'bukkit',     label: 'Bukkit' },
        { value: 'bungeecord', label: 'BungeeCord' },
        { value: 'velocity',   label: 'Velocity' },
        { value: 'waterfall',  label: 'Waterfall' },
    ],
    Hangar: [
        { value: '',           label: 'All Platforms' },
        { value: 'paper',      label: 'Paper' },
        { value: 'waterfall',  label: 'Waterfall' },
        { value: 'velocity',   label: 'Velocity' },
    ],
    Modrinth: [
        { value: '',            label: 'All Platforms' },
        { value: 'spigot',     label: 'Spigot' },
        { value: 'paper',      label: 'Paper' },
        { value: 'purpur',     label: 'Purpur' },
        { value: 'bungeecord', label: 'BungeeCord' },
        { value: 'velocity',   label: 'Velocity' },
        { value: 'waterfall',  label: 'Waterfall' },
        { value: 'folia',      label: 'Folia' },
    ],
    CurseForge: [
        { value: '',       label: 'All Platforms' },
        { value: 'bukkit', label: 'Bukkit/Spigot' },
        { value: 'paper',  label: 'Paper' },
    ],
};

const PAGE_SIZE_OPTIONS = [10, 20, 25, 50, 100];

const selectClass =
    'bg-gray-900 border border-gray-700 text-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-blue-500 transition-colors';

const PluginInstallerContainer = () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const { clearFlashes, clearAndAddHttpError } = useFlash();

    const [enabled, setEnabled] = useState(false);
    const [loading, setLoading] = useState(true);
    const [providers, setProviders] = useState<string[]>([]);
    const [selectedProvider, setSelectedProvider] = useState('SpigotMC');

    // Search / filter state
    const [searchQuery, setSearchQuery] = useState('');
    const [searchResults, setSearchResults] = useState<PluginSearchResult[]>([]);
    const [searching, setSearching] = useState(false);
    const [initialLoad, setInitialLoad] = useState(true);

    // Minecraft version filter
    const [minecraftVersions, setMinecraftVersions] = useState<string[]>([]);
    const [selectedMinecraftVersion, setSelectedMinecraftVersion] = useState('');

    // Platform/loader filter
    const [selectedPlatform, setSelectedPlatform] = useState('');

    // Sort
    const [selectedSort, setSelectedSort] = useState('downloads');

    // Pagination
    const [currentPage, setCurrentPage] = useState(1);
    const [totalPages, setTotalPages] = useState(1);
    const [totalResults, setTotalResults] = useState(0);
    const [pageSize, setPageSize] = useState(20);

    // Installed plugins
    const [installedPlugins, setInstalledPlugins] = useState<InstalledPlugin[]>([]);
    const [loadingInstalled, setLoadingInstalled] = useState(false);

    // Version dialog
    const [selectedPlugin, setSelectedPlugin] = useState<PluginSearchResult | null>(null);
    const [pluginVersions, setPluginVersions] = useState<PluginVersion[]>([]);
    const [selectedVersion, setSelectedVersion] = useState<string>('');
    const [installing, setInstalling] = useState(false);
    const [serverMinecraftVersion, setServerMinecraftVersion] = useState<string | null>(null);
    const [showVersionDialog, setShowVersionDialog] = useState(false);
    
    // Installation progress modal
    const [showProgressModal, setShowProgressModal] = useState(false);
    const [installProgress, setInstallProgress] = useState<'downloading' | 'success' | 'error'>('downloading');
    const [installMessage, setInstallMessage] = useState('');

    useEffect(() => {
        let mounted = true;

        const loadData = async () => {
            if (mounted) {
                await loadSettings();
                await loadInstalledPlugins();
                await loadServerVersion();
            }
        };

        loadData();

        return () => {
            mounted = false;
        };
    }, []);

    useEffect(() => {
        if (!loading && enabled && initialLoad && providers.length > 0 && selectedProvider) {
            doSearch(1);
            setInitialLoad(false);
        }
    }, [loading, enabled, initialLoad, providers, selectedProvider]);

    // Reload Minecraft versions when provider changes
    useEffect(() => {
        if (enabled && selectedProvider) {
            setSelectedMinecraftVersion('');
            setSelectedPlatform('');
            setSelectedSort(SORT_OPTIONS[selectedProvider]?.[0]?.value ?? 'relevance');
            loadMinecraftVersions(selectedProvider);
        }
    }, [selectedProvider]);

    const loadMinecraftVersions = async (provider: string) => {
        let isMounted = true;
        try {
            const versions = await getMinecraftVersions(uuid, provider);
            if (!isMounted) return;
            
            if (Array.isArray(versions)) {
                setMinecraftVersions(versions as string[]);
            } else {
                setMinecraftVersions([]);
            }
        } catch (e) {
            if (isMounted) setMinecraftVersions([]);
        }
    };

    const loadSettings = async () => {
        let isMounted = true;
        try {
            if (isMounted) setLoading(true);
            const settings = await getPluginInstallerSettings(uuid);
            
            if (!isMounted) return;
            
            setEnabled(settings.enabled);

            const enabledProviders = settings.providers.filter((p) => p.enabled).map((p) => p.name);
            setProviders(enabledProviders);

            if (enabledProviders.indexOf('SpigotMC') !== -1) {
                setSelectedProvider('SpigotMC');
            } else if (enabledProviders.length > 0) {
                setSelectedProvider(enabledProviders[0]);
            }
        } catch (error) {
            if (isMounted) setEnabled(false);
        } finally {
            if (isMounted) setLoading(false);
        }
    };

    const loadServerVersion = async () => {
        let isMounted = true;
        try {
            const versionData = await getServerMinecraftVersion(uuid);
            if (isMounted) {
                setServerMinecraftVersion(versionData.minecraft_version);
            }
        } catch {}
    };

    const loadInstalledPlugins = async () => {
        let isMounted = true;
        try {
            if (isMounted) setLoadingInstalled(true);
            const plugins = await getInstalledPlugins(uuid);
            if (isMounted) {
                setInstalledPlugins(plugins);
            }
        } catch {} finally {
            if (isMounted) setLoadingInstalled(false);
        }
    };

    const doSearch = useCallback(
        async (page: number, overrides?: Partial<{
            provider: string;
            query: string;
            version: string;
            platform: string;
            sort: string;
            size: number;
        }>) => {
            try {
                clearFlashes('plugins');
                setSearching(true);
                const result = await searchPlugins(uuid, {
                    provider: overrides?.provider ?? selectedProvider,
                    page,
                    page_size: overrides?.size ?? pageSize,
                    search_query: overrides?.query ?? searchQuery,
                    minecraft_version: overrides?.version ?? selectedMinecraftVersion,
                    plugin_loader: overrides?.platform ?? selectedPlatform,
                    sort: overrides?.sort ?? selectedSort,
                });
                setSearchResults(result.data);
                setCurrentPage(page);
                const pagination = result.meta?.pagination;
                if (pagination) {
                    setTotalPages(pagination.total_pages || 1);
                    setTotalResults(pagination.total || 0);
                }
            } catch (error) {
                clearAndAddHttpError({ key: 'plugins', error });
            } finally {
                setSearching(false);
            }
        },
        [uuid, selectedProvider, pageSize, searchQuery, selectedMinecraftVersion, selectedPlatform, selectedSort]
    );

    const handleSearch = () => {
        doSearch(1);
    };

    const handleProviderChange = (provider: string) => {
        setSelectedProvider(provider);
        // Trigger search after provider change via useEffect
        setInitialLoad(true);
    };

    const handlePageChange = (page: number) => {
        if (page < 1 || page > totalPages) return;
        doSearch(page);
    };

    const handlePageSizeChange = (size: number) => {
        setPageSize(size);
        doSearch(1, { size });
    };

    const handleSortChange = (sort: string) => {
        setSelectedSort(sort);
        doSearch(1, { sort });
    };

    const handleVersionChange = (version: string) => {
        setSelectedMinecraftVersion(version);
        doSearch(1, { version });
    };

    const handlePlatformChange = (platform: string) => {
        setSelectedPlatform(platform);
        doSearch(1, { platform });
    };

    const handleInstallClick = async (plugin: PluginSearchResult) => {
        try {
            clearFlashes('plugins');
            setSelectedPlugin(plugin);

            const { versions } = await getPluginVersions(uuid, plugin.id, selectedProvider);
            setPluginVersions(versions);

            if (versions.length > 0) {
                const recommended = findRecommendedVersion(versions);
                setSelectedVersion(recommended?.id || versions[0].id);
            }

            setShowVersionDialog(true);
        } catch (error) {
            clearAndAddHttpError({ key: 'plugins', error });
        }
    };

    const findRecommendedVersion = (versions: PluginVersion[]): PluginVersion | null => {
        if (!serverMinecraftVersion) return null;
        return versions.find((v) => v.minecraft_versions?.indexOf(serverMinecraftVersion) !== -1) ?? null;
    };

    const isRecommendedVersion = (version: PluginVersion): boolean => {
        if (!serverMinecraftVersion || !version.minecraft_versions) return false;
        return version.minecraft_versions.indexOf(serverMinecraftVersion) !== -1;
    };

    const handleInstall = async () => {
        if (!selectedPlugin || !selectedVersion) return;
        try {
            clearFlashes('plugins');
            setInstalling(true);
            setShowVersionDialog(false);
            
            // Show progress modal
            setInstallProgress('downloading');
            setInstallMessage(`Pobieranie pluginu ${selectedPlugin.name}...`);
            setShowProgressModal(true);
            
            await installPlugin(
                uuid,
                selectedProvider,
                selectedPlugin.id,
                selectedVersion,
                selectedPlugin.name,
                selectedPlugin.icon,
                selectedPlugin.author
            );
            
            // Success
            setInstallProgress('success');
            setInstallMessage(`Plugin ${selectedPlugin.name} został pomyślnie zainstalowany!`);
            
            // Auto-close after 2 seconds
            setTimeout(() => {
                setShowProgressModal(false);
                loadInstalledPlugins();
            }, 2000);
            
        } catch (error) {
            // Error
            setInstallProgress('error');
            setInstallMessage(`Błąd podczas instalacji pluginu: ${error instanceof Error ? error.message : 'Nieznany błąd'}`);
            clearAndAddHttpError({ key: 'plugins', error });
        } finally {
            setInstalling(false);
        }
    };

    const handleRemove = async (plugin: InstalledPlugin) => {
        if (!confirm(`Czy na pewno chcesz usunąć plugin ${plugin.plugin_name}?`)) return;
        try {
            clearFlashes('plugins');
            
            // Show progress modal
            setInstallProgress('downloading');
            setInstallMessage(`Usuwanie pluginu ${plugin.plugin_name}...`);
            setShowProgressModal(true);
            
            await removePlugin(uuid, plugin.plugin_id, plugin.provider);
            
            // Success
            setInstallProgress('success');
            setInstallMessage(`Plugin ${plugin.plugin_name} został pomyślnie usunięty!`);
            
            // Auto-close after 2 seconds
            setTimeout(() => {
                setShowProgressModal(false);
                loadInstalledPlugins();
            }, 2000);
            
        } catch (error) {
            // Error
            setInstallProgress('error');
            setInstallMessage(`Błąd podczas usuwania pluginu: ${error instanceof Error ? error.message : 'Nieznany błąd'}`);
            clearAndAddHttpError({ key: 'plugins', error });
            
            // Close modal after 3 seconds on error
            setTimeout(() => {
                setShowProgressModal(false);
            }, 3000);
        }
    };

    const formatNumber = (n: number) => {
        if (n >= 1_000_000) return `${(n / 1_000_000).toFixed(1)}M`;
        if (n >= 1_000) return `${(n / 1_000).toFixed(1)}K`;
        return String(n);
    };

    // Pagination range helper
    const getPageNumbers = (): (number | '...')[] => {
        const pages: (number | '...')[] = [];
        if (totalPages <= 7) {
            for (let i = 1; i <= totalPages; i++) pages.push(i);
        } else {
            pages.push(1);
            if (currentPage > 3) pages.push('...');
            for (let i = Math.max(2, currentPage - 1); i <= Math.min(totalPages - 1, currentPage + 1); i++) {
                pages.push(i);
            }
            if (currentPage < totalPages - 2) pages.push('...');
            pages.push(totalPages);
        }
        return pages;
    };

    if (loading) {
        return (
            <div className={'mt-4'}>
                <Spinner size={'large'} centered />
            </div>
        );
    }

    if (!enabled) {
        return null;
    }

    const sortOptions = SORT_OPTIONS[selectedProvider] ?? SORT_OPTIONS['Modrinth'];
    const platformOptions = PLATFORM_OPTIONS[selectedProvider] ?? PLATFORM_OPTIONS['Modrinth'];

    return (
        <div className={'mt-6'}>
            <FlashMessageRender byKey={'plugins'} />

            <div className={'rounded-xl'}>
                <h2 className={'text-xl font-bold mb-5'}>Plugin Installer</h2>

                {/* ── Search & Filters ── */}
                <div className={'mb-6 space-y-3'}>
                    {/* Row 1: Provider + Search input + MC Version + Search button */}
                    <div className={'flex flex-wrap gap-2 items-center'}>
                        {/* Provider selector */}
                        <select
                            value={selectedProvider}
                            onChange={(e) => handleProviderChange(e.target.value)}
                            className={selectClass}
                            title={'Plugin Source'}
                        >
                            {providers.map((p) => (
                                <option key={p} value={p}>
                                    {p}
                                </option>
                            ))}
                        </select>

                        {/* Search input */}
                        <input
                            type={'text'}
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && handleSearch()}
                            placeholder={'Search plugins...'}
                            className={
                                'flex-1 min-w-[180px] bg-gray-900 border border-gray-700 text-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-blue-500 transition-colors'
                            }
                        />

                        {/* Minecraft version – obok Search */}
                        <select
                            value={selectedMinecraftVersion}
                            onChange={(e) => handleVersionChange(e.target.value)}
                            className={selectClass}
                            title={'Minecraft Version'}
                        >
                            <option value={''}>🎮 All MC Versions</option>
                            {minecraftVersions.map((v) => (
                                <option key={v} value={v}>
                                    🎮 {v}
                                </option>
                            ))}
                        </select>

                        {/* Search button */}
                        <button
                            onClick={handleSearch}
                            disabled={searching}
                            className={
                                'bg-blue-600 hover:bg-blue-700 disabled:opacity-60 px-5 py-2 rounded-lg text-sm font-medium transition-colors whitespace-nowrap'
                            }
                        >
                            {searching ? 'Searching…' : 'Search'}
                        </button>
                    </div>

                    {/* Row 2: Platform/Loader + Sort + Per Page */}
                    <div className={'flex flex-wrap gap-2 items-center'}>
                        {/* Label */}
                        <span className={'text-xs text-gray-500 font-medium uppercase tracking-wide mr-1'}>Filters:</span>

                        {/* Platform / Loader */}
                        <select
                            value={selectedPlatform}
                            onChange={(e) => handlePlatformChange(e.target.value)}
                            className={selectClass}
                            title={'Server Platform'}
                        >
                            {platformOptions.map((opt) => (
                                <option key={opt.value} value={opt.value}>
                                    {opt.label}
                                </option>
                            ))}
                        </select>

                        {/* Sort */}
                        <select
                            value={selectedSort}
                            onChange={(e) => handleSortChange(e.target.value)}
                            className={selectClass}
                            title={'Sort By'}
                        >
                            {sortOptions.map((opt) => (
                                <option key={opt.value} value={opt.value}>
                                    {opt.label}
                                </option>
                            ))}
                        </select>

                        {/* Per page */}
                        <div className={'ml-auto flex items-center gap-2'}>
                            <span className={'text-xs text-gray-500'}>Per page:</span>
                            <select
                                value={pageSize}
                                onChange={(e) => handlePageSizeChange(Number(e.target.value))}
                                className={selectClass}
                                title={'Results per page'}
                            >
                                {PAGE_SIZE_OPTIONS.map((s) => (
                                    <option key={s} value={s}>
                                        {s}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>
                </div>

                {/* ── Results ── */}
                <div className={'mb-6'}>
                    {/* Results header */}
                    {!searching && searchResults.length > 0 && (
                        <div className={'flex items-center justify-between mb-3'}>
                            <h3 className={'text-base font-semibold text-gray-300'}>
                                {searchQuery ? 'Search Results' : 'Popular Plugins'}
                                <span className={'ml-2 text-gray-500 text-sm font-normal'}>
                                    ({totalResults.toLocaleString()} found)
                                </span>
                            </h3>
                            <span className={'text-xs text-gray-500'}>
                                Page {currentPage} of {totalPages}
                            </span>
                        </div>
                    )}

                    {searching ? (
                        <div className={'text-center py-10'}>
                            <Spinner size={'small'} />
                        </div>
                    ) : searchResults.length > 0 ? (
                        <div className={'space-y-2'}>
                            {searchResults.map((plugin) => (
                                <div
                                    key={plugin.id}
                                    className={
                                        'bg-gray-800 border border-gray-700 rounded-lg p-3 flex items-start gap-3 hover:border-gray-600 transition-colors'
                                    }
                                >
                                    {plugin.icon ? (
                                        <img
                                            src={plugin.icon}
                                            alt={plugin.name}
                                            className={'w-12 h-12 rounded-lg flex-shrink-0 object-cover'}
                                        />
                                    ) : (
                                        <div
                                            className={
                                                'w-12 h-12 rounded-lg flex-shrink-0 bg-gray-700 flex items-center justify-center text-xl'
                                            }
                                        >
                                            🔌
                                        </div>
                                    )}

                                    <div className={'flex-1 min-w-0'}>
                                        <div className={'font-semibold text-base leading-tight'}>{plugin.name}</div>
                                        <div className={'text-xs text-gray-400 mt-0.5 mb-1'}>
                                            by {plugin.author}
                                            {plugin.downloads > 0 && (
                                                <span className={'ml-2'}>
                                                    ⬇ {formatNumber(plugin.downloads)}
                                                </span>
                                            )}
                                        </div>
                                        {plugin.description && (
                                            <p className={'text-sm text-gray-300 line-clamp-2'}>{plugin.description}</p>
                                        )}
                                        {plugin.categories && plugin.categories.length > 0 && (
                                            <div className={'flex flex-wrap gap-1 mt-1.5'}>
                                                {plugin.categories.slice(0, 4).map((cat) => (
                                                    <span
                                                        key={cat}
                                                        className={
                                                            'text-xs bg-gray-700 text-gray-300 px-2 py-0.5 rounded-full'
                                                        }
                                                    >
                                                        {cat}
                                                    </span>
                                                ))}
                                            </div>
                                        )}
                                    </div>

                                    <button
                                        onClick={() => handleInstallClick(plugin)}
                                        className={
                                            'bg-green-600 hover:bg-green-700 px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap flex-shrink-0 transition-colors'
                                        }
                                    >
                                        Install
                                    </button>
                                </div>
                            ))}
                        </div>
                    ) : !searching ? (
                        <p className={'text-gray-400 text-center py-8'}>
                            {searchQuery ? 'No plugins found matching your search.' : 'No plugins found.'}
                        </p>
                    ) : null}

                    {/* ── Pagination ── */}
                    {!searching && totalPages > 1 && (
                        <div className={'flex items-center justify-center gap-1 mt-5'}>
                            {/* Prev */}
                            <button
                                onClick={() => handlePageChange(currentPage - 1)}
                                disabled={currentPage === 1}
                                className={
                                    'px-3 py-1.5 rounded-lg text-sm border border-gray-700 bg-gray-800 hover:bg-gray-700 disabled:opacity-40 disabled:cursor-not-allowed transition-colors'
                                }
                            >
                                ‹ Prev
                            </button>

                            {getPageNumbers().map((page, idx) =>
                                page === '...' ? (
                                    <span key={`dots-${idx}`} className={'px-2 text-gray-500 text-sm'}>
                                        …
                                    </span>
                                ) : (
                                    <button
                                        key={page}
                                        onClick={() => handlePageChange(page as number)}
                                        className={`
                                            px-3 py-1.5 rounded-lg text-sm border transition-colors
                                            ${
                                                currentPage === page
                                                    ? 'bg-blue-600 border-blue-500 text-white font-semibold'
                                                    : 'border-gray-700 bg-gray-800 hover:bg-gray-700 text-gray-300'
                                            }
                                        `}
                                    >
                                        {page}
                                    </button>
                                )
                            )}

                            {/* Next */}
                            <button
                                onClick={() => handlePageChange(currentPage + 1)}
                                disabled={currentPage === totalPages}
                                className={
                                    'px-3 py-1.5 rounded-lg text-sm border border-gray-700 bg-gray-800 hover:bg-gray-700 disabled:opacity-40 disabled:cursor-not-allowed transition-colors'
                                }
                            >
                                Next ›
                            </button>
                        </div>
                    )}
                </div>

                {/* ── Installed Plugins ── */}
                <div>
                    <h3 className={'text-base font-bold mb-3'}>Installed Plugins</h3>
                    {loadingInstalled ? (
                        <Spinner size={'small'} />
                    ) : installedPlugins.length === 0 ? (
                        <p className={'text-gray-400 text-sm'}>No plugins installed</p>
                    ) : (
                        <div className={'space-y-2'}>
                            {installedPlugins.map((plugin) => (
                                <div
                                    key={`${plugin.provider}-${plugin.plugin_id}`}
                                    className={
                                        'bg-gray-800 border border-gray-700 rounded-lg p-3 flex items-center justify-between'
                                    }
                                >
                                    <div className={'flex items-center gap-3'}>
                                        {plugin.plugin_icon ? (
                                            <img
                                                src={plugin.plugin_icon}
                                                alt={plugin.plugin_name}
                                                className={'w-10 h-10 rounded-lg object-cover'}
                                            />
                                        ) : (
                                            <div
                                                className={
                                                    'w-10 h-10 rounded-lg bg-gray-700 flex items-center justify-center text-lg'
                                                }
                                            >
                                                🔌
                                            </div>
                                        )}
                                        <div>
                                            <div className={'font-semibold text-sm'}>{plugin.plugin_name}</div>
                                            <div className={'text-xs text-gray-400'}>
                                                {plugin.provider} • v{plugin.version_id}
                                                {plugin.has_update && (
                                                    <span className={'ml-2 text-yellow-400 font-medium'}>
                                                        ↑ Update available
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                    <button
                                        onClick={() => handleRemove(plugin)}
                                        className={
                                            'bg-red-600 hover:bg-red-700 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors'
                                        }
                                    >
                                        Remove
                                    </button>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>

            {/* ── Version Selection Dialog ── */}
            <Dialog
                open={showVersionDialog}
                onClose={() => setShowVersionDialog(false)}
                title={`Install ${selectedPlugin?.name}`}
            >
                <div className={'space-y-4'}>
                    <div className={'flex items-center justify-between'}>
                        <p className={'text-sm text-gray-400'}>Select a version to install:</p>
                        {serverMinecraftVersion && (
                            <span className={'text-xs text-gray-500'}>
                                Server: Minecraft {serverMinecraftVersion}
                            </span>
                        )}
                    </div>

                    <div className={'grid grid-cols-2 gap-2 max-h-96 overflow-y-auto pr-1'}>
                        {pluginVersions.map((version) => {
                            const isRecommended = isRecommendedVersion(version);
                            const isSelected = selectedVersion === version.id;

                            return (
                                <button
                                    key={version.id}
                                    onClick={() => setSelectedVersion(version.id)}
                                    className={`
                                        relative p-3 rounded-lg border-2 transition-all text-left
                                        ${
                                            isSelected
                                                ? 'border-green-500 bg-green-900/20'
                                                : 'border-gray-700 bg-gray-800 hover:border-gray-600'
                                        }
                                    `}
                                >
                                    {isRecommended && (
                                        <div className={'absolute top-1 right-1'}>
                                            <span
                                                className={
                                                    'bg-green-600 text-white text-xs px-2 py-0.5 rounded-full'
                                                }
                                            >
                                                Recommended
                                            </span>
                                        </div>
                                    )}

                                    <div className={'font-medium mb-1 pr-20 text-sm'}>
                                        {version.name || version.version_number || version.id}
                                    </div>

                                    {version.minecraft_versions && version.minecraft_versions.length > 0 && (
                                        <div className={'text-xs text-gray-400 mb-1'}>
                                            MC: {version.minecraft_versions.slice(0, 3).join(', ')}
                                            {version.minecraft_versions.length > 3 && '…'}
                                        </div>
                                    )}

                                    {version.published_at && (
                                        <div className={'text-xs text-gray-500'}>
                                            {new Date(version.published_at).toLocaleDateString()}
                                        </div>
                                    )}

                                    {isSelected && (
                                        <div className={'absolute bottom-1 right-1'}>
                                            <svg
                                                className={'w-5 h-5 text-green-500'}
                                                fill={'currentColor'}
                                                viewBox={'0 0 20 20'}
                                            >
                                                <path
                                                    fillRule={'evenodd'}
                                                    d={
                                                        'M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z'
                                                    }
                                                    clipRule={'evenodd'}
                                                />
                                            </svg>
                                        </div>
                                    )}
                                </button>
                            );
                        })}
                    </div>

                    <div className={'flex justify-end gap-2 pt-2'}>
                        <button
                            onClick={() => setShowVersionDialog(false)}
                            disabled={installing}
                            className={'px-4 py-2 bg-gray-600 hover:bg-gray-700 rounded-lg text-sm transition-colors'}
                        >
                            Cancel
                        </button>
                        <button
                            onClick={handleInstall}
                            disabled={installing || !selectedVersion}
                            className={
                                'px-4 py-2 bg-green-600 hover:bg-green-700 rounded-lg text-sm font-medium disabled:opacity-50 transition-colors'
                            }
                        >
                            {installing ? 'Installing…' : 'Install'}
                        </button>
                    </div>
                </div>
            </Dialog>

            {/* ── Installation/Removal Progress Modal ── */}
            <Dialog
                open={showProgressModal}
                onClose={() => {
                    if (installProgress !== 'downloading') {
                        setShowProgressModal(false);
                    }
                }}
                title={installProgress === 'downloading' ? 'Trwa operacja...' : installProgress === 'success' ? 'Sukces!' : 'Błąd'}
            >
                <div className={'space-y-4 text-center py-6'}>
                    {installProgress === 'downloading' && (
                        <>
                            <div className={'flex justify-center'}>
                                <Spinner size={'large'} />
                            </div>
                            <p className={'text-gray-300 text-lg'}>{installMessage}</p>
                            <p className={'text-gray-400 text-sm'}>Proszę czekać...</p>
                        </>
                    )}
                    
                    {installProgress === 'success' && (
                        <>
                            <div className={'flex justify-center'}>
                                <svg className={'w-16 h-16 text-green-500'} fill={'none'} viewBox={'0 0 24 24'} stroke={'currentColor'}>
                                    <path strokeLinecap={'round'} strokeLinejoin={'round'} strokeWidth={2} d={'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'} />
                                </svg>
                            </div>
                            <p className={'text-gray-200 text-lg font-medium'}>{installMessage}</p>
                            <p className={'text-gray-400 text-sm'}>Okno zamknie się automatycznie...</p>
                        </>
                    )}
                    
                    {installProgress === 'error' && (
                        <>
                            <div className={'flex justify-center'}>
                                <svg className={'w-16 h-16 text-red-500'} fill={'none'} viewBox={'0 0 24 24'} stroke={'currentColor'}>
                                    <path strokeLinecap={'round'} strokeLinejoin={'round'} strokeWidth={2} d={'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z'} />
                                </svg>
                            </div>
                            <p className={'text-red-400 text-lg font-medium'}>{installMessage}</p>
                            <button
                                onClick={() => setShowProgressModal(false)}
                                className={'mt-4 px-4 py-2 bg-gray-600 hover:bg-gray-700 rounded-lg text-sm transition-colors'}
                            >
                                Zamknij
                            </button>
                        </>
                    )}
                </div>
            </Dialog>
        </div>
    );
};

export default PluginInstallerContainer;