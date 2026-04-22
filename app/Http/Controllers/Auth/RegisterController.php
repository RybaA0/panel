<?php

namespace Pterodactyl\Http\Controllers\Auth;

use Ramsey\Uuid\Uuid;
use Illuminate\Http\Request;
use Pterodactyl\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Pterodactyl\Http\Controllers\Controller;
use Illuminate\Contracts\Hashing\Hasher;
use Pterodactyl\Exceptions\DisplayException;
use Illuminate\Auth\AuthManager;
use Illuminate\Container\Container;
use Pterodactyl\Helpers\Affiliate;
use Pterodactyl\Services\Discord\DiscordNotificationService;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

class RegisterController extends Controller
{
    protected AuthManager $auth;
    protected Hasher $hasher;
    protected SettingsRepositoryInterface $settings;
    protected DiscordNotificationService $discordService;

    public function __construct()
    {
        $this->auth = Container::getInstance()->make(AuthManager::class);
        $this->hasher = Container::getInstance()->make(Hasher::class);
        $this->settings = Container::getInstance()->make(SettingsRepositoryInterface::class);
        $this->discordService = Container::getInstance()->make(DiscordNotificationService::class);
    }

    /**
     * Display the registration view.
     */
    public function index(): View
    {
        // Check if registration is enabled
        if (!$this->isRegistrationEnabled()) {
            abort(404);
        }

        return view('templates/auth.core');
    }

    /**
     * Handle a registration request.
     *
     * @throws DisplayException
     */
    public function register(Request $request): JsonResponse
    {
        // Check if registration is enabled
        if (!$this->isRegistrationEnabled()) {
            throw new DisplayException('Registration is currently disabled.');
        }

        // Validate the request
        $validated = $request->validate([
            'username' => 'required|string|min:3|max:191|unique:users,username|regex:/^[a-zA-Z0-9_]+$/',
            'email' => 'required|string|email|max:191|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'name_first' => 'required|string|max:191',
            'name_last' => 'required|string|max:191',
        ], [
            'username.regex' => 'Username can only contain letters, numbers, and underscores.',
            'username.unique' => 'This username is already taken.',
            'email.unique' => 'This email is already registered.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Password confirmation does not match.',
        ]);

        // Get affiliate referrer if exists
        $referredBy = null;
        $affiliateCode = $request->session()->get('affiliate_code') ?? $request->cookie('affiliate_code');
        
        if ($affiliateCode) {
            $referrer = Affiliate::getUserByAffiliateCode($affiliateCode);
            if ($referrer) {
                $referredBy = $referrer->id;
            }
        }

        try {
            // Create the user
            $user = User::create([
                'uuid' => Uuid::uuid4()->toString(),
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'name_first' => $validated['name_first'],
                'name_last' => $validated['name_last'],
                'root_admin' => false,
                'language' => 'en',
                'use_totp' => false,
                'gravatar' => true,
                'referred_by' => $referredBy,
            ]);

            // Generate unique affiliate code for new user
            $user->affiliate_code = Affiliate::generateUniqueCode();
            $user->save();

            // Get referrer if exists
            $referrer = null;
            if ($referredBy) {
                $referrer = User::find($referredBy);
            }

            // Send Discord notification about new registration
            try {
                $this->discordService->sendRegistrationNotification(
                    $user,
                    $request->ip(),
                    $referrer
                );
            } catch (\Exception $e) {
                // Log error but don't block registration
                \Log::error('Failed to send Discord registration notification', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }

            // Log the user in
            $this->auth->guard()->login($user, true);

            // Clear affiliate code from session/cookie
            $request->session()->forget('affiliate_code');

            return new JsonResponse([
                'data' => [
                    'complete' => true,
                    'intended' => '/',
                    'user' => $user->toVueObject(),
                ],
            ]);
        } catch (\Exception $e) {
            throw new DisplayException('An error occurred while creating your account. Please try again.');
        }
    }

    /**
     * Check if registration is enabled.
     */
    protected function isRegistrationEnabled(): bool
    {
        $enabled = $this->settings->get('settings::pterodactyl:registration:enabled', config('pterodactyl.registration.enabled', false));
        return $enabled === '1' || $enabled === 1 || $enabled === true;
    }
}