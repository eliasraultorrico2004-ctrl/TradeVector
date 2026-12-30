<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\MediaAsset;
use App\Models\Report;
use App\Services\Messaging\ReportWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Casos asignados y evidencia mínima; las rutas exigen permiso y desafío 2FA, sin bandeja global de mensajes. */
class ReportReviewController extends Controller
{
    /** La cola no carga detalles ni mensajes; excluye denunciante y denunciado como posibles revisores. */
    public function index(Request $request): View
    {
        $userId = $request->user()->id;
        $reports = Report::where('reporter_id', '!=', $userId)->where('subject_user_id', '!=', $userId)
            ->where(fn ($query) => $query->where('status', 'new')->orWhere(fn ($mine) => $mine->where('status', 'assigned')->where('assigned_to', $userId)))
            ->select(['id', 'public_id', 'target_type', 'reason_code', 'status', 'created_at', 'assigned_to'])->orderBy('created_at')->paginate(20);

        return view('report-reviews.index', compact('reports'));
    }

    /** Tomar un caso no permite apropiarse de uno ya asignado a otro revisor. */
    public function claim(Request $request, Report $report, ReportWorkflow $workflow): RedirectResponse
    {
        $result = $workflow->claim($request->user(), $report);

        return redirect()->route('report-reviews.show', $result);
    }

    /** No obtiene conversaciones completas ni identidad del denunciante, solo la evidencia autorizada. */
    public function show(Request $request, Report $report, ReportWorkflow $workflow): View
    {
        $data = $workflow->evidence($request->user(), $report);
        $restrictedByCase = $report->message_id && Conversation::whereHas('messages', fn ($query) => $query->whereKey($report->message_id))->where('restricted_report_id', $report->id)->exists();

        return view('report-reviews.show', $data + ['restrictedByCase' => $restrictedByCase]);
    }

    /** Todas las medidas y resoluciones exigen explicación y nueva comprobación de asignación. */
    public function decide(Request $request, Report $report, ReportWorkflow $workflow): RedirectResponse
    {
        $result = $workflow->decide($request->user(), $report, $request->all());

        return redirect()->route($result->status === 'assigned' ? 'report-reviews.show' : 'report-reviews.index', $result->status === 'assigned' ? [$result] : [])
            ->with('notice', 'Actuación registrada sin divulgar el resto de la conversación.');
    }

    /** Cada imagen de evidencia se limita a la revisión denunciada y al revisor asignado de un caso abierto. */
    public function image(Request $request, Report $report, MediaAsset $asset, ReportWorkflow $workflow): StreamedResponse
    {
        DB::transaction(function () use ($request, $report, $asset, $workflow): void {
            $current = $workflow->authorizeEvidence($request->user(), $report, $asset->id);
            abort_unless($current->target_type === 'listing' && $current->listingRevision->images()->where('media_asset_id', $asset->id)->exists(), 404);
        }, 3);
        abort_unless(Storage::disk('listing_media')->exists($asset->derived_path), 404);

        return Storage::disk('listing_media')->response($asset->derived_path, 'evidencia.webp', ['Content-Type' => 'image/webp', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
    }
}
