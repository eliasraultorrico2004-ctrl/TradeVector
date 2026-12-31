# Fase 2: matriz de permisos

Estado: matriz funcional del producto, ampliada por fase 6 con `support.manage` y `operations.manage`. Cuentas, soporte, incidencias y métricas ya están implementados; catálogo y roles en interfaz siguen previstos. Evidencia de reportes exige caso abierto asignado, ausencia de conflicto, permiso y 2FA; no concede acceso general a conversaciones. Ver [permisos reales](../reglas-de-negocio.md) y [ADR 0004](../decisiones/0004-operacion-del-piloto.md). El prototipo solo ilustra restricciones y no es una barrera de seguridad.

## Matriz funcional

«Propio» significa que la cuenta autenticada es propietaria del recurso. «Participante» exige pertenencia comprobada a esa conversación. Un moderador o administrador que compra o vende actúa con esos permisos ordinarios, sin privilegios sobre sus interlocutores.

| Acción | Visitante | Cuenta verificada activa | Vendedor propietario | Moderación | Administración |
| --- | --- | --- | --- | --- | --- |
| Consultar catálogo y ficha publicados | Sí | Sí | Sí | Sí | Sí |
| Ver borrador o anuncio no público completo | No | No | Propio | Solo solicitud o caso autorizado | Igual que moderación, con permiso explícito |
| Crear o editar un anuncio | No | Con perfil de vendedor | Propio, según estado | No editar ofertas ajenas | No editar ofertas ajenas |
| Solicitar revisión, pausar o marcar vendido | No | No sobre recursos ajenos | Propio, según RP-08 a RP-10 | No en nombre del vendedor | No en nombre del vendedor |
| Aprobar, rechazar o retirar un anuncio | No | No | No por ser propietario | Sí, dentro del alcance asignado | Solo con permiso de moderación |
| Iniciar contacto | No | Sí, con anuncio publicado y sin bloqueo o suspensión | En anuncios ajenos | Como cuenta ordinaria | Como cuenta ordinaria |
| Leer o enviar mensajes | No | Solo participante, con restricciones de estado para enviar | Solo participante | Solo si participante; el rol no permite explorar chats | Mismo límite |
| Revisar un mensaje reportado | No | No | No por ser denunciado | Evidencia mínima del caso autorizado | Solo con permiso del caso |
| Bloquear o reportar | No | Sobre su relación o contenido accesible | Igual que cuenta ordinaria | Igual; no divulgar denunciante | Igual |
| Suspender o rehabilitar cuentas | No | No | No | Solo con permiso específico | Sí, con motivo y registro |
| Gestionar catálogo y roles | No | No | No | No por defecto | Permisos separados para catálogo y roles |
| Consultar métricas del piloto | No | No | Solo sus datos ordinarios | Solo si tiene permiso de métricas | Sí, sin texto privado innecesario |

## Reglas transversales

1. Identidad y verificación se resuelven en servidor; nunca confiar en propietario, remitente, rol o participante enviados por el navegador.
2. Filtrar los listados por permiso y volver a autorizar al consultar un recurso individual. No cargar todas las conversaciones y ocultarlas solo en la interfaz.
3. Una cuenta suspendida no publica ni envía mensajes. El alcance de su lectura y recuperación de acceso requiere el procedimiento de cuentas y privacidad pendiente; diseñar por defecto la suspensión como sesión privada sin acceso operativo hasta revisión.
4. Un bloqueo en cualquier dirección impide nuevos mensajes y nuevas conversaciones entre las dos cuentas. El historial ya accesible no se elimina por bloquear; su conservación sigue pendiente.
5. Un anuncio no publicado no admite nuevas conversaciones. Un tercero obtiene una respuesta de no disponibilidad sin descripción, imágenes ni datos de revisiones ocultas.
6. La retirada pública no impide consultar una evidencia autorizada; cada acceso administrativo a contenido reportado queda registrado y limitado al caso.
7. El frontend informa del estado, pero no decide cuotas, propiedad o autorización. Cambios de estado, envío de mensajes y moderación se revalidan dentro de la transacción correspondiente.
8. Evitar que errores y diferencias de respuesta permitan enumerar recursos privados. Usar respuesta de recurso no disponible para consultas ajenas; una denegación administrativa puede informar de falta de permiso sin incluir datos del recurso.

## Permisos concretos propuestos

Separar `listings.review`, `reports.review`, `accounts.suspend`, `catalog.manage`, `roles.manage` y `metrics.view`. Sus nombres son identificadores técnicos; sus responsabilidades se documentan en español. Ningún campo del formulario público concede estos permisos.

El propietario del proyecto podrá tener varios permisos administrativos, pero la aplicación mantendrá la separación para permitir colaboradores futuros sin reescribir controles.
