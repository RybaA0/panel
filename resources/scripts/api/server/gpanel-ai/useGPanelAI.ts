import { useState } from 'react';
import { ServerContext } from '@/state/server';
import http from '@/api/http';

export interface GPanelAIIssue {
    title: string;
    description: string;
}

export interface GPanelAISolution {
    title: string;
    description: string;
    command?: string;
}

export interface GPanelAIResponse {
    summary: string;
    issues: GPanelAIIssue[];
    solutions: GPanelAISolution[];
    additionalInfo?: string;
}

export interface GPanelAIError {
    message: string;
}

export const useGPanelAI = () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data?.uuid);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<GPanelAIError | null>(null);
    const [response, setResponse] = useState<GPanelAIResponse | null>(null);

    const analyzeConsole = async (consoleData: string): Promise<void> => {
        if (!uuid) {
            setError({ message: 'Server UUID not available' });
            return;
        }

        setLoading(true);
        setError(null);
        setResponse(null);

        try {
            const { data } = await http.post(`/api/client/servers/${uuid}/gpanel-ai`, {
                data: consoleData,
            });

            // Parse the AI response text into structured format
            const aiText = data.response || '';
            
            try {
                // Try to parse as JSON first
                let cleanedText = aiText.trim();
                
                // Remove markdown code blocks if present
                if (cleanedText.startsWith('```json')) {
                    cleanedText = cleanedText.replace(/^```json\s*/, '').replace(/\s*```$/, '');
                } else if (cleanedText.startsWith('```')) {
                    cleanedText = cleanedText.replace(/^```\s*/, '').replace(/\s*```$/, '');
                }
                
                const parsed = JSON.parse(cleanedText);
                
                setResponse({
                    summary: parsed.summary || aiText,
                    issues: parsed.issues || [],
                    solutions: parsed.solutions || [],
                    additionalInfo: parsed.additionalInfo,
                });
            } catch (parseError) {
                // If JSON parsing fails, use raw text as summary
                console.warn('Failed to parse AI response as JSON, using raw text:', parseError);
                setResponse({
                    summary: aiText,
                    issues: [],
                    solutions: [],
                    additionalInfo: undefined,
                });
            }
        } catch (err: any) {
            const errorMessage = err.response?.data?.errors?.[0]?.detail || err.message || 'Failed to analyze console logs';
            setError({ message: errorMessage });
        } finally {
            setLoading(false);
        }
    };

    const reset = () => {
        setError(null);
        setResponse(null);
    };

    return {
        analyzeConsole,
        loading,
        error,
        response,
        reset,
    };
};