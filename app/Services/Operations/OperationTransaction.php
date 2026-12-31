<?php

namespace App\Services\Operations;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Reintentos de persistencia sin adjuntar consultas, motivos o códigos privados a excepciones y logs. */
class OperationTransaction
{
    /** Conserva errores de validación/autorización y traduce un fallo final de base a 503 recuperable. */
    public function run(Closure $action): mixed
    {
        try {
            return DB::transaction($action, 3);
        } catch (QueryException $exception) {
            Log::warning('operations.storage_unavailable', ['sqlstate' => $exception->errorInfo[0] ?? null]);
            throw new HttpException(503, 'No se pudo confirmar la operación. Conserva el formulario y vuelve a comprobar su estado.');
        }
    }
}
