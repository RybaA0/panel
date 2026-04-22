import http from '@/api/http';
import { SubdomainDomain } from './getServerSubdomains';

export default async (uuid: string): Promise<SubdomainDomain[]> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/subdomains/domains`);
    return data.data || [];
};