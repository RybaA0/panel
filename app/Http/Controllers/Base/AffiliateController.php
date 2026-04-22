<?php

namespace Pterodactyl\Http\Controllers\Base;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pterodactyl\Models\User;
use Pterodactyl\Helpers\Affiliate;
use Pterodactyl\Http\Controllers\Controller;

class AffiliateController extends Controller
{
    /**
     * @param Request $request
     * @param $code
     * @return RedirectResponse
     */
    public function index(Request $request, $code)
    {
        $user = User::where('id', '=', Affiliate::decodeCode($code))->first();
        if (!$user) {
            return response()->redirectTo('/');
        }

        return response()
            ->redirectTo('/')
            ->cookie('affiliate', $code, 60);
    }
}