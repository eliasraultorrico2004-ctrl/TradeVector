# ADR 0004: operación, soporte y medición del piloto

Estado: implementada y verificada localmente en la fase 6 autorizada por el propietario. El horario de atención confirmado es lunes a miércoles, 19:00–21:00, en Bolivia. No fija fechas de apertura ni ofrece guardia fuera de esas sesiones. Ver [contrato y manual vigentes](../operacion-del-piloto.md).

## Alcance y alternativas

Se mantienen revisión de anuncios y evidencia mínima de fase 5. Se añaden suspensión/rehabilitación auditadas, triaje explícito de reportes, soporte web, incidencias, pausas reversibles de admisión y métricas agregadas. Catálogo administrativo y roles en interfaz no forman parte de este cambio; los roles conservan su consola explícita. Se evita introducir pagos, servicios externos y una plataforma de tickets de terceros para el piloto pequeño.

Suspender aplica RP-12 en una sola transacción: cuentas por ID ascendente, anuncios por ID y solicitudes. Cambia a retirados los pendientes/publicados/pausados, cancela solicitudes pendientes, rota recordar acceso y elimina sesiones persistidas. Conserva mensajes, evidencias y borradores. Rehabilitar no republica. Se excluyen medidas contra uno mismo o personal interno: para un miembro del equipo se requiere primero el procedimiento autorizado de revocación de rol en consola. Las versiones evitan aplicar formularios antiguos; una clave por actuación permite reintentos exactos sin duplicarla.

Una medida desde reporte exige también el caso abierto asignado y sujeto correcto. No muestra identidad del denunciante ni abre el chat. La primera evaluación requiere prioridad y nota explícitas; tomar un caso no equivale a evaluarlo.

## Soporte sin debilitar acceso a cuentas

El soporte público admite consultas y solicitudes de revisión incluso sin sesión operativa. En vez de permitir iniciar sesión a cuentas suspendidas o depender de SMTP aún no configurado, usa referencia UUID y código aleatorio secreto. El código se almacena solo como SHA-256, se introduce por POST y no aparece en URL, logs o correo; la sesión de creación conserva acceso. El usuario debe guardar el código, que es una credencial de lectura y respuesta del ticket. No prueba identidad ni autoriza rehabilitar una cuenta por sí solo. No se recogen correos, documentos o adjuntos como requisito; una explicación podría contener datos aportados voluntariamente.

El personal con `support.manage`, 2FA y asignación explícita accede al ticket; las notas internas no se entregan a su portador. Respuestas públicas y notas son cifradas. La pérdida de sesión y código no tiene recuperación automática; requiere definir verificación humana, sin revelar tickets mediante referencias adivinadas. Límites HTTP y tamaño son protecciones iniciales, revisables antes del piloto.

## Operación y plazos

`operations.manage` controla registro de incidencias y dos pausas independientes: admisión de solicitudes de publicación y contactos nuevos. Mensajes e historiales existentes siguen sus reglas. Cada cambio lleva motivo y versión; una pausa no promete contención de todo tipo de incidente. Incidencia crítica abierta bloquea la recomendación de ampliar el piloto. Contener y resolver exigen explicación, conservando historial.

La primera sesión es aquella cuyo cierre sea estrictamente posterior a la recepción; el vencimiento llega al cierre de la siguiente sesión. Se conserva el horario confirmado aunque una sesión no se atienda; no se desplazan plazos para mejorar resultados. No se inventan excepciones o festivos. El calendario de excepciones sigue pendiente.

## Métricas y límites

Se cuentan volúmenes y cohortes maduras, numerador, denominador, esperas naturales y pendientes sin copiar textos privados. Una respuesta del vendedor dentro de 48 horas se evalúa solo al madurar la conversación. Solicitudes retiradas se separan; reportes requieren primera evaluación explícita, no asignación. Con cero casos se indica «sin casos», y con menos de diez conversaciones maduras, evidencia insuficiente.

Cuentas marcadas de prueba y personal interno se excluyen, incluyendo ambos participantes de conversación y actores del reporte. La clasificación se aplica al consultar; un cambio posterior puede modificar una recalculación. Se pueden guardar capturas agregadas con versión de cálculo y calendario para el informe semanal. El inventario es actual al consultar; no se reconstruye un catálogo histórico inexistente ni se presentan conversaciones o vendidos como ventas verificadas. T0, entrevistas y demanda no quedan validados por implementar el panel.

Los datos sensibles se cifran con Laravel y la clave del entorno; no es cifrado de extremo a extremo. No se implementa borrado, retención legal o anonimización definitiva. La elección técnica requiere revisar privacidad, conservación, soporte y recuperación antes de abrir el piloto.
