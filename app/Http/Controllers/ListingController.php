<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\Listings\CatalogQuery;
use App\Services\Listings\ListingWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Coordina formularios privados; todas las mutaciones y comprobaciones transaccionales viven en ListingWorkflow. */
class ListingController extends Controller
{
    /** Filtra en SQL por propietario y muestra motivos sin revelar otros recursos privados. */
    public function index(Request $request): View
    {
        return view('listings.index', ['listings' => Listing::where('seller_id', $request->user()->id)->with(['currentRevision', 'latestModeration', 'reviewRequests' => fn ($query) => $query->orderByDesc('id')])->latest()->paginate(12)]);
    }

    /** Exige perfil de vendedor antes de preparar una clave de creación idempotente. */
    public function create(CatalogQuery $catalog): View
    {
        Gate::authorize('create', Listing::class);

        return view('listings.edit', $catalog->options() + ['listing' => null, 'revision' => null, 'creationKey' => (string) Str::uuid()]);
    }

    /** No admite identificador de vendedor aportado por el formulario. */
    public function store(Request $request, ListingWorkflow $workflow): RedirectResponse
    {
        $request->validate(['photos' => ['sometimes', 'array', 'max:8'], 'photos.*' => ['file']]);
        $listing = $workflow->save($request->user(), null, $request->all(), $request->file('photos', []));

        return redirect()->route('listings.edit', $listing)->with('notice', 'Anuncio guardado. Estado: '.$listing->status->label().'.');
    }

    /** Presenta el contenido actual solo tras comprobar propiedad, incluso si se conoce su UUID. */
    public function edit(Listing $listing, CatalogQuery $catalog): View
    {
        Gate::authorize('update', $listing);
        $listing->load(['currentRevision.subcategory', 'currentRevision.locality', 'currentRevision.images.asset']);

        return view('listings.edit', $catalog->options() + ['listing' => $listing, 'revision' => $listing->currentRevision, 'creationKey' => null]);
    }

    /** Conservar la versión del formulario permite detectar cambios posteriores sin sobrescribirlos. */
    public function update(Request $request, Listing $listing, ListingWorkflow $workflow): RedirectResponse
    {
        $request->validate(['photos' => ['sometimes', 'array', 'max:8'], 'photos.*' => ['file']]);
        $result = $workflow->save($request->user(), $listing, $request->all(), $request->file('photos', []));

        return redirect()->route('listings.edit', $result)->with('notice', 'Cambios guardados. Estado: '.$result->status->label().'.');
    }

    /** Retira solicitudes o cambia disponibilidad; el estado de destino no procede del cliente. */
    public function transition(Request $request, Listing $listing, ListingWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'action' => ['required', 'in:withdraw,pause,sold']]);
        $workflow->transition($request->user(), $listing, $data['action'], (int) $data['version']);

        return redirect()->route('listings.index')->with('notice', 'Disponibilidad actualizada.');
    }

    /** El borrado físico queda restringido a borradores sin ningún envío previo. */
    public function destroy(Request $request, Listing $listing, ListingWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $workflow->deleteDraft($request->user(), $listing, (int) $data['version']);

        return redirect()->route('listings.index')->with('notice', 'Borrador eliminado.');
    }
}
