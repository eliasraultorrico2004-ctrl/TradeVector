# Fase 1: alcance del MVP y mapa de actores

Estado: definición con pendientes identificados. Este documento describe el alcance del producto; el subconjunto implementado se registra en [fase 6](../fase-6/README.md).

## Decisiones confirmadas por el propietario

- Framework Laravel y documentación técnica en español.
- Anuncios de productos físicos para Bolivia, con precios en bolivianos (BOB).
- Categorías iniciales: Tecnología, Ropa y Artículos para el hogar.
- Lanzamiento con cobertura en toda Bolivia, sin limitar el piloto a ciudades específicas.
- Vendedores particulares y empresas.
- Contacto mediante mensajería interna.
- Acuerdo y pago de los productos fuera de la plataforma.
- Piloto gratuito; monetización posterior.
- Catálogo de 24 subcategorías y reglas de publicación RP-01 a RP-14, versión 1, aceptados expresamente por el propietario.
- Operación inicial del piloto a cargo del propietario, sin colaboradores: lunes a miércoles, 19:00–21:00 Bolivia, seis horas semanales. De jueves a domingo no hay atención humana programada.

## Problema y propuesta de valor

Hipótesis por validar con el piloto: compradores necesitan encontrar productos por categoría y ubicación, y vendedores necesitan publicar y atender consultas en un mismo sitio. La propuesta es un catálogo local con información clara, contacto privado vinculado al anuncio y mecanismos de reporte y moderación.

El catálogo inicial se centrará en Tecnología, Ropa y Artículos para el hogar y estará disponible para usuarios de toda Bolivia. El catálogo de 24 subcategorías y las reglas de publicación están confirmados. La caracterización más detallada del público sigue abierta. No se considera validada la demanda ni el modelo comercial por haber definido estas funciones.

La cobertura nacional se refiere a la publicación, consulta y contacto dentro de la web. El envío y la entrega se acuerdan entre las partes; la plataforma no presta un servicio de logística.

## Definición de catálogo y publicación

El [catálogo confirmado](catalogo-categorias.md) organiza cada categoría en ocho subcategorías con ejemplos, reglas para resolver solapamientos e información específica del producto. Las [reglas de publicación confirmadas](reglas-publicacion.md) concretan campos obligatorios, precio y negociación, fotos, condiciones admitidas, exclusiones, cupos, revisión previa y transiciones de estado.

Estas definiciones fueron aceptadas expresamente por el propietario y se registran en DC-10 y DC-11. Cuentas, perfiles, publicación y catálogo persistido están implementados desde fase 4; fase 5 añade mensajería, bloqueos y reportes. La primera versión permite describir detalles específicos de cada categoría en texto, sin inventario transaccional ni formularios de variantes de una tienda.

## Actores y responsabilidades propuestas

| Actor | Capacidades previstas | Límites |
| --- | --- | --- |
| Visitante | Buscar y consultar anuncios y perfiles públicos | Sin acceso a mensajes privados ni a datos de contacto privados |
| Usuario registrado | Gestionar su cuenta, contactar, responder, bloquear y reportar | Solo accede a sus conversaciones y recursos autorizados |
| Vendedor particular o empresa | Publicar y gestionar sus anuncios y disponibilidad | No modifica anuncios de otros usuarios; el tipo de perfil no acredita verificación |
| Moderador | Revisar anuncios y reportes, aplicar medidas documentadas | Evidencia mínima del caso asignado, sin conflicto, con permiso, 2FA y auditoría; política definitiva de conservación pendiente |
| Administrador | Gestionar categorías, permisos y configuración operativa | Acciones sensibles registradas; permisos mínimos necesarios |

Un mismo usuario podrá comprar y vender. No se propone exigir dos cuentas distintas. El propietario será el operador único del piloto, incluidas las funciones de soporte, moderación y administración, según el [plan del piloto](piloto.md). Su horario confirmado es de lunes a miércoles, 19:00–21:00 Bolivia. La cobertura nacional del catálogo no implica atención humana todos los días.

## Funcionalidades incluidas

