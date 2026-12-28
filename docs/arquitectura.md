# Arquitectura de TradeVector

## Organización implementada

Monolito Laravel 13 con Blade y Livewire 4, Fortify para autenticación, Vite y Tailwind para recursos. SQLite está operativo localmente; PostgreSQL es la integración preparada pendiente de ejecutar. Las decisiones se registran en [ADR 0001](decisiones/0001-base-laravel-y-autenticacion.md) y [ADR 0002](decisiones/0002-anuncios-revisiones-y-fotografias.md).

| Ubicación | Responsabilidad |
| --- | --- |
| `app/Actions/Fortify` | Registro sin privilegios y recuperación con revocación de sesiones. |
| `app/Enums` | Estados, condición de producto, tipos de vendedor, motivos, roles y permisos. |
| `app/Models` | Cuentas, catálogos, anuncios, revisiones, archivos, solicitudes, decisiones y auditoría. |
| `app/Policies` | Propiedad de perfiles y anuncios; revisión separada y sin autorrevisión. |
| `app/Services/Listings` | Contrato de contenido, flujo transaccional, consulta pública y procesamiento de fotos. |
| `app/Support` | Precio exacto en centavos, fechas UTC del dominio y acreditación común de 2FA. |
| `app/Http` | Coordinación de formularios, consultas, imágenes autorizadas y middleware de seguridad. |
| `app/Livewire` | Edición del perfil con autorización repetida al guardar. |
| `app/Providers` | Fortify y gates explícitos sin bypass global de administrador. |
| `app/Console/Commands` | Asignación y revocación de roles con auditoría. |
| `resources/views`, `resources/js`, `lang` | Interfaz en español y ayudas de selectores dependientes; el servidor sigue siendo la autoridad. |
| `database` | Siete migraciones, fixtures y seeders de roles, categorías y ubicaciones nacionales. |
| `tests` | Contratos HTTP, binarios, integridad y dos procesos SQLite con datos aislados. |

## Datos actuales

`users` conserva correo único, nombre privado, hash de contraseña, estado, verificación y segundo factor cifrado. Un perfil opcional `seller_profiles` permite vender con la misma cuenta; su `user_id` es único. Roles y asignaciones son internos, separados de los perfiles. Los permisos se resuelven por configuración, sin privilegio global sobre recursos privados.

`categories`/`subcategories` y `departments`/`localities` contienen referencias deshabilitables sin borrar historial. Las ubicaciones representan municipios/TIOC, según [la instantánea nacional](../database/data/README.md), sin domicilio público.

`listings` conserva UUID público, propietario estable, disponibilidad, versión y revisión actual. `listing_revisions` guarda instantáneas inmutables; el precio es entero en centavos y la categoría/departamento se obtienen de subcategoría/municipio. Una clave compuesta impide enlazar la revisión de otra oferta.

`media_assets` conserva rutas privadas generadas por el servidor; `listing_images` ordena activos por revisión y la posición cero es portada. `review_requests` conserva cada envío; un índice parcial impide dos solicitudes pendientes por anuncio. `moderation_actions` registra responsable, estados y motivo; una corrección añade otra actuación. `audit_events` conserva referencias de cambios sensibles, sin copiar descripciones, fotos o secretos.

Sesiones, caché y trabajos usan tablas. Las claves foráneas restringen borrados implícitos. No hay eliminación o anonimización de cuentas. El [modelo completo de fase 2](fase-2/modelo-datos.md) conserva como diseño futuro conversaciones, bloqueos, reportes, notificaciones y métricas.

## Flujos de acceso

Fortify normaliza correo, crea cuentas activas sin roles y gestiona verificación firmada y recuperación. El estado se vuelve a comprobar en cada petición web; una cuenta no operativa pierde su sesión y visibilidad pública. Restablecer contraseña rota el token de recordar acceso y revoca sesiones con driver de base de datos.

El área interna requiere cuenta activa, verificación, rol y desafío 2FA superado en la sesión actual. Activar o rotar el secreto no valida sesiones anteriores. `StaffSession` comparte esa comprobación entre middleware y fotos privadas de revisión. Los administradores tampoco pueden editar perfiles o anuncios ajenos ni decidir sobre sus propias ofertas.

## Flujos de publicación y consulta

El controlador autoriza y valida el transporte. `ImageProcessor` comprueba formato, tamaño, dimensiones y chunks de animación, y prepara objetos privados y derivados recodificados sin metadatos. `ListingWorkflow` bloquea cuenta vendedora → anuncio → solicitud, revalida estado, pertenencias, versión y cupos y confirma revisión, vínculos, solicitud y auditoría. Un fallo compensa los objetos nuevos sin referencias. SQLite usa transacciones IMMEDIATE y PostgreSQL bloqueos de fila; no se declaran equivalentes sus garantías sin probar ambas integraciones.

Editar una oferta publicada crea otra instantánea y la retira del catálogo en la misma transacción. Aprobar exige la solicitud pendiente y versión inspeccionada, comprobaciones humanas y motivo. Rechazar, retirar o admitir revisión conserva el historial. Pausar conserva cupo; vendido es terminal. Solo se borran borradores nunca enviados y sus imágenes sin referencias.

`CatalogQuery` y `Listing::visible()` filtran en SQL estado publicado, vendedor operativo y clasificación/ubicación habilitadas. Los filtros y orden se validan, las consultas se parametrizan y los comodines se escapan. La ficha y el perfil público reutilizan esa visibilidad. La ruta de fotos vuelve a comprobar revisión, anuncio, pertenencia y acceso en cada entrega; no expone originales ni utiliza caché pública.

Los instantes de anuncios, solicitudes y moderación son UTC y se presentan en Bolivia. La auditoría compartida de cuentas mantiene su convención anterior para evitar reinterpretar registros históricos sin migración.

## Límites e infraestructura

El correo local usa log y no hay SMTP externo configurado. El disco `listing_media` es privado, sin rutas temporales automáticas. Sus límites y configuración están en [operación](operacion.md). No hay pagos, pedidos o inventario transaccional.

La revisión semántica de fotos, datos privados, duplicados y productos excluidos es humana. La retirada masiva al suspender, reportes, soporte y conservación definitiva requieren fase 6 y decisiones pendientes. La mensajería se implementará en fase 5. Ver [reglas implementadas](reglas-de-negocio.md), [desarrollo](desarrollo.md) y [entrega de fase 4](fase-4/README.md).
