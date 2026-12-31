<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\AuditEvent;
use App\Models\MetricSnapshot;
use App\Services\Operations\OperationAccess;
use App\Services\Operations\PilotMetrics;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Informe por intervalo y capturas agregadas, sin correos, identidades o textos de conversaciones. */
class PilotMetricsController extends Controller
{
    /** El intervalo inicial es exploratorio de 42 días; no atribuye una fecha de apertura al propietario. */
    public function index(Request $request, PilotMetrics $metrics): View
    {
        $today = CarbonImmutable::now(config('tradevector.pilot.timezone'));
        $input = $request->only(['from', 'to']) + ['from' => $today->subDays(41)->toDateString(), 'to' => $today->toDateString()];

        return view('operations.metrics', ['data' => $metrics->calculate($input), 'input' => $input, 'snapshots' => MetricSnapshot::latest('id')->paginate(10)]);
    }

    /** Recalcula en servidor y conserva el método y calendario, ignorando agregados enviados por el cliente. */
    public function store(Request $request, PilotMetrics $metrics, OperationAccess $access): RedirectResponse
    {
        $access->authorize($request->user(), Permission::ViewMetrics);
        $snapshot = MetricSnapshot::create(['created_by' => $request->user()->id, 'data' => $metrics->calculate($request->only(['from', 'to'])), 'created_at' => CarbonImmutable::now('UTC')]);
        AuditEvent::create(['actor_id' => $request->user()->id, 'action' => 'metrics.snapshot_saved', 'resource_type' => 'metric_snapshot', 'resource_id' => $snapshot->id, 'metadata' => [], 'occurred_at' => now()]);

        return redirect()->route('metrics.snapshot', $snapshot);
    }

    /** Presenta una captura histórica guardada, sin recalcular con exclusiones o estados nuevos. */
    public function snapshot(MetricSnapshot $snapshot): View
    {
        return view('operations.metric-snapshot', ['snapshot' => $snapshot, 'data' => $snapshot->data]);
    }
}
