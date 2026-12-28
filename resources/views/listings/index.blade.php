<x-layouts.app title="Mis anuncios">
    <section class="page-heading"><p class="eyebrow">Tu espacio de vendedor</p><h1>Mis anuncios.</h1><p>Las ofertas pasan por revisión antes de aparecer en el catálogo. Pausar conserva el cupo; marcar vendido es definitivo en el piloto.</p><div class="actions">@can('create', \App\Models\Listing::class)<a class="button primary" href="{{ route('listings.create') }}">Crear anuncio</a>@else<a class="button primary" href="{{ route('dashboard') }}">Completar mi perfil de vendedor</a>@endcan<a class="button" href="{{ route('catalog.index') }}">Explorar catálogo</a></div></section>
    <p class="muted">Máximo {{ config('tradevector.listings.max_active') }} anuncios entre revisión, publicados y pausados; {{ config('tradevector.listings.max_reviews_24h') }} envíos a revisión en 24 horas.</p>
    <div class="managed-list">@forelse ($listings as $listing)
        <article class="panel managed-item"><div><span class="badge">{{ $listing->status->label() }}</span><h2>{{ $listing->currentRevision?->title ?: 'Borrador sin título' }}</h2><p>{{ \App\Support\BobAmount::display($listing->currentRevision?->price_minor) }} · Revisión {{ $listing->currentRevision?->revision_number }}</p>
            @if ($last = $listing->reviewRequests->first())@if ($last->reason_text)<p class="notice">Resultado de revisión: {{ $last->reason_text }}</p>@endif @endif
            @if ($listing->status === \App\Enums\ListingStatus::Removed && ($measure = $listing->latestModeration))<p class="notice">Motivo de la medida: {{ $measure->reason_text }}</p>@endif
        </div><div class="actions"><a class="button" href="{{ route('listings.edit', $listing) }}">{{ in_array($listing->status, [\App\Enums\ListingStatus::Pending, \App\Enums\ListingStatus::Sold, \App\Enums\ListingStatus::Removed], true) ? 'Ver mi anuncio' : 'Editar anuncio' }}</a>
            @if ($listing->status === \App\Enums\ListingStatus::Published)<a class="button" href="{{ route('catalog.show', $listing) }}">Ver ficha pública</a>@endif
            @foreach (match ($listing->status) { \App\Enums\ListingStatus::Pending => ['withdraw' => 'Retirar solicitud'], \App\Enums\ListingStatus::Published => ['pause' => 'Pausar', 'sold' => 'Marcar vendido'], \App\Enums\ListingStatus::Paused => ['sold' => 'Marcar vendido'], default => [] } as $action => $label)
                <form method="POST" action="{{ route('listings.transition', $listing) }}" @if ($action === 'sold') data-confirm="Marcar vendido es definitivo y no acredita una venta verificada. ¿Continuar?" @endif>@csrf<input type="hidden" name="version" value="{{ $listing->version }}"><input type="hidden" name="action" value="{{ $action }}"><button class="button" type="submit">{{ $label }}</button></form>
            @endforeach
        </div></article>
    @empty<div class="panel empty-state"><h2>Tu primera oferta empieza aquí.</h2><p>Prepara los datos del producto y entre una y ocho fotografías.</p></div>@endforelse</div>
    <div class="pagination">{{ $listings->links() }}</div>
</x-layouts.app>
