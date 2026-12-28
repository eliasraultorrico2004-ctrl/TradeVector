<x-layouts.app title="Mi cuenta">
    <section class="page-heading"><p class="eyebrow">Bienvenido a tu espacio</p><h1>Hola, {{ auth()->user()->name }}.</h1><p>Tu correo está verificado. Gestiona tu identidad de vendedor y protege tu acceso.</p></section>
    <div class="dashboard-grid"><section class="panel"><h2>Tu perfil de vendedor</h2>
        @if ($profile = auth()->user()->sellerProfile)
            <span class="badge">{{ $profile->seller_type->label() }}</span><h3>{{ $profile->public_name }}</h3><p>{{ $profile->bio ?: 'Añade una presentación para tu perfil.' }}</p><a class="button primary" href="{{ route('seller-profile.edit', $profile) }}">Editar mi perfil</a>
        @else
            <p>Comprar y vender comparten la misma cuenta. Prepara un perfil de particular o empresa con la información mínima.</p>
            <form method="POST" action="{{ route('seller-profile.store') }}" class="form-stack">@csrf
                <label for="public_name">Nombre visible</label><input id="public_name" name="public_name" value="{{ old('public_name', auth()->user()->name) }}" maxlength="100" required>
                <label for="seller_type">Tipo de vendedor</label><select id="seller_type" name="seller_type"><option value="individual">Particular</option><option value="business">Empresa</option></select>
                <button class="button primary" type="submit">Crear mi perfil de vendedor</button>
            </form>
        @endif
    </section><section class="panel"><h2>Seguridad de tu cuenta</h2><p>Configura una aplicación autenticadora y códigos de recuperación para proteger tus próximos accesos.</p><a class="button" href="{{ route('security') }}">Configurar segundo factor</a><p class="muted">El nombre comercial y el tipo de vendedor son declarados; no se presentan como una certificación.</p></section></div>
    @if (auth()->user()->sellerProfile)<section class="panel separated"><h2>Tus productos, tu espacio</h2><p>Prepara borradores, envía a revisión y mantén al día tus ofertas publicadas.</p><div class="actions"><a class="button primary" href="{{ route('listings.create') }}">Crear anuncio</a><a class="button" href="{{ route('listings.index') }}">Mis anuncios</a></div></section>@endif
</x-layouts.app>
