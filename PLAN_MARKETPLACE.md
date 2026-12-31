# Plan por fases: marketplace de anuncios con Laravel

## Definición vigente

Web de anuncios de productos físicos con cobertura en toda Bolivia, con precios en bolivianos (BOB), vendedores particulares y empresas, mensajería interna y un piloto gratuito. Las categorías iniciales confirmadas son Tecnología, Ropa y Artículos para el hogar. El comprador y el vendedor acuerdan y realizan la operación fuera de la plataforma. La web no procesa el pago de los productos.

Estas decisiones sustituyen el supuesto inicial de un marketplace con carrito, pagos y comisiones por venta. Las categorías iniciales, la cobertura nacional, las 24 subcategorías y las reglas de publicación RP-01 a RP-14 están confirmadas. El propietario operará el piloto solo inicialmente, 2 horas diarias de lunes a miércoles: 6 horas semanales. El plan del piloto, versión 2, ajusta las metas a 10 vendedores, 30 anuncios y 20 conversaciones durante seis semanas, con una semana de preparación; no hay atención humana programada de jueves a domingo.

## Estado y documentación

- Fase 1: base confirmada y pendientes operativos identificados; avance al diseño autorizado en DC-14.
- Fase 2: entregables de diseño y prototipo preparados y verificados; revisión visual del propietario pendiente.
- Fase 3: base Laravel y cuentas implementadas y verificadas localmente; integración PostgreSQL, CI remoto, SMTP y despliegue pendientes.
- Fase 4: publicación, revisión previa, fotografías y búsqueda implementadas y verificadas localmente; límites remotos documentados.
- Fase 5: mensajería, bloqueos, reportes y avisos opcionales implementados y verificados localmente; privacidad y operación de apertura pendientes.
- Fase 6: cuentas, triaje, soporte, incidencias, pausas y métricas implementados y verificados localmente; horario confirmado y límites operativos documentados.
- Fases 7–8: pendientes.
- [Alcance, actores y recorridos](docs/fase-1/alcance.md).
- [Reglas comerciales y pendientes operativos](docs/fase-1/reglas-comerciales.md).
- [Catálogo de categorías y subcategorías confirmado](docs/fase-1/catalogo-categorias.md).
- [Reglas de publicación confirmadas](docs/fase-1/reglas-publicacion.md).
- [Objetivos, duración y responsables del piloto](docs/fase-1/piloto.md).
- [Historias y criterios de aceptación](docs/fase-1/backlog.md).
- [Confirmaciones, pendientes y cierre](docs/fase-1/decisiones.md).
- [Diseño y validación de la fase 2](docs/fase-2/README.md).
- [Implementación y límites de la fase 3](docs/fase-3/README.md).
- [Implementación y límites de la fase 4](docs/fase-4/README.md).
- [Implementación y límites de la fase 5](docs/fase-5/README.md).
- [Implementación y límites de la fase 6](docs/fase-6/README.md).
- [Prototipo navegable](prototipo/index.html).

## Fase 1. Definición del negocio y alcance

Las categorías iniciales son Tecnología, Ropa y Artículos para el hogar, y el lanzamiento cubrirá toda Bolivia. El catálogo, las reglas de publicación y las 6 horas semanales de operación ya están confirmados. El plan del piloto ajusta las metas a esa capacidad. Completar la definición del público y las normas de contacto y completar excepciones, titularidad en soporte sensible y procedimientos de apertura y ausencia. Horario y soporte están implementados en fase 6.

Entregables: alcance, mapa de actores, catálogo de subcategorías, reglas de publicación y comerciales, plan del piloto, backlog y registro de decisiones.

Cierre: con el catálogo, las reglas de publicación y la disponibilidad del operador único ya confirmados, resolver las reglas operativas pendientes y la capacidad de desarrollo, conservando el plan del piloto ajustado. El horario es lunes a miércoles, 19:00–21:00 Bolivia; fechas y excepciones deben definirse antes de abrir, sin confundir horas de operación con horas de desarrollo. La viabilidad de un proveedor de pagos deja de ser un requisito de esta fase porque el MVP no procesa pagos.

## Fase 2. Experiencia de usuario y modelo de datos

Diseñar inicio, catálogo, filtros, ficha de anuncio, perfiles, publicación, gestión de anuncios, bandeja de conversaciones y administración. Incluir estados de error, anuncios retirados y usuarios bloqueados.

Modelar usuarios, perfiles de vendedor, categorías, ubicaciones, anuncios, imágenes, conversaciones, mensajes, bloqueos, reportes y acciones de moderación. Los estados comerciales declarados por los usuarios no acreditan una venta verificada por la plataforma.

Entregables: prototipo navegable, modelo de datos y matriz de permisos.

Preparados: [experiencia y recorridos](docs/fase-2/experiencia-usuario.md), [modelo relacional](docs/fase-2/modelo-datos.md), [permisos](docs/fase-2/permisos.md), [decisiones de diseño](docs/fase-2/decisiones-diseno.md), [prototipo local](prototipo/index.html) y [resultados de validación](docs/fase-2/validacion.md). El prototipo es independiente del backend incorporado en la fase 3.

Cierre: los recorridos de publicación, contacto y moderación están representados, incluida la protección de las conversaciones privadas.

