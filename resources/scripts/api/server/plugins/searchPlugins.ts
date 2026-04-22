import http from '@/api/http';

export interface PluginProvider {
    name: string;
    enabled: boolean;
}

export interface PluginSearchResult {
    name: string;
    slug: string;
    description: string;
    author: string;
    downloads: number;
    url: string;
    icon?: string;
    provider: string;
}

export interface PluginInstallResponse {
    success: boolean;
    message: string;
}

export interface PluginInstallerSettings {
    enabled: boolean;
    allowed_eggs: number[];
    providers: PluginProvider[];
}

/**
 * Get plugin installer settings
 */
export const getPluginInstallerSettings = async (uuid: string): Promise<PluginInstallerSettings> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/plugins/settings`);
    return data;
};

/**
 * Search for plugins across all enabled providers
 */
export const searchPlugins = async (
    uuid: string,
    query: string,
    provider?: string
): Promise<PluginSearchResult[]> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/plugins/search`, {
        params: { query, provider },
    });
    return data.data;
};

/**
 * Install a plugin on the server
 */
export const installPlugin = async (
    uuid: string,
    provider: string,
    slug: string
): Promise<PluginInstallResponse> => {
    const { data } = await http.post(`/api/client/servers/${uuid}/plugins/install`, {
        provider,
        slug,
    });
    return data;
};