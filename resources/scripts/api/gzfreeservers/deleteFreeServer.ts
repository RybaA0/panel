import http from '@/api/http';

export interface DeleteFreeServerResponse {
    message: string;
}

export const deleteGzFreeServer = async (uuid: string): Promise<DeleteFreeServerResponse> => {
    const response = await http.delete(`/api/client/gzfreeservers/delete/${uuid}`);

    return {
        message: response.data.message,
    };
};