import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import register from '@/api/auth/register';
import LoginFormContainer from '@/components/auth/LoginFormContainer';
import { useStoreState } from 'easy-peasy';
import { Formik, FormikHelpers } from 'formik';
import { object, string, ref as yupRef } from 'yup';
import Field from '@/components/elements/Field';
import tw from 'twin.macro';
import Button from '@/components/elements/Button';
import Reaptcha from 'reaptcha';
import useFlash from '@/plugins/useFlash';

interface Values {
    username: string;
    email: string;
    password: string;
    passwordConfirmation: string;
    nameFirst: string;
    nameLast: string;
}

const RegisterContainer = () => {
    const ref = React.createRef<Reaptcha>();
    const [token, setToken] = useState('');

    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const { enabled: recaptchaEnabled, siteKey } = useStoreState((state) => state.settings.data!.recaptcha);

    React.useEffect(() => {
        clearFlashes();
    }, []);

    const onSubmit = (values: Values, { setSubmitting }: FormikHelpers<Values>) => {
        clearFlashes();

        // If recaptcha is enabled and no token is set, request one
        if (recaptchaEnabled && !token) {
            ref.current!.execute().catch((error) => {
                console.error(error);
                setSubmitting(false);
                clearAndAddHttpError({ error });
            });

            return;
        }

        register({ ...values, recaptchaData: token })
            .then((response) => {
                if (response.complete) {
                    // @ts-expect-error this is valid
                    window.location = response.intended || '/';
                    return;
                }
            })
            .catch((error) => {
                console.error(error);
                setToken('');

                if (ref.current) {
                    ref.current.reset();
                }

                setSubmitting(false);
                clearAndAddHttpError({ error });
            });
    };

    return (
        <Formik
            onSubmit={onSubmit}
            initialValues={{ username: '', email: '', password: '', passwordConfirmation: '', nameFirst: '', nameLast: '' }}
            validationSchema={object().shape({
                username: string()
                    .min(3, 'Username must be at least 3 characters.')
                    .max(191, 'Username must not exceed 191 characters.')
                    .matches(/^[a-zA-Z0-9_]+$/, 'Username can only contain letters, numbers, and underscores.')
                    .required('A username is required.'),
                email: string()
                    .email('A valid email address must be provided.')
                    .max(191, 'Email must not exceed 191 characters.')
                    .required('An email address is required.'),
                nameFirst: string()
                    .min(1, 'First name is required.')
                    .max(191, 'First name must not exceed 191 characters.')
                    .required('Your first name is required.'),
                nameLast: string()
                    .min(1, 'Last name is required.')
                    .max(191, 'Last name must not exceed 191 characters.')
                    .required('Your last name is required.'),
                password: string()
                    .min(8, 'Password must be at least 8 characters.')
                    .required('A password is required.'),
                passwordConfirmation: string()
                    .oneOf([yupRef('password')], 'Passwords must match.')
                    .required('Password confirmation is required.'),
            })}
        >
            {({ isSubmitting, setSubmitting, submitForm }) => (
                <LoginFormContainer title={'Create Account'} css={tw`w-full flex`}>
                    <Field
                        light
                        type={'text'}
                        label={'Username'}
                        name={'username'}
                        disabled={isSubmitting}
                        autoComplete={'username'}
                    />
                    <div css={tw`mt-6`}>
                        <Field
                            light
                            type={'email'}
                            label={'Email'}
                            name={'email'}
                            disabled={isSubmitting}
                            autoComplete={'email'}
                        />
                    </div>
                    <div css={tw`mt-6`}>
                        <Field
                            light
                            type={'text'}
                            label={'First Name'}
                            name={'nameFirst'}
                            disabled={isSubmitting}
                            autoComplete={'given-name'}
                        />
                    </div>
                    <div css={tw`mt-6`}>
                        <Field
                            light
                            type={'text'}
                            label={'Last Name'}
                            name={'nameLast'}
                            disabled={isSubmitting}
                            autoComplete={'family-name'}
                        />
                    </div>
                    <div css={tw`mt-6`}>
                        <Field
                            light
                            type={'password'}
                            label={'Password'}
                            name={'password'}
                            disabled={isSubmitting}
                            autoComplete={'new-password'}
                        />
                    </div>
                    <div css={tw`mt-6`}>
                        <Field
                            light
                            type={'password'}
                            label={'Confirm Password'}
                            name={'passwordConfirmation'}
                            disabled={isSubmitting}
                            autoComplete={'new-password'}
                        />
                    </div>
                    <div css={tw`mt-6`}>
                        <Button type={'submit'} size={'xlarge'} isLoading={isSubmitting} disabled={isSubmitting}>
                            Register
                        </Button>
                    </div>
                    {recaptchaEnabled && (
                        <Reaptcha
                            ref={ref}
                            size={'invisible'}
                            sitekey={siteKey || '_invalid_key'}
                            onVerify={(response) => {
                                setToken(response);
                                submitForm();
                            }}
                            onExpire={() => {
                                setSubmitting(false);
                                setToken('');
                            }}
                        />
                    )}
                    <div css={tw`mt-6 text-center`}>
                        <Link
                            to={'/auth/login'}
                            css={tw`text-xs text-neutral-500 tracking-wide no-underline uppercase hover:text-neutral-600`}
                        >
                            Already have an account?
                        </Link>
                    </div>
                </LoginFormContainer>
            )}
        </Formik>
    );
};

export default RegisterContainer;