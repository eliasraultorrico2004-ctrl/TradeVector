# Operación del piloto: procedimientos y contratos

Estado: herramientas locales implementadas en fase 6; el piloto todavía no está abierto. Horario confirmado: lunes a miércoles, 19:00–21:00 en Bolivia. Este procedimiento no fija plazos legales ni garantiza respuesta inmediata.

## Sesión de atención

1. Acceder con cuenta activa, verificada y desafío 2FA. Comprobar incidencias críticas y pausas de admisión en **Área interna → Operar piloto**.
2. Priorizar incidencias y reportes graves conocidos. Tomar casos ajenos, inspeccionar solo evidencia autorizada y registrar primera evaluación con prioridad y siguiente actuación. La asignación sola no satisface OP-06.
3. Tramitar publicaciones por antigüedad y solicitudes de soporte. No sustituir una inspección por marcar controles ni modificar anuncios de usuarios para aprobarlos.
4. Ante sobrecarga, detener captación y, si procede, pausar admisión con motivo. No rebajar reglas ni cambiar cupos silenciosamente. Las dos pausas son independientes; no cierran chats existentes ni retiran el catálogo.
5. Revisar métricas y guardar una captura para el informe semanal, separando volumen actual, actividad del intervalo y cohortes maduras. Registrar entrevistas fuera de conversaciones privadas, con el procedimiento consentido pendiente.
6. Al cerrar el miércoles, registrar cola, medidas, incidencias y responsables. Una crítica conocida sin contener bloquea ampliar el piloto. De jueves a domingo no hay cobertura humana programada.

## Cuentas y revisión de medidas

En **Gestionar cuentas**, buscar por correo exacto mediante POST o seleccionar una referencia interna. No hay listado de correos ni exploración de chats. Elegir suspensión, rehabilitación o clasificación de prueba, escribir motivo de 10–1.000 caracteres y enviar sobre la versión inspeccionada.

Suspender aplica cuenta y retiradas/cancelaciones dentro de una transacción; un fallo revierte todo. Conserva borradores, vendidos, mensajes y evidencias. Rota recordar acceso y elimina sesiones del controlador database configurado; las comprobaciones de estado siguen impidiendo sesiones en curso. Rehabilitar solo admite suspendida → activa, sin resolver cierre solicitado ni republicar. Cada anuncio retirado requiere admitir revisión y posterior decisión conforme RP-10 y cupos.

El motivo privado se cifra en `account_actions`. Cada anuncio recibe una explicación genérica de suspensión para evitar copiar denunciantes o evidencia a la vista del vendedor. Corregir añade una actuación. No actuar sobre uno mismo o personal interno: revocar primero el rol mediante la consola autorizada y disponer de otro operador, sin desbloqueos automáticos.

Desde un reporte, el destino se deriva del denunciado; exige permiso `accounts.suspend`, 2FA y caso abierto asignado sin conflicto. No cierra automáticamente el reporte. Tomar, evaluar, contener contacto, suspender y resolver son actuaciones distintas. Una restricción propia de conversación debe restaurarse antes de cerrar su caso.

El usuario puede consultar estado y motivos de sus publicaciones desde **Mis anuncios** al estar habilitado. Con cuenta suspendida, el acceso privado permanece bloqueado y la página de denegación remite a soporte público. No se envía una notificación externa automática de cada medida.

## Soporte y códigos de seguimiento

`GET /soporte` prepara una intención de formulario y secreto aleatorio en sesión, con máximo cinco borradores. `POST /soporte` recibe `client_key`, `category` (`account`, `appeal`, `technical`, `other`), asunto de 10–100 y cuerpo de 20–2.000 caracteres; no admite archivos. Cinco solicitudes por hora/IP es una protección técnica inicial. Repetir el formulario exacto confirma el mismo ticket; cambiar intención con la misma clave produce 409.

La confirmación entrega referencia UUID y código aleatorio de 48 caracteres. La base solo conserva SHA-256 del código; textos de asunto, consulta y entradas se cifran con Laravel. La sesión concede acceso a un máximo de veinte referencias; cerrar sesión lo pierde. El código no figura en URL, emails, logs o old input; el usuario debe guardarlo. La confirmación del mismo formulario puede mostrarlo de nuevo a su sesión original.

`POST /soporte/acceder` recibe `reference` y `access_code`; respuesta inválida genérica, diez intentos/minuto/IP. Al acertar regenera la sesión y concede acceso. `GET /soporte/consultas/{ticket}` exige esa concesión; referencia sola responde 404, incluso a un administrador. Este canal no depende de SMTP, no recupera códigos automáticamente y no inicia sesión en la cuenta del marketplace.

El portador puede leer entradas públicas y añadir `body` de 10–2.000 caracteres, UUID `client_key` y versión por POST. No elige actor, visibilidad o estado. Reintento exacto se confirma; texto distinto con la misma clave o versión antigua produce 409. Ticket cerrado requiere nueva consulta o reapertura explícita del agente. No se ofrece edición o borrado directo.

En **Atender soporte**, `support.manage` y 2FA permiten ver metadatos y tomar un expediente sin desplazar a otro agente. Solo el asignado lee su contenido, con auditoría. Acciones: `reply` pública → esperando respuesta, `note` interna sin cambio de estado, `resolve` cierre con respuesta pública y `reopen` reapertura explicada. El solicitante solo ve respuestas públicas, sin identidad de agente o notas. El código acredita posesión del ticket, no identidad; no rehabilitar cuentas o revelar datos sensibles por esa credencial. La verificación humana y recuperación excepcional requieren preparación antes del piloto.

