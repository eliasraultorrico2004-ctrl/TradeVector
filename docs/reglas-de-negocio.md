# Reglas de negocio implementadas

Estado: reglas implementadas en fases 3 a 6. Las [reglas RP-01 a RP-14](fase-1/reglas-publicacion.md) son la especificación confirmada; los límites de automatización y conservación se identifican expresamente. Mensajería y operación aplican [ADR 0003](decisiones/0003-mensajeria-privada-y-reportes.md) y [ADR 0004](decisiones/0004-operacion-del-piloto.md), sin atribuirles confirmación comercial adicional.

## Cuentas

- El registro acepta nombre, email y contraseña; ignora roles, verificación, propietario o estado aportados por el cliente.
- El correo se normaliza a minúsculas y sin espacios externos en los flujos de autenticación; debe ser único.
- Una contraseña nueva o restablecida exige al menos 12 caracteres y confirmación. Laravel aplica su hash; no se conserva texto plano.
- Las áreas de cuenta requieren correo verificado. Los enlaces de verificación son firmados y pertenecen a la cuenta autenticada.
- Una cuenta suspendida o con cierre solicitado no opera. Una sesión existente se invalida cuando vuelve a realizar una petición web.
- La recuperación utiliza el broker de Laravel, rota `remember_token` y elimina sesiones persistidas del usuario cuando se utiliza el controlador `database` configurado por el proyecto.
- El acceso tiene límites por combinación de email e IP y por IP; el segundo factor tiene un límite por desafío e IP. La recuperación y verificación conservan además sus límites estándar.

## Perfil de vendedor

- Una cuenta activa y verificada puede crear un único perfil. Sigue pudiendo actuar como interesada en productos.
- Tipo permitido: particular o empresa. Se guardan nombre visible y presentación; no se recogen documentos ni domicilios en esta fase.
- El propietario se obtiene de la sesión, nunca del formulario. Un segundo envío de alta devuelve el perfil existente sin reemplazarlo.
- La lectura de edición y el guardado exigen ser propietario. El rol de administrador no concede acceso a editar perfiles ajenos.
- La cuenta o el tipo declarado no se presentan como certificación de identidad comercial.

## Funciones internas y segundo factor

- Moderación dispone de `listings.review`, `reports.review` y `support.manage`. Administración reúne los ocho permisos de la matriz, incluidos `accounts.suspend`, `metrics.view` y `operations.manage`, sin acceso general a chats o perfiles privados.
- Revisión de anuncios/reportes, cuentas, soporte, operación y métricas están implementados. Edición administrativa de catálogo y roles en interfaz siguen pendientes; roles continúan en consola explícita.
- Asignar un rol requiere una operación de consola explícita sobre una cuenta existente. El seeder solo crea las definiciones de roles, sin asignarlas.
- Cada cambio efectivo de rol deja auditoría mínima; repetir una asignación sin cambios no duplica el evento.
- El área interna exige cuenta activa, correo verificado, rol interno, factor confirmado y desafío superado en esa sesión. Configurar 2FA durante una sesión anterior no sustituye un nuevo acceso con el factor.
- Activar, confirmar, desactivar o regenerar los datos de segundo factor exige confirmación reciente de contraseña. Los códigos de recuperación los gestiona Fortify y el utilizado se sustituye.

## Límites actuales

No hay pagos, pedidos ni inventario transaccional. La fase 6 implementa retirada coordinada por suspensión y rehabilitación sin republicar; cambiar directamente la columna status sigue sin sustituir ese procedimiento. Conservación, cierre definitivo de cuentas, verificación humana de titularidad en soporte sensible y eliminación siguen pendientes.

## Medidas y operación del piloto

- Suspender requiere permiso, 2FA, actor distinto y destino sin rol interno; cambia activa → suspendida. Retira anuncios pendientes/publicados/pausados y cancela solicitudes pendientes en la misma transacción; conserva borradores, vendidos, mensajes y evidencia. Revoca sesiones persistidas y recordar acceso.
- Rehabilitar solo permite suspendida → activa; no publica anuncios ni levanta bloqueos/restricciones. La recuperación de cada anuncio sigue RP-10, validación y cupos. Cierre solicitado no se convierte en activo por esta acción.
- Toda actuación de cuenta exige motivo cifrado, versión y clave de intención por actor; reintento exacto devuelve la existente, cambio de intención produce 409. Marcar prueba excluye medición, sin suspender ni borrar datos.
- Una medida desde reporte exige además caso abierto asignado y destino derivado del denunciado, sin identidad del denunciante o lectura de su chat completo.
- La primera evaluación de reporte registra actor, fecha y prioridad; tomarlo no cuenta como evaluación. No se reescribe la primera fecha y cerrar exige evaluación explícita.
- Pausas independientes de solicitudes de publicación y contactos nuevos, con versión, motivo y contexto anterior/posterior. No cambian cupos, registro, búsqueda, anuncios existentes o mensajes de chats ya creados. Se comprueban dentro de la transacción de admisión.
- Incidencia abierta → contenida → resuelta; resuelta puede reabrirse con motivo. Resolver exige contención previa y versión vigente. Una crítica abierta bloquea recomendar ampliación, sin prometer detección automática o contención técnica por el panel.

