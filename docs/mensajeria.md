# Contrato de mensajería, reportes y avisos

Estado: implementado en fase 5. Son formularios de sesión y componentes Livewire, no una API pública. La autorización siempre se repite en el servidor; UUID y campos bloqueados del componente no sustituyen pertenencia ni permisos. Ver [ADR 0003](decisiones/0003-mensajeria-privada-y-reportes.md).

## Entradas y acceso

Todas las rutas requieren cuenta activa, correo verificado y sesión autenticada. Las mutaciones requieren CSRF. Los actores y destinatarios se derivan de la sesión, el anuncio y los participantes, nunca de identificadores enviados como atributos de negocio.

| Operación | Ruta o acción | Contrato |
| --- | --- | --- |
| Preparar contacto | `GET /anuncios/{listing}/contactar` | Anuncio público ajeno; redirige al hilo si ya existe. No crea conversaciones vacías. |
| Iniciar conversación | `POST /anuncios/{listing}/contactar` | `body`, `client_message_id`; crea dos participantes, primer mensaje y aviso atómicamente. |
| Bandeja | `GET /cuenta/mensajes` | Solo conversaciones propias, veinte por página; contador de mensajes entrantes posteriores al cursor propio. |
| Historial | `GET /cuenta/mensajes/{conversation}` | Solo participante; cincuenta mensajes por página mediante cursor de ID. |
| Enviar en hilo | Livewire `sendMessage` | Texto editable y UUID bloqueado conservados hasta confirmar; la pertenencia y disponibilidad se vuelven a comprobar. |
| Reconocer consulta | Livewire `refreshMessages(lastVisibleId)` | Cursor de la misma conversación, avance monotónico y solo sobre el ID ya entregado al navegador. |
| Bloquear/desbloquear | Livewire `blockContact` / `unblockContact` | Solo cambia el bloqueo creado por la cuenta actual; no borra historial. |
| Seguimiento propio | `GET /cuenta/reportes` | Solo motivo, referencia y estado propios, sin notas internas. |
| Denunciar mensaje | `GET/POST /mensajes/{message}/reportar` | Mensaje ajeno de una conversación propia; UUID público de mensaje. |
| Denunciar anuncio | `GET/POST /anuncios/{listing}/reportar` | Anuncio ajeno publicado y revisión que se inspeccionó. |

`body` admite de 1 a 2.000 caracteres Unicode después de eliminar espacios externos. Se representa como texto escapado, sin interpretación HTML. No hay adjuntos: se rechazan archivos y el campo de adjunto. `client_message_id` es un UUID por intento lógico, único por conversación y remitente. Misma clave y texto devuelve la confirmación existente sin consumir otro cupo o generar avisos; otro texto con esa clave produce 409.

El primer contacto exige anuncio público, dos cuentas operativas y ausencia de bloqueo. La conversación anuncio/comprador se reutiliza. El historial conserva únicamente el título público inicial como contexto; no obtiene revisiones ocultas o fotografías nuevas. Los chats existentes pueden continuar tras pausa, venta o retirada, salvo cuenta no operativa, bloqueo o restricción del caso. El nombre público del perfil, si existe, sirve para presentar al interlocutor; de otro modo se muestra «Persona interesada» sin correo ni nombre privado de cuenta.

El sondeo se ejecuta cada diez segundos con documento y componente visibles, sin solapar peticiones. Incluye actualización manual y aviso de desconexión. Consultar novedades reconoce el último ID del DOM anterior: un mensaje llegado durante la petición se muestra sin reconocerse prematuramente. «Consultado» expresa avance del cursor, no prueba de lectura humana. Las páginas antiguas conservan su posición ante nuevas entradas.

## Respuestas y recuperación

| Resultado | Tratamiento |
| --- | --- |
| Éxito de formulario | Redirección al hilo o seguimiento; el mensaje está confirmado en base de datos. |
| Validación | Errores del formulario; con negociación JSON, 422. No vaciar texto o UUID del editor. |
| Sin sesión/verificación | Redirección al flujo de acceso o verificación. |
| Recurso ajeno/no visible | 404, incluso para administradores ajenos al chat. |
| Permiso insuficiente o cuenta no operativa al iniciar contacto | 403; no se divulga evidencia privada. |
| Contacto bloqueado o restringido | Error de formulario (422 con JSON); no revela quién bloqueó ni motivos privados. |
| Clave reutilizada con otro texto o estado incompatible | 409; volver a consultar el estado antes de cambiar el intento. |
| Cuota de dominio agotada | Error de formulario (422 con JSON), con primer instante de reintento en hora de Bolivia. |
| Límite HTTP de peticiones | 429 del middleware; es independiente de las cuotas de mensajes/contactos/reportes. |
| Error final de persistencia | 503 genérico; no registrar SQL con texto privado. Conservar el intento y reintentar con la misma clave. |

