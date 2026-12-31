# Arquitectura de TradeVector

## Organización implementada

Monolito Laravel 13 con Blade y Livewire 4, Fortify para autenticación, Vite y Tailwind para recursos. SQLite está operativo localmente; PostgreSQL es la integración preparada pendiente de ejecutar. Las decisiones se registran en [ADR 0001](decisiones/0001-base-laravel-y-autenticacion.md), [ADR 0002](decisiones/0002-anuncios-revisiones-y-fotografias.md) y [ADR 0003](decisiones/0003-mensajeria-privada-y-reportes.md).

| Ubicación | Responsabilidad |
| --- | --- |
| `app/Actions/Fortify` | Registro sin privilegios y recuperación con revocación de sesiones. |
| `app/Enums` | Estados, condición de producto, tipos de vendedor, motivos, roles y permisos. |
| `app/Models` | Cuentas, catálogo, anuncios, revisiones, archivos, conversaciones, mensajes, bloqueos, reportes, avisos y auditoría. |
| `app/Policies` | Propiedad y pertenencia; revisión separada, asignación y ausencia de conflicto de interés. |
| `app/Services/Listings` | Contrato de contenido, flujo transaccional, consulta pública y procesamiento de fotos. |
| `app/Services/Messaging` | Acceso repetido, mensajes y cuotas transaccionales, bloqueos, reportes, evidencia mínima y encolado de avisos. |
| `app/Services/Operations` | Medidas de cuenta, soporte, incidencias, admisión, calendario de atención y métricas agregadas. |
| `app/Jobs`, `app/Notifications` | Entrega opcional genérica, revalidación, reserva temporal y reintentos sin texto en payload. |
| `app/Support` | Precio exacto en centavos, fechas UTC del dominio y acreditación común de 2FA. |
| `app/Http` | Coordinación de formularios, consultas, imágenes autorizadas y middleware de seguridad. |
| `app/Livewire` | Perfil, bandeja e historial con autorización en cada acción y render; cursores e intentos bloqueados. |
| `app/Providers` | Fortify y gates explícitos sin bypass global de administrador. |
| `app/Console/Commands` | Roles auditados y recuperación acotada de avisos pendientes. |
| `resources/views`, `resources/js`, `lang` | Interfaz en español y ayudas de selectores dependientes; el servidor sigue siendo la autoridad. |
| `database` | Nueve migraciones, fixtures y seeders de roles, categorías y ubicaciones nacionales; ningún usuario administrativo de fábrica. |
| `tests` | Contratos HTTP, binarios, integridad y dos procesos SQLite con datos aislados. |

## Datos actuales

`users` conserva correo único, nombre privado, hash de contraseña, estado, verificación y segundo factor cifrado. Un perfil opcional `seller_profiles` permite vender con la misma cuenta; su `user_id` es único. Roles y asignaciones son internos, separados de los perfiles. Los permisos se resuelven por configuración, sin privilegio global sobre recursos privados.

`categories`/`subcategories` y `departments`/`localities` contienen referencias deshabilitables sin borrar historial. Las ubicaciones representan municipios/TIOC, según [la instantánea nacional](../database/data/README.md), sin domicilio público.

`listings` conserva UUID público, propietario estable, disponibilidad, versión y revisión actual. `listing_revisions` guarda instantáneas inmutables; el precio es entero en centavos y la categoría/departamento se obtienen de subcategoría/municipio. Una clave compuesta impide enlazar la revisión de otra oferta.

`media_assets` conserva rutas privadas generadas por el servidor; `listing_images` ordena activos por revisión y la posición cero es portada. `review_requests` conserva cada envío; un índice parcial impide dos solicitudes pendientes por anuncio. `moderation_actions` registra responsable, estados y motivo; una corrección añade otra actuación. `audit_events` conserva referencias de cambios sensibles, sin copiar descripciones, fotos o secretos.

