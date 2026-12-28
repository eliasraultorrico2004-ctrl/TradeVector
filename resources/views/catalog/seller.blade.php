<x-layouts.app :title="$profile->public_name">
    <section class="page-heading"><p class="eyebrow">{{ $profile->seller_type->label() }} · Perfil declarado</p><h1>{{ $profile->public_name }}</h1><p>Ofertas actualmente publicadas. El nombre y tipo de vendedor no constituyen una certificación de identidad.</p></section>
    <div class="listing-grid">@forelse ($listings as $listing)<x-listing-card :listing="$listing"/>@empty<p class="panel empty-state">Este perfil no tiene ofertas disponibles en este momento.</p>@endforelse</div>
    <div class="pagination">{{ $listings->links() }}</div><a href="{{ route('catalog.index') }}">Volver a explorar</a>
</x-layouts.app>
