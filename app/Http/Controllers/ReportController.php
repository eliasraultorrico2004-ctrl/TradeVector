<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Message;
use App\Models\Report;
use App\Services\Messaging\ConversationAccess;
use App\Services\Messaging\ReportWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Formularios y seguimiento propios; nunca comunica identidad del denunciante o notas internas al denunciado. */
class ReportController extends Controller
{
    /** Solo el denunciante consulta sus referencias, motivo y estado, sin exponer la cola administrativa. */
    public function mine(Request $request): View
    {
        return view('reports.mine', ['reports' => Report::where('reporter_id', $request->user()->id)->orderByDesc('id')->paginate(20)]);
    }

    /** El texto mostrado procede de un mensaje ajeno del historial autorizado, no de una URL arbitraria. */
    public function messageForm(Request $request, Message $message, ConversationAccess $access): View
    {
        $access->authorize($request->user(), $message->conversation);
        abort_if($message->sender_id === $request->user()->id, 422);

        return view('reports.create', ['target' => 'message', 'message' => $message, 'listing' => null]);
    }

    /** El servidor deriva objetivo y denunciado a partir del mensaje autorizado. */
    public function messageStore(Request $request, Message $message, ReportWorkflow $workflow): RedirectResponse
    {
        $workflow->message($request->user(), $message, $request->all());

        return redirect()->route('reports.mine')->with('notice', 'Reporte recibido. No se comparte tu identidad con la persona denunciada.');
    }

    /** La oferta debe seguir pública al preparar el formulario y volverá a comprobarse al enviarlo. */
    public function listingForm(Request $request, Listing $listing): View
    {
        $visible = Listing::visible()->with('currentRevision')->findOrFail($listing->id);
        abort_if($visible->seller_id === $request->user()->id, 422);

        return view('reports.create', ['target' => 'listing', 'listing' => $visible, 'message' => null]);
    }

    /** La referencia de revisión evita que se denuncie por error una nueva versión no inspeccionada. */
    public function listingStore(Request $request, Listing $listing, ReportWorkflow $workflow): RedirectResponse
    {
        $workflow->listing($request->user(), $listing, $request->all());

        return redirect()->route('reports.mine')->with('notice', 'Reporte del anuncio recibido. Puedes seguir su estado en esta página.');
    }
}
