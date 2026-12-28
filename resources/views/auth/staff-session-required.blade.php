<x-layouts.app title="Verificación de sesión necesaria">
    <section class="auth-panel"><h1>Verifica este acceso.</h1><p>Tu cuenta tiene segundo factor, pero esta sesión aún no acredita ese paso. Cierra sesión y vuelve a acceder con tu contraseña y un código.</p><form method="POST" action="{{ route('logout') }}">@csrf<button class="button primary" type="submit">Cerrar sesión para verificar</button></form></section>
</x-layouts.app>
