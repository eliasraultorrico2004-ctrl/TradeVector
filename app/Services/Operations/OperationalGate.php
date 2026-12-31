<?php

namespace App\Services\Operations;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Pausas de admisión consultadas dentro de la transacción del dominio, sin detener historiales o respuestas. */
class OperationalGate
{
    /** El bloqueo compartido mantiene la comprobación hasta confirmar la solicitud o el contacto nuevo. */
    public function ensureAllowed(string $flow): void
    {
        $column = match ($flow) {
            'submissions' => 'submissions_paused', 'contacts' => 'contacts_paused'
        };
        $state = DB::table('operational_states')->where('id', 1)->sharedLock()->first();
        if (! $state || $state->{$column}) {
            throw ValidationException::withMessages(['operation' => $flow === 'contacts' ? 'Los contactos nuevos están temporalmente pausados. Puedes consultar tus conversaciones existentes.' : 'La recepción de solicitudes de publicación está temporalmente pausada. Puedes conservar tu borrador.']);
        }
    }
}
