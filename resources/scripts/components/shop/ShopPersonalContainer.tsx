import * as React from 'react';
import { useTranslation } from 'react-i18next';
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
    border: 1px solid ${({ $hasError }) => ($hasError ? '#ef4444' : '#374151')};

    &:focus {
        border-color: ${({ $hasError }) => ($hasError ? '#ef4444' : '#3b82f6')};
        box-shadow: 0 0 0 1px ${({ $hasError }) => ($hasError ? '#ef4444' : '#3b82f6')};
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
    const { t } = useTranslation('shop/personal');
    const { clearFlashes, clearAndAddHttpError, addFlash } = useFlash();
    const [isSubmit, setSubmit] = useState(false);

    const { data, error } = useSWR<PersonalSettingsResponse>(
        ['/account/personal'],
        () => getPersonalSettings()
    );

    useEffect(() => {
        if (!error) {
            clearFlashes('shop:personal');
        } else {
            clearAndAddHttpError({ key: 'shop:personal', error });
        }
    }, [error, clearFlashes, clearAndAddHttpError]);

    const submit = (
        { country, address, zipcode }: UpdateValues,
        { setSubmitting }: FormikHelpers<UpdateValues>
    ) => {
        clearFlashes('shop:personal');
        setSubmitting(false);
        setSubmit(true);

        savePersonalSettings(country, address, zipcode)
            .then(() => {
                setSubmit(false);
                clearFlashes('shop:personal');
                addFlash({
                    key: 'shop:personal',
                    message: t('success'),
                    type: 'success',
                    title: 'Success',
                });
            })
            .catch((error) => {
                setSubmit(false);
                clearAndAddHttpError({ key: 'shop:personal', error });
            });
    };

    return (
        <PageContentBlock title={t('title')}>
            <Container css={[tw`mb-10 mt-10`]}>
                <ContentBox
                    css={tw`mt-8 md:mt-0 md:ml-8`}
                    title={t('update_title')}
                    showFlashes={'shop:personal'}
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
                                country: string().required(t('country_required')),
                                address: string()
                                    .required(t('address_required'))
                                    .min(1, t('address_required'))
                                    .max(191, t('address_too_long')),
                                zipcode: string().required(t('zipcode_required')),
                            })}
                        >
                            {({ values, setFieldValue, errors, touched, handleBlur }) => {
                                const countryOptions: CountryOption[] = data.countries.map((item) => ({
                                    value: item.code,
                                    label: item.name,
                                    flag: `https://flagcdn.com/24x18/${item.code.toLowerCase()}.png`,
                                }));

                                const selectedCountry =
                                    countryOptions.find((option) => option.value === values.country) || null;

                                return (
                                    <>
                                        <SpinnerOverlay size={'large'} visible={isSubmit} />

                                        <Form>
                                            <div css={tw`flex flex-wrap`}>
                                                <div css={tw`mb-6 w-full lg:w-1/2 lg:pr-4`}>
                                                    <Label>{t('country')}</Label>
                                                    <FormikFieldWrapper name={'country'}>
                                                        <Select
                                                            name={'country'}
                                                            options={countryOptions}
                                                            isSearchable
                                                            value={selectedCountry}
                                                            placeholder={t('country_placeholder')}
                                                            onChange={(option: CountryOption | null) => {
                                                                setFieldValue('country', option ? option.value : '');
                                                            }}
                                                            onBlur={() => handleBlur({ target: { name: 'country' } } as any)}
                                                            formatOptionLabel={(option: CountryOption) => (
                                                                <div
                                                                    style={{
                                                                        display: 'flex',
                                                                        alignItems: 'center',
                                                                        gap: 10,
                                                                    }}
                                                                >
                                                                    <img
                                                                        src={option.flag}
                                                                        alt={option.label}
                                                                        style={{
                                                                            width: 20,
                                                                            height: 15,
                                                                            objectFit: 'cover',
                                                                            borderRadius: 2,
                                                                            flexShrink: 0,
                                                                        }}
                                                                    />
                                                                    <span>{option.label}</span>
                                                                </div>
                                                            )}
                                                            styles={{
                                                                control: (base: any, state: any) => ({
                                                                    ...base,
                                                                    minHeight: '46px',
                                                                    backgroundColor: '#111827',
                                                                    borderColor:
                                                                        touched.country && errors.country
                                                                            ? '#ef4444'
                                                                            : state.isFocused
                                                                            ? '#3b82f6'
                                                                            : '#374151',
                                                                    borderRadius: '0.75rem',
                                                                    boxShadow: state.isFocused
                                                                        ? touched.country && errors.country
                                                                            ? '0 0 0 1px #ef4444'
                                                                            : '0 0 0 1px #3b82f6'
                                                                        : 'none',
                                                                    '&:hover': {
                                                                        borderColor:
                                                                            touched.country && errors.country
                                                                                ? '#ef4444'
                                                                                : '#4b5563',
                                                                    },
                                                                }),
                                                                valueContainer: (base: any) => ({
                                                                    ...base,
                                                                    padding: '2px 10px',
                                                                }),
                                                                input: (base: any) => ({
                                                                    ...base,
                                                                    color: '#f9fafb',
                                                                }),
                                                                singleValue: (base: any) => ({
                                                                    ...base,
                                                                    color: '#f9fafb',
                                                                }),
                                                                placeholder: (base: any) => ({
                                                                    ...base,
                                                                    color: '#9ca3af',
                                                                }),
                                                                menu: (base: any) => ({
                                                                    ...base,
                                                                    backgroundColor: '#111827',
                                                                    border: '1px solid #374151',
                                                                    borderRadius: '0.75rem',
                                                                    overflow: 'hidden',
                                                                    zIndex: 50,
                                                                }),
                                                                menuList: (base: any) => ({
                                                                    ...base,
                                                                    paddingTop: 4,
                                                                    paddingBottom: 4,
                                                                }),
                                                                option: (base: any, state: any) => ({
                                                                    ...base,
                                                                    backgroundColor: state.isFocused
                                                                        ? '#1f2937'
                                                                        : state.isSelected
                                                                        ? '#1f2937'
                                                                        : '#111827',
                                                                    color: '#f9fafb',
                                                                    cursor: 'pointer',
                                                                }),
                                                                dropdownIndicator: (base: any) => ({
                                                                    ...base,
                                                                    color: '#9ca3af',
                                                                    '&:hover': {
                                                                        color: '#f3f4f6',
                                                                    },
                                                                }),
                                                                clearIndicator: (base: any) => ({
                                                                    ...base,
                                                                    color: '#9ca3af',
                                                                    '&:hover': {
                                                                        color: '#f3f4f6',
                                                                    },
                                                                }),
                                                                indicatorSeparator: (base: any) => ({
                                                                    ...base,
                                                                    backgroundColor: '#374151',
                                                                }),
                                                            }}
                                                        />
                                                        {touched.country && errors.country ? (
                                                            <ErrorMessage>{errors.country}</ErrorMessage>
                                                        ) : null}
                                                    </FormikFieldWrapper>
                                                </div>

                                                <div css={tw`mb-6 w-full lg:w-1/2`}>
                                                    <Label>{t('zipcode')}</Label>
                                                    <FormikFieldWrapper name={'zipcode'}>
                                                        <FormikField name={'zipcode'}>
                                                            {({ field }: any) => (
                                                                <StyledDarkInput
                                                                    {...field}
                                                                    type={'text'}
                                                                    placeholder={t('zipcode_placeholder')}
                                                                    $hasError={!!(touched.zipcode && errors.zipcode)}
                                                                />
                                                            )}
                                                        </FormikField>
                                                        {touched.zipcode && errors.zipcode ? (
                                                            <ErrorMessage>{errors.zipcode}</ErrorMessage>
                                                        ) : null}
                                                    </FormikFieldWrapper>
                                                </div>

                                                <div css={tw`mb-6 w-full`}>
                                                    <Label>{t('address')}</Label>
                                                    <FormikFieldWrapper name={'address'}>
                                                        <FormikField name={'address'}>
                                                            {({ field }: any) => (
                                                                <StyledDarkInput
                                                                    {...field}
                                                                    type={'text'}
                                                                    placeholder={t('address_placeholder')}
                                                                    $hasError={!!(touched.address && errors.address)}
                                                                />
                                                            )}
                                                        </FormikField>
                                                        {touched.address && errors.address ? (
                                                            <ErrorMessage>{errors.address}</ErrorMessage>
                                                        ) : null}
                                                    </FormikFieldWrapper>
                                                </div>
                                            </div>

                                            <div css={tw`flex justify-end`}>
                                                <Button type={'submit'} disabled={isSubmit}>
                                                    {t('save')}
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