<x-layouts.app title="Área interna">
    <section class="page-heading"><p class="eyebrow">Acceso protegido</p><h1>Área interna.</h1><p>Tu sesión ha superado el segundo factor. Los permisos se comprueban para cada responsabilidad.</p></section>
    <section class="panel"><h2>Permisos disponibles en tu cuenta</h2><ul>
        @foreach (['listings.review' => 'Revisar publicaciones', 'reports.review' => 'Revisar reportes', 'accounts.suspend' => 'Gestionar estado de cuentas', 'catalog.manage' => 'Gestionar catálogo', 'roles.manage' => 'Gestionar roles', 'metrics.view' => 'Consultar métricas'] as $permission => $label)
            @can($permission)<li>{{ $label }}</li>@endcan
        @endforeach
    </ul><p class="muted">Este acceso no concede permiso para consultar conversaciones privadas ni editar perfiles ajenos.</p></section>
</x-layouts.app>
