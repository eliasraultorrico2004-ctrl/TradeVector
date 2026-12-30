<x-layouts.app :title="$revision->title">
    <p class="breadcrumb"><a href="{{ route('catalog.index') }}">Explorar anuncios</a> / {{ $revision->subcategory->name }}</p>
    <x-listing-details :listing="$listing" :revision="$revision"/>
    <section class="panel separated"><h2>Conoce al vendedor</h2><p><a href="{{ route('catalog.seller', $listing->seller->sellerProfile) }}">Ver ofertas de {{ $listing->seller->sellerProfile->public_name }}</a></p><p>Contacta por mensajería interna sin compartir tu correo. El contacto no reserva el producto y la web no registra pagos o entregas.</p><div class="actions">@if (auth()->id() === $listing->seller_id)<a class="button primary" href="{{ route('messages.index') }}">Ver mis conversaciones</a>@else<a class="button primary" href="{{ route('messages.compose', $listing) }}">Contactar al vendedor</a><a class="button" href="{{ route('reports.listing-form', $listing) }}">Reportar anuncio</a>@endif</div></section>
    @can('review', $listing)<p class="actions"><a class="button" href="{{ route('reviews.measure', $listing) }}">Revisar una medida sobre este anuncio</a></p>@endcan
</x-layouts.app>
