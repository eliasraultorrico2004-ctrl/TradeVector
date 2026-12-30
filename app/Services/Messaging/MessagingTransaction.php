<?php

namespace App\Services\Messaging;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Reintenta conflictos reconocidos y evita volcar consultas o contenido privado a los logs de errores. */
class MessagingTransaction
{
    /** Repropaga validación/autorización; un fallo final de almacenamiento ofrece reintento sin adjuntar SQL. */
    public function run(Closure $action): mixed
    {
        try {
            return DB::transaction($action, 3);
        } catch (QueryException $exception) {
            Log::warning('messaging.storage_unavailable', ['sqlstate' => $exception->errorInfo[0] ?? null]);
            throw new HttpException(503, 'No se pudo confirmar la operación. Reintenta el mismo envío sin cambiar su identificador.');
        }
    }
}
