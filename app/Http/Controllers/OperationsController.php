<?php

namespace App\Http\Controllers;

use App\Models\OperationAction;
use App\Models\OperationalIncident;
use App\Services\Operations\IncidentWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Panel de incidencias y pausas reversibles; no ejecuta comandos de servidor o cambios de infraestructura. */
class OperationsController extends Controller
{
    /** Separa admisión de flujos, incidencias conocidas e historial operativo reciente. */
    public function index(): View
    {
        return view('operations.index', ['state' => DB::table('operational_states')->where('id', 1)->firstOrFail(), 'incidents' => OperationalIncident::latest('id')->paginate(15), 'actions' => OperationAction::whereNull('operational_incident_id')->latest('id')->limit(10)->get(), 'clientKey' => (string) Str::uuid()]);
    }

    /** No comunica notas de incidencia a usuarios públicos. */
    public function open(Request $request, IncidentWorkflow $workflow): RedirectResponse
    {
        $incident = $workflow->open($request->user(), $request->all());

        return redirect()->route('operations.show', $incident);
    }

    /** Historial inmutable del incidente, con responsabilidad y tiempos. */
    public function show(OperationalIncident $incident): View
    {
        return view('operations.incident', compact('incident'));
    }

    /** La versión impide que una decisión antigua reabra o cierre una etapa diferente. */
    public function change(Request $request, OperationalIncident $incident, IncidentWorkflow $workflow): RedirectResponse
    {
        $workflow->change($request->user(), $incident, $request->all());

        return redirect()->route('operations.show', $incident)->with('notice', 'Actuación de incidencia registrada.');
    }

    /** Pausar admisión no cambia los cupos de publicación confirmados. */
    public function pause(Request $request, IncidentWorkflow $workflow): RedirectResponse
    {
        $workflow->pause($request->user(), $request->all());

        return redirect()->route('operations.index')->with('notice', 'Estado de admisión actualizado.');
    }
}
