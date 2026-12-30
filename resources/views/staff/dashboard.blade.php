<x-layouts.app title="Área interna">
    <section class="page-heading"><p class="eyebrow">Acceso protegido</p><h1>Área interna.</h1><p>Tu sesión ha superado el segundo factor. Los permisos se comprueban para cada responsabilidad.</p></section>
    <section class="panel"><h2>Permisos disponibles en tu cuenta</h2><ul>
        @foreach (['listings.review' => 'Revisar publicaciones', 'reports.review' => 'Revisar reportes', 'accounts.suspend' => 'Gestionar estado de cuentas', 'catalog.manage' => 'Gestionar catálogo', 'roles.manage' => 'Gestionar roles', 'metrics.view' => 'Consultar métricas'] as $permission => $label)
            @can($permission)<li>{{ $label }}</li>@endcan
        @endforeach
    </ul><p class="muted">Este acceso no concede permiso para consultar conversaciones privadas ni editar perfiles ajenos.</p></section>
    @can('listings.review')<section class="panel separated"><h2>Publicación y revisión</h2><p>Inspecciona solicitudes y registra decisiones con motivo sobre su versión exacta.</p><a class="button primary" href="{{ route('reviews.index') }}">Revisar anuncios</a></section>@endcan
    @can('reports.review')<section class="panel separated"><h2>Confianza y privacidad</h2><p>Toma casos ajenos y revisa únicamente su evidencia autorizada, sin explorar conversaciones completas.</p><a class="button primary" href="{{ route('report-reviews.index') }}">Revisar reportes</a></section>@endcan
</x-layouts.app>
