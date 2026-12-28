{{-- Detalle compartido entre ficha pública, propietario y caso de revisión; el controlador autoriza antes de incluirlo. --}}
@props(['listing', 'revision'])
<div class="listing-detail-grid">
    <div class="photo-gallery" aria-label="Fotografías del producto">
        @forelse ($revision->images as $photo)
            <figure><img src="{{ route('listing-images.show', ['listing' => $listing, 'asset' => $photo->asset->public_id, 'revision' => $revision->id]) }}" alt="{{ $revision->title ?? 'Producto' }} · Foto {{ $loop->iteration }}" width="{{ $photo->asset->width }}" height="{{ $photo->asset->height }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}"></figure>
        @empty<p class="empty-state">Este borrador todavía no tiene fotografías.</p>@endforelse
    </div>
    <section class="panel product-summary">
        <p class="eyebrow">{{ $revision->subcategory?->category?->name ?? 'Sin categoría' }} · {{ $revision->subcategory?->name ?? 'Por completar' }}</p>
        <h1>{{ $revision->title ?: 'Borrador sin título' }}</h1>
        <p class="price">{{ \App\Support\BobAmount::display($revision->price_minor) }}</p>
        @if ($revision->is_negotiable)<span class="badge">Precio negociable</span>@endif
        <dl class="product-facts"><dt>Condición</dt><dd>{{ $revision->condition?->label() ?? 'Por completar' }}</dd><dt>Ubicación</dt><dd>{{ $revision->locality?->name ?? 'Por completar' }}@if ($revision->locality), {{ $revision->locality->department->name }}@endif</dd><dt>Vendedor</dt><dd>{{ $listing->seller->sellerProfile->public_name }} · {{ $listing->seller->sellerProfile->seller_type->label() }}</dd></dl>
        <h2>Descripción</h2><p class="preserve-text">{{ $revision->description ?: 'Descripción pendiente.' }}</p>
        @if ($revision->refurbishment_details)<h2>Reacondicionamiento declarado</h2><p class="preserve-text">{{ $revision->refurbishment_details }}</p>@endif
        <p class="muted">El precio, el estado y la disponibilidad son declarados por el vendedor. La aprobación no certifica autenticidad, propiedad ni calidad.</p>
    </section>
</div>
