import React from 'react';
import TitledGreyBox from '@/components/elements/TitledGreyBox';
import { Form, Formik, FormikHelpers } from 'formik';
import useFlash from '@/plugins/useFlash';
import Button from '@/components/elements/Button';
import Field from '@/components/elements/Field';
import { number, object } from 'yup';
import withdraw from '@/api/shop/affiliate/withdraw';
import { Alert } from '@/components/elements/alert';
import tw from 'twin.macro';

interface Props {
    currency: string;
    minimalWithdrawAmount: number;
    onUpdate: () => void;
}

interface Values {
    amount: string;
}

export default ({ currency, onUpdate, minimalWithdrawAmount }: Props) => {
    const { clearFlashes, clearAndAddHttpError } = useFlash();

    const handleWithdraw = ({ amount }: Values, { setSubmitting, resetForm }: FormikHelpers<Values>) => {
        clearFlashes();

        withdraw(amount)
            .then(() => {
                resetForm();
                onUpdate();
            })
            .catch((error) => clearAndAddHttpError({ key: 'affiliate', error }))
            .finally(() => setSubmitting(false));
    };

    return (
        <TitledGreyBox title={'Withdrawn balance'}>
            <Formik
                initialValues={{ amount: '' }}
                onSubmit={handleWithdraw}
                validationSchema={object().shape({
                    amount: number().required().min(minimalWithdrawAmount),
                })}
            >
                {({ isSubmitting, values }) => (
                    <Form>
                        <Alert type={'warning'} css={tw`mb-4`}>
                            Minimal withdraw amount is {minimalWithdrawAmount} {currency}.
                        </Alert>
                        <Field
                            name={'amount'}
                            label={'Amount'}
                            type={'number'}
                            step={'0.01'}
                            description={'Please enter the amount for withdrawal.'}
                        />
                        <div className={'text-right'}>
                            <Button
                                type={'button'}
                                color={'green'}
                                disabled={
                                    isSubmitting ||
                                    parseFloat(values.amount === '' ? '0' : values.amount) < minimalWithdrawAmount
                                }
                                isLoading={isSubmitting}
                            >
                                Withdraw
                            </Button>
                        </div>
                    </Form>
                )}
            </Formik>
        </TitledGreyBox>
    );
};