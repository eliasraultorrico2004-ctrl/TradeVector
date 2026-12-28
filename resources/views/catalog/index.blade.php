<x-layouts.app title="Explorar anuncios">
    <section class="page-heading"><p class="eyebrow">Toda Bolivia, en un lugar</p><h1>Encuentra tu próximo hallazgo.</h1><p>Tecnología, ropa y hogar de particulares y empresas. Precios en bolivianos.</p></section>
    <div class="catalog-layout">
        {{-- El formulario GET funciona sin JavaScript; los selectores dependientes solo añaden ayuda visual. --}}
        <form method="GET" action="{{ route('catalog.index') }}" class="panel filter-panel form-stack">
            <h2>Explorar a tu manera</h2>
            <label for="q">Qué estás buscando</label><input id="q" name="q" value="{{ request('q') }}" maxlength="150" placeholder="Ej. celular, chaqueta, mesa">
            <label for="filter-category">Categoría</label><select id="filter-category" name="category" data-controls="filter-subcategory"><option value="">Todas las categorías</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>@endforeach</select>
            <label for="filter-subcategory">Subcategoría</label><select id="filter-subcategory" name="subcategory"><option value="">Todas las subcategorías</option>@foreach ($subcategories as $sub)<option value="{{ $sub->id }}" data-parent="{{ $sub->category_id }}" @selected(request('subcategory') == $sub->id)>{{ $sub->name }}</option>@endforeach</select>
            <label for="filter-department">Departamento</label><select id="filter-department" name="department" data-controls="filter-locality"><option value="">Toda Bolivia</option>@foreach ($departments as $department)<option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>@endforeach</select>
            <label for="filter-locality">Municipio / TIOC</label><select id="filter-locality" name="locality"><option value="">Cualquier municipio / TIOC</option>@foreach ($localities as $locality)<option value="{{ $locality->id }}" data-parent="{{ $locality->department_id }}" @selected(request('locality') == $locality->id)>{{ $locality->name }}</option>@endforeach</select>
            <div class="two-fields"><div><label for="min-price">Desde (BOB)</label><input id="min-price" name="min_price" inputmode="decimal" value="{{ request('min_price') }}" placeholder="0,00"></div><div><label for="max-price">Hasta (BOB)</label><input id="max-price" name="max_price" inputmode="decimal" value="{{ request('max_price') }}" placeholder="Sin máximo"></div></div>
            <label for="filter-condition">Condición</label><select id="filter-condition" name="condition"><option value="">Todas</option>@foreach (\App\Enums\ProductCondition::cases() as $condition)<option value="{{ $condition->value }}" @selected(request('condition') === $condition->value)>{{ $condition->label() }}</option>@endforeach</select>
            <label for="filter-seller">Tipo de vendedor</label><select id="filter-seller" name="seller_type"><option value="">Particulares y empresas</option>@foreach (\App\Enums\SellerType::cases() as $type)<option value="{{ $type->value }}" @selected(request('seller_type') === $type->value)>{{ $type->label() }}</option>@endforeach</select>
            <label for="filter-sort">Ordenar</label><select id="filter-sort" name="sort"><option value="newest" @selected(request('sort', 'newest') === 'newest')>Más recientes</option><option value="price_asc" @selected(request('sort') === 'price_asc')>Menor precio</option><option value="price_desc" @selected(request('sort') === 'price_desc')>Mayor precio</option></select>
            <button class="button primary" type="submit">Buscar anuncios</button><a href="{{ route('catalog.index') }}">Limpiar filtros</a>
        </form>
        <section aria-label="Resultados de búsqueda"><p class="results-count" role="status">{{ $listings->total() }} {{ $listings->total() === 1 ? 'anuncio disponible' : 'anuncios disponibles' }}</p>
            <div class="listing-grid">@forelse ($listings as $listing)<x-listing-card :listing="$listing"/>@empty<div class="panel empty-state"><h2>Aún no hay coincidencias.</h2><p>Prueba otros filtros o vuelve más adelante. Aquí aparecerán únicamente anuncios aprobados y disponibles.</p></div>@endforelse</div>
            <div class="pagination">{{ $listings->links() }}</div>
        </section>
    </div>
</x-layouts.app>
