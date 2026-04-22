import React, { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import PageContentBlock from '@/components/elements/PageContentBlock';
import useFlash from '@/plugins/useFlash';
import useSWR from 'swr';
import affiliate, { AffiliateResponse } from '@/api/shop/affiliate/affiliate';
import updateAffiliateCode from '@/api/shop/affiliate/updateAffiliateCode';
import Spinner from '@/components/elements/Spinner';
import TitledGreyBox from '@/components/elements/TitledGreyBox';
import tw from 'twin.macro';
import WithdrawForm from '@/components/shop/affilate/WithdrawForm';
import CopyOnClick from '@/components/elements/CopyOnClick';
import GreyRowBox from '@/components/elements/GreyRowBox';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faGift, faEdit } from '@fortawesome/free-solid-svg-icons';
import { format, formatDistanceToNow } from 'date-fns';
import Button from '@/components/elements/Button';
import Input from '@/components/elements/Input';

export default () => {
    const { t } = useTranslation('shop/affiliate');
    const { clearFlashes, clearAndAddHttpError, addFlash } = useFlash();
    const { data, error, mutate } = useSWR<AffiliateResponse>(['/shop/affiliate'], () => affiliate());
    const [isEditingCode, setIsEditingCode] = useState(false);
    const [newCode, setNewCode] = useState('');
    const [isSubmitting, setIsSubmitting] = useState(false);

    useEffect(() => {
        if (!error) {
            clearFlashes('affiliate');
        } else {
            clearAndAddHttpError({ key: 'affiliate', error });
        }
    }, [error]);

    const handleUpdateCode = async () => {
        if (!newCode || newCode.length < 3) {
            addFlash({
                key: 'affiliate',
                type: 'error',
                message: t('code_too_short'),
            });
            return;
        }

        if (!/^[a-zA-Z0-9_-]+$/.test(newCode)) {
            addFlash({
                key: 'affiliate',
                type: 'error',
                message: t('code_invalid'),
            });
            return;
        }

        setIsSubmitting(true);
        clearFlashes('affiliate');

        try {
            await updateAffiliateCode(newCode);
            addFlash({
                key: 'affiliate',
                type: 'success',
                message: t('code_updated'),
            });
            setIsEditingCode(false);
            setNewCode('');
            mutate();
        } catch (error: any) {
            clearAndAddHttpError({ key: 'affiliate', error });
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <PageContentBlock title={t('title')} showFlashKey={'affiliate'}>
            {!data && !error && <Spinner centered size={'large'} />}
            {data && (
                <div css={tw`w-full flex flex-wrap`}>
                    <div css={tw`w-full lg:w-1/2 lg:pr-2 pb-4 lg:pb-0`}>
                        <div css={tw`rounded shadow-md bg-neutral-700 mb-4`}>
                            <div css={tw`bg-neutral-900 rounded-t p-3 border-b border-black`}>
                                <p css={tw`text-sm uppercase`}>{t('reward_log')}</p>
                            </div>
                        </div>
                        {data.logs.map((log) => (
                            <GreyRowBox key={`affiliate-log-${log.id}`}>
                                <div css={tw`flex items-center truncate w-full md:flex-1`}>
                                    <div css={tw`mr-4`}>
                                        {log.type === 'reward' ? (
                                            <FontAwesomeIcon icon={faGift} css={tw`text-yellow-200`} />
                                        ) : (
                                            <FontAwesomeIcon icon={faArrowRight} css={tw`text-cyan-300`} />
                                        )}
                                    </div>
                                    <div css={tw`flex flex-col truncate`}>
                                        <p css={tw`mt-1 md:mt-0 text-neutral-300 font-mono truncate`}>
                                            {log.amount} {data.currency}
                                        </p>
                                    </div>
                                </div>
                                <div css={tw`flex-1 md:flex-none md:w-48 mt-4 md:mt-0 md:ml-8 md:text-center`}>
                                    <p title={format(log.timestamp, 'ddd, MMMM do, yyyy HH:mm:ss')} css={tw`text-sm`}>
                                        {formatDistanceToNow(log.timestamp, {
                                            includeSeconds: true,
                                            addSuffix: true,
                                        })}
                                    </p>
                                    <p css={tw`text-2xs text-neutral-500 uppercase mt-1`}>{t('date')}</p>
                                </div>
                            </GreyRowBox>
                        ))}
                        {data.logs.length < 1 && (
                            <p className={'text-sm text-center text-gray-300'}>{t('no_rewards')}</p>
                        )}
                    </div>
                    <div css={tw`w-full lg:w-1/2 grid gap-4 lg:pl-2`}>
                        <TitledGreyBox title={t('details')}>
                            <div className={'grid grid-cols-1 gap-2'}>
                                {!isEditingCode ? (
                                    <>
                                        <div css={tw`flex flex-wrap gap-2 items-center`}>
                                            <span css={tw`w-48 font-bold`}>{t('referral_url')}:</span>
                                            <CopyOnClick text={data.affiliateUrl}>
                                                <span css={tw`flex-1 text-blue-400 hover:text-blue-500 hover:underline`}>
                                                    {data.affiliateUrl}
                                                </span>
                                            </CopyOnClick>
                                            <button
                                                onClick={() => setIsEditingCode(true)}
                                                css={tw`text-sm text-neutral-400 hover:text-neutral-200 transition-colors`}
                                                title={t('edit_code')}
                                            >
                                                <FontAwesomeIcon icon={faEdit} />
                                            </button>
                                        </div>
                                    </>
                                ) : (
                                    <div css={tw`space-y-3`}>
                                        <div>
                                            <label css={tw`block text-sm font-medium mb-1`}>{t('new_code')}:</label>
                                            <Input
                                                type="text"
                                                value={newCode}
                                                onChange={(e: React.ChangeEvent<HTMLInputElement>) => setNewCode(e.target.value)}
                                                placeholder={t('code_placeholder')}
                                                css={tw`w-full`}
                                            />
                                            <p css={tw`text-xs text-neutral-400 mt-1`}>
                                                {t('code_hint')}
                                            </p>
                                        </div>
                                        <div css={tw`flex gap-2`}>
                                            <Button
                                                onClick={handleUpdateCode}
                                                disabled={isSubmitting}
                                                css={tw`flex-1`}
                                            >
                                                {isSubmitting ? t('saving') : t('save')}
                                            </Button>
                                            <Button
                                                onClick={() => {
                                                    setIsEditingCode(false);
                                                    setNewCode('');
                                                }}
                                                disabled={isSubmitting}
                                                css={tw`flex-1`}
                                                color="grey"
                                            >
                                                {t('cancel')}
                                            </Button>
                                        </div>
                                    </div>
                                )}
                                <div css={tw`flex flex-wrap gap-2`}>
                                    <span css={tw`w-48 font-bold`}>{t('your_commission')}:</span>
                                    <span css={tw`flex-1`}>{data.ownerReward}%</span>
                                </div>
                                <div css={tw`flex flex-wrap gap-2`}>
                                    <span css={tw`w-48 font-bold`}>{t('customer_discount')}:</span>
                                    <span css={tw`flex-1`}>{data.customerReward}%</span>
                                </div>
                                <div css={tw`flex flex-wrap gap-2`}>
                                    <span css={tw`w-48 font-bold`}>{t('reward_balance')}:</span>
                                    <span css={tw`flex-1`}>
                                        {data.balance} {data.currency}
                                    </span>
                                </div>
                            </div>
                        </TitledGreyBox>
                        <WithdrawForm
                            currency={data.currency}
                            minimalWithdrawAmount={data.minimalWithdrawAmount}
                            onUpdate={() => mutate()}
                        />
                    </div>
                </div>
            )}
        </PageContentBlock>
    );
};