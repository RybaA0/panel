import React from 'react';
import { useTranslation } from 'react-i18next';
import tw from 'twin.macro';

const FreeServerBadge = () => {
    const { t } = useTranslation('gzfreeservers');
    
    return (
        <span
            css={tw`inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-green-500/20 text-green-400 border border-green-500/50`}
        >
            {t('free_server_badge')}
        </span>
    );
};

export default FreeServerBadge;