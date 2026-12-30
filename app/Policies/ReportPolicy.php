<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Report;
use App\Models\User;

/** Separa tomar un caso de consultar su evidencia y excluye conflictos de interés. */
class ReportPolicy
{
    /** Solo personal habilitado que no sea denunciante ni denunciado puede tomar un caso disponible. */
    public function claim(User $user, Report $report): bool
    {
        return $user->hasPermission(Permission::ReviewReports) && $user->id !== $report->reporter_id && $user->id !== $report->subject_user_id
            && ($report->status === 'new' || ($report->status === 'assigned' && $report->assigned_to === $user->id));
    }

    /** Solo el revisor asignado y mientras el caso esté abierto obtiene la evidencia mínima. */
    public function evidence(User $user, Report $report): bool
    {
        return $this->claim($user, $report) && $report->status === 'assigned' && $report->assigned_to === $user->id;
    }
}
