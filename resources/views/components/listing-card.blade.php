{{-- Tarjeta pública: recibe solo una oferta ya filtrada por visibilidad; la foto vuelve a autorizarse al entregarla. --}}
@props(['listing'])
@php($revision = $listing->currentRevision)
<article class="listing-card">
    <a class="listing-card-main" href="{{ route('catalog.show', $listing) }}">
        @if ($photo = $revision->images->first())
            <img src="{{ route('listing-images.show', ['listing' => $listing, 'asset' => $photo->asset->public_id, 'revision' => $revision->id]) }}" alt="" width="480" height="360" loading="lazy">
        @endif
        <div class="listing-card-body"><span class="muted">{{ $revision->subcategory->category->name }} · {{ $revision->condition->label() }}</span>
            <h2>{{ $revision->title }}</h2><strong class="price">{{ \App\Support\BobAmount::display($revision->price_minor) }}</strong>
            @if ($revision->is_negotiable)<span class="badge">Negociable</span>@endif
            <p>{{ $revision->locality->name }}, {{ $revision->locality->department->name }}</p>
        </div>
    </a>
    <p class="listing-card-seller">{{ $listing->seller->sellerProfile->public_name }} · {{ $listing->seller->sellerProfile->seller_type->label() }}</p>
</article>
