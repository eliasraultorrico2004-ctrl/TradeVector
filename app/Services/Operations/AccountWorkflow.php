<?php

namespace App\Services\Operations;

use App\Enums\AccountStatus;
use App\Enums\ListingStatus;
use App\Enums\Permission;
use App\Models\AccountAction;
use App\Models\AuditEvent;
use App\Models\Listing;
use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\User;
use App\Services\Messaging\ConversationAccess;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Aplica RP-12 atómicamente; la rehabilitación conserva las retiradas hasta su revisión individual. */
class AccountWorkflow
{
    /** Comparte con mensajes el orden ascendente de cuentas antes de anuncios, casos y actuaciones. */
    public function __construct(private OperationAccess $access, private OperationTransaction $transactions, private ConversationAccess $accounts) {}

    /**
     * Suspende, rehabilita o clasifica exclusión de métricas con motivo y versión.
     * Repetir una clave exacta confirma la medida; otra intención con la misma clave produce 409.
     */
    public function apply(User $actor, User $subject, array $input, ?Report $report = null): AccountAction
    {
        $this->access->authorize($actor, Permission::SuspendAccounts);
        $data = Validator::make($input, ['action' => ['required', Rule::in(['suspend', 'restore', 'exclude', 'include'])], 'version' => ['required', 'integer', 'min:1'], 'client_key' => ['required', 'uuid'], 'note' => ['required', 'string', 'min:10', 'max:1000']])->validate();

        return $this->transactions->run(function () use ($actor, $subject, $data, $report): AccountAction {
            $users = $this->accounts->lockAccounts($actor->id, $subject->id);
            $this->access->authorize($users[$actor->id], Permission::SuspendAccounts);
            $target = $users[$subject->id];
            abort_if($actor->id === $target->id || $target->isStaff(), 403, 'Las medidas sobre personal interno requieren un procedimiento separado de revocación de roles.');
            if ($report) {
                $case = Report::query()->lockForUpdate()->findOrFail($report->id);
                Gate::forUser($actor->fresh())->authorize('evidence', $case);
                abort_unless($case->subject_user_id === $target->id && $data['action'] === 'suspend', 403);
            }
            $old = AccountAction::where('actor_id', $actor->id)->where('client_key', $data['client_key'])->first();
            if ($old) {
                abort_unless($old->user_id === $target->id && $old->action === $data['action'] && $old->note === $data['note'] && $old->report_id === $report?->id, 409);

                return $old;
            }
            abort_unless($target->operations_version === (int) $data['version'], 409);
            $from = $target->status->value;
            if ($data['action'] === 'suspend') {
                abort_unless($target->status === AccountStatus::Active, 409);
                $now = CarbonImmutable::now('UTC');
                foreach (Listing::where('seller_id', $target->id)->whereIn('status', ListingStatus::activeValues())->orderBy('id')->lockForUpdate()->get() as $listing) {
                    $pending = $listing->reviewRequests()->where('status', 'pending')->lockForUpdate()->first();
                    $text = 'Anuncio retirado por suspensión de la cuenta. Solicita revisión mediante el canal de soporte.';
                    $pending?->update(['status' => 'cancelled', 'first_decision_at' => $now, 'decided_by' => $actor->id, 'reason_code' => 'account_suspension', 'reason_text' => $text]);
                    ModerationAction::create(['actor_id' => $actor->id, 'listing_id' => $listing->id, 'review_request_id' => $pending?->id, 'action' => 'remove', 'from_status' => $listing->status->value, 'to_status' => ListingStatus::Removed->value, 'reason_code' => 'account_suspension', 'reason_text' => $text, 'occurred_at' => $now]);
                    $listing->update(['status' => ListingStatus::Removed, 'version' => $listing->version + 1]);
                }
                $target->forceFill(['status' => AccountStatus::Suspended, 'remember_token' => Str::random(60)]);
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $target->id)->delete();
                }
            } elseif ($data['action'] === 'restore') {
                abort_unless($target->status === AccountStatus::Suspended, 409);
                $target->forceFill(['status' => AccountStatus::Active]);
            } else {
                $excluded = $data['action'] === 'exclude';
                abort_if($target->excluded_from_pilot === $excluded, 409);
                $target->forceFill(['excluded_from_pilot' => $excluded]);
            }
            $target->forceFill(['operations_version' => $target->operations_version + 1])->save();
            $action = AccountAction::create(['user_id' => $target->id, 'actor_id' => $actor->id, 'report_id' => $report?->id, 'client_key' => $data['client_key'], 'action' => $data['action'], 'from_status' => $from, 'to_status' => $target->status->value, 'note' => $data['note'], 'occurred_at' => CarbonImmutable::now('UTC')]);
            AuditEvent::create(['actor_id' => $actor->id, 'action' => 'account.'.$data['action'], 'resource_type' => 'user', 'resource_id' => $target->id, 'metadata' => ['account_action_id' => $action->id, 'report_id' => $report?->id], 'occurred_at' => now()]);

            return $action;
        });
    }
}
