<?php

namespace App\Http\Controllers;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\ReviewRequest;
use App\Services\Listings\ListingWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Revisión previa mínima de fase 4: exige permiso y 2FA de sesión en las rutas, sin acceso general a borradores. */
class ListingReviewController extends Controller
{
    /** Separa solicitudes pendientes de medidas revisables; excluye ofertas propias del moderador. */
    public function index(Request $request): View
    {
        return view('reviews.index', [
            'requests' => ReviewRequest::where('status', 'pending')->whereHas('listing', fn ($query) => $query->where('seller_id', '!=', $request->user()->id))->with(['listing', 'revision'])->orderBy('submitted_at')->paginate(15, ['*'], 'pending_page'),
            'moderated' => Listing::whereIn('status', [ListingStatus::Published, ListingStatus::Paused, ListingStatus::Removed])
                ->where('seller_id', '!=', $request->user()->id)->whereHas('reviewRequests')->with('currentRevision')->latest()->paginate(15, ['*'], 'moderated_page'),
        ]);
    }

    /** Muestra la instantánea enviada, no una edición posterior a la que hace referencia la solicitud. */
    public function show(ReviewRequest $reviewRequest): View
    {
        Gate::authorize('review', $reviewRequest->listing);
        $reviewRequest->load(['revision.images.asset', 'revision.subcategory.category', 'revision.locality.department', 'listing.seller.sellerProfile']);

        return view('reviews.show', ['review' => $reviewRequest, 'listing' => $reviewRequest->listing, 'revision' => $reviewRequest->revision]);
    }

    /** Conserva el motivo y la revisión evaluada; la acción vuelve a comprobar versión, rol y estado. */
    public function decide(Request $request, ReviewRequest $reviewRequest, ListingWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('review', $reviewRequest->listing);
        $workflow->decide($request->user(), $reviewRequest, $request->all());

        return redirect()->route('reviews.index')->with('notice', 'Decisión registrada. El vendedor puede consultar el resultado en sus anuncios.');
    }

    /** Solo accede a ofertas que ya tienen un caso de revisión; no abre borradores privados sin solicitud. */
    public function measure(Listing $listing): View
    {
        Gate::authorize('review', $listing);
        abort_unless($listing->reviewRequests()->where('revision_id', $listing->current_revision_id)->exists(), 404);
        $listing->load(['currentRevision.images.asset', 'currentRevision.subcategory.category', 'currentRevision.locality.department', 'seller.sellerProfile']);

        return view('reviews.measure', ['listing' => $listing, 'revision' => $listing->currentRevision]);
    }

    /** Una revisión de medida crea una solicitud nueva y consume cupo, sin publicar automáticamente. */
    public function moderate(Request $request, Listing $listing, ListingWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('review', $listing);
        abort_unless($listing->reviewRequests()->where('revision_id', $listing->current_revision_id)->exists(), 404);
        $action = $request->validate(['action' => ['required', 'in:remove,reopen']])['action'];
        $workflow->moderate($request->user(), $listing, $action, $request->all());

        return redirect()->route('reviews.index')->with('notice', 'Medida registrada con su motivo.');
    }
}
