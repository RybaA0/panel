import React, { useEffect, useState } from 'react';
import useSWR from 'swr';
import { ServerContext } from '@/state/server';
import useFlash from '@/plugins/useFlash';
import getServerSubdomains from '@/api/server/subdomains/getServerSubdomains';
import Spinner from '@/components/elements/Spinner';
import tw from 'twin.macro';
import TitledGreyBox from '@/components/elements/TitledGreyBox';
import { Field as FormikField, Form, Formik, FormikHelpers } from 'formik';
import Field from '@/components/elements/Field';
import Button from '@/components/elements/Button';
import { object, string, number } from 'yup';
import FormikFieldWrapper from '@/components/elements/FormikFieldWrapper';
import Select from '@/components/elements/Select';
import Label from '@/components/elements/Label';
import createSubdomain from '@/api/server/subdomains/createSubdomain';
import FlashMessageRender from '@/components/FlashMessageRender';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faGlobe, faTrashAlt, faExternalLinkAlt } from '@fortawesome/free-solid-svg-icons';
import GreyRowBox from '@/components/elements/GreyRowBox';
import styled from 'styled-components/macro';
import deleteSubdomain from '@/api/server/subdomains/deleteSubdomain';
import { Dialog } from '@/components/elements/dialog';
import PageContentBlock from '@/components/elements/PageContentBlock';

const Code = styled.code`
    ${tw`font-mono py-1 px-2 bg-neutral-900 rounded text-sm inline-block`}
`;

interface SubdomainDomain {
    id: number;
    domain: string;
    record_type: string;
}

interface Subdomain {
    id: number;
    subdomain: string;
    fullDomain: string;
    target: string;
    port: number;
    status: string;
    error_message?: string;
    cloudflare_record_id?: string;
    created_at: string;
    updated_at: string;
}

