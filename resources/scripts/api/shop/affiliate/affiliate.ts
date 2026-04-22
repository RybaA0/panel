import http, { FractalResponseData } from '@/api/http';

export interface AffiliateLog {
    id: number;
    type: 'reward' | 'withdraw';
    amount: number;
    timestamp: Date;
}

export const rawDataToAffiliateLogObject = ({ attributes: data }: FractalResponseData): AffiliateLog => ({
    id: data.id,
    type: data.type,
    amount: data.amount,
    timestamp: new Date(data.timestamp),
});

export interface AffiliateResponse {
    affiliateCode: string;
    affiliateUrl: string;
    ownerReward: number;
    customerReward: number;
    balance: number;
    currency: string;
    logs: AffiliateLog[];
    minimalWithdrawAmount: number;
}

export default async (): Promise<AffiliateResponse> => {
    return new Promise((resolve, reject) => {
        return http
            .get(`/api/client/shop/affiliate`)
            .then(({ data }) =>
                resolve({
                    affiliateCode: data.affiliate_code,
                    affiliateUrl: data.affiliate_url,
                    ownerReward: data.owner_reward,
                    customerReward: data.customer_reward,
                    balance: data.balance,
                    currency: data.currency,
                    logs: (data.logs.data || []).map((log: any) => rawDataToAffiliateLogObject(log)),
                    minimalWithdrawAmount: data.minimal_withdraw_amount,
                })
            )
            .catch((error) => reject(error));
    });
};