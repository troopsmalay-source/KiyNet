<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Network\Contracts\NetworkAnalyticsReader;
use App\Domain\Network\Dto\PartnerUsageQuery;
use App\Domain\Network\Dto\ThroughputQuery;
use App\Domain\Network\Services\NetworkAuthorizer;
use App\Domain\Network\Support\NetworkPermissions;
use App\Http\Controllers\Controller;
use App\Models\Mitra;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Read-only partner usage page.
 *
 * A partner can only ever read its own mitra_id (taken from the authenticated
 * user). Central operators may pick any partner from the selector.
 */
class PartnerNetworkController extends Controller
{
    public function index(Request $request, NetworkAuthorizer $authorizer, NetworkAnalyticsReader $reader): View
    {
        $scope = $authorizer->assertCan($request->user(), NetworkPermissions::USAGE_VIEW);

        $partners = $scope->isCentral()
            ? Mitra::query()->orderBy('nama_mitra')->get(['id', 'nama_mitra', 'kode_mitra'])
            : collect();

        $partnerId = $scope->isCentral()
            ? ($request->integer('mitra') ?: null)
            : $scope->partnerId;

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $to = isset($validated['to'])
            ? CarbonImmutable::parse($validated['to'], config('network.accounting.timezone'))
            : CarbonImmutable::now(config('network.accounting.timezone'))->startOfDay();
        $from = isset($validated['from'])
            ? CarbonImmutable::parse($validated['from'], config('network.accounting.timezone'))
            : $to->subDays(6);

        $usage = null;
        $throughput = null;

        if ($partnerId !== null) {
            try {
                $usage = $reader->partnerUsage(new PartnerUsageQuery(
                    scope: $scope,
                    partnerId: $partnerId,
                    from: $from,
                    to: $to,
                ));

                $throughput = $reader->throughputSeries(new ThroughputQuery(
                    scope: $scope,
                    partnerId: $partnerId,
                    from: $from,
                    to: $to,
                ));
            } catch (ModelNotFoundException) {
                $usage = null;
                $throughput = null;
            }

            if ($usage !== null && $usage->daily === [] && ($throughput?->samples ?? []) === []) {
                $usage = null;
                $throughput = null;
            }
        }

        return view('admin.network.partner', [
            'partners' => $partners,
            'partnerId' => $partnerId,
            'usage' => $usage,
            'throughput' => $throughput,
            'from' => $from,
            'to' => $to,
            'usageTimezone' => (string) config('network.accounting.timezone'),
        ]);
    }
}
