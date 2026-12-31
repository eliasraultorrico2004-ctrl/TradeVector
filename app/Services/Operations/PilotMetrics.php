<?php

namespace App\Services\Operations;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\OperationalIncident;
use App\Models\Report;
use App\Models\ReviewRequest;
use App\Models\SupportTicket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;

/** Indicadores agregados del piloto, con cohortes maduras, exclusiones explícitas y ninguna lectura de cuerpos. */
class PilotMetrics
{
    /** Comparte el calendario confirmado con la operación y las capturas del informe semanal. */
    public function __construct(private AttentionCalendar $calendar) {}

    /**
     * El intervalo incluye ambos días locales elegidos y termina como máximo en el instante actual.
     * Inventario se mide al consultar; no se reconstruye inventario histórico ni se afirman ventas verificadas.
     */
    public function calculate(array $input): array
    {
        $data = Validator::make($input, ['from' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:today']])->validate();
        $timezone = config('tradevector.pilot.timezone');
        $from = CarbonImmutable::parse($data['from'], $timezone)->startOfDay()->utc();
        $now = CarbonImmutable::now('UTC');
        $cut = CarbonImmutable::parse($data['to'], $timezone)->addDay()->startOfDay()->utc()->min($now);
        abort_if($from->diffInDays($cut) > 366, 422, 'El informe admite un máximo de 366 días.');
        $eligible = fn (): Builder => User::where('excluded_from_pilot', false)->whereDoesntHave('roles');
        $inventory = Listing::visible()->whereIn('seller_id', $eligible()->select('id'));
        $categories = Category::orderBy('position')->get(['id', 'name'])->map(fn ($category) => ['name' => $category->name, 'count' => (clone $inventory)->whereHas('currentRevision.subcategory', fn ($query) => $query->where('category_id', $category->id))->count()])->all();
        $conversations = Conversation::whereIn('buyer_id', $eligible()->select('id'))->whereIn('seller_id', $eligible()->select('id'))->where('started_at', '>=', $from)->where('started_at', '<', $cut)->get(['id', 'buyer_id', 'started_at', 'first_seller_reply_at']);
        $responses = ['mature' => 0, 'met' => 0, 'immature' => 0, 'answered' => 0, 'average_hours' => null];
        $hours = [];
        foreach ($conversations as $conversation) {
            $deadline = $conversation->started_at->addHours(48);
            $reply = $conversation->first_seller_reply_at;
            if ($reply && $reply->lessThanOrEqualTo($cut)) {
                $hours[] = $conversation->started_at->diffInSeconds($reply) / 3600;
            }
            if ($deadline->lessThanOrEqualTo($cut)) {
                $responses['mature']++;
                if ($reply && $reply->lessThanOrEqualTo($deadline)) {
                    $responses['met']++;
                }
            } else {
                $responses['immature']++;
            }
        }
        $responses['answered'] = count($hours);
        $responses['average_hours'] = $hours ? round(array_sum($hours) / count($hours), 2) : null;
        $responses['percent'] = $responses['mature'] ? round($responses['met'] * 100 / $responses['mature'], 2) : null;
        $requests = ReviewRequest::whereIn('requested_by', $eligible()->select('id'))->where('submitted_at', '>=', $from)->where('submitted_at', '<', $cut)->get(['id', 'status', 'submitted_at', 'first_decision_at']);
        $reviews = $this->attention($requests->map(fn ($row) => ['received' => $row->submitted_at, 'acted' => in_array($row->status, ['approved', 'rejected'], true) ? $row->first_decision_at : null, 'excluded' => $row->status === 'withdrawn'])->all(), $cut);
        $reports = Report::whereIn('reporter_id', $eligible()->select('id'))->whereIn('subject_user_id', $eligible()->select('id'))->where('created_at', '>=', $from)->where('created_at', '<', $cut)->with('evaluation:id,report_id,evaluated_at')->get(['id', 'created_at', 'status']);
        $reportTimes = $this->attention($reports->map(fn ($row) => ['received' => $row->created_at, 'acted' => $row->evaluation?->evaluated_at, 'excluded' => false])->all(), $cut);

        return [
            'calculation_version' => 1, 'from' => $from->toIso8601String(), 'until_exclusive' => $cut->toIso8601String(), 'generated_at' => $now->toIso8601String(),
            'calendar' => ['timezone' => $timezone, 'days' => config('tradevector.pilot.attention_iso_days'), 'start' => config('tradevector.pilot.attention_start'), 'end' => config('tradevector.pilot.attention_end')],
            'current_inventory' => ['listings' => (clone $inventory)->count(), 'sellers' => (clone $inventory)->distinct()->count('seller_id'), 'categories' => $categories],
            'conversations' => $conversations->count(), 'buyers' => $conversations->pluck('buyer_id')->unique()->count(), 'seller_response' => $responses,
            'reviews' => $reviews, 'reports' => $reportTimes + ['unresolved' => $reports->whereIn('status', ['new', 'assigned'])->count()],
            'support_received' => SupportTicket::where('created_at', '>=', $from)->where('created_at', '<', $cut)->count(),
            'critical_uncontained' => OperationalIncident::where('status', 'open')->where('severity', 'critical')->count(),
        ];
    }

    /** Ventanas administrativas: pendientes no maduros, vencidos sin actuación y espera natural se muestran por separado. */
    private function attention(array $rows, CarbonImmutable $cut): array
    {
        $result = ['mature' => 0, 'met' => 0, 'immature' => 0, 'excluded' => 0, 'acted' => 0, 'pending' => 0, 'average_hours' => null, 'oldest_pending_hours' => null];
        $hours = [];
        $pending = [];
        foreach ($rows as $row) {
            if ($row['excluded']) {
                $result['excluded']++;

                continue;
            }
            $deadline = $this->calendar->deadline($row['received']);
            $acted = $row['acted'] && $row['acted']->lessThanOrEqualTo($cut) ? $row['acted'] : null;
            if ($deadline->lessThanOrEqualTo($cut)) {
                $result['mature']++;
                if ($acted && $acted->lessThanOrEqualTo($deadline)) {
                    $result['met']++;
                }
            } else {
                $result['immature']++;
            }
            if ($acted) {
                $hours[] = $row['received']->diffInSeconds($acted) / 3600;
            } else {
                $pending[] = $row['received']->diffInSeconds($cut) / 3600;
            }
        }
        $result['acted'] = count($hours);
        $result['pending'] = count($pending);
        $result['average_hours'] = $hours ? round(array_sum($hours) / count($hours), 2) : null;
        $result['oldest_pending_hours'] = $pending ? round(max($pending), 2) : null;
        $result['percent'] = $result['mature'] ? round($result['met'] * 100 / $result['mature'], 2) : null;

        return $result;
    }
}
