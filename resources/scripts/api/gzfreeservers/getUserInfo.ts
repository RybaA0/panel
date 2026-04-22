import useSWR, { ConfigInterface, responseInterface } from 'swr';
import { AxiosError } from 'axios';
import http from '@/api/http';

export interface GzFreeUserInfo {
    freeServersUsed: number;
    freeServersLimit: number;
    canCreate: boolean;
    systemEnabled: boolean;
}

export const useGzFreeUserInfo = (
    config?: ConfigInterface<GzFreeUserInfo, AxiosError>
): responseInterface<GzFreeUserInfo, AxiosError> => {
    return useSWR<GzFreeUserInfo>(
        '/api/client/gzfreeservers/user-info',
        async () => {
            const { data } = await http.get('/api/client/gzfreeservers/user-info');
            return {
                freeServersUsed: data.free_servers_used,
                freeServersLimit: data.free_servers_limit,
                canCreate: data.can_create,
                systemEnabled: data.system_enabled,
            };
        },
        { revalidateOnMount: true, ...(config || {}) }
    );
};

export const getGzFreeUserInfo = async (): Promise<GzFreeUserInfo> => {
    const { data } = await http.get('/api/client/gzfreeservers/user-info');
    return {
        freeServersUsed: data.free_servers_used,
        freeServersLimit: data.free_servers_limit,
        canCreate: data.can_create,
        systemEnabled: data.system_enabled,
    };
};