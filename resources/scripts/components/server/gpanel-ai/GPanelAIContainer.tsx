
import React, { useState } from 'react';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { ServerContext } from '@/state/server';
import TitledGreyBox from '@/components/elements/TitledGreyBox';
import { Button } from '@/components/elements/button/index';
import tw from 'twin.macro';
import { useGPanelAI } from '@/api/server/gpanel-ai/useGPanelAI';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import FlashMessageRender from '@/components/FlashMessageRender';
import Spinner from '@/components/elements/Spinner';

const GPanelAIContainer = () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const [consoleInput, setConsoleInput] = useState('');
    const { analyzeConsole, loading, error, response, reset } = useGPanelAI();
    const gpanelAiConfig = useStoreState((state: ApplicationStore) => state.settings.data?.gpanelAi);
    const { connected, instance } = ServerContext.useStoreState((state) => state.socket);
    const consoleInputRef = React.useRef<HTMLTextAreaElement>(null);
    const [autoAnalyzed, setAutoAnalyzed] = React.useState(false);

    // Auto-load console logs in real-time
    React.useEffect(() => {
        if (!connected || !instance) return;

        const consoleLines: string[] = [];
        const maxLines = 150;

        const handleConsoleOutput = (line: string) => {
            consoleLines.push(line);
            if (consoleLines.length > maxLines) {
                consoleLines.shift();
            }
            setConsoleInput(consoleLines.join('\n'));
            
            if (consoleInputRef.current) {
                consoleInputRef.current.scrollTop = consoleInputRef.current.scrollHeight;
            }
        };

        instance.addListener('console output', handleConsoleOutput);
        instance.addListener('install output', handleConsoleOutput);

        return () => {
            instance.removeListener('console output', handleConsoleOutput);
            instance.removeListener('install output', handleConsoleOutput);
        };
    }, [connected, instance]);

    // Automatyczna analiza po załadowaniu logów
    React.useEffect(() => {
        if (!connected || !instance || autoAnalyzed || loading) return;
        
        // Poczekaj 2 sekundy na załadowanie logów z websocketa
        const timer = setTimeout(() => {
            if (consoleInput.trim() && !autoAnalyzed) {
                setAutoAnalyzed(true);
                analyzeConsole(consoleInput);
            }
        }, 2000);

        return () => clearTimeout(timer);
    }, [connected, instance, consoleInput, autoAnalyzed, loading]);

    const handleAnalyze = async () => {
        if (!consoleInput.trim()) return;
        await analyzeConsole(consoleInput);
    };

    const handleImportAndAnalyze = async () => {
        // Jeśli pole jest puste, poczekaj chwilę na załadowanie logów z websocketa
        if (!consoleInput.trim()) {
            // Daj websocketowi chwilę na załadowanie logów
            await new Promise(resolve => setTimeout(resolve, 500));
        }
        
        // Jeśli nadal puste, nie analizuj
        if (!consoleInput.trim()) {
            return;
        }
        
        await analyzeConsole(consoleInput);
    };

    const handleClear = () => {
        setConsoleInput('');
        reset();
    };

    if (!gpanelAiConfig?.enabled) {
        return (
            <ServerContentBlock title={'GPanel AI Assistant'}>
                <div css={tw`bg-neutral-700 border border-neutral-600 rounded p-8 text-center`}>
                    <h3 css={tw`text-xl text-neutral-300 mb-2`}>AI Assistant Not Enabled</h3>
                    <p css={tw`text-sm text-neutral-400`}>
                        The AI assistant feature is currently disabled. Contact an administrator to enable it.
                    </p>
                </div>
            </ServerContentBlock>
        );
    }

    return (
        <ServerContentBlock title={'GPanel AI Assistant'}>
            <FlashMessageRender byKey={'gpanel-ai'} css={tw`mb-4`} />
            
            <div css={tw`grid grid-cols-1 gap-4`}>
                <TitledGreyBox title={'Logi Konsoli Serwera'}>
                    <div css={tw`px-1 py-2`}>
                        <div css={tw`flex items-center justify-between mb-3`}>
                            <p css={tw`text-sm text-neutral-400`}>
                                Logi są automatycznie ładowane z konsoli serwera. Możesz je edytować lub wkleić własne.
                            </p>
                            <div css={tw`flex items-center gap-2`}>
                                {connected && (
                                    <span css={tw`flex items-center text-xs text-green-400`}>
                                        <span css={tw`w-2 h-2 bg-green-400 rounded-full mr-1.5 animate-pulse`}></span>
                                        Połączono
                                    </span>
                                )}
                            </div>
                        </div>
                        <textarea
                            ref={consoleInputRef}
                            value={consoleInput}
                            onChange={(e) => setConsoleInput(e.target.value)}
                            placeholder="Logi konsoli pojawią się tutaj automatycznie..."
                            css={tw`w-full h-80 px-3 py-2 bg-neutral-900 border border-neutral-700 rounded text-sm text-neutral-200 font-mono focus:border-cyan-500 focus:outline-none resize-none overflow-y-auto`}
                            disabled={loading}
                        />
                        <div css={tw`flex gap-2 mt-3`}>
                            <Button onClick={handleImportAndAnalyze} disabled={loading}>
                                {loading ? (
                                    <span css={tw`flex items-center`}>
                                        <Spinner size={'small'} css={tw`mr-2`} />
                                        Importuję i analizuję...
                                    </span>
                                ) : (
                                    'Import z Konsoli'
                                )}
                            </Button>
                            <Button onClick={handleAnalyze} disabled={loading || !consoleInput.trim()}>
                                {loading ? (
                                    <span css={tw`flex items-center`}>
                                        <Spinner size={'small'} css={tw`mr-2`} />
                                        Analizuję...
                                    </span>
                                ) : (
                                    'Analizuj Logi'
                                )}
                            </Button>
                            <Button.Text onClick={handleClear} disabled={loading}>
                                Wyczyść
                            </Button.Text>
                        </div>
                    </div>
                </TitledGreyBox>

                {(loading || error || response) && (
                    <TitledGreyBox title={'Wyniki Analizy'}>
                        <div css={tw`px-1 py-2`}>
                            {loading && (
                                <div css={tw`flex flex-col items-center justify-center py-12`}>
                                    <Spinner size={'large'} />
                                    <p css={tw`mt-4 text-neutral-300 font-medium`}>Analizuję logi konsoli...</p>
                                    <p css={tw`mt-2 text-sm text-neutral-500`}>To może potrwać kilka sekund</p>
                                </div>
                            )}

                            {error && !loading && (
                                <div css={tw`bg-red-500/10 border-l-4 border-red-500 rounded-r p-4`}>
                                    <div css={tw`flex items-start`}>
                                        <svg css={tw`w-5 h-5 text-red-400 mr-3 flex-shrink-0 mt-0.5`} fill="currentColor" viewBox="0 0 20 20">
                                            <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clipRule="evenodd" />
                                        </svg>
                                        <div>
                                            <h3 css={tw`text-red-400 font-semibold mb-1`}>Błąd Analizy</h3>
                                            <p css={tw`text-neutral-300 text-sm`}>{error.message}</p>
                                        </div>
                                    </div>
                                </div>
                            )}

                            {response && !loading && !error && (
                                <div css={tw`space-y-4`}>
                                    {response.summary && (
                                        <div css={tw`bg-gradient-to-br from-cyan-500/10 to-blue-500/10 border border-cyan-500/30 rounded-lg p-5`}>
                                            <div css={tw`flex items-center mb-3`}>
                                                <div css={tw`w-10 h-10 bg-cyan-500/20 rounded-lg flex items-center justify-center mr-3`}>
                                                    <svg css={tw`w-6 h-6 text-cyan-400`} fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                                                    </svg>
                                                </div>
                                                <h3 css={tw`text-cyan-300 font-bold text-lg`}>Podsumowanie</h3>
                                            </div>
                                            <div
                                                css={tw`text-neutral-200 text-sm leading-relaxed`}
                                                dangerouslySetInnerHTML={{
                                                    __html: response.summary
                                                        .replace(/###\s+(.+)/g, '<h4 style="color: #67e8f9; font-weight: 700; font-size: 1rem; margin-top: 1.25rem; margin-bottom: 0.75rem; border-bottom: 2px solid rgba(34, 211, 238, 0.2); padding-bottom: 0.5rem;">$1</h4>')
                                                        .replace(/\*\*(.+?)\*\*/g, '<strong style="color: #a5f3fc; font-weight: 600;">$1</strong>')
                                                        .replace(/\n\n/g, '<br/><br/>')
                                                        .replace(/\n/g, '<br/>')
                                                        .replace(/`(.+?)`/g, '<code style="background: rgba(30, 41, 59, 0.8); padding: 3px 8px; border-radius: 4px; color: #22d3ee; font-family: monospace; font-size: 0.9em; border: 1px solid rgba(34, 211, 238, 0.2);">$1</code>')
                                                }}
                                            />
                                        </div>
                                    )}

                                    {response.issues && response.issues.length > 0 && (
                                        <div>
                                            <div css={tw`flex items-center mb-3`}>
                                                <div css={tw`w-10 h-10 bg-yellow-500/20 rounded-lg flex items-center justify-center mr-3`}>
                                                    <svg css={tw`w-6 h-6 text-yellow-400`} fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                                    </svg>
                                                </div>
                                                <h3 css={tw`text-yellow-300 font-bold text-lg`}>Wykryte Problemy ({response.issues.length})</h3>
                                            </div>
                                            <ul css={tw`space-y-2`}>
                                                {response.issues.map((issue, index) => (
                                                    <li key={index} css={tw`bg-yellow-500/10 border-l-4 border-yellow-500 rounded-r p-4`}>
                                                        <p css={tw`text-neutral-100 text-sm font-semibold mb-1.5`}>{issue.title}</p>
                                                        <p css={tw`text-neutral-400 text-xs leading-relaxed`}>{issue.description}</p>
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                    )}

                                    {response.solutions && response.solutions.length > 0 && (
                                        <div>
                                            <div css={tw`flex items-center mb-3`}>
                                                <div css={tw`w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center mr-3`}>
                                                    <svg css={tw`w-6 h-6 text-green-400`} fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                </div>
                                                <h3 css={tw`text-green-300 font-bold text-lg`}>Rekomendowane Rozwiązania</h3>
                                            </div>
                                            <ol css={tw`space-y-3`}>
                                                {response.solutions.map((solution, index) => (
                                                    <li key={index} css={tw`bg-green-500/10 border-l-4 border-green-500 rounded-r p-4`}>
                                                        <div css={tw`flex items-start`}>
                                                            <span css={tw`flex-shrink-0 w-7 h-7 bg-green-500 text-white rounded-full flex items-center justify-center text-sm font-bold mr-3 mt-0.5`}>
                                                                {index + 1}
                                                            </span>
                                                            <div css={tw`flex-1`}>
                                                                <p css={tw`text-neutral-100 text-sm font-semibold mb-1.5`}>{solution.title}</p>
                                                                <p css={tw`text-neutral-400 text-xs leading-relaxed mb-2`}>{solution.description}</p>
                                                                {solution.command && (
                                                                    <code css={tw`block mt-2 px-3 py-2 bg-neutral-900 border border-neutral-700 rounded text-cyan-400 text-xs font-mono`}>
                                                                        {solution.command}
                                                                    </code>
                                                                )}
                                                            </div>
                                                        </div>
                                                    </li>
                                                ))}
                                            </ol>
                                        </div>
                                    )}

                                    {response.additionalInfo && (
                                        <div css={tw`bg-blue-500/10 border-l-4 border-blue-500 rounded-r p-4`}>
                                            <div css={tw`flex items-start`}>
                                                <svg css={tw`w-5 h-5 text-blue-400 mr-3 flex-shrink-0 mt-0.5`} fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <div>
                                                    <h3 css={tw`text-blue-400 font-semibold mb-1.5`}>Dodatkowe Informacje</h3>
                                                    <p css={tw`text-neutral-300 text-sm leading-relaxed`}>
                                                        {response.additionalInfo}
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>
                    </TitledGreyBox>
                )}

                <TitledGreyBox title={'Automatyczna Analiza'}>
                    <div css={tw`px-1 py-2 text-sm text-neutral-300 space-y-2`}>
                        <p css={tw`text-cyan-400 font-semibold`}>🤖 Inteligentna Analiza AI</p>
                        <p><strong>✓</strong> Logi są automatycznie analizowane po wejściu na stronę</p>
                        <p><strong>✓</strong> AI wykrywa problemy z pluginami i ich wersjami</p>
                        <p><strong>✓</strong> Automatyczne sugestie rozwiązań bez Twojej ingerencji</p>
                        <p><strong>✓</strong> Możesz ręcznie ponowić analizę przyciskiem "Import z Konsoli"</p>
                        <p css={tw`text-xs text-neutral-400 mt-3 pt-3 border-t border-neutral-700`}>
                            AI analizuje logi w czasie rzeczywistym, identyfikując błędy, przestarzałe pluginy,
                            problemy z konfiguracją i dostarcza konkretne rozwiązania.
                        </p>
                    </div>
                </TitledGreyBox>
            </div>
        </ServerContentBlock>
    );
};

export default GPanelAIContainer;