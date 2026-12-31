# Fase 5: mensajería interna y confianza

Registro histórico de la fase 5: implementación local con pruebas automatizadas. Las cifras y pendientes siguientes describen esa entrega. La [fase 6](../fase-6/README.md) añade cuentas, soporte, triaje, operación y métricas; el [README actual](../../README.md) recoge el estado acumulado. No hay despliegue remoto, SMTP verificado o apertura del piloto.

## Funcionalidades

- Contacto desde la ficha pública, con una conversación por anuncio/comprador y exactamente dos participantes. El comprador no necesita perfil de vendedor.
- Bandeja privada, pendientes de consulta, historial paginado por cursor y envío de texto de hasta 2.000 caracteres Unicode.
- Consulta periódica cada diez segundos solo con documento y componente visibles; actualización manual y aviso de desconexión.
- Clave UUID por envío, conservada ante fallos: reintentar no duplica mensajes ni avisos. Reutilizarla con otro texto responde 409.
- Texto de mensajes, detalles de reportes, notas internas y razones de restricción cifrados mediante los casts estándar de Laravel. No se implementan algoritmos propios.
- Cuentas activas y verificadas, pertenencia y bloqueos comprobados en cada petición y dentro de las transacciones de escritura. Ningún rol permite abrir chats ajenos.
- Bloqueo dirigido entre cuentas, aplicado a todas sus conversaciones; cualquiera de las dos direcciones impide enviar. Retirar un bloqueo propio no anula el contrario ni borra historial.
- Contactos nuevos solo en anuncios publicados. Los chats existentes pueden continuar tras pausa, venta o retirada salvo cuenta no operativa, bloqueo o restricción.
- Reportes de mensajes ajenos de conversaciones propias y de anuncios ajenos publicados; reutilización de un caso abierto por persona/objetivo y cupo diario técnico.
- Revisión de reportes mediante permiso, 2FA y asignación explícita sin conflicto de interés. Solo evidencia del objetivo denunciado, acceso auditado y revocación al cerrar el caso.
- Restricción temporal de contacto desde un caso de mensaje, reversible solo desde ese caso asignado; se restaura antes de cerrar para no dejar una prohibición sin procedimiento operativo de levantamiento.
- Avisos persistidos sin texto privado y cola independiente después del commit, con recuperación de pendientes, reserva temporal y reintentos.

## Uso local

Actualizar sin cambiar `.env`, `APP_KEY` ni datos existentes:

```powershell
.\scripts\php.ps1 artisan migrate --seed
.\scripts\npm.ps1 run build
```

Registrar y verificar dos cuentas. Una publica un anuncio mediante el flujo de fase 4. La otra abre su ficha y selecciona **Contactar al vendedor**; el mensaje inicial se guarda junto con la conversación. Ambas encuentran el hilo en **Mensajes**. Una tercera cuenta, aunque sea administradora, no puede abrirlo.

Un participante puede bloquear al otro o reportar uno de sus mensajes. El revisor necesita una cuenta distinta, rol de moderación y desafío 2FA superado. En **Área interna → Revisar reportes**, toma un caso antes de ver la evidencia. El resto del chat no está disponible para el revisor.

No se incorporan cuentas administrativas o anuncios de demostración a la base principal mediante los seeders.

## Avisos

Los pendientes de la bandeja funcionan sin correo. `MESSAGE_EMAIL_NOTICES=false` es el valor inicial; para habilitar correo genérico se necesita transporte configurado, worker y scheduler. Ver [operación](../operacion.md). El transporte local de la aplicación sigue siendo log; las pruebas usan un transporte simulado.

El mensaje se confirma independientemente de la entrega del aviso. La salida persistida permite recuperar un fallo de encolado. El worker evita avisos ya consultados, demasiado antiguos o afectados por bloqueo, restricción o estado de cuenta. SMTP ambiguo puede duplicar el aviso genérico; no se promete entrega externa exactamente una vez.

## Verificación

125 pruebas del backend con 514 aserciones y 14 escenarios del prototipo. Incluyen acceso ajeno, reintentos, cifrado y representación escapada, bloqueos en ambas direcciones, límites móviles, cursores estables ante nuevas entradas, evidencia mínima, asignación, cierre, correo simulado y commit/rollback reales.

Tres escenarios de mensajería ejecutan dos procesos SQLite: contacto idéntico simultáneo, último cupo entre anuncios y envío frente a bloqueo mantenido dentro de una transacción. También se mantiene la prueba concurrente de cupo de anuncios de fase 4. No acreditan concurrencia PostgreSQL.

Las pruebas SQL directas verifican límites de participantes, identidades distintas, remitente autorizado y cursores de la misma conversación. Se corrigió la creación de claves circulares en SQLite para conservar CHECK; también la sintaxis de reversión de una clave de fase 4, comprobada con migraciones de prueba completas. No se revirtió la base principal.

La revisión real en navegador utilizó una base y archivos aislados con cuentas ficticias: acceso desde el anuncio, mensaje inicial, respuesta del vendedor, pendientes y cursores, bloqueo y desbloqueo, denuncia, asignación con 2FA y desestimación. La evidencia administrativa mostró solo el mensaje denunciado, sin respuesta vecina ni correo del denunciante. Se comprobó ausencia de desbordamiento a 320 píxeles y de errores de consola. No se enviaron correos externos ni se añadieron esos datos a la base principal.

Composer validate, Pint y compilación Vite finalizaron correctamente. Las consultas de auditoría de Composer y npm no encontraron avisos de vulnerabilidades en las dependencias instaladas durante esta verificación; no sustituyen futuras revisiones.

## Decisiones y pendientes

Los límites iniciales de 20 contactos/24 horas, 20 mensajes/minuto por cuenta, 10 por conversación/remitente y 5 reportes/24 horas son parámetros técnicos configurables, no confirmaciones comerciales ni capacidad garantizada. Se documentan en [ADR 0003](../decisiones/0003-mensajeria-privada-y-reportes.md).

El cursor «consultado» indica hasta qué mensaje se reconoció la consulta del historial; no certifica lectura humana de cada texto. Nunca incorpora el ID de una entrada que llegó después de la página reconocida. El contexto del anuncio conserva solo su título público inicial: no recupera versiones ocultas ni fotos nuevas.

No hay adjuntos, grupos, llamadas o WebSockets. La presentación privada usa el nombre comercial declarado del interlocutor si existe; de otro modo, «Persona interesada», sin mostrar nombre privado de cuenta o correo.

La política técnica de casos limita acceso y evita copiar mensajes denunciados. Antes del piloto quedan revisión del propietario, plazos de conservación, anonimización, condiciones de privacidad y soporte; no hay borrado definitivo automático ni guardia humana. La fase 6 ampliará operación y gestión integral de cuentas. PostgreSQL, CI remoto, SMTP, staging y restauración remota siguen pendientes.

## Documentación

[Contrato de mensajería](../mensajeria.md), [arquitectura](../arquitectura.md), [reglas implementadas](../reglas-de-negocio.md), [desarrollo](../desarrollo.md) y [operación](../operacion.md).
