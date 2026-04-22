import React from 'react';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import PluginInstallerContainer from '@/components/server/plugins/PluginInstallerContainer';
import Spinner from '@/components/elements/Spinner';

const PluginsContainer = () => {
    return (
        <ServerContentBlock title={'Plugins'}>
            <Spinner.Suspense>
                <PluginInstallerContainer />
            </Spinner.Suspense>
        </ServerContentBlock>
    );
};

export default PluginsContainer;