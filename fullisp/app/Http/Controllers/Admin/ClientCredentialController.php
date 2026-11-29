<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\ClientCredentialService;
use Illuminate\Http\Request;

class ClientCredentialController extends Controller
{
    public function __construct(private readonly ClientCredentialService $credentials) {}

    /**
     * Issue a new password and push it to the router and FreeRADIUS.
     *
     * The operator supplies the password rather than having one generated:
     * a generated value would have to be displayed back to the operator, which
     * means writing a plaintext credential into the session and the rendered
     * page. The database only ever keeps a bcrypt hash either way.
     */
    public function reissue(Request $request, Client $client)
    {
        abort_unless((int) $client->admin_id === (int) auth('admin')->id(), 403);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:6', 'max:64'],
        ]);

        $result = $this->credentials->issue($client, $data['password']);

        if (! $result['applied']) {
            return back()->with('error', 'The password could not be changed.');
        }

        if ($result['errors'] !== []) {
            return back()
                ->with('error', 'Password saved, but not fully applied: '.implode(' ', $result['errors']));
        }

        $message = 'New password issued and pushed to '.strtoupper((string) $result['service']).'.';

        // RADIUS being switched off is not an error, but the operator must not
        // be left believing the subscriber can now authenticate against it.
        if (! $result['radius']) {
            return back()->with('warning', $message.' FreeRADIUS access was not updated because RADIUS is disabled.');
        }

        return back()->with('success', $message);
    }
}
