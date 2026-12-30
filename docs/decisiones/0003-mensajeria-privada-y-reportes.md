# ADR 0003: mensajería privada, bloqueos y evidencia mínima

Estado: implementada y verificada localmente en la fase 5 autorizada por el propietario. No declara abiertas la plataforma ni resueltas las condiciones legales de lanzamiento. Ver [contrato vigente](../mensajeria.md).

## Contrato de privacidad y contacto

Una conversación tiene exactamente dos participantes distintos y una combinación única anuncio/interesado. Solo las cuentas activas y verificadas que participan acceden a su historial; los roles internos no conceden acceso. La identidad vendedora procede del anuncio. Se conserva únicamente su título público inicial como contexto, sin recuperar versiones ocultas, fotos o datos privados al retirarse la oferta.

Los mensajes son texto inmutable de hasta 2.000 caracteres Unicode. Una clave UUID por envío impide duplicados ante reintentos; reutilizarla con otro texto produce conflicto. No se admiten adjuntos ni participantes elegidos por formulario. Los contactos nuevos requieren publicación vigente. Las conversaciones existentes continúan tras pausar, vender o retirar salvo bloqueo, cuenta no operativa o restricción motivada de contacto.

Un bloqueo dirigido en cualquiera de las dos direcciones impide nuevos contactos y mensajes entre ambas cuentas. Solo quien creó su bloqueo puede retirarlo; desbloquear no elimina el bloqueo contrario ni el historial.

## Orden transaccional

Bloquear cuentas implicadas en orden de ID ascendente, después anuncio cuando sea necesario, conversación y filas dependientes. Es compatible con la fase 4, que bloquea vendedor antes del anuncio. En PostgreSQL se usan bloqueos de fila y en SQLite transacciones IMMEDIATE. Una operación confirmada de bloqueo precede a cualquier envío posterior de esa pareja.

La aplicación comprueba propiedad en cada consulta y acción Livewire. Las referencias compuestas validan vendedor/anuncio, remitente/participante y cursor de lectura/mensaje de su conversación. Los cursores solo avanzan sobre mensajes del historial consultado y no retroceden.

En SQLite las referencias circulares se declaran durante la creación original, que admite destinos creados después: reconstruir tablas para añadirlas con Schema alteraba las restricciones CHECK. En PostgreSQL se añaden al final mediante ALTER nativo. Pruebas SQL directas y ciclos completos de migración verifican SQLite; PostgreSQL sigue pendiente de integración.

## Parámetros técnicos iniciales

Valores configurables para desarrollo del piloto: 20 contactos nuevos por ventana móvil de 24 horas, 20 mensajes por minuto por cuenta, 10 por minuto por conversación/remitente y 5 reportes por 24 horas. Son protecciones técnicas iniciales elegidas para implementar la fase, no cifras comerciales confirmadas ni capacidad de moderación garantizada. Se revisarán antes de abrir el piloto.

La interfaz consulta novedades cada diez segundos solo con el documento y la conversación visibles. Una consulta posterior reconoce únicamente los mensajes que ya se habían entregado a la interfaz, sin marcar un mensaje recién llegado durante esa petición como leído. El historial se pagina por ID con cursores, para evitar desplazamientos por nuevas entradas.

## Avisos y reintentos

El mensaje y un aviso pendiente sin texto se guardan en la misma transacción. La entrega en cola se solicita después del commit; una tarea recupera avisos pendientes si falla el encolado. El correo es opcional y está desactivado por defecto. Solo contiene un aviso genérico y acceso a la bandeja; nunca texto, nombre del interlocutor ni título de la oferta.

El worker revalida cuentas, bloqueos, restricciones, lectura y antigüedad antes de notificar. Una reserva temporal evita procesar simultáneamente el mismo aviso. Un fallo de SMTP no borra mensajes; una aceptación externa sin confirmación puede duplicar el correo al reintentar, por lo que no se promete entrega exactamente una vez ni revocación de correos ya en tránsito.

## Reportes: política técnica aplicada

Se admite denunciar un mensaje ajeno dentro de una conversación propia o un anuncio ajeno publicado. Un reporte abierto por persona y objetivo se reutiliza sin duplicar casos. El mensaje no se copia: es inmutable y se referencia por clave foránea. Para anuncios se referencia la revisión que estaba publicada al denunciar.

El personal con `reports.review` y segundo factor puede tomar un caso que no le involucre como denunciante o denunciado. Solo el revisor asignado a un caso abierto consulta su evidencia: el único mensaje denunciado o la única revisión de anuncio correspondiente. No obtiene el resto de la conversación ni datos del denunciante. Cada acceso a evidencia deja auditoría con identificadores, sin copiar texto privado a logs. Una resolución cierra el acceso operativo a esa evidencia. La restricción de contacto solo afecta a la conversación del caso y exige motivo; no equivale a suspender una cuenta.

No hay borrado ni anonimización automática, plazos de conservación inventados o acceso administrativo general. Antes del lanzamiento, el propietario debe revisar esta política técnica y resolver conservación, soporte y requisitos aplicables. La fase 6 ampliará gestión operativa de incidencias y cuentas.

Una restricción temporal permanece vinculada al caso asignado que la creó. Solo ese caso puede restaurarla y debe hacerlo antes de cerrarse; así no queda una prohibición sin procedimiento operativo para levantarla. No se incorporan suspensiones permanentes desde este flujo.

## Alternativas y consecuencias

Se eligió sondeo visible y salida persistida frente a WebSockets y entrega de correo dentro de la transacción, para operar el piloto sin infraestructura adicional y conservar el mensaje aunque falle el aviso. La consecuencia es una demora de consulta de hasta el siguiente sondeo y la necesidad de supervisar worker y scheduler si se habilita correo.

Se eligió evidencia individual asignada frente a exploración administrativa de chats. Limita exposición y conflictos de interés, pero el revisor no puede investigar conversaciones completas desde esta herramienta. Los detalles aportados por usuarios pueden incluir datos que ellos escriban; no hay anonimización semántica automática.

El cuerpo, detalles de reporte, notas y motivos privados se cifran con los casts estándar de Laravel; el servidor autorizado los descifra. No es cifrado de extremo a extremo. Frente a texto plano en base, mejora la protección del almacenamiento, pero hace imprescindible custodiar y restaurar APP_KEY; no debe regenerarse sobre datos existentes. La política definitiva de conservación y rotación sigue pendiente de preparación operativa.

## Fuentes

[Colas Laravel](https://laravel.com/php/docs/13.x/queues), [notificaciones Laravel](https://laravel.com/php/docs/13.x/notifications) y [actualización periódica Livewire](https://livewire.laravel.com/docs/4.x/wire-poll).
