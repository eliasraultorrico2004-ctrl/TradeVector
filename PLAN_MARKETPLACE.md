# Plan por fases: marketplace de anuncios con Laravel

## Definición vigente

Web de anuncios de productos físicos con cobertura en toda Bolivia, con precios en bolivianos (BOB), vendedores particulares y empresas, mensajería interna y un piloto gratuito. Las categorías iniciales confirmadas son Tecnología, Ropa y Artículos para el hogar. El comprador y el vendedor acuerdan y realizan la operación fuera de la plataforma. La web no procesa el pago de los productos.

Estas decisiones sustituyen el supuesto inicial de un marketplace con carrito, pagos y comisiones por venta. Las categorías iniciales, la cobertura nacional, las 24 subcategorías y las reglas de publicación RP-01 a RP-14 están confirmadas. El propietario operará el piloto solo inicialmente, 2 horas diarias de lunes a miércoles: 6 horas semanales. El plan del piloto, versión 2, ajusta las metas a 10 vendedores, 30 anuncios y 20 conversaciones durante seis semanas, con una semana de preparación; no hay atención humana programada de jueves a domingo.

## Estado y documentación

- Fase 1: base confirmada y pendientes operativos identificados; avance al diseño autorizado en DC-14.
- Fase 2: entregables de diseño y prototipo preparados y verificados; revisión visual del propietario pendiente.
- Fases 3–8: pendientes.
- [Alcance, actores y recorridos](docs/fase-1/alcance.md).
- [Reglas comerciales y pendientes operativos](docs/fase-1/reglas-comerciales.md).
- [Catálogo de categorías y subcategorías confirmado](docs/fase-1/catalogo-categorias.md).
- [Reglas de publicación confirmadas](docs/fase-1/reglas-publicacion.md).
- [Objetivos, duración y responsables del piloto](docs/fase-1/piloto.md).
- [Historias y criterios de aceptación](docs/fase-1/backlog.md).
- [Confirmaciones, pendientes y cierre](docs/fase-1/decisiones.md).
- [Diseño y validación de la fase 2](docs/fase-2/README.md).
- [Prototipo navegable](prototipo/index.html).

## Fase 1. Definición del negocio y alcance

Las categorías iniciales son Tecnología, Ropa y Artículos para el hogar, y el lanzamiento cubrirá toda Bolivia. El catálogo, las reglas de publicación y las 6 horas semanales de operación ya están confirmados. El plan del piloto ajusta las metas a esa capacidad. Completar la definición del público y las normas de contacto y preparar las franjas exactas, el canal de soporte y los procedimientos de apertura y ausencia.

Entregables: alcance, mapa de actores, catálogo de subcategorías, reglas de publicación y comerciales, plan del piloto, backlog y registro de decisiones.

Cierre: con el catálogo, las reglas de publicación y la disponibilidad del operador único ya confirmados, resolver las reglas operativas pendientes y la capacidad de desarrollo, conservando el plan del piloto ajustado. Franjas exactas y fechas deben estar definidas antes de abrir, sin confundir horas de operación con horas de desarrollo. La viabilidad de un proveedor de pagos deja de ser un requisito de esta fase porque el MVP no procesa pagos.

## Fase 2. Experiencia de usuario y modelo de datos

Diseñar inicio, catálogo, filtros, ficha de anuncio, perfiles, publicación, gestión de anuncios, bandeja de conversaciones y administración. Incluir estados de error, anuncios retirados y usuarios bloqueados.

Modelar usuarios, perfiles de vendedor, categorías, ubicaciones, anuncios, imágenes, conversaciones, mensajes, bloqueos, reportes y acciones de moderación. Los estados comerciales declarados por los usuarios no acreditan una venta verificada por la plataforma.

Entregables: prototipo navegable, modelo de datos y matriz de permisos.

Preparados: [experiencia y recorridos](docs/fase-2/experiencia-usuario.md), [modelo relacional](docs/fase-2/modelo-datos.md), [permisos](docs/fase-2/permisos.md), [decisiones de diseño](docs/fase-2/decisiones-diseno.md), [prototipo local](prototipo/index.html) y [resultados de validación](docs/fase-2/validacion.md). No hay migraciones ejecutadas ni backend Laravel instalado.

