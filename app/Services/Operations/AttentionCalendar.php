<?php

namespace App\Services\Operations;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/** Calendario confirmado: segunda sesión con cierre posterior a recepción, sin ocultar días sin cobertura. */
class AttentionCalendar
{
    /** Recibir exactamente al cierre empieza a contar en la próxima sesión; devuelve el vencimiento UTC. */
    public function deadline(DateTimeInterface $received): CarbonImmutable
    {
        $local = CarbonImmutable::instance($received)->setTimezone(config('tradevector.pilot.timezone'));
        $day = $local->startOfDay();
        $remaining = 2;
        for ($offset = 0; $offset < 15; $offset++) {
            $date = $day->addDays($offset);
            $end = $date->setTimeFromTimeString(config('tradevector.pilot.attention_end'));
            if (in_array($date->isoWeekday(), config('tradevector.pilot.attention_iso_days'), true) && $end->greaterThan($local) && --$remaining === 0) {
                return $end->utc();
            }
        }
        throw new \LogicException('El calendario no contiene dos sesiones válidas.');
    }
}
