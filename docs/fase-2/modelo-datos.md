# Fase 2: modelo de datos propuesto

Estado: diseño relacional completo previsto, no inventario exacto de tablas. Las fases 3 a 6 implementan cuentas, catálogo, anuncios, revisiones, imágenes, solicitudes, conversaciones, mensajes, bloqueos, reportes, avisos e infraestructura; ver [modelo actual](../arquitectura.md). La fase 6 añade soporte, cuentas, incidencias, admisión y métricas; nombres y detalles de este diseño pueden diferir del esquema real. PostgreSQL es la integración pendiente de ejecutar; SQLite está operativo. Los nombres técnicos siguen convenciones de Laravel y sus contratos se documentan en español.

## Relaciones principales

```mermaid
erDiagram
    users ||--o| seller_profiles : tiene
    users ||--o{ user_roles : recibe
    roles ||--o{ user_roles : asigna
    seller_profiles ||--o{ listings : publica
    categories ||--o{ subcategories : contiene
    departments ||--o{ localities : contiene
    listings ||--o{ listing_revisions : conserva
    subcategories ||--o{ listing_revisions : clasifica
    localities ||--o{ listing_revisions : ubica
    listing_revisions ||--o{ listing_images : muestra
    media_assets ||--o{ listing_images : vincula
    listing_revisions ||--o{ review_requests : somete
    listings ||--o{ conversations : origina
    conversations ||--|{ conversation_participants : limita
    users ||--o{ conversation_participants : participa
    conversations ||--o{ messages : contiene
    users ||--o{ user_blocks : inicia
    users ||--o{ reports : denuncia
    reports ||--o{ moderation_actions : registra
    pilot_runs ||--o{ attention_sessions : programa
```

Una conversación tiene exactamente dos participantes por la acción de negocio; la notación del diagrama expresa «uno o varios» y no sustituye esa restricción. Los objetivos de reportes, las decisiones sobre anuncios y la revisión actual se detallan a continuación, aunque no se dibujen todas las relaciones para mantener legibilidad.

## Diccionario de entidades

Los registros de dominio tienen identificador y fechas de creación/actualización cuando corresponda. Los identificadores públicos no deben revelar información privada; conocerlos no concede acceso. Los campos personales se exponen mediante listas explícitas, no serializando modelos completos.

