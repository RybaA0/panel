<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Shop;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Helpers\Affiliate;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;
use Pterodactyl\Http\Requests\Api\Client\Shop\AffiliateWithdrawRequest;
use Pterodactyl\Models\AffiliateLog;
use Pterodactyl\Models\User;
use Pterodactyl\Transformers\Api\Client\AffiliateLogTransformer;
use Illuminate\Validation\ValidationException;

class AffiliateController extends ClientApiController
{
    /**
     * @param SettingsRepositoryInterface $settingsRepository
     */
    public function __construct(private readonly SettingsRepositoryInterface $settingsRepository)
    {
        parent::__construct();
    }

    /**
     * @param Request $request
     * @return array
     */
    public function index(Request $request)
    {
        return [
            'affiliate_code' => Affiliate::generateCode($request->user()),
            'affiliate_url' => sprintf('%s/affiliate/%s', config('app.url'), Affiliate::generateCode($request->user())),
            'owner_reward' => $this->settingsRepository->get('settings::shop::affiliate_owner_reward', 5),
            'customer_reward' => $this->settingsRepository->get('settings::shop::affiliate_customer_reward', 1),
            'balance' => AffiliateLog::query()
                ->where('owner_id', $request->user()->id)
                ->where('paid', '=', false)
                ->sum('reward_amount'),
            'currency' => $this->settingsRepository->get('settings::shop::currency', 'USD'),
            'logs' => $this->fractal->collection(AffiliateLog::query()->where('owner_id', $request->user()->id)->orderBy('timestamp', 'DESC')->get())
                ->transformWith($this->getTransformer(AffiliateLogTransformer::class))
                ->toArray(),
            'minimal_withdraw_amount' => $this->settingsRepository->get('settings::shop::affiliate_minimal_withdraw', 50),
        ];
    }

    /**
     * @param AffiliateWithdrawRequest $request
     * @return Response
     * @throws DisplayException
     */
    public function withdraw(AffiliateWithdrawRequest $request)
    {
        $amount = $request->input('amount');
        $balance = AffiliateLog::query()
            ->where('owner_id', $request->user()->id)
            ->where('paid', '=', false)
            ->sum('reward_amount');

        if ($balance < $amount) {
            throw new DisplayException('You don\'t have enough balance to withdraw.');
        }

        // Mark all unpaid reward as paid
        AffiliateLog::query()
            ->where('owner_id', $request->user()->id)
            ->where('paid', '=', false)
            ->update(['paid' => true]);

        // Save log
        AffiliateLog::create([
            'type' => AffiliateLog::TYPE_WITHDRAW,
            'owner_id' => $request->user()->id,
            'total_amount' => $amount,
            'reward_amount' => $balance - $amount,
            'timestamp' => Carbon::now(),
        ]);

        // Append to the user's balance
        $request->user()->update(['credit' => $request->user()->credit + $amount]);;

        return response()->noContent();
    }

    /**
     * Update user's custom affiliate code
     *
     * @param Request $request
     * @return Response
     * @throws ValidationException
     * @throws DisplayException
     */
    public function updateCode(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|min:3|max:50|regex:/^[a-zA-Z0-9_-]+$/',
        ]);

        $code = $validated['code'];

        // Check if code is already taken by another user
        $existingUser = User::where('affiliate_code', $code)
            ->where('id', '!=', $request->user()->id)
            ->first();

        if ($existingUser) {
            throw ValidationException::withMessages([
                'code' => ['This affiliate code is already taken.'],
            ]);
        }

        // Check if code conflicts with numeric codes (decode and see if it maps to another user)
        $decodedId = Affiliate::decodeCode($code);
        if ($decodedId && $decodedId !== $request->user()->id) {
            $conflictUser = User::find($decodedId);
            if ($conflictUser && !$conflictUser->affiliate_code) {
                throw ValidationException::withMessages([
                    'code' => ['This affiliate code conflicts with an existing user code.'],
                ]);
            }
        }

        // Update user's affiliate code
        $request->user()->update(['affiliate_code' => $code]);

        return response()->json([
            'success' => true,
            'code' => $code,
            'url' => sprintf('%s/affiliate/%s', config('app.url'), $code),
        ]);
    }
}