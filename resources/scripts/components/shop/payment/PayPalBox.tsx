import React, { useState } from 'react';
import { useTranslation } from 'react-i18next';
import tw from 'twin.macro';
import TitledGreyBox from '@/components/elements/TitledGreyBox';
import useFlash from '@/plugins/useFlash';
import { Form, Formik, FormikHelpers } from 'formik';
import startTransaction from '@/api/shop/payment/startTransaction';
import { number, object } from 'yup';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import Button from '@/components/elements/Button';
import Field from '@/components/elements/Field';
import { PaymentEnabledInterface } from '@/components/shop/PaymentContainer';

interface Props {
    enabled: PaymentEnabledInterface;
    minAmount: number;
    maxAmount: number;
    currency: string;
}

interface CheckoutValues {
    amount: number;
}

export default ({ enabled, minAmount, maxAmount, currency }: Props) => {
    const { t } = useTranslation('shop/payments');
    const { clearFlashes, clearAndAddHttpError } = useFlash();

    const [ isSubmit, setSubmit ] = useState(false);

    const submit = ({ amount }: CheckoutValues, { setSubmitting }: FormikHelpers<CheckoutValues>) => {
        clearFlashes('payments');
        setSubmitting(false);
        setSubmit(true);

        startTransaction('paypal', amount).then((data) => {
            setSubmit(false);
            clearFlashes('payments');
            window.location = data.data.redirectUrl;
        }).catch((error) => {
            setSubmit(false);
            clearAndAddHttpError({ key: 'payments', error });
        });
    };

    return (
        <div css={tw`w-full`}>
            <TitledGreyBox title={t('paypal_title')}>
                <Formik
                    onSubmit={submit}
                    initialValues={{ amount: 0 }}
                    validationSchema={object().shape({
                        amount: number().required().min(minAmount).max(maxAmount),
                    })}
                >
                    <React.Fragment>
                        <SpinnerOverlay visible={isSubmit} size={'large'} />
                        <Form>
                            <div css={tw`flex flex-wrap`}>
                                <p css={tw`text-sm pb-4`}>
                                    {t('stripe_redirect', { provider: 'PayPal' }).split('{{provider}}')[0]}
                                    <a href={'https://paypal.com/'} target={'_blank'} rel={'noreferrer'}>PayPal</a>
                                    {t('stripe_redirect', { provider: 'PayPal' }).split('{{provider}}')[1]}
                                </p>
                                <div css={tw`mb-6 w-full pt-2`}>
                                    <Field
                                        name={'amount'}
                                        label={t('amount', { currency })}
                                        type={'number'}
                                    />
                                </div>
                            </div>
                            <div css={tw`flex justify-end`}>
                                <Button type={'submit'} disabled={isSubmit}>{t('start_payment')}</Button>
                            </div>
                        </Form>
                    </React.Fragment>
                </Formik>
            </TitledGreyBox>
        </div>
    );
};
