import React, { useState } from 'react';
import { useTranslation } from 'react-i18next';
import tw from 'twin.macro';
import { FreePackage } from '@/api/gzfreeservers';
import { createGzFreeServer } from '@/api/gzfreeservers';
import { Button } from '@/components/elements/button/index';
import Input from '@/components/elements/Input';
import Select from '@/components/elements/Select';
import Spinner from '@/components/elements/Spinner';
import { faServer, faMemory, faHdd, faMicrochip, faDatabase, faGamepad } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';

interface Props {
    packageId: number;
    packages: FreePackage[];
    onBack: () => void;
    onSuccess: () => void;
    onError: (error: any) => void;
}

const ServerCreationForm = ({ packageId, packages, onBack, onSuccess, onError }: Props) => {
    const { t } = useTranslation('gzfreeservers');
    const selectedPackage = packages.find((p) => p.id === packageId);
    
    const [serverName, setServerName] = useState('');
    const [selectedEggId, setSelectedEggId] = useState<number>(0);
    const [isSubmitting, setIsSubmitting] = useState(false);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        
        if (!selectedEggId) {
            onError({ message: t('egg_not_available') });
            return;
        }

        setIsSubmitting(true);

        try {
            await createGzFreeServer({
                packageId,
                eggId: selectedEggId,
                name: serverName || undefined,
            });
            onSuccess();
        } catch (error) {
            onError(error);
            setIsSubmitting(false);
        }
    };

    if (!selectedPackage) {
        return (
            <div css={tw`text-center py-8`}>
                <p css={tw`text-red-500`}>{t('package_not_available')}</p>
                <Button.Text onClick={onBack} css={tw`mt-4`}>
                    {t('admin.close', 'Back')}
                </Button.Text>
            </div>
        );
    }

    return (
        <form onSubmit={handleSubmit} css={tw`space-y-6`}>
            {/* Package Info Banner */}
            <div css={tw`relative overflow-hidden p-6 rounded-xl bg-gradient-to-br from-blue-600/20 to-purple-600/20 border border-blue-500/30`}>
                <div css={tw`absolute top-0 right-0 w-32 h-32 bg-blue-500/10 rounded-full blur-3xl`} />
                <div css={tw`relative flex items-center gap-4 mb-4`}>
                    <div css={tw`w-12 h-12 rounded-xl bg-blue-500/20 flex items-center justify-center`}>
                        <FontAwesomeIcon icon={faServer} css={tw`text-blue-400 text-xl`} />
                    </div>
                    <div>
                        <h3 css={tw`text-2xl font-bold text-white`}>{selectedPackage.name}</h3>
                        <p css={tw`text-sm text-gray-400`}>{t('gzfree_servers.selected_package')}</p>
                    </div>
                </div>
                
                <div css={tw`relative grid grid-cols-2 md:grid-cols-4 gap-3`}>
                    <div css={tw`rounded-lg p-3 border border-gray-700/50`}>
                        <div css={tw`flex items-center gap-2 mb-1`}>
                            <FontAwesomeIcon icon={faMemory} css={tw`text-green-400 text-xs`} />
                            <span css={tw`text-xs text-gray-400`}>{t('memory')}</span>
                        </div>
                        <span css={tw`text-base font-bold text-white`}>{selectedPackage.memory} MB</span>
                    </div>
                    <div css={tw`rounded-lg p-3 border border-gray-700/50`}>
                        <div css={tw`flex items-center gap-2 mb-1`}>
                            <FontAwesomeIcon icon={faHdd} css={tw`text-purple-400 text-xs`} />
                            <span css={tw`text-xs text-gray-400`}>{t('disk')}</span>
                        </div>
                        <span css={tw`text-base font-bold text-white`}>{selectedPackage.disk} MB</span>
                    </div>
                    <div css={tw`rounded-lg p-3 border border-gray-700/50`}>
                        <div css={tw`flex items-center gap-2 mb-1`}>
                            <FontAwesomeIcon icon={faMicrochip} css={tw`text-yellow-400 text-xs`} />
                            <span css={tw`text-xs text-gray-400`}>{t('cpu')}</span>
                        </div>
                        <span css={tw`text-base font-bold text-white`}>{selectedPackage.cpu}%</span>
                    </div>
                    <div css={tw`rounded-lg p-3 border border-gray-700/50`}>
                        <div css={tw`flex items-center gap-2 mb-1`}>
                            <FontAwesomeIcon icon={faDatabase} css={tw`text-blue-400 text-xs`} />
                            <span css={tw`text-xs text-gray-400`}>{t('databases')}</span>
                        </div>
                        <span css={tw`text-base font-bold text-white`}>{selectedPackage.databases}</span>
                    </div>
                </div>
            </div>

            {/* Server Name */}
            <div css={tw`p-5 rounded-xl border border-gray-700/50`}>
                <label htmlFor="serverName" css={tw`flex items-center gap-2 text-sm font-medium mb-3 text-gray-300`}>
                    <FontAwesomeIcon icon={faServer} css={tw`text-gray-400`} />
                    {t('server_name_optional')}
                </label>
                <Input
                    id="serverName"
                    type="text"
                    value={serverName}
                    onChange={(e) => setServerName(e.target.value)}
                    placeholder={t('server_name')}
                    disabled={isSubmitting}
                    css={tw`border-gray-700 focus:border-blue-500 rounded-lg`}
                />
                <p css={tw`text-xs text-gray-500 mt-2`}>{t('gzfree_servers.auto_name_hint')}</p>
            </div>

            {/* Egg Selection */}
            <div css={tw`p-5 rounded-xl border border-gray-700/50`}>
                <label htmlFor="eggId" css={tw`flex items-center gap-2 text-sm font-medium mb-3 text-gray-300`}>
                    <FontAwesomeIcon icon={faGamepad} css={tw`text-gray-400`} />
                    {t('select_game_type')} <span css={tw`text-red-500`}>*</span>
                </label>
                <Select
                    id="eggId"
                    value={selectedEggId}
                    onChange={(e) => setSelectedEggId(parseInt(e.target.value))}
                    disabled={isSubmitting}
                    required
                    css={tw`border-gray-700 focus:border-blue-500 rounded-lg`}
                >
                    <option value={0}>{t('select_game_type_placeholder')}</option>
                    {selectedPackage.eggs && selectedPackage.eggs.length > 0 ? (
                        selectedPackage.eggs.map((egg) => (
                            <option key={egg.id} value={egg.id}>
                                {egg.name}
                            </option>
                        ))
                    ) : (
                        selectedPackage.eggIds.map((eggId) => (
                            <option key={eggId} value={eggId}>
                                Egg ID: {eggId}
                            </option>
                        ))
                    )}
                </Select>
                <p css={tw`text-xs text-gray-500 mt-2`}>
                    {t('select_game_type_help')}
                </p>
            </div>

            {/* Buttons */}
            <div css={tw`flex justify-between items-center pt-4 border-t border-gray-700`}>
                <Button.Text
                    onClick={onBack}
                    disabled={isSubmitting}
                    css={tw`hover:text-blue-400 transition-colors`}
                >
                    {t('back')}
                </Button.Text>
                <Button
                    type="submit"
                    disabled={isSubmitting || !selectedEggId}
                    css={[
                        tw`px-6 py-3 font-semibold rounded-lg`,
                        tw`bg-gradient-to-r from-blue-600 to-blue-500`,
                        tw`hover:from-blue-500 hover:to-blue-600`,
                        tw`disabled:from-gray-600 disabled:to-gray-700`,
                        tw`transition-all duration-300`,
                        tw`shadow-xl`,
                    ]}
                >
                    {isSubmitting ? (
                        <>
                            <Spinner size="small" css={tw`mr-2`} />
                            {t('creating_server')}
                        </>
                    ) : (
                        <>
                            <FontAwesomeIcon icon={faServer} css={tw`mr-2`} />
                            {t('create_server')}
                        </>
                    )}
                </Button>
            </div>
        </form>
    );
};

export default ServerCreationForm;