# Fase 1: objetivos, duración y responsables del piloto

Estado: plan de trabajo, versión 2, con actualización de horario DC-19: lunes a miércoles, 19:00–21:00 Bolivia, seis horas semanales como operador único. Las metas permanecen como planificación ajustada por encargo del propietario, sin atribuir aprobación expresa adicional de cifras. Las fechas y excepciones siguen pendientes. No inicia el piloto ni modifica catálogo o reglas DC-10/DC-11. La [fase 6](../fase-6/README.md) implementa soporte, pausas y medición.

## Objetivo del piloto

Comprobar que particulares y empresas de Bolivia pueden publicar productos de Tecnología, Ropa y Artículos para el hogar, encontrarlos y mantener conversaciones útiles, y que el equipo puede revisar anuncios y atender incidencias con la capacidad disponible.

La operación seguirá siendo gratuita, con cobertura nacional y sin pagos de productos dentro de la web. Las conversaciones, las declaraciones de vendido y las encuestas no se contabilizarán como compraventas verificadas.

## Duración de trabajo y capacidad disponible

Se mantiene el horizonte de una semana de preparación operativa y seis semanas de piloto abierto. A 6 horas semanales, son 6 horas de preparación y 36 de operación: 42 horas planificadas en total, sin incluir desarrollo ni funciones de guardia. Si la preparación excede las 6 horas, se pospone la apertura; no se supone trabajo adicional de jueves a domingo.

La preparación comienza cuando el MVP esté listo para validación de lanzamiento. El piloto empieza en T0, la fecha de apertura que se acuerde tras comprobar las condiciones de entrada, y termina al completar 42 días. Se recomienda abrir al comienzo de una sesión del lunes para facilitar el acompañamiento inicial; la fecha no está fijada. Una extensión requiere una decisión documentada, con motivo, duración y criterios de evaluación.

### Cobertura y distribución semanal

Hay tres sesiones de atención confirmadas, lunes, martes y miércoles, de 19:00 a 21:00, America/La_Paz. De jueves a domingo no hay atención humana programada ni suplente. La disponibilidad de la web durante esos días no implica disponibilidad del operador. Excepciones y ausencias deben documentarse sin desplazar plazos para mejorar indicadores.

| Actividad | Minutos por sesión | Minutos por semana | Criterio de prioridad |
| --- | --- | --- | --- |
| Moderación y soporte | 50 | 150 | Incidencias, reportes y solicitudes de revisión más antiguas. |
| Captación y acompañamiento | 20 | 60 | Incorporación gradual de vendedores y ayuda para anuncios válidos. |
| Operación técnica | 20 | 60 | Errores, alertas y comprobaciones operativas; sin incluir desarrollo de nuevas funciones. |
| Métricas, entrevistas y revisión semanal | 20 | 60 | Registrar resultados y realizar entrevistas breves; incluir la revisión semanal dentro de este tiempo. |
| Margen para imprevistos | 10 | 30 | Absorber retrasos sin añadir horas de trabajo no disponibles. |
| Total | 120 | 360 | 2 horas por sesión y 6 por semana. |

La distribución es una guía: ante incidencias se consume primero el margen y se reduce captación antes de superar las 6 horas semanales. Si una corrección no cabe en este presupuesto, se reduce o pausa el flujo afectado y se replanifica; no se presume capacidad ilimitada de desarrollo durante el piloto.

## Condiciones de entrada

- Publicación, revisión, búsqueda, mensajería, bloqueo y reportes funcionan y tienen sus permisos verificados.
- Categorías, subcategorías y ubicaciones están cargadas con alcance para toda Bolivia.
- No quedan fallos críticos conocidos sin resolver en acceso, privacidad o persistencia de anuncios y mensajes.
- Están comprobadas la restauración de copias de seguridad y la recepción de alertas operativas.
- Las condiciones de uso, privacidad y el procedimiento de soporte están preparados y accesibles.
- Horario confirmado y comunicado en soporte: lunes a miércoles, 19:00–21:00 Bolivia; sin atención programada de jueves a domingo. Antes de abrir, definir ausencias, excepciones, urgencias y titularidad en soporte sensible.
- Se dispone de un catálogo inicial auténtico: al menos 3 vendedores y 9 anuncios aprobados, con al menos 3 por categoría. Las cuentas y ofertas de demostración no cuentan.
- Los indicadores se pueden calcular y se ha validado su funcionamiento con datos de prueba identificados y excluidos de las métricas reales.

