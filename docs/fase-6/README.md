# Fase 6: operación y administración

Estado: implementada y verificada localmente. No abre el piloto ni acredita despliegue, SMTP, PostgreSQL o restauración remota. La base principal recibió una migración aditiva, con copia local previa; las comprobaciones de operación utilizaron base, archivos y cuentas ficticias separados.

## Funcionalidades

- Gestión de cuentas con permiso y 2FA: suspensión, rehabilitación y exclusión/inclusión motivada de cuentas de prueba en métricas.
- Suspensión atómica según RP-12: retira anuncios en revisión, publicados y pausados, cancela solicitudes pendientes, conserva evidencia e historial y revoca sesiones persistidas y recordar acceso. Rehabilitar no republica.
- Versiones y claves por actuación para impedir formularios antiguos y reintentos duplicados. No se aplican medidas propias ni sobre personal interno desde esta interfaz.
- Medida sobre la cuenta denunciada desde un caso abierto asignado, con permiso adicional y sin divulgar denunciante o conversación completa.
- Primera evaluación explícita de reportes con prioridad, responsable y fecha inmutable; tomar un caso no cuenta como evaluación. Cerrar exige evaluación y retirar antes una restricción propia de contacto.
- Soporte público por referencia y código privado, independiente de acceso a la cuenta; utilizable también al estar suspendido. Seguimiento y respuestas en la web, sin adjuntos ni dependencia de correo.
- Atención de soporte con asignación, respuestas públicas y notas internas separadas; motivos y contenidos sensibles cifrados en almacenamiento.
- Registro interno de incidencias y transiciones abierta → contenida → resuelta, con reapertura e historial. Una crítica abierta impide recomendar ampliar el piloto.
- Pausas reversibles e independientes de solicitudes de publicación y contactos nuevos. Borradores, catálogo existente y chats mantienen sus reglas; no se cambian cupos confirmados.
- Métricas por intervalo, cohortes maduras, numeradores, denominadores, esperas naturales y capturas agregadas para el informe semanal. Sin texto privado, correos o ventas verificadas.

## Horario confirmado

El propietario confirmó atención de **lunes a miércoles, de 19:00 a 21:00, America/La_Paz**: seis horas semanales. De jueves a domingo no hay atención humana programada ni suplente. Las fechas de apertura y excepciones no se inventan.

OP-05/OP-06 vencen al cierre de la segunda sesión cuyo cierre sea posterior a recepción. Un jueves vence el martes siguiente a las 21:00; durante el miércoles vence el lunes siguiente a las 21:00; exactamente al cierre del miércoles vence el martes. OP-04 mantiene 48 horas naturales del vendedor.

## Uso local

Desde una instalación anterior, conservando datos, `.env` y `APP_KEY`:

```powershell
.\scripts\php.ps1 artisan migrate --seed
.\scripts\npm.ps1 run build
.\scripts\php.ps1 artisan serve --host=127.0.0.1 --port=8000 --no-reload
```

Soporte está en `/soporte`. El código de un ticket es una credencial: guardarlo junto a su referencia y no compartirlo. No se incluye en enlaces, emails o logs. Sin sesión ni código no hay recuperación automática.

El operador registra/verifica una cuenta real bajo su control y asigna el rol mediante el procedimiento de [operación](../operacion.md). Debe configurar 2FA y superar un nuevo desafío para **Área interna**. No se incorporan cuentas administrativas predeterminadas ni datos ficticios mediante seeders. Moderación atiende anuncios, reportes y soporte; administración dispone además de cuentas, operación y métricas. Catálogo administrativo y roles en interfaz continúan fuera de esta entrega.

## Verificación

- 155 pruebas de Laravel, 748 aserciones, y 14 pruebas del prototipo; Composer validate, Pint y compilación Vite correctos.
- Pruebas de retirada coordinada, revocación, rehabilitación, replay, permisos/2FA, rollback ante fallo de actuación, triaje, soporte privado, notas, recuperación, límites, XSS y cifrado.
- Calendario con cierre exacto, cohortes maduras, retiradas excluidas, cero casos, intervalos y captura calculada por servidor.
- Una prueba nueva con dos procesos ejecuta la suspensión real dentro de una transacción mantenida mientras otro proceso intenta enviar: el envío espera y se rechaza después del commit. Las cuatro pruebas concurrentes de mensajería y la de publicación usan SQLite; no acreditan PostgreSQL.
- Migraciones y reversiones de prueba completas. Se conserva el CHECK del objetivo exclusivo en reportes usando una tabla de evaluación separada; la base principal no se revirtió.
- Navegador con base ficticia aislada: alta de ticket, asignación con 2FA, nota interna, respuesta pública, suspensión y rehabilitación de vendedor, catálogo vacío sin republicación, pausa de admisión, incidencia y contención, métricas y captura. Tras cerrar sesión, la referencia sola no abre el ticket; referencia y código sí, sin entregar notas internas. A 320 píxeles no hubo desbordamiento y la consola no mostró errores.

## Límites y continuidad

El código de soporte acredita posesión del ticket, **no titularidad de una cuenta**. La revisión de identidad para casos sensibles necesita un procedimiento humano antes del piloto; no rehabilitar por una afirmación escrita, correo declarado o referencia de ticket. No se recogen documentos para resolver ese pendiente automáticamente.

Las pausas solo limitan admisión; una brecha o pérdida de datos puede exigir medidas técnicas adicionales fuera del panel. No hay alertas externas de incidencias, guardia ni automatización de decisiones humanas. No hay borrado, anonimización, política definitiva de conservación o recuperación automática de códigos.

El inventario es actual al consultar. Las exclusiones de pruebas y personal se aplican según la clasificación actual; una captura conserva los agregados guardados. Soporte anónimo se cuenta como volumen del canal, sin poder demostrar cuántas personas reales lo originaron. No se implementan entrevistas, detección completa de duplicados, búsquedas sin resultados o un embudo de analítica de navegación.

La fase 7 deberá comprobar integración PostgreSQL, CI remoto, SMTP, restauración, rendimiento y preparación de lanzamiento; proveedores, condiciones de privacidad y fechas siguen pendientes.

## Referencias

[Manual y contratos de operación](../operacion-del-piloto.md), [ADR 0004](../decisiones/0004-operacion-del-piloto.md), [arquitectura](../arquitectura.md), [reglas](../reglas-de-negocio.md), [desarrollo](../desarrollo.md) y [procedimientos de infraestructura](../operacion.md).