interface CreateValues {
    subdomain: string;
    domain_id: number;
}

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    
    // Fetch subdomains
    const { data: subdomainsData, error: subdomainsError, mutate } = useSWR(
        [uuid, '/subdomains'],
        () => getServerSubdomains(uuid),
        { revalidateOnFocus: false }
    );
    
    // Fetch available domains
    const { data: domainsData, error: domainsError } = useSWR(
        [uuid, '/subdomains/domains'],
        () => fetch(`/api/client/servers/${uuid}/subdomains/domains`)
            .then(r => {
                console.log('📡 Raw response status:', r.status);
                return r.json();
            })
            .then(d => {
                console.log('📦 Full API response:', d);
                console.log('📋 Domains data (raw):', d.data);
                
                // Fractal wraps data in { object: '...', attributes: {...} }
                // We need to extract the attributes
                const domains = (d.data || []).map((item: any) => ({
                    id: item.attributes.id,
                    domain: item.attributes.domain,
                    record_type: item.attributes.record_type
                }));
                
                console.log('📋 Domains data (transformed):', domains);
                console.log('🔢 Domains count:', domains.length);
                return domains;
            }),
        { revalidateOnFocus: false }
    );
    
    const data = subdomainsData && domainsData ? {
        subdomains: subdomainsData.subdomains || [],
        domains: domainsData || []
    } : null;
    
    // Log combined data
    React.useEffect(() => {
        if (data) {
            console.log('✅ Combined data ready:', data);
            console.log('🌐 Domains available:', data.domains);
            console.log('📊 Subdomains count:', data.subdomains.length);
        }
    }, [data]);
    
    const error = subdomainsError || domainsError;

    const [isSubmitting, setIsSubmitting] = useState(false);
    const [deleteDialogOpen, setDeleteDialogOpen] = useState(false);
    const [selectedSubdomainId, setSelectedSubdomainId] = useState<number | null>(null);

    useEffect(() => {
        if (!error) {
            clearFlashes('server:subdomains');
        } else {
            clearAndAddHttpError({ key: 'server:subdomains', error });
        }
    }, [error]);

    const submit = ({ subdomain, domain_id }: CreateValues, { setSubmitting, resetForm }: FormikHelpers<CreateValues>) => {
        clearFlashes('server:subdomains');
        setIsSubmitting(true);

        createSubdomain(uuid, { subdomain, domain_id })
            .then(() => {
                mutate();
                resetForm();
                setIsSubmitting(false);
            })
            .catch((error) => {
                clearAndAddHttpError({ key: 'server:subdomains', error });
                setSubmitting(false);
                setIsSubmitting(false);
            });
    };

    const handleDelete = (subdomainId: number) => {
        setSelectedSubdomainId(subdomainId);
        setDeleteDialogOpen(true);
    };

    const confirmDelete = () => {
        if (selectedSubdomainId === null) return;

        clearFlashes('server:subdomains');
        
        deleteSubdomain(uuid, selectedSubdomainId)
            .then(() => {
                mutate();
                setDeleteDialogOpen(false);
                setSelectedSubdomainId(null);
            })
            .catch((error) => {
                clearAndAddHttpError({ key: 'server:subdomains', error });
                setDeleteDialogOpen(false);
            });
    };

    return (
        <PageContentBlock title={'Subdomains'}>
            <FlashMessageRender byKey={'server:subdomains'} css={tw`mb-4`} />

            {!data ? (
                <div css={tw`w-full`}>
                    <Spinner size={'large'} centered />
                </div>
            ) : (
                <div css={tw`grid grid-cols-1 lg:grid-cols-3 gap-4`}>
                    {/* Create Subdomain Form */}
                    <div css={tw`lg:col-span-2`}>
                        {data.domains && data.domains.length > 0 ? (
                            <>
                                <TitledGreyBox title={'Create Subdomain'}>
                                    <div css={tw`px-1 py-2`}>
                                        <Formik
                                            onSubmit={submit}
                                            initialValues={{ 
                                                subdomain: '', 
                                                domain_id: data.domains[0]?.id || 0 
                                            }}
                                            validationSchema={object().shape({
                                                subdomain: string()
                                                    .min(2, 'Subdomain must be at least 2 characters')
                                                    .max(32, 'Subdomain cannot exceed 32 characters')
                                                    .matches(/^[a-z0-9-]+$/, 'Subdomain can only contain lowercase letters, numbers and hyphens')
                                                    .required('Subdomain is required'),
                                                domain_id: number().required('Domain is required'),
                                            })}
                                        >
                                            <Form>
                                                <div css={tw`grid grid-cols-1 md:grid-cols-2 gap-4`}>
                                                    <Field
                                                        name={'subdomain'}
                                                        label={'Subdomain'}
                                                        placeholder={'myserver'}
                                                        description={'Enter the subdomain name (e.g., myserver)'}
                                                    />
                                                    <div>
                                                        <Label>Domain</Label>
                                                        <FormikFieldWrapper name={'domain_id'}>
                                                            <FormikField as={Select} name={'domain_id'}>
                                                                {data.domains.map((domain: SubdomainDomain) => (
                                                                    <option key={`${domain.id}-${domain.domain}`} value={domain.id}>
                                                                        {domain.domain}
                                                                    </option>
                                                                ))}
                                                            </FormikField>
                                                        </FormikFieldWrapper>
                                                        <p css={tw`text-xs text-neutral-400 mt-1`}>
                                                            Select the domain for your subdomain
                                                        </p>
                                                    </div>
                                                </div>
                                                <div css={tw`flex justify-end mt-6`}>
                                                    <Button type={'submit'} disabled={isSubmitting}>
                                                        Create Subdomain
                                                    </Button>
                                                </div>
                                            </Form>
                                        </Formik>
                                    </div>
                                </TitledGreyBox>

                                {/* List of Subdomains */}
                                <div css={tw`mt-6`}>
                                    {data.subdomains && data.subdomains.length > 0 ? (
                                        data.subdomains.map((subdomain: Subdomain) => (
                                            <GreyRowBox key={`${subdomain.id}-${subdomain.fullDomain}`} css={tw`mb-2`}>
                                                <div css={tw`flex items-center justify-between`}>
                                                    <div css={tw`flex items-center flex-1`}>
                                                        <div css={tw`pl-4 pr-6 text-neutral-400`}>
                                                            <FontAwesomeIcon icon={faGlobe} />
                                                        </div>
                                                        <div css={tw`flex-1`}>
                                                            <div css={tw`flex items-center gap-2`}>
                                                                <Code>{subdomain.fullDomain}</Code>
                                                                <a
                                                                    href={`http://${subdomain.fullDomain}`}
                                                                    target={'_blank'}
                                                                    rel={'noopener noreferrer'}
                                                                    css={tw`text-neutral-400 hover:text-neutral-300`}
                                                                >
                                                                    <FontAwesomeIcon icon={faExternalLinkAlt} size={'sm'} />
                                                                </a>
                                                            </div>
                                                            <Label>Subdomain</Label>
                                                        </div>
                                                        <div css={tw`hidden md:block`}>
                                                            <Code>
                                                                {subdomain.target}:{subdomain.port}
                                                            </Code>
                                                            <Label>Target</Label>
                                                        </div>
                                                        <div css={tw`hidden md:block ml-4`}>
                                                            <span
                                                                css={[
                                                                    tw`px-2 py-1 rounded text-xs font-medium`,
                                                                    subdomain.status === 'active'
                                                                        ? tw`bg-green-500 text-green-50`
                                                                        : subdomain.status === 'pending'
                                                                        ? tw`bg-yellow-500 text-yellow-50`
                                                                        : tw`bg-red-500 text-red-50`,
                                                                ]}
                                                            >
                                                                {subdomain.status}
                                                            </span>
                                                            <Label>Status</Label>
                                                        </div>
                                                    </div>
                                                    <div css={tw`ml-4`}>
                                                        <Button
                                                            size={'small'}
                                                            color={'red'}
                                                            onClick={() => handleDelete(subdomain.id)}
                                                        >
                                                            <FontAwesomeIcon icon={faTrashAlt} />
                                                        </Button>
                                                    </div>
                                                </div>
                                            </GreyRowBox>
                                        ))
                                    ) : (
                                        <p css={tw`text-center text-sm text-neutral-400 py-8`}>
                                            No subdomains created yet. Create your first subdomain above!
                                        </p>
                                    )}
                                </div>
                            </>
                        ) : (
                            <div css={tw`bg-neutral-700 border border-neutral-600 rounded p-6 text-center`}>
                                <p css={tw`text-neutral-300 mb-2`}>No domains available</p>
                                <p css={tw`text-sm text-neutral-400`}>
                                    Contact an administrator to add domains for subdomain creation.
                                </p>
                            </div>
                        )}
                    </div>

                    {/* Help Section */}
                    <div>
                        <TitledGreyBox title={'Subdomain Help'}>
                            <div css={tw`text-sm text-neutral-300 space-y-3`}>
                                <p>
                                    Create custom subdomains for your server to make it easier to remember and share.
                                </p>
                                <p>
                                    <strong>Example:</strong>
                                    <br />
                                    <Code css={tw`mt-1`}>myserver.example.com</Code>
                                </p>
                                <div css={tw`border-t border-neutral-600 pt-3 mt-3`}>
                                    <p css={tw`text-xs text-neutral-400`}>
                                        <strong>Tips:</strong>
                                    </p>
                                    <ul css={tw`list-disc list-inside text-xs text-neutral-400 mt-2 space-y-1`}>
                                        <li>Use lowercase letters and numbers only</li>
                                        <li>Hyphens are allowed but not at the start/end</li>
                                        <li>Subdomain must be 2-32 characters long</li>
                                    </ul>
                                </div>
                            </div>
                        </TitledGreyBox>
                    </div>
                </div>
            )}

            {/* Delete Confirmation Dialog */}
            <Dialog.Confirm
                open={deleteDialogOpen}
                onClose={() => setDeleteDialogOpen(false)}
                title={'Delete Subdomain'}
                confirm={'Delete'}
                onConfirmed={confirmDelete}
            >
                Are you sure you want to delete this subdomain? This action cannot be undone and the DNS record
                will be removed from Cloudflare.
            </Dialog.Confirm>
        </PageContentBlock>
    );
};