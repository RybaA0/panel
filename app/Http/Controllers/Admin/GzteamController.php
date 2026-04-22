<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use Illuminate\Contracts\Console\Kernel;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Discord\DiscordNotificationService;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

class GzteamController extends Controller
{
    /**
     * GzteamController constructor.
     */
    public function __construct(
        private AlertsMessageBag $alert,
        private Kernel $kernel,
        private SettingsRepositoryInterface $settings,
        private DiscordNotificationService $discordService,
    ) {
    }

    /**
     * Render the GZTEAM settings interface.
     */
    public function index(): View
    {
        $discordEnabled = $this->settings->get('settings::gzteam:discord:enabled', false);
        $notificationType = $this->settings->get('settings::gzteam:discord:notification_type', 'webhook');
        $botToken = $this->settings->get('settings::gzteam:discord:bot_token', '');
        $channelId = $this->settings->get('settings::gzteam:discord:channel_id', '');
        $webhookUrl = $this->settings->get('settings::gzteam:discord:webhook_url', '');

        // Decrypt bot token if exists
        if (!empty($botToken)) {
            try {
                $botToken = decrypt($botToken);
            } catch (\Exception $e) {
                $botToken = '';
            }
        }

        // GPanel AI settings
        $gpanelAIEnabled = $this->settings->get('settings::gzteam:gpanel_ai:enabled', false);
        $gpanelAIApiKey = $this->settings->get('settings::gzteam:gpanel_ai:api_key', '');
        $gpanelAILimit = $this->settings->get('settings::gzteam:gpanel_ai:limit', 10000);
        $gpanelAILanguage = $this->settings->get('settings::gzteam:gpanel_ai:language', 'English');

        // Decrypt API key if exists
        if (!empty($gpanelAIApiKey)) {
            try {
                $gpanelAIApiKey = decrypt($gpanelAIApiKey);
            } catch (\Exception $e) {
                $gpanelAIApiKey = '';
            }
        }

        return view('admin.gzteam.index', [
            'discord_enabled' => $discordEnabled === '1' || $discordEnabled === 1 || $discordEnabled === true,
            'notification_type' => $notificationType,
            'bot_token' => $botToken,
            'channel_id' => $channelId,
            'webhook_url' => $webhookUrl,
            'gpanel_ai_enabled' => $gpanelAIEnabled === '1' || $gpanelAIEnabled === 1 || $gpanelAIEnabled === true,
            'gpanel_ai_api_key' => $gpanelAIApiKey,
            'gpanel_ai_limit' => $gpanelAILimit,
            'gpanel_ai_language' => $gpanelAILanguage,
        ]);
    }

