import React, { useEffect, useMemo, useRef, useState } from 'react';
import { ITerminalOptions, Terminal } from 'xterm';
import { FitAddon } from 'xterm-addon-fit';
import { SearchAddon } from 'xterm-addon-search';
import { SearchBarAddon } from 'xterm-addon-search-bar';
import { WebLinksAddon } from 'xterm-addon-web-links';
import { Unicode11Addon } from 'xterm-addon-unicode11';
import { ScrollDownHelperAddon } from '@/plugins/XtermScrollDownHelperAddon';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import { ServerContext } from '@/state/server';
import { usePermissions } from '@/plugins/usePermissions';
import { theme as th } from 'twin.macro';
import useEventListener from '@/plugins/useEventListener';
import { debounce } from 'debounce';
import { usePersistedState } from '@/plugins/usePersistedState';
import { SocketEvent, SocketRequest } from '@/components/server/events';
import classNames from 'classnames';
import { ChevronDoubleRightIcon, SearchIcon } from '@heroicons/react/solid';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import GPanelAIDialog from './GPanelAIDialog';
import { saveCommand, getCommandHistory, CommandHistory } from '@/api/server/commandHistory';

import 'xterm/css/xterm.css';
import styles from './style.module.css';

const theme = {
    background: th`colors.black`.toString(),
    cursor: 'transparent',
    black: th`colors.black`.toString(),
    red: '#E54B4B',
    green: '#9ECE58',
    yellow: '#FAED70',
    blue: '#396FE2',
    magenta: '#BB80B3',
    cyan: '#2DDAFD',
    white: '#d0d0d0',
    brightBlack: 'rgba(255, 255, 255, 0.2)',
    brightRed: '#FF5370',
    brightGreen: '#C3E88D',
    brightYellow: '#FFCB6B',
    brightBlue: '#82AAFF',
    brightMagenta: '#C792EA',
    brightCyan: '#89DDFF',
    brightWhite: '#ffffff',
    selection: '#FAF089',
};

const terminalProps: ITerminalOptions = {
    disableStdin: true,
    cursorStyle: 'underline',
    allowTransparency: true,
    fontSize: 12,
    fontFamily: th('fontFamily.mono'),
    rows: 30,
    theme: theme,
};

