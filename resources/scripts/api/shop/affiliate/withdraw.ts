import http from '@/api/http';

export default (amount: string): Promise<void> => {
    return new Promise((resolve, reject) => {
        http.post('/api/client/shop/affiliate/withdraw', {
            amount,
        })
            .then(() => resolve())
            .catch(reject);
    });
};