    /**
     * Handle settings update.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'discord_enabled' => 'required|boolean',
            'notification_type' => 'required|in:bot,webhook',
            'bot_token' => 'nullable|string|min:50',
            'channel_id' => 'nullable|numeric',
            'webhook_url' => 'nullable|url',
        ], [
            'bot_token.min' => 'Bot token musi mieć co najmniej 50 znaków.',
            'channel_id.numeric' => 'Channel ID musi być liczbą.',
            'webhook_url.url' => 'Webhook URL musi być prawidłowym adresem URL.',
        ]);

        // Additional validation for webhook URL format
        if (!empty($validated['webhook_url'])) {
            $webhookUrl = $validated['webhook_url'];
            if (!preg_match('#^https://(discord\.com|discordapp\.com)/api/webhooks/\d+/[\w-]+$#', $webhookUrl)) {
                $this->alert->danger('Webhook URL musi być prawidłowym linkiem Discord webhook (np. https://discord.com/api/webhooks/... lub https://discordapp.com/api/webhooks/...)')->flash();
                return redirect()->route('admin.gzteam.index');
            }
        }

        // Additional validation based on notification type
        if ($validated['discord_enabled']) {
            if ($validated['notification_type'] === 'bot') {
                if (empty($validated['bot_token']) || empty($validated['channel_id'])) {
                    $this->alert->danger('Bot token i Channel ID są wymagane dla typu Bot API.')->flash();
                    return redirect()->route('admin.gzteam.index');
                }
            } elseif ($validated['notification_type'] === 'webhook') {
                if (empty($validated['webhook_url'])) {
                    $this->alert->danger('Webhook URL jest wymagany dla typu Webhook.')->flash();
                    return redirect()->route('admin.gzteam.index');
                }
            }
        }

        // Save settings
        $this->settings->set('settings::gzteam:discord:enabled', $validated['discord_enabled']);
        $this->settings->set('settings::gzteam:discord:notification_type', $validated['notification_type']);

        if ($validated['notification_type'] === 'bot') {
            // Encrypt bot token before saving
            if (!empty($validated['bot_token'])) {
                $this->settings->set('settings::gzteam:discord:bot_token', encrypt($validated['bot_token']));
            }
            $this->settings->set('settings::gzteam:discord:channel_id', $validated['channel_id'] ?? '');
            // Clear webhook URL when using bot
            $this->settings->set('settings::gzteam:discord:webhook_url', '');
        } else {
            $this->settings->set('settings::gzteam:discord:webhook_url', $validated['webhook_url'] ?? '');
            // Clear bot settings when using webhook
            $this->settings->set('settings::gzteam:discord:bot_token', '');
            $this->settings->set('settings::gzteam:discord:channel_id', '');
        }

        $this->kernel->call('queue:restart');
        $this->alert->success('Ustawienia GZTEAM Discord zostały zapisane pomyślnie.')->flash();

        return redirect()->route('admin.gzteam.index');
    }

    /**
     * Update registration settings.
     */
    public function updateRegistration(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'registration_enabled' => 'required|boolean',
        ]);

        $this->settings->set('settings::pterodactyl:registration:enabled', $validated['registration_enabled']);

        $this->kernel->call('queue:restart');
        $this->alert->success('Ustawienia rejestracji zostały zapisane pomyślnie.')->flash();

        return redirect()->route('admin.gzteam.index');
    }

    /**
     * Update language settings.
     */
    public function updateLanguage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'language_enabled' => 'required|boolean',
        ]);

        $this->settings->set('settings::gzteam:language:enabled', $validated['language_enabled']);

        $this->kernel->call('queue:restart');
        $this->alert->success('Ustawienia języka zostały zapisane pomyślnie.')->flash();

        return redirect()->route('admin.gzteam.index');
    }

    /**
     * Test Discord connection.
     */
    public function test(Request $request): JsonResponse
    {
        // Temporarily save test configuration
        $validated = $request->validate([
            'discord_enabled' => 'required|boolean',
            'notification_type' => 'required|in:bot,webhook',
            'bot_token' => 'nullable|string',
            'channel_id' => 'nullable|numeric',
            'webhook_url' => 'nullable|url',
        ]);

        if (!$validated['discord_enabled']) {
            return response()->json([
                'success' => false,
                'message' => 'Powiadomienia Discord są wyłączone.',
            ]);
        }

        // Temporarily override settings for test
        $originalEnabled = $this->settings->get('settings::gzteam:discord:enabled');
        $originalType = $this->settings->get('settings::gzteam:discord:notification_type');
        $originalBotToken = $this->settings->get('settings::gzteam:discord:bot_token');
        $originalChannelId = $this->settings->get('settings::gzteam:discord:channel_id');
        $originalWebhookUrl = $this->settings->get('settings::gzteam:discord:webhook_url');

        try {
            // Set temporary test values
            $this->settings->set('settings::gzteam:discord:enabled', true);
            $this->settings->set('settings::gzteam:discord:notification_type', $validated['notification_type']);

            if ($validated['notification_type'] === 'bot') {
                if (!empty($validated['bot_token'])) {
                    $this->settings->set('settings::gzteam:discord:bot_token', encrypt($validated['bot_token']));
                }
                $this->settings->set('settings::gzteam:discord:channel_id', $validated['channel_id'] ?? '');
            } else {
                $this->settings->set('settings::gzteam:discord:webhook_url', $validated['webhook_url'] ?? '');
            }

            // Send test notification
            $result = $this->discordService->sendTestNotification();

            // Restore original settings
            $this->settings->set('settings::gzteam:discord:enabled', $originalEnabled);
            $this->settings->set('settings::gzteam:discord:notification_type', $originalType);
            $this->settings->set('settings::gzteam:discord:bot_token', $originalBotToken);
            $this->settings->set('settings::gzteam:discord:channel_id', $originalChannelId);
            $this->settings->set('settings::gzteam:discord:webhook_url', $originalWebhookUrl);

            return response()->json($result);
        } catch (\Exception $e) {
            // Restore original settings in case of error
            $this->settings->set('settings::gzteam:discord:enabled', $originalEnabled);
            $this->settings->set('settings::gzteam:discord:notification_type', $originalType);
            $this->settings->set('settings::gzteam:discord:bot_token', $originalBotToken);
            $this->settings->set('settings::gzteam:discord:channel_id', $originalChannelId);
            $this->settings->set('settings::gzteam:discord:webhook_url', $originalWebhookUrl);

            return response()->json([
                'success' => false,
                'message' => 'Błąd: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Update GPanel AI settings.
     */
    public function updateGPanelAI(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'gpanel_ai_enabled' => 'required|boolean',
            'api_key' => 'nullable|string|min:30',
            'limit' => 'required|integer|min:1000|max:100000',
            'language' => 'required|string',
        ]);

        // Validate API key if enabled
        if ($validated['gpanel_ai_enabled'] && empty($validated['api_key'])) {
            $this->alert->danger('API key is required when GPanel AI is enabled.')->flash();
            return redirect()->route('admin.gzteam.index');
        }

        // Save settings
        $this->settings->set('settings::gzteam:gpanel_ai:enabled', $validated['gpanel_ai_enabled']);
        $this->settings->set('settings::gzteam:gpanel_ai:limit', $validated['limit']);
        $this->settings->set('settings::gzteam:gpanel_ai:language', $validated['language']);

        // Encrypt and save API key if provided
        if (!empty($validated['api_key'])) {
            $this->settings->set('settings::gzteam:gpanel_ai:api_key', encrypt($validated['api_key']));
        }

        $this->kernel->call('queue:restart');
        $this->alert->success('GPanel AI settings saved successfully.')->flash();

        return redirect()->route('admin.gzteam.index');
    }

    /**
     * Test GPanel AI connection.
     */
    public function testGPanelAI(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'api_key' => 'required|string',
        ]);

        try {
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->timeout(10)->post(
                'https://generativelanguage.googleapis.com/v1beta/models/gemini-3-flash-preview:generateContent?key=' . $validated['api_key'],
                [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => 'Say "Hello from GPanel AI!" if you can read this.'],
                            ],
                        ],
                    ],
                ]
            );

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Connection successful! GPanel AI is working.',
                ]);
            } else {
                // Get detailed error information from Gemini API
                $statusCode = $response->status();
                $errorBody = $response->json();
                
                // Extract error message from API response
                $errorMessage = 'Unknown error';
                if (isset($errorBody['error']['message'])) {
                    $errorMessage = $errorBody['error']['message'];
                } elseif (isset($errorBody['error']['status'])) {
                    $errorMessage = $errorBody['error']['status'];
                }
                
                // Provide user-friendly error messages
                if ($statusCode === 400) {
                    if (strpos($errorMessage, 'API_KEY_INVALID') !== false || strpos($errorMessage, 'API key not valid') !== false) {
                        $message = 'Invalid API key. Please check your Google Gemini API key.';
                    } else {
                        $message = 'Bad request: ' . $errorMessage;
                    }
                } elseif ($statusCode === 403) {
                    $message = 'Access denied. Please check if your API key has the correct permissions.';
                } elseif ($statusCode === 404) {
                    $message = 'API endpoint not found. Please verify the Gemini API URL.';
                } elseif ($statusCode === 429) {
                    $message = 'API quota exceeded. Please wait a few minutes and try again, or upgrade your API plan.';
                } elseif ($statusCode >= 500) {
                    $message = 'Gemini API server error. Please try again later.';
                } else {
                    $message = 'API error (HTTP ' . $statusCode . '): ' . $errorMessage;
                }
                
                // Log the full error for debugging
                \Illuminate\Support\Facades\Log::warning('GPanel AI test failed', [
                    'status' => $statusCode,
                    'error' => $errorBody,
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ]);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('GPanel AI test exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Connection failed: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Update GZ Free Servers settings.
     */
    public function updateGzFreeServers(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'gzfree_enabled' => 'required|boolean',
            'limit_per_user' => 'required|integer|min:1|max:10',
            'duration_hours' => 'required|integer|min:1|max:720',
            'max_renewals' => 'required|integer|min:0|max:100',
            'delete_after_hours' => 'required|integer|min:0|max:720',
        ]);

        // Save settings
        $this->settings->set('settings::gzteam:gzfree_servers:enabled', $validated['gzfree_enabled']);
        $this->settings->set('settings::gzteam:gzfree_servers:limit_per_user', $validated['limit_per_user']);
        $this->settings->set('settings::gzteam:gzfree_servers:server_duration_hours', $validated['duration_hours']);
        $this->settings->set('settings::gzteam:gzfree_servers:max_renewals', $validated['max_renewals']);
        $this->settings->set('settings::gzteam:gzfree_servers:delete_after_hours', $validated['delete_after_hours']);

        $this->kernel->call('queue:restart');
        $this->alert->success('GZ Free Servers settings have been updated successfully.')->flash();

        return redirect()->route('admin.gzteam.index');
    }
}