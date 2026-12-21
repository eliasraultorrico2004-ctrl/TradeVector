# Arquitectura prevista de TradeVector

Estado: diseño de la fase 2. Existe un prototipo estático; la aplicación Laravel, sus servicios y la base de datos todavía no se han implementado.

## Organización propuesta

Una sola aplicación Laravel con responsabilidades separadas por dominio. La elección del frontend de producción y las versiones concretas se validarán al preparar la fase 3. El prototipo HTML no determina la arquitectura definitiva del frontend.

| Área | Responsabilidad | Límites |
| --- | --- | --- |
| Cuentas | Autenticación, verificación, perfiles, estado y permisos | No publicar documentos ni conceder roles desde el formulario público. |
| Catálogo | Categorías, subcategorías, ubicaciones y consultas públicas | Mostrar solo ofertas publicadas y datos públicos permitidos. |
| Anuncios | Borradores, revisiones, fotos, cupos y transiciones | No procesar pagos ni transformar una declaración de vendido en venta verificada. |
| Conversaciones | Participantes, texto, reintentos, lectura y bloqueos | No exponer bandejas ajenas a administradores. |
| Moderación | Solicitudes, reportes, evidencia mínima y decisiones | Separar permisos y registrar motivos y accesos sensibles. |
| Operación | Notificaciones, auditoría, calendario y métricas | Sin texto privado en correos o analítica; métricas por cohortes y calendario real. |

## Recorrido de una acción

Solicitud → autenticación y estado de cuenta → policy o gate → validación de entrada → acción de negocio → transacción y comprobación de concurrencia → respuesta → notificaciones en cola tras confirmar la transacción.

Los controladores coordinan; las acciones de dominio aplican reglas de publicación y mensajería; las consultas limitan desde el origen los datos accesibles. La interfaz nunca determina el vendedor, el remitente o los permisos confiables.

## Documentación de detalle

- [Modelo relacional e integridad](fase-2/modelo-datos.md).
- [Permisos por acción y contexto](fase-2/permisos.md).
- [Experiencia y estados](fase-2/experiencia-usuario.md).
- [Decisiones de diseño y límites pendientes](fase-2/decisiones-diseno.md).
- [Reglas de publicación confirmadas](fase-1/reglas-publicacion.md).

Las migraciones, índices concretos, configuración de colas, almacenamiento, proveedores y despliegue se documentarán al existir su implementación. No hay servicios externos contratados por este diseño.
