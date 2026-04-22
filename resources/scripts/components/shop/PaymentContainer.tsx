import React, { useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import PageContentBlock from '@/components/elements/PageContentBlock';
import tw from 'twin.macro';
import styled from 'styled-components/macro';
import PayPalBox from '@/components/shop/payment/PayPalBox';
import StripeBox from '@/components/shop/payment/StripeBox';
import useSWR from 'swr';
import getDetails from '@/api/shop/payment/getDetails';
import useFlash from '@/plugins/useFlash';
import Spinner from '@/components/elements/Spinner';
import Button from '@/components/elements/Button';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faWallet, faFileInvoice, faCheckCircle, faTimesCircle } from '@fortawesome/free-solid-svg-icons';
import { Link } from 'react-router-dom';
import { useParams } from 'react-router';

const Code = styled.code`
    ${tw`font-mono py-1 px-2 bg-neutral-900 rounded text-sm inline-block`}
`;

const FadeIn = styled.div<{ delay?: number }>`
    ${tw`w-full`}
    animation: fadeIn 0.5s ease-in;
    animation-delay: ${props => props.delay || 0}ms;
    animation-fill-mode: both;

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;

const GlassBalanceCard = styled.div`
    ${tw`rounded-lg shadow-2xl p-6 mb-6 sticky top-4`}
    background: linear-gradient(135deg, rgba(6, 182, 212, 0.15) 0%, rgba(8, 145, 178, 0.15) 100%);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.18);
    transition: all 0.3s ease;
    
    &:hover {
        transform: translateY(-2px);
        background: linear-gradient(135deg, rgba(6, 182, 212, 0.2) 0%, rgba(8, 145, 178, 0.2) 100%);
        box-shadow: 0 25px 30px -5px rgba(0, 0, 0, 0.4), 0 15px 15px -5px rgba(0, 0, 0, 0.05);
        border-color: rgba(255, 255, 255, 0.25);
    }
`;

const GlassTransactionCard = styled.div<{ completed: boolean }>`
    ${tw`rounded-lg shadow-md p-4 mb-3 border-l-4`}
    background: rgba(255, 255, 255, 0.04);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-left-color: ${props => props.completed ? 'rgba(34, 197, 94, 0.8)' : 'rgba(234, 179, 8, 0.8)'};
    border-right: 1px solid rgba(255, 255, 255, 0.08);
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    transition: all 0.3s ease;
    
    &:hover {
        background: rgba(255, 255, 255, 0.08);
        transform: translateX(4px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.2), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        border-right-color: rgba(255, 255, 255, 0.15);
        border-top-color: rgba(255, 255, 255, 0.15);
        border-bottom-color: rgba(255, 255, 255, 0.15);
    }
`;

const SectionTitle = styled.h2`
    ${tw`text-2xl font-bold text-neutral-100 mb-4 flex items-center`}
