<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

class SetUserLocale
{
    /**
     * SetUserLocale constructor.
     */
    public function __construct(
        private SettingsRepositoryInterface $settings,
    ) {
    }

    /**
     * Handle an incoming request and set the user's preferred locale.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        // Check if language selection is enabled in settings
        $languageSelectionEnabled = $this->settings->get('settings::gzteam:language:enabled', true);

        \Log::info('SetUserLocale middleware - Language selection enabled:', ['enabled' => $languageSelectionEnabled]);

        // If language selection is disabled, use default locale
        if (!$languageSelectionEnabled) {
            \Log::info('SetUserLocale middleware - Language selection is DISABLED');
            return $next($request);
        }

        // Get authenticated user
        $user = $request->user();

        \Log::info('SetUserLocale middleware - User data:', [
            'user_id' => $user?->id,
            'user_language' => $user?->language,
            'user_exists' => $user !== null
        ]);

        // If user is authenticated and has a language preference
        if ($user && !empty($user->language)) {
            // Validate that the language exists in available languages
            $availableLanguages = array_keys($user->getAvailableLanguages());
            
            \Log::info('SetUserLocale middleware - Available languages:', ['languages' => $availableLanguages]);
            
            if (in_array($user->language, $availableLanguages)) {
                App::setLocale($user->language);
                \Log::info('SetUserLocale middleware - Locale SET to:', ['locale' => $user->language]);
            } else {
                \Log::warning('SetUserLocale middleware - User language NOT in available languages:', [
                    'user_language' => $user->language,
                    'available' => $availableLanguages
                ]);
            }
        } else {
            \Log::info('SetUserLocale middleware - No user or no language set');
        }

        \Log::info('SetUserLocale middleware - Final locale before response:', ['locale' => App::getLocale()]);

        return $next($request);
    }
}