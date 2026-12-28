<x-layouts.app title="Seguridad de la cuenta">
    <section class="page-heading"><p class="eyebrow">Tu cuenta, más protegida</p><h1>Autenticación de dos factores.</h1><p>Es obligatoria para acceder al área interna de moderación o administración.</p></section>
    <section class="panel narrow">
        @if (! auth()->user()->two_factor_secret)
            <h2>Añade una segunda comprobación</h2><p>Vincula una aplicación autenticadora y confirma uno de sus códigos antes de completar la activación.</p>
            <form method="POST" action="{{ route('two-factor.enable') }}">@csrf<button class="button primary" type="submit">Preparar segundo factor</button></form>
        @elseif (! auth()->user()->two_factor_confirmed_at)
            {{-- Este SVG procede exclusivamente del generador de Fortify, nunca de HTML introducido por el usuario. --}}
            <h2>Escanea y confirma</h2><div class="qr-code">{!! auth()->user()->twoFactorQrCodeSvg() !!}</div>
            <form method="POST" action="{{ route('two-factor.confirm') }}" class="form-stack">@csrf
                <label for="code">Código de tu aplicación</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required><button class="button primary" type="submit">Confirmar activación</button>
            </form>
        @else
            <span class="badge">Segundo factor activo</span><h2>Conserva tus códigos de recuperación.</h2><p>Guárdalos en un lugar privado. Cada código permite recuperar un acceso si no tienes tu aplicación.</p>
            <details><summary>Mostrar códigos de recuperación</summary><ul class="recovery-codes">@foreach (auth()->user()->recoveryCodes() as $code)<li><code>{{ $code }}</code></li>@endforeach</ul></details>
            <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">@csrf<button class="button" type="submit">Regenerar códigos de recuperación</button></form>
            @if (auth()->user()->isStaff())<p class="notice">Tras activar el segundo factor, cierra sesión y accede de nuevo con un código para entrar al área interna.</p>@endif
        @endif
        @if (auth()->user()->two_factor_secret)
            <form method="POST" action="{{ route('two-factor.disable') }}" class="separated">@csrf @method('DELETE')<button class="button danger" type="submit">Desactivar segundo factor</button></form>
        @endif
    </section>
</x-layouts.app>