Cierre: los recorridos de publicación, contacto y moderación están representados, incluida la protección de las conversaciones privadas.

## Fase 3. Base Laravel y cuentas

Configurar Laravel, base de datos, almacenamiento, correo, colas y entorno de pruebas. Implementar registro, acceso, recuperación de contraseña, verificación de correo, permisos y protección de administración.

Entregables: aplicación base y flujo de verificación automatizado.

Cierre: cada perfil accede únicamente a sus recursos autorizados. La documentación permite configurar una copia nueva del proyecto.

## Fase 4. Publicación y búsqueda de anuncios

Implementar perfiles de vendedor, categorías y subcategorías, ubicación, anuncios, imágenes, precio en BOB, condición, disponibilidad declarada, búsqueda, filtros y moderación. Ofrecer gestión de anuncios publicados, pausados y marcados como vendidos según las reglas de publicación.

Entregable: catálogo funcional con anuncios de particulares y empresas.

Cierre: un usuario publica un anuncio, otro lo encuentra y ningún vendedor puede modificar anuncios ajenos.

## Fase 5. Mensajería y confianza

Implementar conversaciones privadas vinculadas al anuncio, mensajes de texto persistidos, bandeja de entrada, avisos de mensajes y controles contra abuso. Incorporar bloqueo de usuarios y reporte de mensajes o anuncios.

Para el MVP se propone actualización periódica de mensajes; la necesidad de conexiones en tiempo real se decidirá en el diseño técnico. Los archivos adjuntos y las llamadas quedan fuera del alcance inicial.

Entregable: contacto interno entre comprador y vendedor, con controles de acceso y moderación.

Cierre: únicamente los participantes autorizados pueden consultar una conversación; el bloqueo impide nuevos mensajes y los reportes pueden ser atendidos.

## Fase 6. Operación y administración

Crear herramientas para revisar publicaciones, resolver reportes, suspender cuentas y registrar decisiones de moderación. Añadir métricas de anuncios, conversaciones, tiempos de respuesta e incidencias, junto con un canal de soporte.

Entregable: panel y procedimiento de operación del piloto.

Cierre: un moderador puede tramitar un reporte con una decisión registrada y el usuario conoce el estado de su publicación.

## Fase 7. Validación y preparación del lanzamiento

Integrar las pruebas incorporadas durante el desarrollo y revisar permisos, privacidad de mensajes, carga de imágenes, límites de uso, rendimiento móvil y accesibilidad. Comprobar alertas, copias de seguridad, restauración y reversión de despliegue.

Entregables: informe de validación y manual operativo.

Cierre: no quedan fallos críticos en publicación, búsqueda, contacto y moderación; los procedimientos de recuperación se han comprobado.

## Fase 8. Piloto y lanzamiento

Incorporar vendedores iniciales, cargar anuncios de calidad y verificar los recorridos reales de publicación y contacto. Medir resultados, corregir problemas y ampliar el acceso según la capacidad de moderación.

Entregables: MVP publicado, métricas del piloto y backlog revisado.

Cierre: los usuarios pueden publicar y contactar, y el equipo puede atender reportes e incidencias.

## Base técnica y estimación

Laravel es una decisión confirmada. La versión, el starter kit, la base de datos y el alojamiento se validarán antes de instalar dependencias. Livewire, Tailwind y PostgreSQL siguen siendo propuestas del plan inicial, no componentes instalados ni decisiones cerradas.

La estimación inicial de 16–20 semanas correspondía a un alcance con pagos. Debe recalcularse al cerrar la fase 1, considerando la mensajería interna, las categorías, el equipo y su dedicación. No hay una fecha de lanzamiento comprometida.

## Evolución posterior

Favoritos, valoraciones con una política de verificación definida, anuncios destacados, planes para vendedores, mensajería en tiempo real, archivos adjuntos y nuevas categorías. Incorporar pagos de productos o cobrar por servicios de la plataforma requerirá una definición comercial y técnica específica.
