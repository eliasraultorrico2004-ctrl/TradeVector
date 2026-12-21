# Fase 1: alcance del MVP y mapa de actores

Estado: definición en curso. Este documento describe el producto previsto, no funcionalidades implementadas.

## Decisiones confirmadas por el propietario

- Framework Laravel y documentación técnica en español.
- Anuncios de productos físicos para Bolivia, con precios en bolivianos (BOB).
- Categorías iniciales: Tecnología, Ropa y Artículos para el hogar.
- Lanzamiento con cobertura en toda Bolivia, sin limitar el piloto a ciudades específicas.
- Vendedores particulares y empresas.
- Contacto mediante mensajería interna.
- Acuerdo y pago de los productos fuera de la plataforma.
- Piloto gratuito; monetización posterior.

## Problema y propuesta de valor

Hipótesis por validar con el piloto: compradores necesitan encontrar productos por categoría y ubicación, y vendedores necesitan publicar y atender consultas en un mismo sitio. La propuesta es un catálogo local con información clara, contacto privado vinculado al anuncio y mecanismos de reporte y moderación.

El catálogo inicial se centrará en Tecnología, Ropa y Artículos para el hogar y estará disponible para usuarios de toda Bolivia. Quedan pendientes las subcategorías, los productos excluidos o restringidos y la caracterización más detallada del público. No se considera validada la demanda ni el modelo comercial por haber definido estas funciones.

La cobertura nacional se refiere a la publicación, consulta y contacto dentro de la web. El envío y la entrega se acuerdan entre las partes; la plataforma no presta un servicio de logística.

## Actores y responsabilidades propuestas

| Actor | Capacidades previstas | Límites |
| --- | --- | --- |
| Visitante | Buscar y consultar anuncios y perfiles públicos | Sin acceso a mensajes privados ni a datos de contacto privados |
| Usuario registrado | Gestionar su cuenta, contactar, responder, bloquear y reportar | Solo accede a sus conversaciones y recursos autorizados |
| Vendedor particular o empresa | Publicar y gestionar sus anuncios y disponibilidad | No modifica anuncios de otros usuarios; el tipo de perfil no acredita verificación |
| Moderador | Revisar anuncios y reportes, aplicar medidas documentadas | Acceso limitado a lo necesario para su función; acceso a mensajes reportados según política pendiente |
| Administrador | Gestionar categorías, permisos y configuración operativa | Acciones sensibles registradas; permisos mínimos necesarios |

Un mismo usuario podrá comprar y vender. No se propone exigir dos cuentas distintas. La asignación de personas a soporte, moderación y administración sigue pendiente.

## Funcionalidades incluidas

- Registro, acceso, recuperación de contraseña y verificación de correo.
- Perfil de particular o empresa con información pública delimitada.
- Publicación y edición de anuncios de Tecnología, Ropa y Artículos para el hogar con título, descripción, precio, ubicación dentro de Bolivia, imágenes y disponibilidad.
- Búsqueda, filtros por categoría, ubicación y precio, ordenación y paginación del catálogo con cobertura nacional.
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

La revisión previa de anuncios y el tratamiento de conversaciones después del cierre son propuestas operativas. Las reglas y excepciones se detallan en [reglas comerciales](reglas-comerciales.md).

## Indicadores del piloto

Medir vendedores y anuncios activos, anuncios aprobados, tiempo de revisión, búsquedas sin resultados, conversaciones iniciadas desde anuncios, porcentaje de conversaciones respondidas y tiempo de primera respuesta. Medir también reportes y su tiempo de resolución.

Un clic en contactar, una conversación o un anuncio marcado como vendido no prueban una venta. La web no podrá calcular ventas verificadas, ingresos de vendedores ni conversión real a compra con el alcance actual.

Objetivos numéricos, duración del piloto, tamaño del catálogo inicial y responsables: pendientes de definición.

## Condición para pasar al diseño

Resolver los puntos de cierre de [decisiones pendientes](decisiones.md). A partir de ellos, preparar el prototipo, los contratos de mensajería y el modelo de permisos sin introducir funcionalidades de pago descartadas.
