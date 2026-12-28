<x-layouts.app title="Verifica tu correo">
    <section class="auth-panel"><p class="eyebrow">Un paso para proteger tu cuenta</p><h1>Revisa tu correo.</h1><p>Utiliza el enlace de verificación que enviamos a tu dirección. Necesitas confirmar el correo para acceder a las áreas privadas.</p>
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="button primary" type="submit">Enviar otro enlace</button></form>
        <p class="muted">Si ya lo has verificado, <a href="{{ route('dashboard') }}">continúa a tu cuenta</a>.</p>
    </section>
</x-layouts.app>
