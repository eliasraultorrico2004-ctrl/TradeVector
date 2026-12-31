{{-- Layout común: recibe title y el slot principal. El enlace de salto permite omitir la navegación con teclado. --}}
@props(['title' => 'Conecta en Bolivia'])
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <header class="site-header">
        <a class="brand" href="{{ route('home') }}"><span aria-hidden="true">↗</span>Trade<strong>Vector</strong><small>Bolivia</small></a>
        <nav aria-label="Navegación principal">
            <a href="{{ route('catalog.index') }}">Explorar</a>
            <a href="{{ route('support.index') }}">Soporte</a>
            @auth
                <a href="{{ route('dashboard') }}">Mi cuenta</a>
                <a href="{{ route('listings.index') }}">Mis anuncios</a>
                <a href="{{ route('messages.index') }}">Mensajes</a>
                <a href="{{ route('security') }}">Seguridad</a>
                @can('staff.access')<a href="{{ route('staff.dashboard') }}">Área interna</a>@endcan
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-button" type="submit">Cerrar sesión</button></form>
            @else
                <a href="{{ route('login') }}">Acceder</a>
                <a class="button primary" href="{{ route('register') }}">Crear cuenta</a>
            @endauth
        </nav>
    </header>
    <main id="contenido" class="site-main">
        @if (session('notice'))<div class="notice" role="status">{{ session('notice') }}</div>@endif
        @if (session('status'))<div class="notice" role="status">{{ __(session('status')) }}</div>@endif
        @if (isset($errors) && $errors->any())
            <section class="error-summary" role="alert" aria-label="Errores del formulario">
                <strong>Revisa los siguientes datos:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </section>
        @endif
        {{ $slot }}
    </main>
    <footer class="site-footer"><strong>TradeVector</strong><p>Tecnología, ropa y hogar. Contacto entre personas de toda Bolivia.</p><p>La compra, el pago y la entrega se acuerdan entre las partes.</p></footer>
    @livewireScripts
</body>
</html>