Límites iniciales configurables en `config/tradevector.php`: veinte contactos nuevos por 24 horas, veinte mensajes/minuto por cuenta, diez por conversación/remitente y cinco reportes por 24 horas. Son decisiones técnicas provisionales. Se cuentan filas confirmadas bajo bloqueo transaccional de cuentas; el transporte añade límites por petición y no sustituye las cuotas del dominio.

## Reportes y evidencia

Entrada de reporte: `reason_code` del enum `ReportReason` y `details` entre 10 y 1.000 caracteres. Para anuncios también `listing_revision_id`: si cambió la publicación inspeccionada, responde 409. Un caso abierto por denunciante/objetivo se reutiliza; cerrar permite una denuncia posterior, sujeta al cupo. No se admiten denuncias de contenido propio ni mensajes ajenos a las conversaciones del denunciante.

`GET /administracion/reportes` exige permiso `reports.review` y desafío 2FA vigente. La cola presenta metadatos sin detalles ni mensajes y excluye casos que involucren al revisor. `POST /administracion/reportes/{report}/tomar` asigna explícitamente un caso nuevo; no permite tomar uno asignado a otro. `GET /administracion/reportes/{report}` devuelve evidencia solo al revisor asignado de un caso abierto. También cada fotografía de evidencia revalida caso, revisión y permisos.

La evidencia de mensaje contiene solo el mensaje denunciado y la explicación aportada; no el resto del chat ni datos de cuenta del denunciante. La de anuncio corresponde a su revisión denunciada. Cada acceso deja auditoría con identificadores. La aplicación no puede impedir que un usuario escriba datos propios dentro de una explicación: evitar incluir información personal innecesaria al reportar.

`POST /administracion/reportes/{report}` recibe `action` y `note` de 10 a 1.000 caracteres:

| Acción | Efecto |
| --- | --- |
| `restrict` | Impide contacto en la conversación del mensaje denunciado, conserva el caso asignado y exige motivo. |
| `restore` | Retira únicamente la restricción vinculada a ese mismo caso; no retira bloqueos entre usuarios. |
| `resolve` / `dismiss` | Cierra como resuelto/desestimado y revoca acceso operativo a la evidencia. Exige restaurar antes una restricción propia activa. |

Estados: `new → assigned → resolved/dismissed`. Las actuaciones son acumulativas. Restringir no suspende cuentas ni retira anuncios; esas funciones corresponden a la operación posterior. No existe exploración administrativa de chats.

## Avisos y cola

`message_alerts` se inserta junto al mensaje, con referencias y destinatario, sin texto privado. `MessageAlertDispatcher` encola después del commit; su fallo no convierte un mensaje confirmado en error de envío. El comando `app:dispatch-message-alerts --limit=100` recupera pendientes y está programado cada minuto; requiere scheduler en ejecución. Ver [operación](operacion.md).

`MESSAGE_EMAIL_NOTICES=false` desactiva el correo por defecto sin afectar bandeja o mensajes. Habilitarlo exige transporte probado, worker y scheduler. La notificación contiene solo asunto genérico, aviso y enlace a la bandeja: no incluye texto, título de anuncio ni nombre del interlocutor. El payload del job solo contiene el ID del aviso.

Antes de enviar se revalidan ambos participantes, estados, bloqueo, restricción, cursor y antigüedad máxima de 24 horas. Un aviso inelegible se suprime. La reserva dura 120 segundos y usa token para evitar procesamientos simultáneos; una reserva vencida puede recuperarse. El job permite tres intentos con esperas de 10, 60 y 300 segundos y timeout de 30 segundos. El envío externo ocurre fuera de la transacción; una aceptación SMTP sin confirmación puede duplicar el aviso genérico al reintentar. No hay garantía de entrega externa exactamente una vez ni revocación de correo en tránsito.

## Cifrado, conservación y límites

Los casts `encrypted` de Laravel cifran cuerpo del mensaje, detalles de denuncia, nota de actuación y razón de restricción. Es cifrado en almacenamiento con la clave del entorno: el servidor autorizado puede descifrar; no es cifrado de extremo a extremo. No se implementan algoritmos propios. Las listas públicas, serialización general y logs no deben copiar esos textos. No conectar analítica que capture el contenido del chat.

Respaldar y custodiar `APP_KEY` junto al procedimiento de recuperación de base y archivos privados. Regenerarla sobre datos existentes impide descifrar mensajes y otros secretos; la rotación requiere un procedimiento probado con claves anteriores y nueva escritura. No se implementa una política automática de borrado o anonimización: conservación, revisión de privacidad, soporte y condiciones de apertura siguen pendientes. La implementación local no acredita SMTP, PostgreSQL o despliegue remoto.