- Registro, acceso, recuperación de contraseña y verificación de correo.
- Perfil de particular o empresa con información pública delimitada.
- Publicación y edición de anuncios de Tecnología, Ropa y Artículos para el hogar con subcategoría, título, descripción, precio público, condición, ubicación dentro de Bolivia, imágenes y disponibilidad, según las reglas confirmadas.
- Búsqueda, filtros por categoría, subcategoría, ubicación y precio, ordenación y paginación del catálogo con cobertura nacional.
- Gestión de anuncios propios: revisión, publicación, pausa, rechazo y declaración de vendido.
- Conversaciones privadas por anuncio con mensajes de texto, bandeja de entrada y aviso de novedades.
- Bloqueo de usuarios, reportes y moderación administrativa.
- Información de uso, privacidad y normas de publicación, cuyo contenido se definirá antes del lanzamiento.
- Métricas de publicación, contacto y moderación.

## Funcionalidades excluidas del MVP

Carrito, checkout, pagos de productos, comisiones por venta, facturación de compraventas, liquidaciones, reembolsos monetarios, gestión de envíos, garantía de transacciones, suscripciones y cobros por anuncios. Tampoco se incluyen llamadas, archivos adjuntos en mensajes, aplicaciones móviles ni valoraciones de compras verificadas.

## Recorridos principales

1. Publicación: registro → verificación de correo → perfil → borrador → envío a revisión → aprobación o rechazo → anuncio público.
2. Contacto: búsqueda → ficha de anuncio → registro o acceso → conversación vinculada al anuncio → respuesta del vendedor → acuerdo fuera de la web.
3. Cierre: vendedor marca el anuncio como vendido o lo pausa → deja de admitir nuevas conversaciones → participantes conservan su conversación conforme a la política de conservación pendiente.
4. Incidencia: reporte de anuncio, usuario o mensaje → revisión por moderación → decisión motivada → comunicación al afectado y posibilidad de revisión según procedimiento pendiente.

La revisión previa y la retirada del catálogo al cerrar un anuncio están confirmadas en las reglas de publicación. La fase 5 permite continuar conversaciones existentes salvo bloqueo, cuenta no operativa o restricción del caso. Acceso y evidencia mínima se implementan según [ADR 0003](../decisiones/0003-mensajeria-privada-y-reportes.md); conservación, excepciones y verificación de titularidad en soporte sensible siguen pendientes en [reglas comerciales](reglas-comerciales.md).

## Indicadores del piloto

Medir vendedores y anuncios activos, anuncios aprobados, tiempo de revisión, búsquedas sin resultados, conversaciones iniciadas desde anuncios, porcentaje de conversaciones respondidas y tiempo de primera respuesta. Medir también reportes y su tiempo de resolución.

Un clic en contactar, una conversación o un anuncio marcado como vendido no prueban una venta. La web no podrá calcular ventas verificadas, ingresos de vendedores ni conversión real a compra con el alcance actual.

El [plan del piloto](piloto.md), versión 2, mantiene una semana de preparación y seis semanas de operación a 6 horas semanales: 6 horas de preparación y 36 de operación. Sus metas ajustadas son 10 vendedores activos, 30 anuncios publicados —10 por categoría—, 20 conversaciones con 10 interesados distintos y 6 entrevistas breves. El catálogo inicial se reduce a 3 vendedores y 9 anuncios —3 por categoría—.

La revisión administrativa busca un 90 % de primeras decisiones y evaluaciones dentro de dos sesiones de atención programadas de lunes a miércoles; no promete respuesta humana en 48 horas naturales. La respuesta de vendedores se mide aparte: objetivo del 70 % en 48 horas transcurridas. Los indicadores, las cohortes maduras y el reparto de las 6 horas se detallan en el plan. Son objetivos de evaluación; quedan pendientes excepciones, titularidad en soporte sensible y preparación de apertura. La fase 6 comunica el horario confirmado y ofrece soporte público con seguimiento.

## Continuidad hacia el diseño

El propietario autorizó avanzar a la fase 2 mediante DC-14. Se desarrolla el [diseño y prototipo](../fase-2/README.md) a partir de las reglas confirmadas y de supuestos explícitos para los asuntos pendientes. Las políticas de conservación, los datos de perfiles y la preparación de lanzamiento deberán resolverse en el momento necesario sin introducir funcionalidades de pago descartadas.
