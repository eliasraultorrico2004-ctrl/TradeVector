<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\ListingRevision;
use App\Models\MediaAsset;
use App\Models\ReviewRequest;
use App\Support\StaffSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Entrega exclusivamente derivados y revalida acceso cada vez; no acepta rutas ni enlaces públicos permanentes. */
class ListingImageController extends Controller
{
    /** Una foto vieja, ajena o de oferta retirada nunca se entrega a un visitante que conserve la URL. */
    public function show(Request $request, Listing $listing, MediaAsset $asset): StreamedResponse
    {
        $data = $request->validate(['revision' => ['nullable', 'integer', 'min:1']]);
        $revision = ListingRevision::where('listing_id', $listing->id)->findOrFail($data['revision'] ?? $listing->current_revision_id);
        abort_unless($revision->images()->where('media_asset_id', $asset->id)->exists(), 404);
        $public = $revision->id === $listing->current_revision_id && Listing::visible()->whereKey($listing->id)->exists();
        $owner = $request->user() && Gate::allows('update', $listing);
        $reviewer = $request->user() && Gate::allows('review', $listing) && ReviewRequest::where('listing_id', $listing->id)->where('revision_id', $revision->id)->exists()
            && StaffSession::confirmed($request);
        abort_unless($public || $owner || $reviewer, 404);
        abort_unless(Storage::disk('listing_media')->exists($asset->derived_path), 404);

        return Storage::disk('listing_media')->response($asset->derived_path, 'foto.webp', ['Content-Type' => 'image/webp', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
    }
}