## Objetivos cuantitativos ajustados

Son objetivos internos para un piloto pequeño, ajustados a la capacidad confirmada; no son referencias del mercado ni resultados garantizados. Las metas de volumen se reducen y la atención administrativa se mide por sesiones programadas. Los cupos por cuenta de RP-08 permanecen intactos.

| ID | Indicador | Meta de trabajo ajustada | Definición y momento de evaluación |
| --- | --- | --- | --- |
| OP-01 | Vendedores con oferta activa | Al menos 10 al cierre | Cuentas distintas de particular o empresa con al menos un anuncio publicado en la medición final; excluir cuentas de prueba y del equipo. |
| OP-02 | Catálogo activo | Al menos 30 anuncios al cierre y 10 por categoría | Contar anuncios publicados en la medición final; excluir borradores, retirados, rechazados, pausados, vendidos y duplicados. |
| OP-03 | Contacto real | Al menos 20 conversaciones nuevas y 10 interesados distintos durante los 42 días | Una conversación cuenta al persistir el primer mensaje de un interesado real a un vendedor; la combinación anuncio e interesado se cuenta una sola vez. Excluir pruebas y mensajes automáticos. |
| OP-04 | Respuesta de vendedores | Al menos 70 % en 48 horas | Porcentaje de conversaciones elegibles con una respuesta del vendedor dentro de 48 horas del primer mensaje del interesado, según la regla de maduración indicada abajo. |
| OP-05 | Revisión de publicaciones | Al menos 90 % con primera decisión dentro de dos jornadas de atención programadas | Medir cada solicitud desde su envío hasta aprobación o rechazo, según el calendario definido abajo. Solicitudes retiradas por el propietario antes de una decisión se informan aparte y no entran en este cálculo. |
| OP-06 | Atención de reportes | Al menos 90 % con primera evaluación dentro de dos jornadas de atención programadas | Una evaluación requiere responsable y valoración de prioridad registrada; una confirmación automática de recepción no cuenta. Atender primero los reportes de mayor gravedad y registrar también los pendientes de resolución. |
| OP-07 | Aprendizaje cualitativo | 6 entrevistas voluntarias breves, al menos 3 a vendedores y 3 a interesados, con 6 personas distintas en total | Duración orientativa de 10 a 15 minutos por entrevista, dentro del presupuesto semanal. Recoger dificultades con permiso, sin copiar conversaciones privadas como material de investigación. |
| OP-08 | Control de incidencias críticas | Ninguna incidencia crítica conocida sin contener al decidir la continuidad | Contener significa detener o restringir el flujo afectado y proteger los datos; no implica que la corrección definitiva ya esté desplegada. Una incidencia crítica bloquea la ampliación hasta resolverla y verificarla. |

### Criterios de medición

