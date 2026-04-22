import http from '@/api/http';

export interface RenewFreeServerResponse {
    message: string;
    expireDate: string;
    renewCount: number;
}

export const renewGzFreeServer = async (uuid: string): Promise<RenewFreeServerResponse> => {
    const response = await http.post(`/api/client/gzfreeservers/renew/${uuid}`);

    return {
        message: response.data.message,
        expireDate: response.data.expire_date,
        renewCount: response.data.renew_count,
    };
};