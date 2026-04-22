import http from '@/api/http';

export interface Subdomain {
    id: number;
    subdomain: string;
    fullDomain: string;
    target: string;
    port: number;
    status: string;
    error_message?: string;
    cloudflare_record_id?: string;
    created_at: string;
    updated_at: string;
}

export interface SubdomainResponse {
    subdomains: Subdomain[];
}

export default async (uuid: string): Promise<SubdomainResponse> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/subdomains`);
    
    // Fractal wraps data in { object: '...', attributes: {...} }
    // We need to extract the attributes from each item
    const subdomains = (data.data || []).map((item: any) => item.attributes);
    
    return { subdomains };
};