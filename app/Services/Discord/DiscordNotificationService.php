<?php

namespace Pterodactyl\Services\Discord;

use Pterodactyl\Models\User;
use Pterodactyl\Models\GZSubdomain;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

class DiscordNotificationService
{
    private SettingsRepositoryInterface $settings;

    public function __construct(SettingsRepositoryInterface $settings)
    {
        $this->settings = $settings;
    }

    /**
     * Check if Discord notifications are enabled.
     */
    public function isEnabled(): bool
    {
        $enabled = $this->settings->get('settings::gzteam:discord:enabled', false);
        return $enabled === '1' || $enabled === 1 || $enabled === true;
    }

    /**
     * Get notification type (bot or webhook).
     */
    private function getNotificationType(): string
    {
        return $this->settings->get('settings::gzteam:discord:notification_type', 'webhook');
    }

    /**
     * Send registration notification to Discord.
     */
    public function sendRegistrationNotification(User $user, string $ipAddress, ?User $referrer = null): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            $embed = $this->buildRegistrationEmbed($user, $ipAddress, $referrer);
            $type = $this->getNotificationType();

            if ($type === 'bot') {
                return $this->sendViaBotAPI($embed);
            } else {
                return $this->sendViaWebhook($embed);
            }
        } catch (\Exception $e) {
            Log::error('Discord notification failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return false;
        }
    }

    /**
     * Send shop purchase notification to Discord.
     */
    public function sendShopPurchaseNotification(User $user, array $packageDetails, float $price, string $currency): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            $embed = $this->buildShopPurchaseEmbed($user, $packageDetails, $price, $currency);
            $type = $this->getNotificationType();

            if ($type === 'bot') {
                return $this->sendViaBotAPI($embed);
            } else {
                return $this->sendViaWebhook($embed);
            }
        } catch (\Exception $e) {
            Log::error('Discord shop purchase notification failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send free server creation notification to Discord.
     */
    public function sendFreeServerNotification(User $user, string $serverName, string $egg): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            $embed = $this->buildFreeServerEmbed($user, $serverName, $egg);
            $type = $this->getNotificationType();

            if ($type === 'bot') {
                return $this->sendViaBotAPI($embed);
            } else {
                return $this->sendViaWebhook($embed);
            }
        } catch (\Exception $e) {
            Log::error('Discord free server notification failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send custom plan purchase notification to Discord.
     */
    public function sendCustomPlanPurchaseNotification(User $user, array $planDetails, float $totalPrice, string $currency): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            $embed = $this->buildCustomPlanPurchaseEmbed($user, $planDetails, $totalPrice, $currency);
            $type = $this->getNotificationType();

            if ($type === 'bot') {
                return $this->sendViaBotAPI($embed);
            } else {
                return $this->sendViaWebhook($embed);
            }
        } catch (\Exception $e) {
            Log::error('Discord custom plan purchase notification failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send subdomain notification to Discord.
     */
    public function sendSubdomainNotification(User $user, GZSubdomain $subdomain, string $action): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            $embed = $this->buildSubdomainEmbed($user, $subdomain, $action);
            $type = $this->getNotificationType();

            if ($type === 'bot') {
                return $this->sendViaBotAPI($embed);
            } else {
                return $this->sendViaWebhook($embed);
            }
        } catch (\Exception $e) {
            Log::error('Discord subdomain notification failed', [
                'user_id' => $user->id,
                'subdomain_id' => $subdomain->id,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send plugin installation/removal notification to Discord.
     */
    public function sendPluginNotification(string $action, $server, User $user, string $pluginName, ?string $version = null, string $provider = ''): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            $embed = $this->buildPluginEmbed($action, $server, $user, $pluginName, $version, $provider);
            $type = $this->getNotificationType();

            if ($type === 'bot') {
                return $this->sendViaBotAPI($embed);
            } else {
                return $this->sendViaWebhook($embed);
            }
        } catch (\Exception $e) {
            Log::error('Discord plugin notification failed', [
                'user_id' => $user->id,
                'server_id' => $server->id,
                'plugin' => $pluginName,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send test notification to Discord.
     */
    public function sendTestNotification(): array
    {
        try {
            $embed = $this->buildTestEmbed();
            $type = $this->getNotificationType();

            $success = false;
            if ($type === 'bot') {
                $success = $this->sendViaBotAPI($embed);
            } else {
                $success = $this->sendViaWebhook($embed);
            }

            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Test notification sent successfully to Discord!',
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to send test notification. Check your configuration.',
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Send notification via Discord Bot API.
     */
    private function sendViaBotAPI(array $embed): bool
    {
        $botToken = decrypt($this->settings->get('settings::gzteam:discord:bot_token'));
        $channelId = $this->settings->get('settings::gzteam:discord:channel_id');

        if (empty($botToken) || empty($channelId)) {
            throw new \Exception('Bot token or channel ID not configured');
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bot ' . $botToken,
            'Content-Type' => 'application/json',
        ])->post("https://discord.com/api/v10/channels/{$channelId}/messages", [
            'embeds' => [$embed],
        ]);

        if ($response->successful()) {
            Log::info('Discord notification sent via Bot API', [
                'channel_id' => $channelId,
            ]);
            return true;
        }

        Log::error('Discord Bot API request failed', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        return false;
    }

    /**
     * Send notification via Discord Webhook.
     */
    private function sendViaWebhook(array $embed): bool
    {
        $webhookUrl = $this->settings->get('settings::gzteam:discord:webhook_url');

        if (empty($webhookUrl)) {
            throw new \Exception('Webhook URL not configured');
        }

        $response = Http::post($webhookUrl, [
            'embeds' => [$embed],
        ]);

        if ($response->successful()) {
            Log::info('Discord notification sent via Webhook', [
                'webhook_url' => substr($webhookUrl, 0, 50) . '...',
            ]);
            return true;
        }

        Log::error('Discord Webhook request failed', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        return false;
    }

    /**
     * Build registration embed message.
     */
    private function buildRegistrationEmbed(User $user, string $ipAddress, ?User $referrer = null): array
    {
        $languageMap = [
            'en' => 'English',
            'pl' => 'Polski',
            'de' => 'Deutsch',
            'fr' => 'Français',
            'es' => 'Español',
            'it' => 'Italiano',
            'nl' => 'Nederlands',
            'pt' => 'Português',
            'ru' => 'Русский',
            'ja' => '日本語',
            'zh' => '中文',
        ];

        $languageName = $languageMap[$user->language] ?? $user->language;
        $languageDisplay = "{$languageName} ({$user->language})";

        $fields = [
            [
                'name' => '👤 Username',
                'value' => $user->username,
                'inline' => true,
            ],
            [
                'name' => '📧 Email',
                'value' => $user->email,
                'inline' => true,
            ],
            [
                'name' => '👨 Imię i Nazwisko',
                'value' => "{$user->name_first} {$user->name_last}",
                'inline' => true,
            ],
            [
                'name' => '🆔 UUID',
                'value' => substr($user->uuid, 0, 24) . '...',
                'inline' => true,
            ],
            [
                'name' => '🌐 Adres IP',
                'value' => $ipAddress,
                'inline' => true,
            ],
            [
                'name' => '🗣️ Język',
                'value' => $languageDisplay,
                'inline' => true,
            ],
        ];

        // Add affiliate information if exists
        if ($referrer) {
            $fields[] = [
                'name' => '🔗 Polecony przez',
                'value' => "{$referrer->username} (Kod: {$referrer->affiliate_code})",
                'inline' => false,
            ];
        }

        $fields[] = [
            'name' => '📅 Data Rejestracji',
            'value' => now()->format('Y-m-d H:i:s'),
            'inline' => false,
        ];

        return [
            'title' => '🎉 Nowa Rejestracja Użytkownika',
            'color' => 65280, // Green color (#00ff00)
            'fields' => $fields,
            'footer' => [
                'text' => "User ID: #{$user->id}",
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * Build shop purchase embed message.
     */
    private function buildShopPurchaseEmbed(User $user, array $packageDetails, float $price, string $currency): array
    {
        $fields = [
            [
                'name' => '👤 User',
                'value' => "{$user->username} (ID: #{$user->id})",
                'inline' => true,
            ],
            [
                'name' => '📧 Email',
                'value' => $user->email,
                'inline' => true,
            ],
            [
                'name' => '📦 Package',
                'value' => $packageDetails['name'] ?? 'Unknown',
                'inline' => false,
            ],
            [
                'name' => '💾 RAM',
                'value' => isset($packageDetails['memory']) ? ($packageDetails['memory'] / 1024) . ' GB' : 'N/A',
                'inline' => true,
            ],
            [
                'name' => '💿 Disk',
                'value' => isset($packageDetails['disk']) ? ($packageDetails['disk'] / 1024) . ' GB' : 'N/A',
                'inline' => true,
            ],
            [
                'name' => '⚡ CPU',
                'value' => isset($packageDetails['cpu']) ? $packageDetails['cpu'] . '%' : 'N/A',
                'inline' => true,
            ],
            [
                'name' => '💰 Price',
                'value' => number_format($price, 2) . ' ' . $currency,
                'inline' => false,
            ],
        ];

        if (isset($packageDetails['duration_days'])) {
            $fields[] = [
                'name' => '📅 Duration',
                'value' => $packageDetails['duration_days'] . ' days',
                'inline' => true,
            ];
        }

        return [
            'title' => '🛒 New Shop Purchase',
            'color' => 3066993, // Green color
            'fields' => $fields,
            'footer' => [
                'text' => 'GZTEAM Panel - Shop System',
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * Build free server embed message.
     */
    private function buildFreeServerEmbed(User $user, string $serverName, string $egg): array
    {
        return [
            'title' => '🆓 Free Server Created',
            'color' => 5814783, // Purple color
            'fields' => [
                [
                    'name' => '👤 User',
                    'value' => "{$user->username} (ID: #{$user->id})",
                    'inline' => true,
                ],
                [
                    'name' => '📧 Email',
                    'value' => $user->email,
                    'inline' => true,
                ],
                [
                    'name' => '🖥️ Server Name',
                    'value' => $serverName,
                    'inline' => false,
                ],
                [
                    'name' => '🥚 Egg',
                    'value' => $egg,
                    'inline' => true,
                ],
                [
                    'name' => '📅 Created At',
                    'value' => now()->format('Y-m-d H:i:s'),
                    'inline' => true,
                ],
            ],
            'footer' => [
                'text' => 'GZTEAM Panel - Free Servers',
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * Build custom plan purchase embed message.
     */
    private function buildCustomPlanPurchaseEmbed(User $user, array $planDetails, float $totalPrice, string $currency): array
    {
        $fields = [
            [
                'name' => '👤 User',
                'value' => "{$user->username} (ID: #{$user->id})",
                'inline' => true,
            ],
            [
                'name' => '📧 Email',
                'value' => $user->email,
                'inline' => true,
            ],
            [
                'name' => '📦 Custom Plan',
                'value' => $planDetails['name'] ?? 'Custom Configuration',
                'inline' => false,
            ],
        ];

        if (isset($planDetails['memory'])) {
            $fields[] = [
                'name' => '💾 RAM',
                'value' => ($planDetails['memory'] / 1024) . ' GB',
                'inline' => true,
            ];
        }

        if (isset($planDetails['disk'])) {
            $fields[] = [
                'name' => '💿 Disk',
                'value' => ($planDetails['disk'] / 1024) . ' GB',
                'inline' => true,
            ];
        }

        if (isset($planDetails['cpu'])) {
            $fields[] = [
                'name' => '⚡ CPU',
                'value' => $planDetails['cpu'] . '%',
                'inline' => true,
            ];
        }

        if (isset($planDetails['databases'])) {
            $fields[] = [
                'name' => '🗄️ Databases',
                'value' => (string) $planDetails['databases'],
                'inline' => true,
            ];
        }

        if (isset($planDetails['backups'])) {
            $fields[] = [
                'name' => '💾 Backups',
                'value' => (string) $planDetails['backups'],
                'inline' => true,
            ];
        }

        if (isset($planDetails['duration_days'])) {
            $fields[] = [
                'name' => '📅 Duration',
                'value' => $planDetails['duration_days'] . ' days',
                'inline' => true,
            ];
        }

        $fields[] = [
            'name' => '💰 Total Price',
            'value' => number_format($totalPrice, 2) . ' ' . $currency,
            'inline' => false,
        ];

        return [
            'title' => '⚙️ Custom Plan Purchase',
            'color' => 15844367, // Gold color
            'fields' => $fields,
            'footer' => [
                'text' => 'GZTEAM Panel - Custom Plans',
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * Build test embed message.
     */
    private function buildTestEmbed(): array
    {
        return [
            'title' => '✅ Test Powiadomienia Discord',
            'description' => 'To jest testowe powiadomienie z panelu GZTEAM. Jeśli widzisz tę wiadomość, konfiguracja jest poprawna!',
            'color' => 3447003, // Blue color (#0099ff)
            'fields' => [
                [
                    'name' => '📊 Status',
                    'value' => 'Połączenie działa poprawnie',
                    'inline' => true,
                ],
                [
                    'name' => '⏰ Czas',
                    'value' => now()->format('Y-m-d H:i:s'),
                    'inline' => true,
                ],
            ],
            'footer' => [
                'text' => 'GZTEAM Panel - Discord Integration',
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * Build subdomain embed message.
     */
    private function buildSubdomainEmbed(User $user, GZSubdomain $subdomain, string $action): array
    {
        $subdomain->load(['domain', 'server']);
        
        $color = $action === 'created' ? 3066993 : 15158332; // Green for created, Red for deleted
        $emoji = $action === 'created' ? '🌐' : '🗑️';
        $title = $action === 'created' ? 'Subdomain Created' : 'Subdomain Deleted';

        $fields = [
            [
                'name' => '👤 User',
                'value' => "{$user->username} (ID: #{$user->id})",
                'inline' => true,
            ],
            [
                'name' => '📧 Email',
                'value' => $user->email,
                'inline' => true,
            ],
            [
                'name' => '🌐 Full Domain',
                'value' => $subdomain->full_domain,
                'inline' => false,
            ],
            [
                'name' => '🖥️ Server',
                'value' => $subdomain->server->name ?? 'Unknown',
                'inline' => true,
            ],
            [
                'name' => '🎯 Target',
                'value' => $subdomain->full_target,
                'inline' => true,
            ],
        ];

        if ($action === 'created') {
            $fields[] = [
                'name' => '📝 Record Type',
                'value' => $subdomain->domain->record_type,
                'inline' => true,
            ];
            
            $fields[] = [
                'name' => '✅ Status',
                'value' => ucfirst($subdomain->status),
                'inline' => true,
            ];
        }

        $fields[] = [
            'name' => '📅 Date',
            'value' => now()->format('Y-m-d H:i:s'),
            'inline' => false,
        ];

        return [
            'title' => "{$emoji} {$title}",
            'color' => $color,
            'fields' => $fields,
            'footer' => [
                'text' => 'GZTEAM Panel - GZ Subdomain',
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * Build plugin notification embed message.
     */
    private function buildPluginEmbed(string $action, $server, User $user, string $pluginName, ?string $version, string $provider): array
    {
        $color = match($action) {
            'installed' => 3066993,  // Green
            'updated' => 16776960,   // Yellow
            'removed' => 15158332,   // Red
            default => 3447003,      // Blue
        };

        $emoji = match($action) {
            'installed' => '📦',
            'updated' => '🔄',
            'removed' => '🗑️',
            default => '🔌',
        };

        $title = match($action) {
            'installed' => 'Plugin Installed',
            'updated' => 'Plugin Updated',
            'removed' => 'Plugin Removed',
            default => 'Plugin Action',
        };

        $fields = [
            [
                'name' => '👤 User',
                'value' => "{$user->username} (ID: #{$user->id})",
                'inline' => true,
            ],
            [
                'name' => '📧 Email',
                'value' => $user->email,
                'inline' => true,
            ],
            [
                'name' => '🖥️ Server',
                'value' => $server->name ?? 'Unknown',
                'inline' => false,
            ],
            [
                'name' => '🔌 Plugin',
                'value' => $pluginName,
                'inline' => true,
            ],
            [
                'name' => '📦 Provider',
                'value' => ucfirst($provider),
                'inline' => true,
            ],
        ];

        if ($version && in_array($action, ['installed', 'updated'])) {
            $fields[] = [
                'name' => '🏷️ Version',
                'value' => $version,
                'inline' => true,
            ];
        }

        $fields[] = [
            'name' => '📅 Date',
            'value' => now()->format('Y-m-d H:i:s'),
            'inline' => false,
        ];

        return [
            'title' => "{$emoji} {$title}",
            'color' => $color,
            'fields' => $fields,
            'footer' => [
                'text' => 'GZTEAM Panel - GZ Plugin Installer',
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }
}