- El intervalo del piloto es desde T0 inclusive hasta T0 más 42 días, sin incluir ese instante final. Los indicadores de inventario usan una captura en el cierre; los de actividad usan eventos dentro del intervalo.
- OP-04 mide la respuesta de los vendedores, cuya disponibilidad no es la del operador: conserva la ventana de 48 horas transcurridas. Solo entran en el denominador conversaciones iniciadas al menos 48 horas antes del corte.
- OP-05 y OP-06 usan jornadas de atención de 2 horas, no días naturales ni jornadas laborales de 8 horas. La primera jornada es la sesión programada cuya hora de fin sea posterior a la recepción; la segunda es la sesión programada siguiente. El plazo vence al finalizar esa segunda sesión. Un evento recibido exactamente al cierre comienza a contar en la próxima sesión.
- Ejemplos: una solicitud recibida el jueves tiene como primera jornada el lunes y como segunda el martes; una recibida durante la sesión del miércoles vence al finalizar la del lunes siguiente. El horario confirmado es 19:00–21:00 Bolivia; el cierre exacto comienza a contar en la próxima sesión. El calendario se conserva aunque se incumpla una sesión, para no mejorar artificialmente el indicador; las excepciones se documentan por separado.
- En OP-05 y OP-06 solo entran en el denominador los casos cuyo vencimiento ya haya llegado al corte. Los casos con plazo todavía abierto se muestran como pendientes de maduración. Un caso vencido sin actuación cuenta como incumplimiento.
- Bloquear a un interesado no cuenta como respuesta del vendedor. Las exclusiones por spam probado deben quedar documentadas y presentarse por separado, sin borrar los datos del informe.
- Los objetivos administrativos son internos; no se promete respuesta humana en 48 horas naturales ni atención de jueves a domingo. Se mostrarán los días y franjas reales de atención y el estado de la cola. En el informe se conserva también el tiempo transcurrido total, para no ocultar las esperas fuera de cobertura.
- Los porcentajes se acompañan de numerador y denominador. Con menos de 10 conversaciones maduras, OP-04 se presenta como evidencia insuficiente; con cero solicitudes o reportes elegibles se informa «sin casos», no 100 % de cumplimiento. No se presenta esta muestra reducida como una validación estadística del mercado.
- Un vendedor con varias cuentas detectadas no cuenta varias veces para captación. No se presupone que los controles existentes garanticen detectar todos los duplicados.
- Se propone buscar participación de particulares y empresas y de varias ubicaciones del país. La distribución territorial y por tipo de vendedor se informa; no limita el acceso ni promete representatividad nacional.
- Un anuncio vendido no satisface OP-02, pero su cierre puede estudiarse como una declaración del vendedor, separada de las ventas verificadas, que no se miden.

## Calendario de trabajo propuesto

| Periodo | Trabajo principal | Evidencia esperada |
| --- | --- | --- |
| Preparación, antes de T0 | Revisar excepciones, comprobar recorridos y cargar 9 anuncios de al menos 3 vendedores, dentro de 6 horas | Lista de entrada completada o apertura pospuesta si falta trabajo. |
| Semana 1 | Acompañar publicaciones y contacto, revisar dificultades y errores | Registro inicial de embudos, incidencias y carga de moderación. |
| Semana 2 | Corregir obstáculos principales y revisar captación por categoría | Primera revisión formal de métricas y capacidad. |
| Semanas 3 y 4 | Incorporar gradualmente vendedores hacia la meta de 10 y realizar entrevistas breves | Seguimiento semanal, distribución del catálogo y cambios documentados, sin superar 6 horas semanales. |
| Semana 5 | Consolidar respuesta de vendedores y resolver problemas recurrentes | Lista priorizada de problemas y comprobación de las correcciones. |
| Semana 6 | Completar entrevistas, medir resultados y evaluar continuidad | Informe final con resultados, limitaciones y decisión. |

No se cambiarán metas a mitad del piloto para presentar resultados mejores. Si cambian, se conservarán la meta original, la nueva y el motivo, y se evaluarán los periodos de forma separada. Los datos de alcance nacional no se limitan a una ciudad por reducir el esfuerzo de captación.

### Prioridades de cada sesión y cierre del miércoles

Comenzar por incidencias y reportes, continuar con la cola de revisión y usar el tiempo restante según el reparto semanal. La revisión semanal de 30 minutos se incorpora al bloque de medición, sin añadir una reunión fuera de las 6 horas.

El miércoles se registra la cola pendiente y se comprueba que no queden incidencias críticas conocidas sin contener antes del periodo sin atención. Las nuevas solicitudes y reportes de jueves a domingo quedan registrados para las siguientes sesiones; los anuncios aún no aprobados siguen sin publicarse. Las alertas automáticas registran eventos, pero no equivalen a una guardia humana ni a una contención garantizada fuera de horario.

Si la cola supera lo revisable en las dos próximas sesiones, según los tiempos observados, se detiene la captación activa y se prioriza atenderla. No se rebajan los criterios de moderación, no se rechaza por mero retraso ni se modifican silenciosamente los cupos confirmados. Cualquier cambio de admisión o cobertura se documenta antes de aplicarlo. El procedimiento técnico de pausa y las ausencias excepcionales deben definirse antes de abrir.

## Responsabilidades del operador único confirmado

