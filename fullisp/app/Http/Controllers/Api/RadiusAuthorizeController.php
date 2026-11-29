<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RadiusOnDemandService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The billing "yes/no" FreeRADIUS asks for before it creates a subscriber.
 *
 * Reached only by the daemon's exec hook, when its own SQL lookup found no row
 * for the username on an Access-Request, and only from a caller holding
 * RADIUS_AUTHORIZE_TOKEN. The answer is deliberately plain text: a script that
 * reads it does not need to parse JSON.
 */
class RadiusAuthorizeController extends Controller
{
    public function __invoke(Request $request, RadiusOnDemandService $provision): Response
    {
        $username = trim((string) $request->query('u', ''));
        $calling = (string) $request->query('mac', '');

        $granted = $username !== '' && $provision->authorize(
            $username,
            $calling !== '' ? $calling : null,
        );

        return response($granted ? 'yes' : 'no', 200, ['Content-Type' => 'text/plain']);
    }
}