## Soporte y medición

- Soporte es público e independiente de una cuenta: referencia UUID y código aleatorio de 48 caracteres, almacenado solo como hash. Consultar exige concesión en sesión obtenida al crear o introducir ambos datos por POST. No hay código en URLs, correo, logs o old input.
- El código permite leer y responder el ticket, no verifica identidad o titularidad de una cuenta. No se exige correo, documento o adjunto; no hay recuperación automática si se pierde código y sesión.
- Cuenta suspendida puede usar este canal público, conservando bloqueados acceso privado y login del marketplace. Moderación atiende con permiso, 2FA y asignación; el solicitante no recibe notas internas ni identidad del agente.
- Asunto, consulta y entradas se cifran. Respuestas/notas son acumulativas; se valida tamaño, versión e intención y se reintenta sin duplicados. Un ticket cerrado no recibe mensajes del solicitante hasta reapertura del agente.
- Horario confirmado: lunes a miércoles, 19:00–21:00 Bolivia. OP-05/06 vencen al cierre de la segunda sesión cuyo cierre sea estrictamente posterior a recepción; no se trasladan por incumplir una sesión. Excepciones siguen pendientes.
- Métricas excluyen pruebas/personal según clasificación actual, separan inventario actual y actividad del intervalo y muestran numerador/denominador, maduración, esperas y cero casos. Respuesta del vendedor conserva 48 horas naturales.
- Capturas guardadas conservan agregados, corte y calendario sin texto privado o identidades. No se mide venta verificada, ingreso o entrevista no registrada. Soporte anónimo es volumen del canal, no prueba de personas reales únicas.

El [manual de operación y contratos](operacion-del-piloto.md) detalla entradas, estados, errores, procedimientos y límites pendientes antes de abrir.

## Conversaciones y mensajes

- Una conversación corresponde a un anuncio, un comprador y su vendedor, distintos. La pareja anuncio/comprador es única y se reutiliza; no se exige perfil vendedor al comprador ni se crean conversaciones vacías.
- Solo participantes activos y verificados acceden al historial; administradores y moderadores ajenos reciben 404. Cada acción y render Livewire repite la comprobación.
- El contacto nuevo exige anuncio público y ambas cuentas operativas sin bloqueo. Los chats existentes continúan tras pausa, venta o retirada, salvo cuenta no operativa, bloqueo o restricción del caso.
- El contexto conserva el título público inicial, sin recuperar revisiones ocultas ni fotos nuevas. No se expone correo o nombre privado del interlocutor.
- Solo texto escapado de 1 a 2.000 caracteres Unicode, sin adjuntos ni edición/borrado. Cuerpo cifrado en almacenamiento mediante Laravel; no hay cifrado de extremo a extremo.
- UUID por conversación/remitente: repetir clave y texto confirma el mismo mensaje; cambiar texto con esa clave produce 409. No duplica avisos ni consume otro cupo.
- Límites técnicos iniciales: veinte contactos nuevos/24 horas, veinte mensajes/minuto por cuenta y diez por conversación/remitente. Se serializan por bloqueo de cuentas; son configurables y deben revisarse antes del piloto.
- El historial se pagina por cursor estable de cincuenta entradas. Reconocer consulta solo avanza el cursor propio de esa conversación al último ID previamente mostrado, sin reconocer una llegada concurrente. «Consultado» no certifica lectura humana.
- Un bloqueo dirigido en cualquiera de las dos direcciones impide contacto y nuevos mensajes entre esas cuentas, sin borrar historial. Solo su creador lo retira; no elimina el bloqueo contrario.

## Reportes, evidencia y avisos

- Se denuncia un mensaje ajeno del historial propio o un anuncio ajeno publicado, con motivo y explicación de 10–1.000 caracteres. Para anuncios se conserva la revisión denunciada; una revisión cambiada exige inspeccionar de nuevo.
- Un caso abierto por denunciante/objetivo se reutiliza. Cinco reportes por ventana de 24 horas es el cupo técnico inicial; no impide seguir un caso existente.
- Estados: nuevo → asignado → resuelto/desestimado. Tomar un caso exige `reports.review`, 2FA, actor distinto de denunciante y denunciado y ausencia de otro revisor asignado.
- Solo el revisor asignado al caso abierto accede al único mensaje o revisión denunciados; cada acceso se audita. No se muestra identidad de cuenta del denunciante ni mensajes vecinos. No se garantiza eliminar datos personales escritos voluntariamente en la explicación.
- El seguimiento propio muestra motivo y estado sin notas internas. Detalles, notas y razones de restricción se cifran; auditoría y logs no los copian.
- Una medida motivada de contacto solo restringe la conversación del mensaje denunciado y permanece ligada a ese caso. Solo ese caso puede restaurarla; debe hacerlo antes de cerrar. No suspende cuentas ni elimina bloqueos personales.
- Cerrar revoca acceso operativo a evidencia, sin borrarla. No hay conservación definitiva, anonimización o borrado automático; requieren política y procedimiento antes del lanzamiento.
- Mensaje y aviso pendiente se confirman juntos; el encolado ocurre después del commit y sus fallos no borran el mensaje. El aviso solo tiene referencias, sin texto.
- El correo opcional está desactivado por defecto. Si se habilita, es genérico y revalida estados, bloqueo, restricción, consulta y antigüedad; puede suprimirse. La reserva y recuperación evitan procesamiento simultáneo, pero SMTP ambiguo puede duplicar un aviso genérico.