`conversations` es única por anuncio/comprador y conserva vendedor, título público inicial, actividad, primera respuesta y restricción vinculada a un caso. `conversation_participants` limita roles a comprador/vendedor distintos y relaciona el cursor con un mensaje de esa misma conversación. La aplicación inserta exactamente dos miembros atómicamente; restricciones únicas impiden un tercer rol o participante. `messages` exige remitente participante y clave UUID única por conversación/remitente; su cuerpo es inmutable y cifrado.

`user_blocks` conserva bloqueos dirigidos únicos. `reports` referencia un mensaje o una revisión específica de anuncio, con índice único parcial para casos abiertos por denunciante/objetivo, asignación y estado. `report_actions` acumula actuaciones. Detalles, notas y motivos privados usan casts cifrados; `audit_events` no copia esos textos. `message_alerts` es la salida persistida con referencias y destinatario, estado terminal, reserva y token; no contiene texto privado.

Sesiones, caché y trabajos usan tablas. Las claves foráneas restringen borrados implícitos. No hay eliminación o anonimización de cuentas. El [modelo completo de fase 2](fase-2/modelo-datos.md) conserva decisiones de diseño que pueden diferir de las tablas actuales; el contrato real de mensajería está en [su documentación](mensajeria.md).

## Flujos de acceso

Fortify normaliza correo, crea cuentas activas sin roles y gestiona verificación firmada y recuperación. El estado se vuelve a comprobar en cada petición web; una cuenta no operativa pierde su sesión y visibilidad pública. Restablecer contraseña rota el token de recordar acceso y revoca sesiones con driver de base de datos.

El área interna requiere cuenta activa, verificación, rol y desafío 2FA superado en la sesión actual. Activar o rotar el secreto no valida sesiones anteriores. `StaffSession` comparte esa comprobación entre middleware y fotos privadas de revisión. Los administradores tampoco pueden editar perfiles o anuncios ajenos ni decidir sobre sus propias ofertas.

## Flujos de publicación y consulta

El controlador autoriza y valida el transporte. `ImageProcessor` comprueba formato, tamaño, dimensiones y chunks de animación, y prepara objetos privados y derivados recodificados sin metadatos. `ListingWorkflow` bloquea cuenta vendedora → anuncio → solicitud, revalida estado, pertenencias, versión y cupos y confirma revisión, vínculos, solicitud y auditoría. Un fallo compensa los objetos nuevos sin referencias. SQLite usa transacciones IMMEDIATE y PostgreSQL bloqueos de fila; no se declaran equivalentes sus garantías sin probar ambas integraciones.

Editar una oferta publicada crea otra instantánea y la retira del catálogo en la misma transacción. Aprobar exige la solicitud pendiente y versión inspeccionada, comprobaciones humanas y motivo. Rechazar, retirar o admitir revisión conserva el historial. Pausar conserva cupo; vendido es terminal. Solo se borran borradores nunca enviados y sus imágenes sin referencias.

`CatalogQuery` y `Listing::visible()` filtran en SQL estado publicado, vendedor operativo y clasificación/ubicación habilitadas. Los filtros y orden se validan, las consultas se parametrizan y los comodines se escapan. La ficha y el perfil público reutilizan esa visibilidad. La ruta de fotos vuelve a comprobar revisión, anuncio, pertenencia y acceso en cada entrega; no expone originales ni utiliza caché pública.

Los instantes de anuncios, solicitudes y moderación son UTC y se presentan en Bolivia. La auditoría compartida de cuentas mantiene su convención anterior para evitar reinterpretar registros históricos sin migración.

## Contacto, evidencia y avisos

`MessagingWorkflow` valida texto y clave, bloquea ambas cuentas por ID ascendente → anuncio cuando corresponde → conversación y dependencias. Revalida pertenencia, operatividad, visibilidad para contacto nuevo, bloqueos, restricciones y ventanas móviles. Un reintento confirmado devuelve el mismo mensaje sin otro consumo. El primer mensaje, dos participantes y aviso se confirman en una transacción; las referencias compuestas impiden cruzar remitentes, anuncio y cursores. `MessagingTransaction` registra solo SQLSTATE ante fallo final, sin SQL privado.

