import React, { useState } from 'react';
import classNames from 'classnames';
import { ClipboardListIcon, ExclamationCircleIcon, TerminalIcon, MenuIcon } from '@heroicons/react/outline';
import { XIcon } from '@heroicons/react/solid';

export type ActivityTab = 'activity' | 'server-log' | 'console-log';

interface Props {
    activeTab: ActivityTab;
    onTabChange: (tab: ActivityTab) => void;
}

const tabs = [
    { id: 'activity' as ActivityTab, name: 'Activity Log', icon: ClipboardListIcon },
    { id: 'server-log' as ActivityTab, name: 'Server Log', icon: ExclamationCircleIcon },
    { id: 'console-log' as ActivityTab, name: 'Console Log', icon: TerminalIcon },
];

export default ({ activeTab, onTabChange }: Props) => {
    const [isMenuOpen, setIsMenuOpen] = useState(false);

    const handleTabChange = (tabId: ActivityTab) => {
        onTabChange(tabId);
        setIsMenuOpen(false);
    };

    const activeTabData = tabs.find((tab) => tab.id === activeTab);
    const ActiveIcon = activeTabData?.icon || ClipboardListIcon;

    return (
        <div className='mb-4 relative'>
            {/* Mobile Hamburger Menu */}
            <div className='sm:hidden'>
                <button
                    onClick={() => setIsMenuOpen(!isMenuOpen)}
                    className='flex items-center justify-between w-full px-4 py-3 bg-gray-700 rounded-md text-gray-200 hover:bg-gray-600 transition-colors'
                >
                    <div className='flex items-center space-x-3'>
                        <ActiveIcon className='w-5 h-5 text-cyan-400' />
                        <span className='font-medium'>{activeTabData?.name}</span>
                    </div>
                    {isMenuOpen ? (
                        <XIcon className='w-5 h-5 text-gray-400' />
                    ) : (
                        <MenuIcon className='w-5 h-5 text-gray-400' />
                    )}
                </button>

                {/* Mobile Dropdown Menu */}
                {isMenuOpen && (
                    <div className='absolute top-full left-0 right-0 mt-2 bg-gray-700 rounded-md shadow-lg z-50 border border-gray-600'>
                        {tabs.map((tab) => {
                            const Icon = tab.icon;
                            return (
                                <button
                                    key={tab.id}
                                    onClick={() => handleTabChange(tab.id)}
                                    className={classNames(
                                        'w-full px-4 py-3 flex items-center space-x-3 transition-colors border-b border-gray-600 last:border-0',
                                        activeTab === tab.id
                                            ? 'bg-gray-600 text-cyan-400'
                                            : 'text-gray-300 hover:bg-gray-600/50'
                                    )}
                                >
                                    <Icon className='w-5 h-5' />
                                    <span className='font-medium'>{tab.name}</span>
                                </button>
                            );
                        })}
                    </div>
                )}
            </div>

            {/* Desktop Navigation */}
            <div className='hidden sm:block'>
                <nav className='flex space-x-4' aria-label='Tabs'>
                    {tabs.map((tab) => {
                        const Icon = tab.icon;
                        return (
                            <button
                                key={tab.id}
                                onClick={() => onTabChange(tab.id)}
                                className={classNames(
                                    'px-3 py-2 font-medium text-sm rounded-md flex items-center space-x-2 transition-colors',
                                    activeTab === tab.id
                                        ? 'bg-gray-700 text-cyan-400'
                                        : 'text-gray-400 hover:text-gray-200 hover:bg-gray-700/50'
                                )}
                            >
                                <Icon className='w-5 h-5' />
                                <span>{tab.name}</span>
                            </button>
                        );
                    })}
                </nav>
            </div>
        </div>
    );
};