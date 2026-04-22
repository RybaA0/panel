<?php

namespace Pterodactyl\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Foundation\Application;

class LanguageMiddleware
{
    /**
     * LanguageMiddleware constructor.
     */
    public function __construct(private Application $app)
    {
    }

    /**
     * Handle an incoming request and set the user's preferred language.
     */
    public function handle(Request $request, \Closure $next): mixed
    {
        \Log::info('LanguageMiddleware - Current locale BEFORE:', ['locale' => $this->app->getLocale()]);
        \Log::info('LanguageMiddleware - Fallback locale:', ['fallback' => config('app.fallback_locale', 'en')]);
        
        // Only set locale if it hasn't been set by SetUserLocale middleware
        if ($this->app->getLocale() === config('app.fallback_locale', 'en')) {
            $locale = $request->user()?->language ?? config('app.locale', 'en');
            $this->app->setLocale($locale);
            \Log::info('LanguageMiddleware - Locale was fallback, set to:', ['locale' => $locale]);
        } else {
            \Log::info('LanguageMiddleware - Locale already set, NOT changing it');
        }

        \Log::info('LanguageMiddleware - Current locale AFTER:', ['locale' => $this->app->getLocale()]);

        return $next($request);
    }
}