## Fase 3. Base Laravel y cuentas

Configurar Laravel, base de datos, almacenamiento, correo, colas y entorno de pruebas. Implementar registro, acceso, recuperación de contraseña, verificación de correo, permisos y protección de administración.

Entregables: aplicación base y flujo de verificación automatizado.

Implementado: Laravel, Fortify, Livewire, SQLite local, cuentas, perfiles propios, permisos internos, segundo factor, tablas de infraestructura y 36 pruebas del backend. Preparados el flujo CI SQLite/PostgreSQL y una plantilla de staging. No hay despliegue remoto ni entrega SMTP configurada; PostgreSQL y CI remoto aún no se han ejecutado. Ver [entrega y límites](docs/fase-3/README.md).

Cierre: cada perfil accede únicamente a sus recursos autorizados. La documentación permite configurar una copia nueva del proyecto.

## Fase 4. Publicación y búsqueda de anuncios

Implementar perfiles de vendedor, categorías y subcategorías, ubicación, anuncios, imágenes, precio en BOB, condición, disponibilidad declarada, búsqueda, filtros y moderación. Ofrecer gestión de anuncios publicados, pausados y marcados como vendidos según las reglas de publicación.

Entregable: catálogo funcional con anuncios de particulares y empresas.

Implementado localmente: catálogo confirmado, ubicación nacional municipal/TIOC, revisiones inmutables, imágenes privadas, precios exactos en BOB, cuotas transaccionales, revisión motivada con 2FA, búsqueda y filtros y estados de RP-10. La suite incluye 80 pruebas del backend y 14 del prototipo. Ver [resultado de fase 4](docs/fase-4/README.md). Mensajería, gestión integral de cuentas y lanzamiento continúan en sus fases correspondientes.

Cierre: un usuario publica un anuncio, otro lo encuentra y ningún vendedor puede modificar anuncios ajenos.

## Fase 5. Mensajería y confianza

Implementar conversaciones privadas vinculadas al anuncio, mensajes de texto persistidos, bandeja de entrada, avisos de mensajes y controles contra abuso. Incorporar bloqueo de usuarios y reporte de mensajes o anuncios.

Implementado localmente: conversaciones únicas por anuncio/comprador, texto cifrado en almacenamiento, bandeja, cursores de consulta, sondeo visible cada diez segundos, bloqueo en ambas direcciones, cuotas transaccionales y reintentos sin duplicados. Reportes de anuncios y mensajes con asignación, permiso, 2FA, evidencia mínima y auditoría. Avisos genéricos mediante salida persistida y cola después del commit; el correo está desactivado por defecto. La suite acumulada comprende 125 pruebas de Laravel y 14 del prototipo. Ver [entrega](docs/fase-5/README.md) y [contrato](docs/mensajeria.md).

Se comprobó en navegador contacto, respuesta, bloqueo/desbloqueo, cursores, vista móvil y cierre de reporte con cuentas ficticias aisladas. Los archivos adjuntos y las llamadas quedan fuera del alcance inicial. SMTP externo, conservación y procedimientos de apertura siguen pendientes; implementar la fase no abre el piloto.

Entregable: contacto interno entre comprador y vendedor, con controles de acceso y moderación.

Cierre: únicamente los participantes autorizados pueden consultar una conversación; el bloqueo impide nuevos mensajes y los reportes pueden ser atendidos.

## Fase 6. Operación y administración

Crear herramientas para revisar publicaciones, resolver reportes, suspender cuentas y registrar decisiones de moderación. Añadir métricas de anuncios, conversaciones, tiempos de respuesta e incidencias, junto con un canal de soporte.

Implementado: retirada coordinada por suspensión y rehabilitación sin republicación; evaluación explícita de reportes; soporte público por referencia/código y atención asignada; incidencias y pausas reversibles de admisión; métricas por cohortes maduras y capturas semanales. Horario confirmado: lunes a miércoles, 19:00–21:00, Bolivia. Son 155 pruebas acumuladas de Laravel y 14 del prototipo, además de revisión en navegador. Ver [entrega de fase 6](docs/fase-6/README.md) y [manual](docs/operacion-del-piloto.md). No se abre el piloto ni se consideran validados SMTP, PostgreSQL, CI o restauración remotos.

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

Laravel 13, Fortify, Livewire 4 y Tailwind 4 están instalados, con versiones fijadas en los archivos de dependencias. SQLite está operativo para desarrollo; PostgreSQL 17 es la integración preparada pendiente de ejecutar. Correo local por log, almacenamiento privado y colas en base de datos permiten desarrollar sin servicios externos contratados. El alojamiento y los proveedores de producción siguen pendientes; ver [decisión técnica](docs/decisiones/0001-base-laravel-y-autenticacion.md).

La estimación inicial de 16–20 semanas correspondía a un alcance con pagos. Debe recalcularse al cerrar la fase 1, considerando la mensajería interna, las categorías, el equipo y su dedicación. No hay una fecha de lanzamiento comprometida.

## Evolución posterior

Favoritos, valoraciones con una política de verificación definida, anuncios destacados, planes para vendedores, mensajería en tiempo real, archivos adjuntos y nuevas categorías. Incorporar pagos de productos o cobrar por servicios de la plataforma requerirá una definición comercial y técnica específica.
