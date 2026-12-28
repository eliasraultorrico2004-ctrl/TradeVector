<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\SellerProfile;
use App\Services\Listings\CatalogQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Páginas públicas con proyección explícita: no serializa cuentas ni muestra revisiones retiradas. */
class CatalogController extends Controller
{
    /** Lista únicamente ofertas visibles con paginación y filtros validados. */
    public function index(Request $request, CatalogQuery $catalog): View
    {
        return view('catalog.index', $catalog->options() + ['listings' => $catalog->build($request->query())->paginate(12)->withQueryString()]);
    }

    /** La URL retirada responde sin título, descripción o imágenes del contenido que dejó de ser público. */
    public function show(Listing $listing): View
    {
        $visible = Listing::visible()->with(['seller.sellerProfile', 'currentRevision.subcategory.category', 'currentRevision.locality.department', 'currentRevision.images.asset'])->findOrFail($listing->id);

        return view('catalog.show', ['listing' => $visible, 'revision' => $visible->currentRevision]);
    }

    /** Perfil público mínimo: solo nombre declarado, tipo y ofertas visibles; email, nombre de cuenta y bio quedan fuera. */
    public function seller(SellerProfile $sellerProfile, CatalogQuery $catalog): View
    {
        abort_unless($sellerProfile->user->isActive() && $sellerProfile->user->hasVerifiedEmail(), 404);

        return view('catalog.seller', ['profile' => $sellerProfile, 'listings' => $catalog->build([])->where('seller_id', $sellerProfile->user_id)->paginate(12)]);
    }
}
