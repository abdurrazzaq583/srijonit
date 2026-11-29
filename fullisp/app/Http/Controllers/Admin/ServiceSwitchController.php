<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ServiceSwitch;
use App\Models\Subscription;
use App\Services\ServiceModeSwitcher;
use Illuminate\Http\Request;

class ServiceSwitchController extends Controller
{
    public function __construct(private readonly ServiceModeSwitcher $switcher) {}

    /**
     * Move a subscriber from one service to the other.
     *
     * The switcher records the saga and never throws once it has started, so
     * the outcome is read off the returned row: a rolled-back switch is
     * reported as a failure with the reason rather than as a success.
     */
    public function __invoke(Request $request, Client $client)
    {
        $this->assertOwner($client);

        $data = $request->validate([
            'service_type' => ['required', 'in:'.Subscription::SERVICE_HOTSPOT.','.Subscription::SERVICE_PPPOE],
            'password' => ['nullable', 'string', 'min:6', 'max:64'],
            'current_password' => ['nullable', 'string', 'max:64'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $target = $data['service_type'];

        $current = $client->subscriptions()
            ->where('is_active', true)
            ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_SWITCHING])
            ->orderByDesc('id')
            ->value('service_type');

        if ($current === $target) {
            return back()->with('error', "This client is already on {$target}.");
        }

        if (! $client->router_id) {
            return back()->with('error', 'This client has no router assigned, so the service cannot be switched.');
        }

        $options = array_filter([
            'reason' => $data['reason'] ?? null,
            'password' => $data['password'] ?? null,
            'current_password' => $data['current_password'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        $switch = $this->switcher->switchTo($client, $target, $options);

        return back()->with($this->outcomeSessionKey($switch), $this->outcomeMessage($switch));
    }

    /**
     * Recent switches for a client, newest first.
     */
    public function history(Client $client)
    {
        $this->assertOwner($client);

        return response()->json(
            $client->serviceSwitches()
                ->latest('id')
                ->limit(25)
                ->get(['id', 'from_service_type', 'to_service_type', 'status', 'reason', 'error', 'completed_at', 'created_at'])
        );
    }

    private function outcomeSessionKey(ServiceSwitch $switch): string
    {
        return $switch->status === ServiceSwitch::STATUS_COMPLETED ? 'success' : 'error';
    }

    private function outcomeMessage(ServiceSwitch $switch): string
    {
        $to = $switch->to_service_type;

        if ($switch->status === ServiceSwitch::STATUS_COMPLETED) {
            return 'Client switched to '.strtoupper($to).'.';
        }

        if ($switch->status === ServiceSwitch::STATUS_ROLLED_BACK) {
            $message = 'Switch to '.strtoupper($to).' failed and was rolled back; the client is back on their previous service. Reason: '.$switch->error;

            // Rolling back restores the original service, but that needs the
            // password the client has today, which is not recoverable from the
            // database, so say so rather than leaving a silent outage.
            if ($this->radiusRestorePending($switch)) {
                $message .= ' RADIUS access still needs to be re-granted: the operator must supply the client\'s current password.';
            }

            return $message;
        }

        if ($switch->status === ServiceSwitch::STATUS_FAILED) {
            return 'Switch to '.strtoupper($to).' could not be rolled back and needs manual attention. Reason: '.$switch->error;
        }

        return 'Switch to '.strtoupper($to).' did not complete. Reason: '.($switch->error ?? 'unknown error');
    }

    private function radiusRestorePending(ServiceSwitch $switch): bool
    {
        foreach ($switch->steps ?? [] as $step) {
            if (($step['status'] ?? null) === 'radius_restore_pending') {
                return true;
            }
        }

        return false;
    }

    /**
     * Clients are scoped to the signed-in admin by the BelongsToAdmin global
     * scope, but the check is repeated explicitly so a client belonging to
     * another admin can never be acted on even if that scope changes.
     */
    private function assertOwner(Client $client): void
    {
        abort_unless((int) $client->admin_id === (int) auth('admin')->id(), 403);
    }
}
