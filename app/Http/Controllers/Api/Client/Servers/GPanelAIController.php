<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;
use Pterodactyl\Http\Requests\Api\Client\Servers\GPanelAIRequest;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

class GPanelAIController extends ClientApiController
{
    public function __construct(
        private SettingsRepositoryInterface $settings
    ) {
    }

    /**
     * Analyze console logs using GPanel AI (Gemini API).
     */
    public function analyze(GPanelAIRequest $request): array
    {
        // Check if feature is enabled
        $enabled = $this->settings->get('settings::gzteam:gpanel_ai:enabled', false);
        if (!$enabled) {
            throw new DisplayException('GPanel AI is currently disabled.');
        }

        // Get configuration
        $apiKey = $this->settings->get('settings::gzteam:gpanel_ai:api_key', '');
        $limit = (int) $this->settings->get('settings::gzteam:gpanel_ai:limit', 10000);
        $language = $this->settings->get('settings::gzteam:gpanel_ai:language', 'English');

        // Decrypt API key
        if (empty($apiKey)) {
            throw new DisplayException('GPanel AI is not configured. Please contact an administrator.');
        }

        try {
            $apiKey = decrypt($apiKey);
        } catch (\Exception $e) {
            throw new DisplayException('GPanel AI configuration error. Please contact an administrator.');
        }

        // Validate character limit
        if (strlen($request->input('data')) > $limit) {
            throw new DisplayException('You exceeded the character limit of ' . $limit . ' characters.');
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->timeout(30)->post(
                'https://generativelanguage.googleapis.com/v1beta/models/gemini-3-flash-preview:generateContent?key=' . $apiKey,
                [
                    'contents' => [
                        [
                            'parts' => [
                                [
                                    'text' => $request->input('data'),
                                ],
                            ],
                        ],
                    ],
                    'system_instruction' => [
                        'parts' => [
                            [
                                'text' => "You are GPanel AI, an intelligent Minecraft server console assistant. Analyze the provided console logs and respond ONLY with valid JSON in this exact format:
{
  \"summary\": \"Brief overview of server status in {$language}\",
  \"issues\": [
    {\"title\": \"Issue name\", \"description\": \"Detailed description\"}
  ],
  \"solutions\": [
    {\"title\": \"Solution name\", \"description\": \"How to fix\", \"command\": \"optional command\"}
  ],
  \"additionalInfo\": \"Extra helpful information\"
}

IMPORTANT CHECKS:
- Detect missing security plugins (AuthMe, LoginSecurity, etc.)
- Identify outdated plugin versions
- Find configuration errors
- Spot performance issues
- Detect server errors and warnings

Respond in {$language} language. Be specific and actionable. Return ONLY valid JSON, no markdown, no code blocks.",
                            ],
                        ],
                    ],
                ]
            );

            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                    $output = $data['candidates'][0]['content']['parts'][0]['text'];
                    return ['response' => $output];
                } else {
                    Log::warning('GPanel AI: unexpected API response structure', ['response' => $data]);
                    throw new DisplayException('Unexpected response from AI. Please try again later.');
                }
            } elseif ($response->clientError()) {
                $errorBody = $response->json();

                if ($response->status() === 429) {
                    Log::warning('GPanel AI: API quota exceeded', ['status' => 429, 'body' => $errorBody]);
                    throw new DisplayException('AI usage limit reached. Please wait a moment and try again.');
                }

                Log::error('GPanel AI: client error', ['status' => $response->status(), 'body' => $response->body()]);
                throw new DisplayException('Error communicating with AI. Please contact an administrator.');
            } elseif ($response->serverError()) {
                Log::error('GPanel AI: server error', ['status' => $response->status(), 'body' => $response->body()]);
                throw new DisplayException('AI service is temporarily unavailable. Please try again later.');
            } else {
                Log::error('GPanel AI: unknown error', ['status' => $response->status(), 'body' => $response->body()]);
                throw new DisplayException('An unexpected error occurred. Please contact an administrator.');
            }
        } catch (DisplayException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::critical('GPanel AI: exception', ['message' => $e->getMessage()]);
            throw new DisplayException('AI service is currently unavailable. Please try again later.');
        }
    }
}