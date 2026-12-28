<x-layouts.app title="Crear cuenta">
    <section class="auth-panel"><p class="eyebrow">Empieza una nueva historia</p><h1>Un lugar para conectar.</h1><p>Una misma cuenta te permite interesarte por productos y crear un perfil de vendedor.</p>
        <form method="POST" action="{{ route('register.store') }}" class="form-stack">@csrf
            <label for="name">Tu nombre</label><input id="name" name="name" autocomplete="name" maxlength="100" value="{{ old('name') }}" required autofocus>
            <label for="email">Correo electrónico</label><input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required>
            <label for="password">Contraseña</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required aria-describedby="password-help"><small id="password-help">Utiliza al menos 12 caracteres.</small>
            <label for="password_confirmation">Repite tu contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
            <button class="button primary" type="submit">Crear mi cuenta ↗</button>
        </form>
        <p class="auth-links">¿Ya tienes cuenta? <a href="{{ route('login') }}">Acceder</a></p>
    </section>
</x-layouts.app>
