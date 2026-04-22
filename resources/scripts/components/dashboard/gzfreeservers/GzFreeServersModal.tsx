import React, { useState } from 'react';
import { useTranslation } from 'react-i18next';
import tw from 'twin.macro';
import { Actions, useStoreActions } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import { Dialog } from '@/components/elements/dialog';
import { Button } from '@/components/elements/button/index';
import { httpErrorToHuman } from '@/api/http';
import { useGzFreePackages, useGzFreeUserInfo } from '@/api/gzfreeservers';
import PackageCard from './PackageCard';
import ServerCreationForm from './ServerCreationForm';
import Spinner from '@/components/elements/Spinner';

interface Props {
    open: boolean;
    onClose: () => void;
}

const GzFreeServersModal = ({ open, onClose }: Props) => {
    const { t } = useTranslation('gzfreeservers');
    const [selectedPackageId, setSelectedPackageId] = useState<number | null>(null);
    const { addFlash, clearFlashes } = useStoreActions((actions: Actions<ApplicationStore>) => actions.flashes);

    const { data: packages, error: packagesError, isValidating: packagesLoading } = useGzFreePackages();
    const { data: userInfo, error: userInfoError, mutate: mutateUserInfo } = useGzFreeUserInfo();

    const handleBack = () => {
        setSelectedPackageId(null);
    };

    const handleSuccess = () => {
        clearFlashes('gzfreeservers');
        addFlash({
            type: 'success',
            key: 'gzfreeservers',
            message: t('server_created'),
        });
        mutateUserInfo();
        onClose();
        // Reload page to show new server
        setTimeout(() => {
            window.location.reload();
        }, 1500);
    };

    const handleError = (error: any) => {
        clearFlashes('gzfreeservers');
        addFlash({
            type: 'error',
            key: 'gzfreeservers',
            message: httpErrorToHuman(error),
        });
    };

    const handleClose = () => {
        setSelectedPackageId(null);
        onClose();
    };

    if (packagesError || userInfoError) {
        return (
            <Dialog open={open} onClose={handleClose} title={t('title')}>
                <div css={tw`text-center py-8`}>
                    <p css={tw`text-red-500`}>{t('creation_failed')}</p>
                    <Button.Text onClick={handleClose} css={tw`mt-4`}>
                        {t('admin.close', 'Close')}
                    </Button.Text>
                </div>
            </Dialog>
        );
    }

    if (!userInfo?.systemEnabled) {
        return (
            <Dialog open={open} onClose={handleClose} title={t('title')}>
                <div css={tw`text-center py-8`}>
                    <p css={tw`text-gray-400`}>{t('system_disabled_message')}</p>
                    <Button.Text onClick={handleClose} css={tw`mt-4`}>
                        {t('admin.close', 'Close')}
                    </Button.Text>
                </div>
            </Dialog>
        );
    }

    return (
        <Dialog open={open} onClose={handleClose} title={t('title')}>
            
            {packagesLoading ? (
                <div css={tw`flex flex-col items-center justify-center py-16`}>
                    <Spinner size={'large'} />
                    <p css={tw`mt-4 text-gray-400 animate-pulse`}>{t('gzfree_servers.loading_packages')}</p>
                </div>
            ) : selectedPackageId === null ? (
                // Package Selection View
                <div css={tw`space-y-6`}>
                    {/* User Info Banner */}
                    <div css={tw`relative overflow-hidden p-5 rounded-xl border border-blue-500/30`}>
                        <div css={tw`relative flex justify-between items-center`}>
                            <div>
                                <p css={tw`text-sm text-gray-300 mb-1`}>{t('servers_used')}</p>
                                <p css={tw`text-3xl font-bold text-white`}>
                                    <span css={tw`text-blue-400`}>{userInfo?.freeServersUsed || 0}</span>
                                    <span css={tw`text-gray-500 mx-2`}>/</span>
                                    <span>{userInfo?.freeServersLimit || 0}</span>
                                </p>
                            </div>
                            {userInfo?.canCreate ? (
                                <div css={tw`px-4 py-2 rounded-lg bg-green-500/20 border border-green-500/30`}>
                                    <span css={tw`text-green-400 font-semibold text-sm`}>✓ {t('gzfree_servers.can_create_server')}</span>
                                </div>
                            ) : (
                                <div css={tw`px-4 py-2 rounded-lg bg-red-500/20 border border-red-500/30`}>
                                    <span css={tw`text-red-400 font-semibold text-sm`}>{t('gzfree_servers.limit_reached_short')}</span>
                                </div>
                            )}
                        </div>
                        {!userInfo?.canCreate && (
                            <p css={tw`text-xs text-red-400 mt-3`}>
                                {t('limit_reached', { limit: userInfo?.freeServersLimit })}
                            </p>
                        )}
                    </div>

                    {/* Packages Grid */}
                    {packages && packages.length > 0 ? (
                        <div css={tw`grid grid-cols-1 lg:grid-cols-2 gap-5 max-h-[500px] overflow-y-auto pr-2`}>
                            {packages
                                .filter((pkg) => pkg.isActive)
                                .map((pkg) => (
                                    <PackageCard
                                        key={pkg.id}
                                        package={pkg}
                                        onSelect={() => setSelectedPackageId(pkg.id)}
                                        disabled={!userInfo?.canCreate}
                                    />
                                ))}
                        </div>
                    ) : (
                        <div css={tw`text-center py-12`}>
                            <p css={tw`text-gray-400 text-lg`}>{t('no_packages')}</p>
                        </div>
                    )}

                    <div css={tw`flex justify-end pt-4 border-t border-gray-700`}>
                        <Button.Text onClick={handleClose} css={tw`hover:text-blue-400 transition-colors`}>
                            {t('close')}
                        </Button.Text>
                    </div>
                </div>
            ) : (
                // Server Creation Form View
                <ServerCreationForm
                    packageId={selectedPackageId}
                    packages={packages || []}
                    onBack={handleBack}
                    onSuccess={handleSuccess}
                    onError={handleError}
                />
            )}
        </Dialog>
    );
};

export default GzFreeServersModal;