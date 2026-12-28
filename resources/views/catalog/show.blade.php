<x-layouts.app :title="$revision->title">
    <p class="breadcrumb"><a href="{{ route('catalog.index') }}">Explorar anuncios</a> / {{ $revision->subcategory->name }}</p>
    <x-listing-details :listing="$listing" :revision="$revision"/>
    <section class="panel separated"><h2>Conoce al vendedor</h2><p><a href="{{ route('catalog.seller', $listing->seller->sellerProfile) }}">Ver ofertas de {{ $listing->seller->sellerProfile->public_name }}</a></p><p>La mensajería interna se incorporará en la siguiente fase. La web todavía no permite iniciar conversaciones ni registra pagos o entregas.</p></section>
    @can('review', $listing)<p class="actions"><a class="button" href="{{ route('reviews.measure', $listing) }}">Revisar una medida sobre este anuncio</a></p>@endcan
</x-layouts.app>