El propietario ha confirmado que operará el piloto solo inicialmente y que dispone de 2 horas al día de lunes a miércoles, 6 horas semanales. Las siguientes funciones quedan a su cargo dentro de ese presupuesto; no representan cinco contrataciones ni la existencia de colaboradores. El horario está confirmado en DC-19; faltan excepciones, ausencias y verificación de titularidad en soporte sensible.

| Función | Responsabilidad | Entregables o actuaciones | Asignación actual |
| --- | --- | --- | --- |
| Dirección del piloto | Decidir alcance operativo, apertura, pausas y continuidad | Decisiones y revisión semanal de resultados | Propietario del proyecto. |
| Captación y acompañamiento | Incorporar vendedores y ayudar a publicar ofertas válidas | Catálogo inicial, seguimiento por categoría y registro de dificultades | Propietario del proyecto. |
| Moderación y soporte | Revisar anuncios, atender reportes y solicitudes de revisión | Cola atendida, motivos de decisiones y escalado de incidencias | Propietario del proyecto; lunes a miércoles dentro de sus sesiones, sin atención programada de jueves a domingo. |
| Operación técnica | Desplegar correcciones, vigilar errores y recuperar el servicio | Alertas atendidas, copias comprobadas y registro técnico de incidencias | Propietario del proyecto; misma cobertura de 6 horas semanales, sin guardia adicional. |
| Medición y aprendizaje | Preparar indicadores y entrevistas, detectar sesgos | Informe semanal y evaluación final sin contenido privado innecesario | Propietario del proyecto. |

El asistente puede ayudar a desarrollar, documentar y analizar cuando el propietario le dé tareas. No se considera un operador permanente, un responsable de guardia ni un sustituto automático de moderación o soporte.

No hay suplente confirmado. Antes de abrir el piloto se deben concretar ausencias y excepciones sobre el horario confirmado; la pausa de admisión ya está implementada y no sustituye contención técnica completa. No se presupone atención permanente por operar en toda Bolivia, ni se traslada la capacidad del piloto a una estimación de horas de desarrollo.

## Seguimiento y decisiones

La planificación incluye una revisión semanal de 30 minutos dentro del bloque de medición, con un informe de indicadores, errores, reportes, carga y acciones con responsable. El resultado puede ser:

- Continuar con la escala del piloto si los recorridos funcionan y la carga es sostenible.
- Corregir y mantener una incorporación limitada si el interés es bajo, faltan respuestas o crece la cola de revisión.
- Pausar el flujo afectado si existe una incidencia crítica de acceso, privacidad, pérdida de datos o abuso que no puede contenerse con la operación disponible.

Al finalizar, cumplir las metas aplicables OP-01 a OP-07 y no tener incidencias críticas pendientes habilita una evaluación favorable de ampliación, sin demostrar rentabilidad ni ventas reales. OP-06 sin reportes reales se informa «sin casos», junto con la validación funcional previa, y no se interpreta como éxito ni fallo de atención real. Si hay muestra insuficiente o fallos de captación, distinguir falta de evidencia de fallo técnico. La dirección documentará si amplía, extiende con un objetivo concreto o replantea el producto.

## Ajuste registrado y preparación pendiente

La versión 1 planteaba 20 vendedores activos, 60 anuncios, 40 conversaciones y 10 entrevistas, con atención administrativa en 48 horas naturales. La versión 2 se prepara antes del lanzamiento, por la disponibilidad indicada por el propietario: reduce los volúmenes a 10 vendedores, 30 anuncios, 20 conversaciones y 6 entrevistas, y mide la atención administrativa por dos sesiones programadas. No es una modificación retroactiva de resultados. Se mantienen seis semanas de operación como horizonte de trabajo y los cupos de publicación aprobados.

Antes de abrir faltan:

1. Calendario de excepciones y procedimiento de ausencia sobre el horario ya confirmado. Las pausas de admisión están implementadas, sin sustituir una contención técnica completa.
2. Verificación humana de titularidad y revisión de privacidad para soporte sensible. Soporte, incidencias y capturas del informe semanal están disponibles en la web, con días sin atención comunicados.
3. Fechas concretas y recursos de captación y operación coherentes con el presupuesto. La dedicación de desarrollo sigue sin definirse.

Las fechas reales de inicio y fin se fijan después de la implementación y la comprobación de entrada. Este documento no cierra por sí solo la fase 1 ni activa un lanzamiento.