| Entidad | Campos relevantes | Contrato y restricciones |
| --- | --- | --- |
| `users` | `display_name`, `email`, `email_verified_at`, `password`, `status` | Email normalizado único; contraseña tratada por autenticación estándar del framework; estados activo, suspendido y cierre solicitado. No guardar contraseñas en registros ni incluirlas en respuestas. |
| `seller_profiles` | `user_id`, `seller_type`, `public_name`, `bio`, `locality_id` | Un perfil por cuenta; particular o empresa. Datos públicos mínimos. No equivale a identidad certificada. |
| `roles`, `user_roles` | `code`, `user_id`, `role_id` | Roles y permisos administrativos asignados fuera del registro público; combinación usuario y rol única. La estrategia final de permisos puede incluir tablas adicionales sin cambiar este contrato. |
| `categories`, `subcategories` | `code`, `name`, `category_id`, `is_active`, `position` | Tres categorías y 24 subcategorías confirmadas. Código único y estable; deshabilitar no elimina historial. Cada subcategoría pertenece a una categoría. |
| `departments`, `localities` | `code`, `name`, `department_id`, `is_active` | Catálogo de Bolivia por validar antes de carga real. Una localidad pertenece a un departamento. Evitar depender solo de nombres ambiguos. |
| `listings` | `seller_id`, `status`, `current_revision_id`, `version`, `published_at`, `closed_at` | Propietario estable; estado de RP-10. La revisión actual debe pertenecer al anuncio. `version` ayuda a detectar decisiones o ediciones obsoletas. |
| `listing_revisions` | `listing_id`, `revision_number`, `created_by`, `title`, `description`, `subcategory_id`, `locality_id`, `price_minor`, `currency`, `condition`, `is_negotiable` | Revisiones inmutables. Campos incompletos pueden ser nulos en borradores; una solicitud exige validación completa. `currency` es BOB; precio positivo en centavos, sin punto flotante. Número de revisión único por anuncio. |
| `media_assets` | `owner_id`, `private_original_path`, `derived_path`, `mime`, `bytes`, `width`, `height`, `status` | Original privado; solo derivados validados y sin metadatos de ubicación pueden usarse públicamente. Estado pendiente, listo o rechazado. Conservar y limpiar originales según política definida antes de producción. |
| `listing_images` | `revision_id`, `media_asset_id`, `position` | Orden único por revisión; la primera es principal. Máximo ocho fotos listas por solicitud; el recurso pertenece al vendedor. Una revisión conserva sus vínculos aunque otra revisión cambie las fotos. |
| `review_requests` | `listing_id`, `revision_id`, `requested_by`, `status`, `submitted_at`, `first_decision_at`, `decided_by`, `reason_code`, `reason_text` | Una solicitud pendiente por anuncio. Estados pendiente, aprobada, rechazada, retirada por propietario o cancelada por moderación. La cuota cuenta todos los envíos de las últimas 24 horas, incluidos los retirados. |
| `conversations` | `listing_id`, `buyer_id`, `seller_id`, `listing_title_snapshot`, `started_at`, `last_message_at` | Única por anuncio e interesado; comprador distinto de vendedor. El vendedor debe coincidir con el propietario del anuncio. La instantánea mínima no se sustituye por contenido de una revisión retirada. |
| `conversation_participants` | `conversation_id`, `user_id`, `participant_role`, `last_read_message_id` | Dos participantes: interesado y vendedor. Únicos por conversación y cuenta y por conversación y función. El último mensaje leído debe pertenecer a esa conversación. |
| `messages` | `conversation_id`, `sender_id`, `body`, `client_message_id`, `sent_at` | Remitente participante; texto sin adjuntos. Clave de idempotencia única por conversación, remitente e identificador de envío para evitar duplicados al reintentar. El mensaje no se actualiza por una notificación fallida. |
| `user_blocks` | `blocker_id`, `blocked_id`, `created_at` | Par ordenado único, sin autobloqueo. Cualquiera de las dos direcciones impide nuevos contactos y envíos. Desbloquear elimina o desactiva esa relación sin borrar conversaciones. |
| `reports` | `reporter_id`, `listing_id?`, `reported_user_id?`, `message_id?`, `reason_code`, `details`, `evidence_snapshot`, `status`, `assigned_to`, `first_evaluated_at`, `resolved_at` | Exactamente un objetivo. Un mensaje solo puede reportarlo un participante autorizado. Evidencia mínima y privada. Evitar varios casos abiertos del mismo denunciante y objetivo; no divulgar su identidad al denunciado. |
| `moderation_actions` | `actor_id`, `report_id?`, `listing_id?`, `subject_user_id?`, `action`, `reason_code`, `reason_text`, `from_status`, `to_status`, `occurred_at` | Acción sobre un caso, anuncio o cuenta, con motivo y trazabilidad. Registrar correcciones como nuevas acciones, no reescribiendo el historial. |
| `audit_events` | `actor_id`, `action`, `resource_type`, `resource_id`, `case_id?`, `occurred_at`, `metadata` | Registrar acceso a evidencia y cambios sensibles, sin duplicar cuerpos de mensajes, contraseñas o datos innecesarios en metadatos. |
| `notifications` | `user_id`, `type`, `resource_id`, `read_at` | Notificar al destinatario autorizado; correos sin texto privado. Reintentos por cola después de confirmar la transacción. Puede utilizarse la estructura estándar de Laravel cuando se implemente. |
| `pilot_runs` | `starts_at`, `ends_at`, `timezone`, `weekly_minutes`, `targets_snapshot` | Intervalo de evaluación y objetivos versionados; presupuesto de 360 minutos semanales. La fecha real sigue pendiente. |
| `attention_sessions` | `pilot_run_id`, `starts_at`, `ends_at`, `scheduled_status`, `actual_attended_at?` | Sesiones de 120 minutos de lunes a miércoles, horario confirmado 19:00–21:00 Bolivia. El esquema real usa calendario configurable; esta tabla conserva el diseño previsto. Conservar programación original: faltar a una sesión no desplaza el vencimiento de un caso. |

Las colas, sesiones de autenticación, recuperación de contraseña y caché son infraestructura del framework, no nuevas entidades comerciales. No se modelan pedidos, carritos, pagos ni liquidaciones.

`seller_id` en anuncios y conversaciones identifica siempre `users.id`, no el identificador independiente del perfil. En anuncios puede referenciar la columna única `seller_profiles.user_id` para exigir que la cuenta tenga perfil de vendedor. La conversación debe validar el par anuncio y vendedor contra el anuncio correspondiente; una clave foránea compuesta sobre ese par evita asociar un vendedor distinto.

## Integridad y estados

Almacenar instantes en UTC y aplicar la zona del calendario al presentar y programar sesiones. No confundir dos sesiones de atención con 48 horas naturales. Guardar el primer mensaje y la primera respuesta del vendedor permite calcular cohortes sin leer texto privado en analítica.

