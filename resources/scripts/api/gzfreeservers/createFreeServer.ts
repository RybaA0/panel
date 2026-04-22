import http from '@/api/http';

export interface CreateFreeServerRequest {
    packageId: number;
    eggId: number;
    name?: string;
}

export interface CreateFreeServerResponse {
    uuid: string;
    name: string;
    expireDate: string;
}

export const createGzFreeServer = async (data: CreateFreeServerRequest): Promise<CreateFreeServerResponse> => {
    const response = await http.post('/api/client/gzfreeservers/create', {
        package_id: data.packageId,
        egg_id: data.eggId,
        name: data.name,
    });

    return {
        uuid: response.data.uuid,
        name: response.data.name,
        expireDate: response.data.expire_date,
    };
};