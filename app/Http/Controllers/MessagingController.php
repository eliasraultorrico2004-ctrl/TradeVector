<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Listing;
use App\Services\Messaging\MessagingWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Entrada de contacto desde una oferta; el historial posterior se gestiona mediante componentes autorizados. */
class MessagingController extends Controller
{
    /** Recupera la conversación propia si ya existe; no crea un hilo vacío por abrir un enlace. */
    public function compose(Request $request, Listing $listing): View|RedirectResponse
    {
        $existing = Conversation::forUser($request->user()->id)->where('listing_id', $listing->id)->where('buyer_id', $request->user()->id)->first();
        if ($existing) {
            return redirect()->route('messages.show', $existing);
        }
        $visible = Listing::visible()->with('currentRevision')->findOrFail($listing->id);
        abort_if($visible->seller_id === $request->user()->id, 422, 'No puedes contactar contigo mismo.');

        return view('messages.compose', ['listing' => $visible, 'clientMessageId' => (string) Str::uuid()]);
    }

    /** El transporte no admite ningún archivo; los identificadores de cuentas y participantes se ignoran. */
    public function start(Request $request, Listing $listing, MessagingWorkflow $workflow): RedirectResponse
    {
        if ($request->allFiles()) {
            throw ValidationException::withMessages(['body' => 'La mensajería del piloto admite solo texto, sin archivos.']);
        }
        $conversation = $workflow->start($request->user(), $listing, $request->all());

        return redirect()->route('messages.show', $conversation)->with('notice', 'Conversación iniciada. Tu mensaje ya está guardado.');
    }
}
