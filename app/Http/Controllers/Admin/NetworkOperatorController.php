<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Models\RadiusSession;
use App\Domain\Network\Models\NetworkAccessAssignment;
use App\Domain\Network\Models\NetworkPolicyAudit;
use App\Domain\Network\Models\RadiusSyncOutbox;
use App\Domain\Network\Services\NetworkAuthorizer;
use App\Domain\Network\Support\NetworkPermissions;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Central operator panel: live sessions, outbox backlog and audited retry.
 *
 * Partner roles have no access here (they only get the read-only usage page).
 */
class NetworkOperatorController extends Controller
{
    public function index(Request $request, NetworkAuthorizer $authorizer): View
    {
        $authorizer->assertCentral($request->user(), NetworkPermissions::SESSION_VIEW);

        $sessions = RadiusSession::query()
            ->with('nasDevice:id,code,name')
            ->whereIn('status', [RadiusSession::ACTIVE, RadiusSession::STALE])
            ->orderByDesc('start_at')
            ->limit(25)
            ->get();

        $outbox = RadiusSyncOutbox::query()
            ->orderByDesc('id')
            ->limit(40)
            ->get();

        return view('admin.network.operator', [
            'sessions' => $sessions,
            'outbox' => $outbox,
            'audits' => NetworkPolicyAudit::query()->orderByDesc('id')->limit(15)->get(),
            'counts' => [
                'active' => RadiusSession::query()->where('status', RadiusSession::ACTIVE)->count(),
                'stale' => RadiusSession::query()->where('status', RadiusSession::STALE)->count(),
                'pending' => RadiusSyncOutbox::query()
                    ->whereIn('status', [RadiusSyncOutbox::PENDING, RadiusSyncOutbox::FAILED])
                    ->count(),
                'dead' => RadiusSyncOutbox::query()->where('status', RadiusSyncOutbox::DEAD_LETTER)->count(),
            ],
            'usageTimezone' => (string) config('network.accounting.timezone'),
            'missingNas' => $this->assignmentsMissingNas(),
        ]);
    }

    /**
     * Assignments without a NAS are dead weight: their subscription cannot be
     * provisioned, suspended or disconnected because no command has a target.
     *
     * @return array{total: int, items: \Illuminate\Support\Collection}
     */
    private function assignmentsMissingNas(): array
    {
        $query = NetworkAccessAssignment::query()->whereNull('nas_device_id');

        return [
            'total' => (clone $query)->count(),
            'items' => $query->orderByDesc('id')->limit(10)->get(['id', 'subscription_id', 'pppoe_username']),
        ];
    }

    public function retry(Request $request, RadiusSyncOutbox $command, NetworkAuthorizer $authorizer): RedirectResponse
    {
        $user = $request->user();
        $authorizer->assertCentral($user, NetworkPermissions::OUTBOX_MANAGE);

        if (! in_array($command->status, [RadiusSyncOutbox::FAILED, RadiusSyncOutbox::DEAD_LETTER], true)) {
            return back()->withErrors([
                'outbox' => 'Hanya perintah berstatus failed atau dead-letter yang bisa diulang.',
            ]);
        }

        $command->status = RadiusSyncOutbox::PENDING;
        $command->attempts = 0;
        $command->available_at = CarbonImmutable::now('UTC');
        $command->locked_at = null;
        $command->processed_at = null;
        $command->last_error = null;
        $command->save();

        NetworkPolicyAudit::query()->create([
            'actor_id' => (int) $user->getKey(),
            'actor_type' => 'user',
            'entity_type' => $command->aggregate_type,
            'entity_id' => (int) $command->aggregate_id,
            'action' => 'command.retry_requested',
            'new_policy_version' => (int) $command->policy_version,
            'result' => 'requested',
            'reason' => 'outbox:'.$command->getKey().' retry manual oleh '.$user->email,
            'correlation_id' => $command->correlation_id,
        ]);

        return back()->with('success', 'Perintah outbox #'.$command->getKey().' dijadwalkan ulang.');
    }
}
