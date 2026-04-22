import React from 'react';
import { useTranslation } from 'react-i18next';
import tw from 'twin.macro';
import { FreePackage } from '@/api/gzfreeservers';
import { Button } from '@/components/elements/button/index';
import { faServer, faMemory, faHdd, faMicrochip, faDatabase } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';

interface Props {
    package: FreePackage;
    onSelect: () => void;
    disabled?: boolean;
}

const PackageCard = ({ package: pkg, onSelect, disabled }: Props) => {
    const { t } = useTranslation('gzfreeservers');

    return (
        <div
            css={[
                tw`relative overflow-hidden p-6 rounded-xl transition-all duration-300`,
                tw`border-2 border-gray-700`,
                !disabled && tw`hover:border-blue-500 hover:shadow-xl hover:scale-[1.02]`,
                disabled && tw`opacity-50 cursor-not-allowed grayscale`,
            ]}
        >
            
            {/* Header */}
            <div css={tw`relative mb-4`}>
                <div css={tw`flex items-center gap-3 mb-2`}>
                    <div css={tw`w-10 h-10 rounded-lg bg-blue-500/20 flex items-center justify-center`}>
                        <FontAwesomeIcon icon={faServer} css={tw`text-blue-400 text-lg`} />
                    </div>
                    <h3 css={tw`text-xl font-bold text-white`}>{pkg.name}</h3>
                </div>
                {pkg.description && (
                    <p css={tw`text-sm text-gray-400 leading-relaxed`}>{pkg.description}</p>
                )}
            </div>

            {/* Specs Grid */}
            <div css={tw`relative grid grid-cols-2 gap-3 mb-5`}>
                <div css={tw`rounded-lg p-3 border border-gray-700/50`}>
                    <div css={tw`flex items-center gap-2 mb-1`}>
                        <FontAwesomeIcon icon={faMemory} css={tw`text-green-400 text-xs`} />
                        <span css={tw`text-xs text-gray-400 uppercase tracking-wide`}>{t('memory')}</span>
                    </div>
                    <span css={tw`text-lg font-bold text-white`}>{pkg.memory} MB</span>
                </div>
                
                <div css={tw`rounded-lg p-3 border border-gray-700/50`}>
                    <div css={tw`flex items-center gap-2 mb-1`}>
                        <FontAwesomeIcon icon={faHdd} css={tw`text-purple-400 text-xs`} />
                        <span css={tw`text-xs text-gray-400 uppercase tracking-wide`}>{t('disk')}</span>
                    </div>
                    <span css={tw`text-lg font-bold text-white`}>{pkg.disk} MB</span>
                </div>
                
                <div css={tw`rounded-lg p-3 border border-gray-700/50`}>
                    <div css={tw`flex items-center gap-2 mb-1`}>
                        <FontAwesomeIcon icon={faMicrochip} css={tw`text-yellow-400 text-xs`} />
                        <span css={tw`text-xs text-gray-400 uppercase tracking-wide`}>{t('cpu')}</span>
                    </div>
                    <span css={tw`text-lg font-bold text-white`}>{pkg.cpu}%</span>
                </div>
                
                <div css={tw`rounded-lg p-3 border border-gray-700/50`}>
                    <div css={tw`flex items-center gap-2 mb-1`}>
                        <FontAwesomeIcon icon={faDatabase} css={tw`text-blue-400 text-xs`} />
                        <span css={tw`text-xs text-gray-400 uppercase tracking-wide`}>{t('databases')}</span>
                    </div>
                    <span css={tw`text-lg font-bold text-white`}>{pkg.databases}</span>
                </div>
            </div>

            {/* Button */}
            <Button
                onClick={onSelect}
                disabled={disabled}
                css={[
                    tw`w-full relative overflow-hidden`,
                    tw`bg-gradient-to-r from-blue-600 to-blue-500`,
                    tw`hover:from-blue-500 hover:to-blue-600`,
                    tw`font-semibold py-3`,
                    disabled && tw`from-gray-600 to-gray-700 hover:from-gray-600 hover:to-gray-700`,
                ]}
            >
                {t('select_package')}
            </Button>
        </div>
    );
};

export default PackageCard;