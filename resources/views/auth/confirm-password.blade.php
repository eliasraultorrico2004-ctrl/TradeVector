<x-layouts.app title="Confirmar contraseña">
    <section class="auth-panel"><p class="eyebrow">Protegemos tu configuración</p><h1>Confirma que eres tú.</h1><p>Antes de mostrar o modificar la autenticación de dos factores, introduce tu contraseña.</p>
        <form method="POST" action="{{ route('password.confirm.store') }}" class="form-stack">@csrf
            <label for="password">Contraseña actual</label><input id="password" name="password" type="password" autocomplete="current-password" required autofocus>
            <button class="button primary" type="submit">Confirmar y continuar</button>
        </form>
    </section>
</x-layouts.app>
