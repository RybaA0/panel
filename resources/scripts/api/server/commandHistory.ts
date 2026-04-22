import http from '@/api/http';

export interface CommandHistory {
    id: number;
    command: string;
    userId: number;
    executedAt: string;
    user?: {
        id: number;
        username: string;
        email: string;
    };
}

export const getCommandHistory = (uuid: string): Promise<CommandHistory[]> => {
    return new Promise((resolve, reject) => {
        http.get(`/api/client/servers/${uuid}/command-history`)
            .then(({ data }) => {
                console.log('[CommandHistory API] Raw response:', data);
                // API returns { data: [{ attributes: {...} }] }
                const commands = (data.data || []).map((item: any) => item.attributes);
                console.log('[CommandHistory API] Mapped commands:', commands);
                resolve(commands);
            })
            .catch((error) => {
                console.error('[CommandHistory API] Error:', error);
                reject(error);
            });
    });
};

export const saveCommand = (uuid: string, command: string): Promise<CommandHistory> => {
    return new Promise((resolve, reject) => {
        http.post(`/api/client/servers/${uuid}/command-history`, { command })
            .then(({ data }) => resolve(data))
            .catch(reject);
    });
};