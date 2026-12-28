<x-layouts.app title="Acceder">
    <section class="auth-panel"><p class="eyebrow">Tu espacio en TradeVector</p><h1>Qué bueno verte.</h1><p>Accede para gestionar tu cuenta y tu perfil.</p>
        <form method="POST" action="{{ route('login.store') }}" class="form-stack">@csrf
            <label for="email">Correo electrónico</label><input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus>
            <label for="password">Contraseña</label><input id="password" name="password" type="password" autocomplete="current-password" required>
            <label class="check"><input type="checkbox" name="remember" value="1">Recordarme en este dispositivo</label>
            <button class="button primary" type="submit">Acceder ↗</button>
        </form>
        <div class="auth-links"><a href="{{ route('password.request') }}">Olvidé mi contraseña</a><a href="{{ route('register') }}">Crear cuenta</a></div>
    </section>
</x-layouts.app>