## Incidencias y pausas

`operations.manage` y 2FA protegen `/administracion/operacion`. Abrir incidencia exige intención UUID, título interno de 10–100, gravedad baja/normal/alta/crítica y nota de 10–2.000 caracteres. Un reintento exacto no duplica apertura. Estados: abierta → contenida → resuelta; resuelta → abierta al reabrir. Cada transición exige versión y motivo; resolver sin contener responde 409. El operador debe verificar el efecto que declara; el panel no ejecuta correcciones de servidor.

La admisión se cambia con versión, dos booleanos explícitos y motivo de 10–1.000 caracteres. Se registra contexto anterior/posterior y responsable. Las solicitudes de publicación, incluso recuperación de retirados, y contactos nuevos consultan el estado bajo bloqueo compartido dentro de su transacción. La actualización administrativa espera a las operaciones que ya lo comprobaron. Un reintento de contacto ya confirmado devuelve el resultado, aunque se haya pausado después. No se altera registro de usuarios, búsqueda, mensajes existentes o permisos.

Incidencias, notas y razones están cifradas; auditoría compartida usa referencias sin texto. El historial conserva quién declaró apertura, contención o resolución. Una crítica abierta es señal para detener ampliación, no una garantía de detección o contención automática. Ante una exposición de datos, detener el servicio o aislar infraestructura puede ser necesario fuera de estos controles; documentar el procedimiento concreto antes de abrir.

## Medición e informes

`metrics.view` y 2FA protegen `/administracion/metricas`. `from` y `to` son fechas locales, ambas incluidas, sin futuro y con máximo 366 días. Se transforman a UTC desde inicio del primer día hasta inicio del siguiente al último, exclusivo; el corte nunca supera el instante actual. El intervalo inicial de 42 días es exploratorio y no fija T0.

- Inventario OP-01/02: anuncios visibles actuales y vendedores distintos, con desglose por categoría. No se reconstruye inventario de una fecha pasada a partir del estado actual.
- Contacto OP-03: conversación persistida una vez por anuncio/comprador e interesados distintos dentro del intervalo. Ambos participantes deben ser elegibles.
- Respuesta OP-04: solo conversaciones iniciadas al menos 48 horas antes del corte entran al denominador. La primera respuesta hasta exactamente 48 horas satisface el plazo; las demás maduras no. Las jóvenes se muestran aparte. Menos de diez maduras es evidencia insuficiente.
- Revisión OP-05: solicitudes recibidas dentro del intervalo; retiradas por propietario se excluyen y se cuentan aparte. Primera aprobación/rechazo observada hasta el cierre de la segunda sesión cumple. Cancelar por suspensión no equivale a aprobar o rechazar y no mejora el indicador.
- Reportes OP-06: primera evaluación explícita con prioridad/actor; asignar o confirmar recepción no cuenta. Un caso vencido sin evaluación incumple. Se muestran también los no resueltos del intervalo.
- Cada porcentaje presenta numerador/denominador, no maduros y esperas naturales. Cero casos se expresa como «sin casos», no 100 %. La media solo representa actuaciones observadas; el pendiente más antiguo se muestra aparte para no ocultarlo.
- Incidencias críticas abiertas e inventario son actuales al generar. El volumen anónimo de soporte no demuestra usuarios reales únicos ni admite exclusión automática por cuenta.

Se excluyen cuentas marcadas `excluded_from_pilot` y cuentas con roles internos, en ambos lados de conversación o reporte. La clasificación y estados se consultan al generar: recalcular posteriormente puede cambiar el resultado; no hay historial completo de todas las clasificaciones. El contenido del mensaje no se carga para calcular. No se cuentan ventas verificadas, ingresos o entrevistas que no están registradas.

Guardar una captura recalcula en servidor e ignora cifras del navegador. `metric_snapshots` conserva agregados, instantes, método y calendario para el informe semanal; no guarda identidades, correos, cuerpos o consultas privadas. Una captura previa no se reescribe. Los objetivos siguen siendo planificación, no demanda o capacidad demostradas.

## Errores, despliegue y límites

Formularios usan sesión y CSRF; no hay API pública nueva. Validación redirige con errores o devuelve 422 al negociar JSON; pertenencia insuficiente responde 404, permisos insuficientes 403, versión/estado incompatible 409 y límites HTTP 429. Fallo final de persistencia responde 503 sin SQL o motivos privados en excepción. Conservar el intento lógico y revisar estado antes de reintentar.

La migración añade ocho tablas y dos campos de usuario, sin reinterpretar fechas históricas o borrar datos. La evaluación separada evita reconstruir `reports` en SQLite y perder CHECK. Las reversiones destruyen el nuevo historial: solo se han comprobado con datos de prueba. Conservar `.env`, APP_KEY, base y archivos privados; no regenerar clave sobre datos cifrados. Ver [infraestructura y recuperación](operacion.md).

Antes de abrir siguen pendientes T0, excepciones y ausencias, titularidad en soporte sensible, políticas definitivas de privacidad/conservación, alertas externas, restauración y validaciones remotas. El horario no implica que exista alguien trabajando fuera de las sesiones confirmadas ni una tarea automática de guardia.
