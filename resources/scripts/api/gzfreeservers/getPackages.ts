import useSWR, { ConfigInterface, responseInterface } from 'swr';
import { AxiosError } from 'axios';
import http, { FractalResponseData } from '@/api/http';

export interface EggInfo {
    id: number;
    name: string;
    description: string;
}

export interface FreePackage {
    id: number;
    name: string;
    description: string;
    memory: number;
    disk: number;
    cpu: number;
    swap: number;
    io: number;
    databases: number;
    allocations: number;
    backups: number;
    dockerImage: string;
    nodeIds: number[];
    eggIds: number[];
    eggs: EggInfo[];
    isActive: boolean;
    activeServersCount: number;
}

const toFreePackage = ({ attributes }: FractalResponseData): FreePackage => {
    return {
        id: attributes.id,
        name: attributes.name,
        description: attributes.description,
        memory: attributes.memory,
        disk: attributes.disk,
        cpu: attributes.cpu,
        swap: attributes.swap,
        io: attributes.io,
        databases: attributes.databases,
        allocations: attributes.allocations,
        backups: attributes.backups,
        dockerImage: attributes.docker_image,
        nodeIds: attributes.node_ids,
        eggIds: attributes.egg_ids,
        eggs: attributes.eggs || [],
        isActive: attributes.is_active,
        activeServersCount: attributes.active_servers_count,
    };
};

export const useGzFreePackages = (
    config?: ConfigInterface<FreePackage[], AxiosError>
): responseInterface<FreePackage[], AxiosError> => {
    return useSWR<FreePackage[]>(
        '/api/client/gzfreeservers/packages',
        async () => {
            const { data } = await http.get('/api/client/gzfreeservers/packages');
            return data.data.map(toFreePackage);
        },
        { revalidateOnMount: true, ...(config || {}) }
    );
};

export const getGzFreePackages = async (): Promise<FreePackage[]> => {
    const { data } = await http.get('/api/client/gzfreeservers/packages');
    return data.data.map(toFreePackage);
};