import http from '@/api/http';

export default (code: string): Promise<{ success: boolean; code: string; url: string }> => {
    return new Promise((resolve, reject) => {
        http.post('/api/client/shop/affiliate/code', { code })
            .then(({ data }) => resolve(data))
            .catch(reject);
    });
};