<x-layouts.app title="Área interna">
    <section class="page-heading"><p class="eyebrow">Acceso protegido</p><h1>Área interna.</h1><p>Tu sesión ha superado el segundo factor. Los permisos se comprueban para cada responsabilidad.</p></section>
    <section class="panel"><h2>Permisos disponibles en tu cuenta</h2><ul>
        @foreach (['listings.review' => 'Revisar publicaciones', 'reports.review' => 'Revisar reportes', 'accounts.suspend' => 'Gestionar estado de cuentas', 'catalog.manage' => 'Gestionar catálogo', 'roles.manage' => 'Gestionar roles', 'metrics.view' => 'Consultar métricas'] as $permission => $label)
            @can($permission)<li>{{ $label }}</li>@endcan
        @endforeach
    </ul><p class="muted">Este acceso no concede permiso para consultar conversaciones privadas ni editar perfiles ajenos.</p></section>
    @can('listings.review')<section class="panel separated"><h2>Publicación y revisión</h2><p>Inspecciona solicitudes y registra decisiones con motivo sobre su versión exacta.</p><a class="button primary" href="{{ route('reviews.index') }}">Revisar anuncios</a></section>@endcan
    @can('reports.review')<section class="panel separated"><h2>Confianza y privacidad</h2><p>Toma casos ajenos y revisa únicamente su evidencia autorizada, sin explorar conversaciones completas.</p><a class="button primary" href="{{ route('report-reviews.index') }}">Revisar reportes</a></section>@endcan
    <div class="category-grid">
        @can('accounts.suspend')<section class="panel"><h2>Cuentas</h2><p>Suspensión motivada, rehabilitación y clasificación de pruebas.</p><a class="button" href="{{ route('accounts.index') }}">Gestionar cuentas</a></section>@endcan
        @can('support.manage')<section class="panel"><h2>Soporte</h2><p>Consultas y solicitudes de revisión con asignación y seguimiento.</p><a class="button" href="{{ route('support-review.index') }}">Atender soporte</a></section>@endcan
        @can('operations.manage')<section class="panel"><h2>Operación</h2><p>Incidencias y pausas de admisión con historial.</p><a class="button" href="{{ route('operations.index') }}">Operar piloto</a></section>@endcan
        @can('metrics.view')<section class="panel"><h2>Medición</h2><p>Cohortes, plazos de atención y capturas semanales sin texto privado.</p><a class="button" href="{{ route('metrics.index') }}">Consultar métricas</a></section>@endcan
    </div>
</x-layouts.app>