El precio en centavos es entero; convertir una entrada decimal de BOB a centavos sin redondear valores con más de dos decimales. En borrador se permite precio nulo; al enviar es obligatorio y positivo. No guardar una categoría principal redundante en la revisión si se obtiene de su subcategoría; así se evita una combinación contradictoria.

Usar claves foráneas e índices únicos para pertenencia y unicidad. Para enlazar la revisión actual, se puede usar una clave compuesta que compruebe anuncio y revisión juntos, agregada tras crear ambas tablas. Los límites que dependen de varias filas —ocho imágenes, veinte anuncios, dos participantes— se comprueban transaccionalmente; un `CHECK` de una fila no debe describirse como si validara por sí solo toda una colección.

En mensajes, una referencia compuesta al participante `(conversation_id, user_id)` impide remitentes fuera del conjunto admitido. La creación del conjunto de dos participantes debe hacerse desde una única acción de dominio que toma vendedor e interesado de fuentes autorizadas. No aceptar participantes arbitrarios del navegador.

## Operaciones que requieren transacción

| Operación | Comprobaciones y escrituras atómicas |
| --- | --- |
| Enviar anuncio a revisión | Bloquear la fila de la cuenta para serializar sus cupos; comprobar estado, perfil, fotos y oferta; contar anuncios activos y solicitudes de 24 horas; crear revisión y solicitud; cambiar estado y registrar historial. Un anuncio ya activo no debe contarse dos veces al reenviarlo. |
| Aprobar o rechazar | Bloquear anuncio y solicitud; comprobar que siguen pendientes y apuntan a la revisión esperada; actualizar ambos y registrar primera decisión y motivo. No aprobar una versión diferente de la inspeccionada. |
| Pausar, vender o retirar | Revalidar propietario o permiso, estado y versión; cambiar visibilidad y registrar acción; invalidar caché pública y acceso a sus imágenes. No reabrir vendidos. |
| Iniciar conversación | Revalidar anuncio publicado, identidades y bloqueos; impedir contacto propio; crear o recuperar por clave única; insertar exactamente dos participantes y el primer mensaje. Si compite con una retirada, resolver con bloqueo y orden de operaciones definido. |
| Enviar mensaje o bloquear | Serializar la relación de las dos cuentas con un orden estable de bloqueo; revalidar suspensión y bloqueo; persistir una sola vez mediante clave de idempotencia. No permitir un envío que se confirme después de un bloqueo ya aplicado. |
| Suspender cuenta | Bloquear cuenta y anuncios afectados; retirar en revisión, publicados y pausados, cancelar solicitudes pendientes y registrar motivos; impedir nuevos envíos. Habilitar de nuevo la cuenta no republica anuncios. |

Definir un orden global de adquisición de bloqueos en la implementación para evitar interbloqueos. Emitir notificaciones solo después de confirmar la transacción. Los fallos de notificación no revierten mensajes o decisiones ya persistidos.

## Índices iniciales

- Anuncios por vendedor y estado; solicitudes por cuenta y fecha de envío; índice único parcial de solicitud pendiente por anuncio.
- Revisiones por anuncio y número, y por subcategoría/localidad/precio para apoyar las consultas medidas. El catálogo siempre filtra el estado del anuncio y su revisión actual.
- Conversaciones por participante y última actividad; mensajes por conversación y orden estable `(sent_at, id)`; claves únicas de conversación y reintento.
- Bloqueos en ambas direcciones; reportes por estado, prioridad y fecha; actuaciones por recurso y fecha; sesiones por piloto e inicio.

Comenzar con consultas SQL claras y paginación. Medir antes de incorporar motores de búsqueda externos; no asumir que un índice simple acelera cualquier búsqueda de texto parcial.

## Conservación y borrado

No usar borrado en cascada de cuentas o anuncios hacia conversaciones, reportes y auditoría. Los catálogos se deshabilitan, las cuentas solicitan cierre y las ofertas se retiran. El borrado físico de un borrador solo es posible si no tiene historial sujeto a conservación ni vínculos que lo impidan.

Para las imágenes, mantener objetos privados y entregar derivados mediante una ruta que compruebe la visibilidad actual del anuncio, o enlaces de vigencia limitada con la política de caché definida. No confiar en que retirar un enlace del HTML elimina un archivo público permanente. La retirada no puede borrar copias que un usuario ya haya descargado; la garantía se refiere a impedir nuevas entregas desde el servicio según su política.

Los plazos, la anonimización, el acceso de una cuenta suspendida y el tratamiento de documentos personales necesitan decisiones explícitas antes de implementar procesos definitivos. Este diseño no fija plazos legales ni conservación indefinida por defecto.
