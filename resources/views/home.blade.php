<x-layouts.app title="Encuentra cerca, conecta mejor">
    <section class="hero">
        <div><p class="eyebrow">Conectamos en toda Bolivia</p><h1>Lo que buscas,<br>puede estar <em>más cerca.</em></h1><p>Tecnología, ropa y hogar. Prepara tu cuenta y tu perfil para conectar con otras personas.</p>
            <div class="actions"><a class="button primary" href="{{ route('catalog.index') }}">Explorar anuncios ↗</a>@auth<a class="button" href="{{ route('listings.index') }}">Gestionar mis anuncios</a>@else<a class="button" href="{{ route('register') }}">Comenzar gratis</a>@endauth</div>
        </div>
        <div class="hero-art" aria-hidden="true"><span class="orbit"></span><span class="phone"><i></i></span><span class="floating-label">Una nueva historia empieza aquí.</span></div>
    </section>
    <section class="category-grid" aria-label="Categorías iniciales">
        <article><span>01</span><h2>Tecnología</h2><p>Dispositivos, componentes y accesorios.</p></article>
        <article><span>02</span><h2>Ropa</h2><p>Prendas, calzado y complementos.</p></article>
        <article><span>03</span><h2>Hogar</h2><p>Muebles, electrodomésticos y artículos para casa.</p></article>
    </section>
</x-layouts.app>
