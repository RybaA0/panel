import useSWR, { ConfigInterface, responseInterface } from 'swr';
import { AxiosError } from 'axios';
import http, { FractalResponseData, PaginatedResult, QueryBuilderParams, withQueryBuilderParams } from '@/api/http';
import { toPaginatedSet } from '@definitions/helpers';
import useFilteredObject from '@/plugins/useFilteredObject';
import { useServerSWRKey } from '@/plugins/useSWRKey';
import { ServerContext } from '@/state/server';

export interface ServerLog {
    id: number;
    serverId: number;
    level: 'info' | 'warning' | 'error' | 'critical';
    type: string;
    message: string;
    details: Record<string, any> | null;
    timestamp: Date;
}

export type ServerLogFilters = QueryBuilderParams<'level' | 'type', 'timestamp' | 'level' | 'type'>;

const toServerLog = ({ attributes }: FractalResponseData): ServerLog => {
    return {
        id: attributes.id,
        serverId: attributes.server_id,
        level: attributes.level,
        type: attributes.type,
        message: attributes.message,
        details: attributes.details,
        timestamp: new Date(attributes.timestamp),
    };
};

const useServerLogs = (
    filters?: ServerLogFilters,
    config?: ConfigInterface<PaginatedResult<ServerLog>, AxiosError>
): responseInterface<PaginatedResult<ServerLog>, AxiosError> => {
    const uuid = ServerContext.useStoreState((state) => state.server.data?.uuid);
    const key = useServerSWRKey(['server-logs', useFilteredObject(filters || {})]);

    return useSWR<PaginatedResult<ServerLog>>(
        key,
        async () => {
            const { data } = await http.get(`/api/client/servers/${uuid}/server-logs`, {
                params: withQueryBuilderParams(filters),
            });

            return toPaginatedSet(data, toServerLog);
        },
        { revalidateOnMount: false, ...(config || {}) }
    );
};

export { useServerLogs };