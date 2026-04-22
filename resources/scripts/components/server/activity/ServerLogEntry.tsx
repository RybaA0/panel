import React from 'react';
import { format, formatDistanceToNowStrict } from 'date-fns';
import Tooltip from '@/components/elements/tooltip/Tooltip';
import { ExclamationIcon, ExclamationCircleIcon, InformationCircleIcon } from '@heroicons/react/solid';
import classNames from 'classnames';

export interface ServerLog {
    id: number;
    serverId: number;
    level: 'error' | 'warning' | 'info';
    type: string;
    message: string;
    details: string | null;
    timestamp: Date;
}

interface Props {
    log: ServerLog;
}

const levelConfig = {
    error: {
        icon: ExclamationCircleIcon,
        color: 'text-red-400',
        bgColor: 'bg-red-900/20',
        borderColor: 'border-red-800',
    },
    warning: {
        icon: ExclamationIcon,
        color: 'text-yellow-400',
        bgColor: 'bg-yellow-900/20',
        borderColor: 'border-yellow-800',
    },
    info: {
        icon: InformationCircleIcon,
        color: 'text-blue-400',
        bgColor: 'bg-blue-900/20',
        borderColor: 'border-blue-800',
    },
};

export default ({ log }: Props) => {
    const config = levelConfig[log.level];
    const Icon = config.icon;

    return (
        <div
            className={classNames(
                'py-4 px-4 border-b-2 border-gray-800 last:rounded-b last:border-0',
                config.bgColor
            )}
        >
            <div className='flex items-start space-x-3'>
                <div className={classNames('flex-shrink-0 mt-1', config.color)}>
                    <Icon className='w-6 h-6' />
                </div>
                <div className='flex-1 min-w-0'>
                    <div className='flex items-center justify-between'>
                        <div className='flex items-center space-x-2'>
                            <span className={classNames('font-semibold text-sm uppercase', config.color)}>
                                {log.level}
                            </span>
                            <span className='text-gray-400'>•</span>
                            <span className='text-gray-300 text-sm'>{log.type}</span>
                        </div>
                        <Tooltip placement='left' content={format(log.timestamp, 'MMM do, yyyy H:mm:ss')}>
                            <span className='text-xs text-gray-400'>
                                {formatDistanceToNowStrict(log.timestamp, { addSuffix: true })}
                            </span>
                        </Tooltip>
                    </div>
                    <p className='mt-2 text-sm text-gray-200'>{log.message}</p>
                    {log.details && (
                        <div className='mt-2 p-2 bg-gray-800/50 rounded text-xs text-gray-400 font-mono overflow-x-auto'>
                            {log.details}
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
};