`;

export interface DetailsResponse {
    stripeKey: string;
    enabled: PaymentEnabledInterface;
    minAmount: number;
    maxAmount: number;
    paymentState: string;
    paymentMessage: string;
    balance: number;
    transactions: any[];
    currency: string;
}

export interface PaymentEnabledInterface {
    paypal: number;
    stripe: number;
}

export default () => {
    const { t } = useTranslation('shop/payments');
    // eslint-disable-next-line @typescript-eslint/ban-ts-comment
    // @ts-ignore
    const { provider, sessionId } = useParams();

    const { clearFlashes, clearAndAddHttpError, addFlash } = useFlash();

    const search = window.location.search;
    const params = new URLSearchParams(search);
    const PayerID = params.get('PayerID');
    let session = params.get('paymentId');

    if (provider === 'stripe') {
        session = sessionId || '';
    }

    const { data, error } = useSWR<DetailsResponse>([provider, session, PayerID, '/payment/details'], (provider, session, PayerID) => getDetails(provider, session, PayerID), {
        revalidateOnFocus: false,
    });

    useEffect(() => {
        if (!error) {
            clearFlashes('payments');
        } else {
            clearAndAddHttpError({ key: 'payments', error });
        }
    }, [error]);

    useEffect(() => {
        if (data) {
            clearFlashes('payments');

            if (data.paymentState === 'success') {
                addFlash({ key: 'payments', message: data.paymentMessage, type: 'success', title: 'Success' });
            }

            if (data.paymentState === 'error') {
                addFlash({ key: 'payments', message: data.paymentMessage, type: 'error', title: 'Error' });
            }
        }
    }, [data]);

    return (
        <PageContentBlock title={t('title')} showFlashKey={'payments'}>
            {!data ? (
                <div css={tw`w-full`}>
                    <Spinner size={'large'} centered />
                </div>
            ) : (
                <div css={tw`flex flex-col lg:flex-row gap-6`}>
                    {/* Left Column - Payment Methods */}
                    <FadeIn css={tw`w-full lg:w-1/2`} delay={0}>
                        <SectionTitle>
                            <FontAwesomeIcon icon={faWallet} css={tw`mr-3 text-cyan-400`} />
                            {t('top_up_methods')}
                        </SectionTitle>
                        
                        <div css={tw`space-y-4`}>
                            {data.enabled.paypal === 1 && (
                                <FadeIn delay={100}>
                                    <PayPalBox 
                                        enabled={data.enabled} 
                                        minAmount={data.minAmount} 
                                        maxAmount={data.maxAmount} 
                                        currency={data.currency} 
                                    />
                                </FadeIn>
                            )}
                            
                            {data.enabled.stripe === 1 && (
                                <FadeIn delay={200}>
                                    <StripeBox 
                                        enabled={data.enabled} 
                                        minAmount={data.minAmount} 
                                        maxAmount={data.maxAmount} 
                                        currency={data.currency} 
                                        stripeKey={data.stripeKey} 
                                    />
                                </FadeIn>
                            )}
                            
                            {data.enabled.paypal === 0 && data.enabled.stripe === 0 && (
                                <div css={tw`rounded-lg p-6 text-center text-neutral-400`}>
                                    <p>{t('no_payment_methods')}</p>
                                </div>
                            )}
                        </div>
                    </FadeIn>

                    {/* Right Column - Balance and Transactions */}
                    <FadeIn css={tw`w-full lg:w-1/2`} delay={300}>
                        {/* Balance Card */}
                        <GlassBalanceCard>
                            <div css={tw`flex items-center justify-between mb-2`}>
                                <div css={tw`flex items-center`}>
                                    <FontAwesomeIcon icon={faWallet} css={tw`text-3xl text-cyan-400 mr-4`} />
                                    <div>
                                        <p css={tw`text-neutral-300 text-sm opacity-90`}>{t('your_balance')}</p>
                                        <p css={tw`text-white text-4xl font-bold`}>
                                            {Number(data.balance).toFixed(2)} {data.currency}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div css={tw`mt-4 pt-4 border-t border-white border-opacity-20`}>
                                <p css={tw`text-neutral-300 text-xs opacity-75`}>
                                    {t('min_max', { min: data.minAmount, max: data.maxAmount, currency: data.currency })}
                                </p>
                            </div>
                        </GlassBalanceCard>

                        {/* Transaction History */}
                        <SectionTitle>
                            <FontAwesomeIcon icon={faFileInvoice} css={tw`mr-3 text-cyan-400`} />
                            {t('transaction_history')}
                        </SectionTitle>

                        <div css={tw`space-y-3 max-h-screen overflow-y-auto pr-2`}>
                            {data.transactions.length < 1 ? (
                                <div css={tw`rounded-lg p-8 text-center`}>
                                    <FontAwesomeIcon icon={faFileInvoice} css={tw`text-4xl text-neutral-500 mb-3`} />
                                    <p css={tw`text-neutral-400`}>{t('no_transactions')}</p>
                                </div>
                            ) : (
                                data.transactions.map((item, key) => (
                                    <FadeIn key={key} delay={400 + (key * 50)}>
                                        <GlassTransactionCard completed={item.completed === 1}>
                                            <div css={tw`flex items-center justify-between mb-3`}>
                                                <div css={tw`flex items-center`}>
                                                    <div css={tw`mr-3`}>
                                                        <FontAwesomeIcon 
                                                            icon={item.completed === 1 ? faCheckCircle : faTimesCircle} 
                                                            css={item.completed === 1 ? tw`text-green-400 text-xl` : tw`text-yellow-400 text-xl`}
                                                        />
                                                    </div>
                                                    <div>
                                                        <p css={tw`text-neutral-100 font-semibold text-lg`}>
                                                            {item.amount} {data.currency}
                                                        </p>
                                                        <p css={tw`text-neutral-400 text-xs`}>
                                                            {item.payment_type.charAt(0).toUpperCase() + item.payment_type.slice(1)}
                                                        </p>
                                                    </div>
                                                </div>
                                                <div css={tw`text-right`}>
                                                    <p css={tw`text-neutral-300 text-sm mb-1`}>
                                                        {new Date(item.created_at).toLocaleDateString('en-US', {
                                                            year: 'numeric',
                                                            month: 'short',
                                                            day: 'numeric',
                                                            hour: '2-digit',
                                                            minute: '2-digit'
                                                        })}
                                                    </p>
                                                    <Link to={`/api/client/shop/payment/invoice/${item.id}`} rel={'noreferrer'} target={'_blank'}>
                                                        <Button size={'xsmall'} color={'primary'}>
                                                            <FontAwesomeIcon icon={faFileInvoice} css={tw`mr-1`} />
                                                            {t('invoice')}
                                                        </Button>
                                                    </Link>
                                                </div>
                                            </div>
                                            
                                            <div css={tw`flex items-center justify-between text-xs pt-2 border-t border-neutral-600 border-opacity-50`}>
                                                <span css={tw`text-neutral-400`}>
                                                    {t('status')}: {item.completed === 1 ?
                                                        <span css={tw`text-green-400 font-semibold`}>{t('completed')}</span> :
                                                        <span css={tw`text-yellow-400 font-semibold`}>{t('pending')}</span>
                                                    }
                                                </span>
                                                <span css={tw`text-neutral-500`}>ID: {item.id}</span>
                                            </div>
                                        </GlassTransactionCard>
                                    </FadeIn>
                                ))
                            )}
                        </div>
                    </FadeIn>
                </div>
            )}
        </PageContentBlock>
    );
};
