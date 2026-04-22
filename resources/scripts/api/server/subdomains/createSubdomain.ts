import http from '@/api/http';

export interface CreateSubdomainRequest {
    subdomain: string;
    domain_id: number;
}

export default async (uuid: string, payload: CreateSubdomainRequest): Promise<any> => {
    const { data } = await http.post(`/api/client/servers/${uuid}/subdomains`, payload);
    return data.data;
};