<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/** Conversión exacta entre entrada decimal BOB y centavos; nunca redondea ni usa floats. */
final class BobAmount
{
    /**
     * Acepta punto o coma decimal y como máximo dos decimales, sin exponentes o separadores de miles.
     * El techo técnico coincide con el entero seguro del prototipo; no es un límite comercial aprobado.
     *
     * @throws ValidationException Si el importe no es representable o no cumple el signo requerido.
     */
    public static function parse(mixed $value, string $field = 'price', bool $allowZero = false): int
    {
        $text = is_string($value) || is_int($value) ? trim((string) $value) : '';
        if (! preg_match('/^\d+(?:[.,]\d{1,2})?$/D', $text)) {
            throw ValidationException::withMessages([$field => 'Introduce un importe en BOB con hasta dos decimales, sin separadores de miles.']);
        }
        $parts = preg_split('/[.,]/', $text);
        $minor = ltrim($parts[0].str_pad($parts[1] ?? '', 2, '0'), '0') ?: '0';
        $maximum = (string) config('tradevector.listings.max_price_minor');
        if (strlen($minor) > strlen($maximum) || (strlen($minor) === strlen($maximum) && strcmp($minor, $maximum) > 0) || (! $allowZero && $minor === '0')) {
            throw ValidationException::withMessages([$field => 'El importe debe ser positivo y no superar el máximo técnico admitido.']);
        }

        return (int) $minor;
    }

    /** Representación decimal exacta para editar sin conversiones de punto flotante. */
    public static function decimal(?int $minor): string
    {
        return $minor === null ? '' : intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Presentación monetaria; la fracción se obtiene directamente de los centavos. */
    public static function display(?int $minor): string
    {
        return $minor === null ? 'Sin precio' : 'Bs '.number_format(intdiv($minor, 100), 0, ',', '.').','.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }
}
