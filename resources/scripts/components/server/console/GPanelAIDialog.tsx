import React, { useState, useEffect } from 'react';
import { Dialog } from '@/components/elements/dialog';
import { Button } from '@/components/elements/button/index';
import { useGPanelAI } from '@/api/server/gpanel-ai/useGPanelAI';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import Spinner from '@/components/elements/Spinner';
import tw from 'twin.macro';
import styled from 'styled-components';
import Markdown from 'markdown-to-jsx';

const MarkdownWrapper = styled.div`
    ${tw`space-y-4`}
    
    h1, h2, h3, h4, h5, h6 {
        ${tw`font-semibold mb-2`}
    }
    
    h1 { ${tw`text-2xl`} }
    h2 { ${tw`text-xl`} }
    h3 { ${tw`text-lg`} }
    
    p {
        ${tw`mb-3 leading-relaxed`}
    }
    
    ul, ol {
        ${tw`ml-6 mb-3 space-y-1`}
    }
    
    ul {
        ${tw`list-disc`}
    }
    
    ol {
        ${tw`list-decimal`}
    }
    
    li {
        ${tw`leading-relaxed`}
    }
    
    code {
        ${tw`bg-neutral-900 px-2 py-1 rounded text-sm font-mono`}
    }
    
    pre {
        ${tw`bg-neutral-900 p-4 rounded overflow-x-auto mb-3`}
        
        code {
            ${tw`bg-transparent p-0`}
        }
    }
    
    strong {
        ${tw`font-semibold text-neutral-100`}
    }
    
    em {
        ${tw`italic`}
    }
    
    blockquote {
        ${tw`border-l-4 border-cyan-500 pl-4 italic my-3`}
    }
    
    a {
        ${tw`text-cyan-400 hover:text-cyan-300 underline`}
    }
    
    hr {
        ${tw`border-neutral-700 my-4`}
    }
`;

interface GPanelAIDialogProps {
    open: boolean;
    onClose: () => void;
    consoleData: string;
}