export default () => {
    const TERMINAL_PRELUDE = '\u001b[1m\u001b[33mcontainer@pterodactyl~ \u001b[0m';
    const ref = useRef<HTMLDivElement>(null);
    const terminal = useMemo(() => new Terminal({ ...terminalProps }), []);
    const fitAddon = new FitAddon();
    const searchAddon = new SearchAddon();
    const searchBar = new SearchBarAddon({ searchAddon });
    const webLinksAddon = new WebLinksAddon();
    const unicode11Addon = new Unicode11Addon();
    const scrollDownHelperAddon = new ScrollDownHelperAddon();
    const { connected, instance } = ServerContext.useStoreState((state) => state.socket);
    const [canSendCommands] = usePermissions(['control.console']);
    const serverId = ServerContext.useStoreState((state) => state.server.data!.id);
    const serverUuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const isTransferring = ServerContext.useStoreState((state) => state.server.data!.isTransferring);
    const [history, setHistory] = usePersistedState<string[]>(`${serverId}:command_history`, []);
    const [historyIndex, setHistoryIndex] = useState(-1);
    const [aiDialogOpen, setAiDialogOpen] = useState(false);
    const [consoleDataForAI, setConsoleDataForAI] = useState('');
    const [historyDialogOpen, setHistoryDialogOpen] = useState(false);
    const [commandHistory, setCommandHistory] = useState<CommandHistory[]>([]);
    const [loadingHistory, setLoadingHistory] = useState(false);
    const gpanelAiConfig = useStoreState((state: ApplicationStore) => state.settings.data?.gpanelAi);
    // SearchBarAddon has hardcoded z-index: 999 :(
    const zIndex = `
    .xterm-search-bar__addon {
        z-index: 10;
    }`;

    const handleConsoleOutput = (line: string, prelude = false) =>
        terminal.writeln((prelude ? TERMINAL_PRELUDE : '') + line.replace(/(?:\r\n|\r|\n)$/im, '') + '\u001b[0m');

    const handleTransferStatus = (status: string) => {
        switch (status) {
            // Sent by either the source or target node if a failure occurs.
            case 'failure':
                terminal.writeln(TERMINAL_PRELUDE + 'Transfer has failed.\u001b[0m');
                return;
        }
    };

    const handleDaemonErrorOutput = (line: string) =>
        terminal.writeln(
            TERMINAL_PRELUDE + '\u001b[1m\u001b[41m' + line.replace(/(?:\r\n|\r|\n)$/im, '') + '\u001b[0m'
        );

    const handlePowerChangeEvent = (state: string) =>
        terminal.writeln(TERMINAL_PRELUDE + 'Server marked as ' + state + '...\u001b[0m');

    const handleCommandKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'ArrowUp') {
            const newIndex = Math.min(historyIndex + 1, history!.length - 1);

            setHistoryIndex(newIndex);
            e.currentTarget.value = history![newIndex] || '';

            // By default up arrow will also bring the cursor to the start of the line,
            // so we'll preventDefault to keep it at the end.
            e.preventDefault();
        }

        if (e.key === 'ArrowDown') {
            const newIndex = Math.max(historyIndex - 1, -1);

            setHistoryIndex(newIndex);
            e.currentTarget.value = history![newIndex] || '';
        }

        const command = e.currentTarget.value;
        if (e.key === 'Enter' && command.length > 0) {
            setHistory((prevHistory) => [command, ...prevHistory!].slice(0, 32));
            setHistoryIndex(-1);

            // Save command to database
            saveCommand(serverUuid, command).catch((error) => {
                console.error('Failed to save command to history:', error);
            });

            instance && instance.send('send command', command);
            e.currentTarget.value = '';
        }
    };

    const handleAskAI = () => {
        // Get the last 100 lines from terminal buffer
        const buffer = terminal.buffer.active;
        const lines: string[] = [];
        const lineCount = Math.min(100, buffer.length);
        
        for (let i = Math.max(0, buffer.length - lineCount); i < buffer.length; i++) {
            const line = buffer.getLine(i);
            if (line) {
                lines.push(line.translateToString(true));
            }
        }
        
        const consoleText = lines.join('\n');
        setConsoleDataForAI(consoleText);
        setAiDialogOpen(true);
    };

    const handleShowHistory = async () => {
        setLoadingHistory(true);
        setHistoryDialogOpen(true);
        try {
            console.log('[CommandHistory] Fetching command history for server:', serverUuid);
            const history = await getCommandHistory(serverUuid);
            console.log('[CommandHistory] Received raw data:', history);
            console.log('[CommandHistory] Number of commands:', history.length);
            if (history.length > 0) {
                console.log('[CommandHistory] First command:', history[0]);
                console.log('[CommandHistory] First command executedAt:', history[0].executedAt);
                console.log('[CommandHistory] First command executedAt type:', typeof history[0].executedAt);
            }
            setCommandHistory(history);
        } catch (error) {
            console.error('[CommandHistory] Failed to load command history:', error);
        } finally {
            setLoadingHistory(false);
        }
    };

    const handleSelectCommand = (command: string) => {
        const input = document.querySelector(`.${styles.command_input}`) as HTMLInputElement;
        if (input) {
            input.value = command;
            input.focus();
        }
        setHistoryDialogOpen(false);
    };

    useEffect(() => {
        if (connected && ref.current && !terminal.element) {
            // Temporarily patch HTMLCanvasElement.prototype.getContext to add willReadFrequently
            const originalGetContext = HTMLCanvasElement.prototype.getContext;
            (HTMLCanvasElement.prototype.getContext as any) = function(this: HTMLCanvasElement, contextId: any, options?: any) {
                if (contextId === '2d') {
                    return originalGetContext.call(this, contextId, { ...options, willReadFrequently: true });
                }
                return originalGetContext.call(this, contextId, options);
            };

            terminal.loadAddon(fitAddon);
            terminal.loadAddon(searchAddon);
            terminal.loadAddon(searchBar);
            terminal.loadAddon(webLinksAddon);
            terminal.loadAddon(unicode11Addon);
            terminal.loadAddon(scrollDownHelperAddon);

            terminal.open(ref.current);

            // Restore original getContext
            HTMLCanvasElement.prototype.getContext = originalGetContext;

            // Activate Unicode 11 for proper emoji and special character width handling
            terminal.unicode.activeVersion = '11';

            fitAddon.fit();
            searchBar.addNewStyle(zIndex);

            // Add support for capturing keys
            terminal.attachCustomKeyEventHandler((e: KeyboardEvent) => {
                if ((e.ctrlKey || e.metaKey) && e.key === 'c') {
                    document.execCommand('copy');
                    return false;
                } else if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                    e.preventDefault();
                    searchBar.show();
                    return false;
                } else if (e.key === 'Escape') {
                    searchBar.hidden();
                }
                return true;
            });
        }
    }, [terminal, connected]);

    useEventListener(
        'resize',
        debounce(() => {
            if (terminal.element) {
                fitAddon.fit();
            }
        }, 100)
    );

    useEffect(() => {
        const listeners: Record<string, (s: string) => void> = {
            [SocketEvent.STATUS]: handlePowerChangeEvent,
            [SocketEvent.CONSOLE_OUTPUT]: handleConsoleOutput,
            [SocketEvent.INSTALL_OUTPUT]: handleConsoleOutput,
            [SocketEvent.TRANSFER_LOGS]: handleConsoleOutput,
            [SocketEvent.TRANSFER_STATUS]: handleTransferStatus,
            [SocketEvent.DAEMON_MESSAGE]: (line) => handleConsoleOutput(line, true),
            [SocketEvent.DAEMON_ERROR]: handleDaemonErrorOutput,
        };

        if (connected && instance) {
            // Do not clear the console if the server is being transferred.
            if (!isTransferring) {
                terminal.clear();
            }

            Object.keys(listeners).forEach((key: string) => {
                instance.addListener(key, listeners[key]);
            });
            instance.send(SocketRequest.SEND_LOGS);
        }

        return () => {
            if (instance) {
                Object.keys(listeners).forEach((key: string) => {
                    instance.removeListener(key, listeners[key]);
                });
            }
        };
    }, [connected, instance]);

    return (
        <div className={classNames(styles.terminal, 'relative')}>
            <SpinnerOverlay visible={!connected} size={'large'} />
            <div
                className={classNames(styles.container, styles.overflows_container, { 'rounded-b': !canSendCommands })}
            >
                <div className={'h-full'}>
                    <div id={styles.terminal} ref={ref} />
                </div>
            </div>
            {canSendCommands && (
                <div className={classNames('relative', styles.overflows_container)}>
                    <input
                        className={classNames('peer', styles.command_input)}
                        type={'text'}
                        placeholder={'Type a command...'}
                        aria-label={'Console command input.'}
                        disabled={!instance || !connected}
                        onKeyDown={handleCommandKeyDown}
                        autoCorrect={'off'}
                        autoCapitalize={'none'}
                    />
                    <div
                        className={classNames(
                            'text-gray-100 peer-focus:text-gray-50 peer-focus:animate-pulse',
                            styles.command_icon
                        )}
                    >
                        <ChevronDoubleRightIcon className={'w-4 h-4'} />
                    </div>
                    <button
                        onClick={handleShowHistory}
                        className={classNames(
                            'absolute right-3 top-1/2 transform -translate-y-1/2',
                            'text-gray-400 hover:text-gray-200 transition-colors duration-150',
                            'p-1.5 rounded hover:bg-gray-800'
                        )}
                        title="View command history"
                    >
                        <SearchIcon className={'w-4 h-4'} />
                    </button>
                </div>
            )}
            <GPanelAIDialog
                open={aiDialogOpen}
                onClose={() => setAiDialogOpen(false)}
                consoleData={consoleDataForAI}
            />
            
            {/* Command History Modal */}
            {historyDialogOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
                    <div className="bg-gray-800 rounded-lg shadow-xl w-full max-w-2xl mx-4 max-h-[80vh] flex flex-col">
                        <div className="flex items-center justify-between p-4 border-b border-gray-700">
                            <h3 className="text-lg font-medium text-gray-100">Command History</h3>
                            <button
                                onClick={() => setHistoryDialogOpen(false)}
                                className="text-gray-400 hover:text-gray-200 transition-colors"
                            >
                                <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        <div className="flex-1 overflow-y-auto p-4">
                            {loadingHistory ? (
                                <div className="flex items-center justify-center py-8">
                                    <SpinnerOverlay visible={true} size="large" />
                                </div>
                            ) : commandHistory.length === 0 ? (
                                <p className="text-center text-gray-400 py-8">No command history available.</p>
                            ) : (
                                <div className="space-y-2">
                                    {commandHistory.map((cmd, index) => (
                                        <button
                                            key={cmd.id ? `cmd-${cmd.id}` : `cmd-${index}-${cmd.executedAt}`}
                                            onClick={() => handleSelectCommand(cmd.command)}
                                            className="w-full text-left p-3 rounded bg-gray-700 hover:bg-gray-600 transition-colors group"
                                        >
                                            <div className="flex items-start justify-between">
                                                <code className="text-sm text-gray-100 font-mono flex-1 break-all">
                                                    {cmd.command}
                                                </code>
                                                <span className="text-xs text-gray-400 ml-3 whitespace-nowrap">
                                                    {new Date(cmd.executedAt).toLocaleString()}
                                                </span>
                                            </div>
                                            {cmd.user && (
                                                <div className="text-xs text-gray-500 mt-1">
                                                    by {cmd.user.username}
                                                </div>
                                            )}
                                        </button>
                                    ))}
                                </div>
                            )}
                        </div>
                        <div className="p-4 border-t border-gray-700 text-sm text-gray-400">
                            Click on a command to use it
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
};
