import * as React from 'react';
import ContentBox from '@/components/elements/ContentBox';
import PageContentBlock from '@/components/elements/PageContentBlock';
import tw from 'twin.macro';
import { breakpoint } from '@/theme';
import styled from 'styled-components/macro';
import { Form, Formik, FormikHelpers, Field as FormikField } from 'formik';
import { object, string } from 'yup';
import useFlash from '@/plugins/useFlash';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import { useEffect, useState } from 'react';
import Button from '@/components/elements/Button';
import useSWR from 'swr';
import getPersonalSettings from '@/api/account/getPersonalSettings';
import Spinner from '@/components/elements/Spinner';
import Label from '@/components/elements/Label';
import FormikFieldWrapper from '@/components/elements/FormikFieldWrapper';
import savePersonalSettings from '@/api/account/savePersonalSettings';
import Select from 'react-select';
import DarkInput from '@/components/elements/DarkInput';

const Container = styled.div`
    ${tw`flex flex-wrap`};

    & > div {
        ${tw`w-full`};

        ${breakpoint('md')`
            width: calc(50% - 1rem);
        `}

        ${breakpoint('xl')`
            ${tw`w-auto flex-1`};
        `}
    }
`;

const ErrorMessage = styled.div`
    ${tw`mt-2 text-sm`};
    color: #f87171;
`;

const StyledDarkInput = styled(DarkInput)<{ $hasError?: boolean }>`
    background: rgba(255, 255, 255, 0.04);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid ${({ $hasError }) =>
        $hasError ? 'rgba(239, 68, 68, 0.9)' : 'rgba(255, 255, 255, 0.08)'};
    color: #f9fafb;

    &:focus {
        border-color: ${({ $hasError }) =>
            $hasError ? '#ef4444' : '#3b82f6'};
        box-shadow: 0 0 0 1px
            ${({ $hasError }) => ($hasError ? '#ef4444' : '#3b82f6')};
        background: rgba(255, 255, 255, 0.06);
    }
`;

interface UpdateValues {
    country: string;
    address: string;
    zipcode: string;
}

interface CountryOption {
    value: string;
    label: string;
    flag: string;
}

export interface PersonalSettingsResponse {
    country: string;
    address: string;
    zipcode: string;
    countries: Array<{
        code: string;
        name: string;
    }>;
}

