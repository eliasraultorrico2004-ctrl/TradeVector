<x-layouts.app title="Recuperar acceso">
    <section class="auth-panel"><p class="eyebrow">Recupera tu espacio</p><h1>Volvamos a conectar.</h1><p>Solicita un enlace para elegir una contraseña nueva.</p>
        <form method="POST" action="{{ route('password.email') }}" class="form-stack">@csrf
            <label for="email">Correo de tu cuenta</label><input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required autofocus>
            <button class="button primary" type="submit">Solicitar enlace</button>
        </form><a class="auth-links" href="{{ route('login') }}">Volver al acceso</a>
    </section>
</x-layouts.app>
