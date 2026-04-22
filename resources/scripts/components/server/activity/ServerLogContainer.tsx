import React, { useEffect, useState } from 'react';
import { useServerLogs } from '@/api/server/serverLogs';
import { useFlashKey } from '@/plugins/useFlash';
import Spinner from '@/components/elements/Spinner';
import ServerLogEntry from '@/components/server/activity/ServerLogEntry';
import PaginationFooter from '@/components/elements/table/PaginationFooter';
import { ServerLogFilters } from '@/api/server/serverLogs';

export default () => {
    const { clearAndAddHttpError } = useFlashKey('server:activity');
    const [filters, setFilters] = useState<ServerLogFilters>({ page: 1, sorts: { timestamp: -1 } });

    const { data, isValidating, error } = useServerLogs(filters, {
        revalidateOnMount: true,
        revalidateOnFocus: false,
    });

    useEffect(() => {
        clearAndAddHttpError(error);
    }, [error]);

    return (
        <>
            {!data && isValidating ? (
                <Spinner centered />
            ) : !data?.items.length ? (
                <p className='text-sm text-center text-gray-400 py-8'>
                    No server errors logged. Your server is running smoothly!
                </p>
            ) : (
                <div className='bg-gray-700 rounded'>
                    {data?.items.map((log) => (
                        <ServerLogEntry key={log.id} log={log} />
                    ))}
                </div>
            )}
            {data && (
                <PaginationFooter
                    pagination={data.pagination}
                    onPageSelect={(page) => setFilters((value) => ({ ...value, page }))}
                />
            )}
        </>
    );
};