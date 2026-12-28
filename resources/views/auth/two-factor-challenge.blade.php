<x-layouts.app title="Verificar segundo factor">
    <section class="auth-panel"><p class="eyebrow">Un paso más de protección</p><h1>Verifica tu acceso.</h1>
        <form method="POST" action="{{ route('two-factor.login.store') }}" class="form-stack">@csrf
            <label for="code">Código de tu aplicación autenticadora</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" autofocus>
            <button class="button primary" type="submit">Verificar código</button>
        </form>
        <details><summary>Usar un código de recuperación</summary><form method="POST" action="{{ route('two-factor.login.store') }}" class="form-stack">@csrf
            <label for="recovery_code">Código de recuperación</label><input id="recovery_code" name="recovery_code" autocomplete="off" required><button class="button" type="submit">Acceder con recuperación</button>
        </form></details>
    </section>
</x-layouts.app>