Livewire reautoriza en cada render y acción. La página carga cincuenta entradas por cursor de ID, no offset. El sondeo visible reconoce el ID del DOM anterior y después presenta novedades. El cursor monotónico no acredita lectura humana. La bandeja consulta pertenencia en SQL y calcula pendientes sobre el cursor propio; el personal no tiene bypass.

`ReportWorkflow` recibe denuncias con objetivo derivado por servidor. Solo el revisor asignado, sin conflicto, permiso y desafío 2FA accede al único mensaje o revisión denunciados; audita antes de recuperar evidencia. Las imágenes tienen una ruta por caso con autorización repetida. Cerrar revoca ese acceso y exige restaurar antes una restricción temporal de contacto aplicada por el propio caso.

El dispatcher actúa después del commit y no mantiene el bloqueo mientras encola. `SendMessageAlert` usa un ID, reserva con token, revalida y descarta avisos leídos, antiguos o inelegibles; el envío se realiza fuera de la transacción. Un comando programado recupera fallos de encolado. El correo genérico está deshabilitado inicialmente; no hay dependencia de SMTP para confirmar mensajes. Ver [contratos, errores y reintentos](mensajeria.md).

## Operación, soporte y métricas

`AccountWorkflow` bloquea actor y destino por ID ascendente y revalida permiso y 2FA. Las publicaciones activas se bloquean ordenadas, se cancelan solicitudes y se retiran anuncios junto a la suspensión. Una actuación con clave única actor/intención y nota cifrada se confirma con la nueva versión de cuenta. La rehabilitación conserva retiradas. `excluded_from_pilot` solo clasifica medición. Ninguna medida habilita acceso a chats; casos propios o contra personal interno quedan fuera del formulario.

`report_evaluations` conserva primera prioridad, actor e instante por caso, sin reconstruir `reports` en SQLite. El cierre exige evaluación explícita. `support_tickets` conserva referencia, hash de credencial, textos cifrados, versión, asignación y estado; `support_entries` añade respuestas/notas inmutables. Los grants de sesión de soporte no son autenticación de cuenta. Los listados internos omiten contenido hasta asignación y cada lectura administrativa de ticket se audita.

`operational_states` contiene el registro único de admisión, bloqueado de forma compartida al enviar una solicitud o iniciar un chat nuevo. `IncidentWorkflow` modifica ese estado con versión y registra contexto anterior/posterior. `operational_incidents` y `operation_actions` conservan incidencias, medidas, motivos cifrados y responsables. No ejecutan comandos de infraestructura ni sustituyen una contención verificada.

`AttentionCalendar` calcula la segunda sesión por cierres estrictamente posteriores, en lunes–miércoles 19:00–21:00 Bolivia. `PilotMetrics` consulta referencias y tiempos, sin cuerpos; separa inventario actual, actividad del intervalo y cohortes maduras. Excluye cuentas de prueba y personal según clasificación al calcular. `metric_snapshots` conserva agregados y calendario sin identidades. Ver [ADR 0004](decisiones/0004-operacion-del-piloto.md) y [contratos](operacion-del-piloto.md).

## Infraestructura y pendientes de apertura

El correo local usa log y no hay SMTP externo configurado. El disco `listing_media` es privado, sin rutas temporales automáticas. Sus límites y configuración están en [operación](operacion.md). No hay pagos, pedidos o inventario transaccional.

La revisión semántica de fotos, datos privados, duplicados y productos excluidos es humana. La fase 6 implementa operación local; verificación de titularidad en soporte sensible, cierre de cuenta, conservación definitiva, excepciones y apertura siguen pendientes. La clave del entorno permite descifrar mensajes y debe incluirse en la recuperación segura; no hay cifrado de extremo a extremo. Ver [reglas implementadas](reglas-de-negocio.md), [desarrollo](desarrollo.md) y [entrega de fase 6](fase-6/README.md).