Ver [contrato de entradas, errores y reintentos](mensajeria.md) y [operación](operacion.md).

## Publicación y cuotas

- La cuenta activa y verificada necesita perfil de vendedor. Propietario y estado nunca se toman del formulario.
- Tres categorías y 24 subcategorías confirmadas; ubicación por departamento y municipio/TIOC de la instantánea nacional del INE, sin domicilio público. Se comprueban pertenencias y habilitación en servidor.
- Los límites de RP-03 a RP-05 están centralizados en `config/tradevector.php`. Un borrador admite campos incompletos, pero no valores inválidos. Un envío exige título de 10–100 caracteres Unicode, descripción de 50–5.000, condición, precio positivo BOB y 1–8 fotos válidas.
- Nuevo y usado son condiciones generales. Reacondicionado solo en Tecnología y HOG-02/HOG-03, explicando la intervención con al menos 20 caracteres. Los detalles específicos del producto se revisan en la descripción.
- El precio usa centavos enteros sin redondear: hasta dos decimales, coma o punto. Negociable mantiene el importe público. El techo de representación es técnico, documentado en ADR 0002.
- Máximo 20 anuncios por cuenta entre pendiente, publicado y pausado. Diez envíos por ventana móvil de 24 horas; retirar o rechazar no borra el consumo. La transacción bloquea primero la cuenta. Al agotar la ventana se comunica el primer instante de reintento en hora de Bolivia.
- Una clave de creación por cuenta evita duplicar altas repetidas. Cada cambio exige la versión del formulario; una versión antigua responde 409 y no sobrescribe.

## Fotografías y visibilidad

- Solo JPEG, PNG o WebP estáticos, con extensión y contenido compatibles, hasta 5 MiB y 20 megapíxeles antes de decodificar. Se rechazan SVG y chunks APNG/WebP animados.
- Se generan WebP nuevos sin metadatos, con lado mayor de hasta 1600 píxeles. Originales y derivados son privados. No se aceptan rutas del cliente ni activos de otro anuncio.
- La primera foto ordenada es portada. Al editar se conserva una selección explícita de fotos actuales; las revisiones anteriores mantienen sus vínculos para inspección autorizada.
- Cada entrega comprueba visibilidad o acceso privado a esa revisión. Personal interno necesita permiso, caso asociado y 2FA de sesión vigente. No se entregan originales y se usa `no-store, private`.
- La retirada impide nuevas entregas desde el servidor; no borra copias descargadas previamente.
- Fidelidad, autorización de uso y ausencia de documentos, QR o contacto privado se revisan humanamente. No se anuncia detección automática de contenido semántico.

## Revisión, transiciones y búsqueda

- Cada guardado crea una instantánea; no reescribe versiones enviadas. Editar publicado o reenviar pausado crea otra solicitud y retira visibilidad hasta aprobar.
- Propietario: borrador → revisión; revisión → borrador al retirar; rechazado → borrador corregido; publicado → pausado/vendido; pausado → vendido o revisión. Vendido no se reactiva.
- Moderación: revisión → publicado/rechazado; revisión/publicado/pausado → retirado; retirado → revisión con cuenta operativa, validación y cupos, sin republicación automática.
- Se exige `listings.review`, 2FA y actor distinto del propietario. Aprobar requiere seis comprobaciones humanas y motivo. Rechazar o retirar exige motivo de RP-11 y explicación. Se registra responsable, fecha y transición; las correcciones añaden actuaciones sin borrar historial.
- Solo se eliminan directamente borradores nunca enviados. Una solicitud retirada sigue siendo historial y evita el borrado. Las fotos se limpian únicamente si no quedan referencias y después de confirmar la base.
- Catálogo, ficha, perfil público y fotos comparten visibilidad: publicado, vendedor operativo y clasificación/ubicación habilitadas. Un recurso oculto no revela contenido a terceros.
- Búsqueda paginada por texto, clasificación, ubicación, precios, condición y tipo de vendedor; orden por fecha o precio. `%` y `_` se buscan literalmente.
- El perfil público muestra nombre declarado, tipo y ofertas visibles, sin correo, nombre privado de cuenta o bio no moderada.
