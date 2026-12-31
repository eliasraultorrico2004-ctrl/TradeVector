<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Services\Operations\SupportWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Canal público por referencia y código secreto; no cambia la autenticación de cuentas suspendidas. */
class SupportController extends Controller
{
    /** Cada formulario recibe una intención y un secreto de servidor, conservados en una sesión acotada. */
    public function index(Request $request): View
    {
        $key = (string) Str::uuid();
        $drafts = $request->session()->get('support.drafts', []);
        $drafts[$key] = Str::random(48);
        $request->session()->put('support.drafts', array_slice($drafts, -5, null, true));

        return view('support.index', ['clientKey' => $key]);
    }

    /** No acepta archivos o actores; repetir el mismo formulario confirma el expediente, sin duplicarlo. */
    public function store(Request $request, SupportWorkflow $workflow): RedirectResponse
    {
        abort_if($request->allFiles(), 422);
        $key = $request->validate(['client_key' => ['required', 'uuid']])['client_key'];
        $secret = $request->session()->get('support.drafts', [])[$key] ?? null;
        abort_unless($secret, 419, 'El formulario caducó. Vuelve a abrir soporte.');
        $ticket = $workflow->open($request->all(), $key, $secret);
        $this->grant($request, $ticket);

        return redirect()->route('support.show', $ticket)->with('support_access_code', $secret);
    }

    /** La referencia por sí sola nunca permite saber si existe o consultar el texto de un expediente. */
    public function access(Request $request): RedirectResponse
    {
        $data = $request->validate(['reference' => ['required', 'uuid'], 'access_code' => ['required', 'string', 'size:48']]);
        $ticket = SupportTicket::where('public_id', $data['reference'])->first();
        if (! $ticket || ! hash_equals($ticket->access_hash, hash('sha256', $data['access_code']))) {
            throw ValidationException::withMessages(['reference' => 'La referencia o el código no son correctos.']);
        }
        $request->session()->regenerate();
        $this->grant($request, $ticket);

        return redirect()->route('support.show', $ticket);
    }

    /** Solo carga entradas públicas después de comprobar la concesión de esta sesión. */
    public function show(Request $request, SupportTicket $ticket): View
    {
        $this->authorizeTicket($request, $ticket);

        return view('support.show', ['ticket' => $ticket, 'entries' => $ticket->entries()->where('visibility', 'public')->paginate(30), 'clientKey' => (string) Str::uuid(), 'staff' => false]);
    }

    /** El portador solo añade respuestas públicas; los campos de actor o visibilidad del navegador se ignoran. */
    public function reply(Request $request, SupportTicket $ticket, SupportWorkflow $workflow): RedirectResponse
    {
        $this->authorizeTicket($request, $ticket);
        abort_if($request->allFiles(), 422);
        $workflow->append($ticket, $request->all());

        return redirect()->route('support.show', $ticket)->with('notice', 'Respuesta guardada. No se garantiza atención inmediata.');
    }

    /** Mantiene un máximo de veinte expedientes autorizados en la sesión, sin incluir códigos en enlaces. */
    private function grant(Request $request, SupportTicket $ticket): void
    {
        $grants = $request->session()->get('support.grants', []);
        $grants[$ticket->public_id] = true;
        $request->session()->put('support.grants', array_slice($grants, -20, null, true));
    }

    /** La referencia compartida es insuficiente y un rol administrativo tampoco sustituye la credencial pública. */
    private function authorizeTicket(Request $request, SupportTicket $ticket): void
    {
        abort_unless($request->session()->get('support.grants', [])[$ticket->public_id] ?? false, 404);
    }
}
