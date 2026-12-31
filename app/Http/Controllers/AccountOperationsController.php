<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\AccountAction;
use App\Models\Report;
use App\Models\User;
use App\Services\Operations\AccountWorkflow;
use App\Services\Operations\OperationAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Gestión de cuentas sin listar correos, abrir perfiles privados o adquirir acceso a chats. */
class AccountOperationsController extends Controller
{
    /** El listado usa referencias y nombre público, sin copiar correos o nombres privados de cuenta. */
    public function index(Request $request): View
    {
        $users = User::with('sellerProfile')->latest('id')->paginate(20);

        return view('operations.accounts', compact('users'));
    }

    /** Búsqueda exacta mediante POST para no incluir el correo en la URL, referers o enlaces de paginación. */
    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:254']]);
        $user = User::where('email', mb_strtolower(trim($data['email'])))->firstOrFail();

        return redirect()->route('accounts.show', $user);
    }

    /** Muestra actuaciones motivadas, estado y recuentos propios, sin contenido de conversaciones. */
    public function show(User $user): View
    {
        return view('operations.account', ['subject' => $user, 'actions' => AccountAction::where('user_id', $user->id)->latest('id')->paginate(20), 'clientKey' => (string) Str::uuid()]);
    }

    /** El servicio vuelve a comprobar permiso, segundo factor, versión y cuenta afectada bajo bloqueo. */
    public function apply(Request $request, User $user, AccountWorkflow $workflow): RedirectResponse
    {
        $workflow->apply($request->user(), $user, $request->all());

        return redirect()->route('accounts.show', $user)->with('notice', 'Actuación registrada. Rehabilitar no republica anuncios retirados.');
    }

    /** La identidad denunciada procede del caso; no admite un destino distinto enviado desde el navegador. */
    public function suspendReport(Request $request, Report $report, AccountWorkflow $workflow, OperationAccess $access): RedirectResponse
    {
        $access->authorize($request->user(), Permission::SuspendAccounts);
        Gate::authorize('evidence', $report);
        $target = User::findOrFail($report->subject_user_id);
        $workflow->apply($request->user(), $target, $request->all() + ['action' => 'suspend'], $report);

        return redirect()->route('report-reviews.show', $report)->with('notice', 'Medida de cuenta registrada. El caso conserva su evidencia mínima.');
    }
}
