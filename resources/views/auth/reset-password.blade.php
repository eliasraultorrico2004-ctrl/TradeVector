<x-layouts.app title="Nueva contraseña">
    <section class="auth-panel"><h1>Una contraseña nueva.</h1>
        <form method="POST" action="{{ route('password.update') }}" class="form-stack">@csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <label for="email">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required autocomplete="username">
            <label for="password">Nueva contraseña</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
            <label for="password_confirmation">Repite la contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
            <button class="button primary" type="submit">Guardar contraseña</button>
        </form>
    </section>
</x-layouts.app>