export default () => {
    const { clearFlashes, clearAndAddHttpError, addFlash } = useFlash();
    const [isSubmit, setSubmit] = useState(false);

    const { data, error } = useSWR<PersonalSettingsResponse>(
        ['/account/personal'],
        () => getPersonalSettings()
    );

    useEffect(() => {
        if (!error) {
            clearFlashes('account:personal');
        } else {
            clearAndAddHttpError({ key: 'account:personal', error });
        }
    }, [error, clearFlashes, clearAndAddHttpError]);

    const submit = (
        { country, address, zipcode }: UpdateValues,
        { setSubmitting }: FormikHelpers<UpdateValues>
    ) => {
        clearFlashes('account:personal');
        setSubmitting(false);
        setSubmit(true);

        savePersonalSettings(country, address, zipcode)
            .then(() => {
                setSubmit(false);
                clearFlashes('account:personal');
                addFlash({
                    key: 'account:personal',
                    message: "You've successfully updated your details.",
                    type: 'success',
                    title: 'Success',
                });
            })
            .catch((error) => {
                setSubmit(false);
                clearAndAddHttpError({ key: 'account:personal', error });
            });
    };

    return (
        <PageContentBlock title={'Personal Settings'}>
            <Container css={[tw`mb-10 mt-10`]}>
                <ContentBox
                    css={[
                        tw`mt-8 md:mt-0 md:ml-8`,
                        `
                        background: rgba(17, 25, 40, 0.35);
                        backdrop-filter: blur(14px);
                        -webkit-backdrop-filter: blur(14px);
                        border: 1px solid rgba(255, 255, 255, 0.08);
                        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.18);
                    `,
                    ]}
                    title={'Update Personal Settings'}
                    showFlashes={'account:personal'}
                >
                    {!data ? (
                        <div css={tw`w-full`}>
                            <Spinner size={'large'} centered />
                        </div>
                    ) : (
                        <Formik
                            onSubmit={submit}
                            enableReinitialize
                            initialValues={{
                                country: data.country || '',
                                address: data.address || '',
                                zipcode: data.zipcode || '',
                            }}
                            validationSchema={object().shape({
                                country: string().required('Country is required'),
                                address: string()
                                    .required('Address is required')
                                    .max(191, 'Address is too long'),
                                zipcode: string().required('Zip code is required'),
                            })}
                        >
                            {({ values, setFieldValue, errors, touched, handleBlur }) => {
                                const countryOptions: CountryOption[] = data.countries.map(
                                    (item) => ({
                                        value: item.code,
                                        label: item.name,
                                        flag: `https://flagcdn.com/24x18/${item.code.toLowerCase()}.png`,
                                    })
                                );

                                const selectedCountry =
                                    countryOptions.find(
                                        (option) => option.value === values.country
                                    ) || null;

                                return (
                                    <>
                                        <SpinnerOverlay size={'large'} visible={isSubmit} />

                                        <Form>
                                            <div css={tw`flex flex-wrap`}>
                                                <div css={tw`mb-6 w-full lg:w-1/2 lg:pr-4`}>
                                                    <Label>Country</Label>
                                                    <FormikFieldWrapper name={'country'}>
                                                        <Select
                                                            options={countryOptions}
                                                            value={selectedCountry}
                                                            placeholder={'Select country'}
                                                            onChange={(option) =>
                                                                setFieldValue(
                                                                    'country',
                                                                    option ? option.value : ''
                                                                )
                                                            }
                                                            onBlur={() =>
                                                                handleBlur({
                                                                    target: { name: 'country' },
                                                                } as any)
                                                            }
                                                            formatOptionLabel={(option: CountryOption) => (
                                                                <div style={{ display: 'flex', gap: 10 }}>
                                                                    <img
                                                                        src={option.flag}
                                                                        style={{ width: 20 }}
                                                                    />
                                                                    {option.label}
                                                                </div>
                                                            )}
                                                            styles={{
                                                                control: (base, state) => ({
                                                                    ...base,
                                                                    backgroundColor:
                                                                        'rgba(255,255,255,0.04)',
                                                                    backdropFilter: 'blur(10px)',
                                                                    borderColor:
                                                                        touched.country && errors.country
                                                                            ? '#ef4444'
                                                                            : 'rgba(255,255,255,0.08)',
                                                                }),
                                                                menu: (base) => ({
                                                                    ...base,
                                                                    backgroundColor:
                                                                        'rgba(17,25,40,0.8)',
                                                                    backdropFilter: 'blur(14px)',
                                                                }),
                                                            }}
                                                        />
                                                        {touched.country && errors.country && (
                                                            <ErrorMessage>
                                                                {errors.country}
                                                            </ErrorMessage>
                                                        )}
                                                    </FormikFieldWrapper>
                                                </div>

                                                <div css={tw`mb-6 w-full lg:w-1/2`}>
                                                    <Label>Zip Code</Label>
                                                    <FormikField name={'zipcode'}>
                                                        {({ field }: any) => (
                                                            <StyledDarkInput
                                                                {...field}
                                                                $hasError={
                                                                    !!(
                                                                        touched.zipcode &&
                                                                        errors.zipcode
                                                                    )
                                                                }
                                                            />
                                                        )}
                                                    </FormikField>
                                                </div>

                                                <div css={tw`mb-6 w-full`}>
                                                    <Label>Address</Label>
                                                    <FormikField name={'address'}>
                                                        {({ field }: any) => (
                                                            <StyledDarkInput
                                                                {...field}
                                                                $hasError={
                                                                    !!(
                                                                        touched.address &&
                                                                        errors.address
                                                                    )
                                                                }
                                                            />
                                                        )}
                                                    </FormikField>
                                                </div>
                                            </div>

                                            <div css={tw`flex justify-end`}>
                                                <Button disabled={isSubmit}>
                                                    Save
                                                </Button>
                                            </div>
                                        </Form>
                                    </>
                                );
                            }}
                        </Formik>
                    )}
                </ContentBox>
            </Container>
        </PageContentBlock>
    );
};