const GPanelAIDialog: React.FC<GPanelAIDialogProps> = ({ open, onClose, consoleData }) => {
    const { analyzeConsole, loading, error, response, reset } = useGPanelAI();
    const [hasAnalyzed, setHasAnalyzed] = useState(false);
    const gpanelAiConfig = useStoreState((state: ApplicationStore) => state.settings.data?.gpanelAi);

    useEffect(() => {
        if (open && !hasAnalyzed && consoleData) {
            handleAnalyze();
        }
    }, [open, consoleData]);

    const handleAnalyze = async () => {
        setHasAnalyzed(true);
        await analyzeConsole(consoleData);
    };

    const handleClose = () => {
        reset();
        setHasAnalyzed(false);
        onClose();
    };

    const handleRetry = () => {
        reset();
        setHasAnalyzed(false);
        handleAnalyze();
    };

    if (!gpanelAiConfig?.enabled) {
        return null;
    }

    return (
        <Dialog open={open} onClose={handleClose} title='GPanel AI Assistant' css={tw`max-w-4xl`}>
            <div css={tw`text-sm text-neutral-400 mb-4`}>
                AI-powered console analysis and troubleshooting suggestions
            </div>

            <div css={tw`bg-neutral-800 rounded-lg p-6`}>
                {loading && (
                    <div css={tw`flex flex-col items-center justify-center py-12`}>
                        <Spinner size='large' />
                        <p css={tw`text-neutral-300 mt-4 text-center`}>
                            Analyzing console logs with AI...
                            <br />
                            <span css={tw`text-sm text-neutral-400`}>This may take a few seconds</span>
                        </p>
                    </div>
                )}

                {error && !loading && (
                    <div css={tw`space-y-4`}>
                        <div css={tw`bg-red-500/10 border border-red-500/50 rounded p-4`}>
                            <div css={tw`flex items-start`}>
                                <svg
                                    css={tw`w-5 h-5 text-red-500 mr-3 mt-0.5`}
                                    fill='none'
                                    viewBox='0 0 24 24'
                                    stroke='currentColor'
                                >
                                    <path
                                        strokeLinecap='round'
                                        strokeLinejoin='round'
                                        strokeWidth={2}
                                        d='M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'
                                    />
                                </svg>
                                <div css={tw`flex-1`}>
                                    <h3 css={tw`text-red-400 font-semibold mb-1`}>Analysis Failed</h3>
                                    <p css={tw`text-neutral-300 text-sm`}>{error.message}</p>
                                    {error.code && (
                                        <p css={tw`text-neutral-400 text-xs mt-1`}>Error code: {error.code}</p>
                                    )}
                                </div>
                            </div>
                        </div>
                        <div css={tw`flex justify-end space-x-3`}>
                            <Button variant={Button.Variants.Secondary} onClick={handleClose}>
                                Close
                            </Button>
                            <Button onClick={handleRetry}>Try Again</Button>
                        </div>
                    </div>
                )}

                {response && !loading && (
                    <div css={tw`space-y-6`}>
                        {/* Analysis Section */}
                        <div>
                            <div css={tw`flex items-center mb-3`}>
                                <svg
                                    css={tw`w-5 h-5 text-cyan-500 mr-2`}
                                    fill='none'
                                    viewBox='0 0 24 24'
                                    stroke='currentColor'
                                >
                                    <path
                                        strokeLinecap='round'
                                        strokeLinejoin='round'
                                        strokeWidth={2}
                                        d='M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'
                                    />
                                </svg>
                                <h3 css={tw`text-lg font-semibold text-neutral-100`}>Analysis</h3>
                            </div>
                            <MarkdownWrapper css={tw`bg-neutral-900 rounded-lg p-4 text-neutral-300`}>
                                <Markdown>{response.analysis}</Markdown>
                            </MarkdownWrapper>
                        </div>

                        {/* Suggestions Section */}
                        {response.suggestions && response.suggestions.length > 0 && (
                            <div>
                                <div css={tw`flex items-center mb-3`}>
                                    <svg
                                        css={tw`w-5 h-5 text-green-500 mr-2`}
                                        fill='none'
                                        viewBox='0 0 24 24'
                                        stroke='currentColor'
                                    >
                                        <path
                                            strokeLinecap='round'
                                            strokeLinejoin='round'
                                            strokeWidth={2}
                                            d='M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'
                                        />
                                    </svg>
                                    <h3 css={tw`text-lg font-semibold text-neutral-100`}>Suggestions</h3>
                                </div>
                                <div css={tw`space-y-3`}>
                                    {response.suggestions.map((suggestion, index) => (
                                        <div
                                            key={`suggestion-${index}-${suggestion.substring(0, 20)}`}
                                            css={tw`bg-neutral-900 rounded-lg p-4 border-l-4 border-green-500`}
                                        >
                                            <MarkdownWrapper css={tw`text-neutral-300`}>
                                                <Markdown>{suggestion}</Markdown>
                                            </MarkdownWrapper>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}

                        {/* Timestamp */}
                        <div css={tw`text-xs text-neutral-500 text-right`}>
                            Analyzed at {new Date(response.timestamp).toLocaleString()}
                        </div>

                        {/* Actions */}
                        <div css={tw`flex justify-end space-x-3 pt-4 border-t border-neutral-700`}>
                            <Button variant={Button.Variants.Secondary} onClick={handleRetry}>
                                Analyze Again
                            </Button>
                            <Button onClick={handleClose}>Close</Button>
                        </div>
                    </div>
                )}

                {!loading && !error && !response && (
                    <div css={tw`text-center py-8`}>
                        <p css={tw`text-neutral-400`}>No analysis data available</p>
                    </div>
                )}
            </div>

            {/* Info Footer */}
            <div css={tw`mt-4 text-xs text-neutral-500 text-center`}>
                <p>
                    Powered by Google Gemini AI • Console data is analyzed in real-time
                    <br />
                    No data is stored permanently
                </p>
            </div>
        </Dialog>
    );
};

export default GPanelAIDialog;