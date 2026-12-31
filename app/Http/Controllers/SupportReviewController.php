<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\SupportTicket;
use App\Services\Operations\SupportWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Atención asignada de soporte; la cola no expone asuntos, cuerpos o códigos privados. */
class SupportReviewController extends Controller
{
    /** Solo casos sin asignar o propios; se conservan cerrados propios para el procedimiento de revisión. */
    public function index(Request $request): View
    {
        $tickets = SupportTicket::where(fn ($query) => $query->whereNull('assigned_to')->orWhere('assigned_to', $request->user()->id))->select(['id', 'public_id', 'category', 'status', 'assigned_to', 'created_at'])->oldest('id')->paginate(20);

        return view('support.queue', compact('tickets'));
    }

    /** Tomar no desplaza a otro agente y queda auditado. */
    public function claim(Request $request, SupportTicket $ticket, SupportWorkflow $workflow): RedirectResponse
    {
        $workflow->claim($request->user(), $ticket);

        return redirect()->route('support-review.show', $ticket);
    }

    /** El acceso del agente asignado queda registrado antes de entregar cualquier cuerpo. */
    public function show(Request $request, SupportTicket $ticket, SupportWorkflow $workflow): View
    {
        $workflow->authorizeStaff($request->user(), $ticket);
        AuditEvent::create(['actor_id' => $request->user()->id, 'action' => 'support.viewed', 'resource_type' => 'support_ticket', 'resource_id' => $ticket->id, 'metadata' => [], 'occurred_at' => now()]);

        return view('support.show', ['ticket' => $ticket, 'entries' => $ticket->entries()->paginate(30), 'clientKey' => (string) Str::uuid(), 'staff' => true]);
    }

    /** Respuesta pública y nota interna son intenciones distintas y se vuelven a autorizar al persistir. */
    public function decide(Request $request, SupportTicket $ticket, SupportWorkflow $workflow): RedirectResponse
    {
        $workflow->append($ticket, $request->all(), $request->user());

        return redirect()->route('support-review.show', $ticket)->with('notice', 'Actuación de soporte registrada.');
    }
}
