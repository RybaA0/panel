import http from '@/api/http';

export interface PluginProvider {
    name: string;
    enabled: boolean;
}

export interface PluginInstallerSettings {
    enabled: boolean;
    allowed_eggs: number[];
    providers: PluginProvider[];
}

export interface PluginSearchResult {
    id: string;
    name: string;
    slug: string;
    description: string;
    author: string;
    downloads: number;
    url: string;
    icon?: string;
    provider: string;
    categories?: string[];
}

export interface PluginVersion {
    id: string;
    name: string;
    version_number?: string;
    downloads?: number;
    published_at?: string;
    minecraft_versions?: string[];
    loaders?: string[];
}

export interface InstalledPlugin {
    plugin_id: string;
    provider: string;
    version_id: string;
    plugin_name: string;
    plugin_icon?: string;
    plugin_author?: string;
    file_name: string;
    installed_at: string;
    latest_version_id?: string;
    latest_version_name?: string;
    has_update: boolean;
}

export interface PluginSearchParams {
    provider: string;
    page: number;
    page_size: number;
    search_query?: string;
    minecraft_version?: string;
    plugin_loader?: string;
    sort?: string;
}

/**
 * Get plugin installer settings for this server
 */
export const getPluginInstallerSettings = async (uuid: string): Promise<PluginInstallerSettings> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/minecraft/plugins/settings`);
    return data;
};

/**
 * Get server's Minecraft version
 */
export const getServerMinecraftVersion = async (uuid: string): Promise<{ minecraft_version: string | null; detected_from: string | null }> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/minecraft/plugins/server-version`);
    return data;
};

/**
 * Search for plugins
 */
export const searchPlugins = async (
    uuid: string,
    params: PluginSearchParams
): Promise<{ data: PluginSearchResult[]; meta: any }> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/minecraft/plugins`, {
        params,
    });
    return data;
};

/**
 * Get plugin versions
 */
export const getPluginVersions = async (
    uuid: string,
    pluginId: string,
    provider: string,
    minecraftVersion?: string,
    pluginLoader?: string
): Promise<{ project: any; versions: PluginVersion[] }> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/minecraft/plugins/${pluginId}/versions`, {
        params: {
            provider,
            minecraft_version: minecraftVersion,
            plugin_loader: pluginLoader,
        },
    });
    return data;
};

/**
 * Get Minecraft versions for filtering
 */
export const getMinecraftVersions = async (uuid: string, provider: string): Promise<string[]> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/minecraft/plugins/minecraft-versions`, {
        params: { provider },
    });
    return data;
};

/**
 * Get plugin loaders for filtering
 */
export const getPluginLoaders = async (uuid: string, provider: string): Promise<string[]> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/minecraft/plugins/loaders`, {
        params: { provider },
    });
    return data;
};

/**
 * Install a plugin
 */
export const installPlugin = async (
    uuid: string,
    provider: string,
    pluginId: string,
    version: string,
    pluginName?: string,
    pluginIcon?: string,
    pluginAuthor?: string
): Promise<void> => {
    await http.post(`/api/client/servers/${uuid}/minecraft/plugins/install`, {
        provider,
        plugin_id: pluginId,
        version,
        plugin_name: pluginName,
        plugin_icon: pluginIcon,
        plugin_author: pluginAuthor,
    });
};

/**
 * Get list of installed plugins
 */
export const getInstalledPlugins = async (uuid: string): Promise<InstalledPlugin[]> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/minecraft/plugins/installed`);
    return data.data;
};

/**
 * Remove an installed plugin
 */
export const removePlugin = async (uuid: string, pluginId: string, provider?: string): Promise<void> => {
    await http.delete(`/api/client/servers/${uuid}/minecraft/plugins/${pluginId}`, {
        params: { provider },
    });
};