# TradeVector

Nombre de trabajo tomado de la carpeta del proyecto; la marca pública está pendiente de definición.

Marketplace de anuncios de productos físicos con cobertura en toda Bolivia y precios en bolivianos (BOB). Las categorías iniciales serán Tecnología, Ropa y Artículos para el hogar. Particulares y empresas podrán publicar anuncios y contactar mediante mensajería interna. El piloto será gratuito y el pago de los productos se acordará fuera de la web.

## Estado actual

Fase 1: base del negocio confirmada, con pendientes operativos identificados. Fase 2: diseño documentado y prototipo navegable preparado y verificado. La revisión visual del propietario sigue pendiente. Todavía no hay una aplicación Laravel instalada ni una base de datos de producción.

El propietario ha confirmado las 24 subcategorías y las reglas de publicación RP-01 a RP-14, y operará el piloto solo inicialmente, 2 horas al día de lunes a miércoles: 6 horas semanales. El plan del piloto, versión 2, ajusta las metas a 10 vendedores activos, 30 anuncios y 20 conversaciones durante seis semanas, más una semana de preparación. La atención administrativa se mide por sesiones programadas; de jueves a domingo no hay atención humana prevista. Las franjas exactas y las fechas siguen pendientes.

## Revisar el prototipo

Abrir [prototipo/index.html](prototipo/index.html) en un navegador o seguir las [instrucciones de revisión local](prototipo/README.md). Incluye datos ficticios y cambio de perfil para recorrer publicación, búsqueda, conversaciones y moderación. Los cambios se pierden al recargar y no se envían datos a servicios externos.

Con Node.js disponible, ejecutar `node --test prototipo/dominio.test.cjs` desde la raíz para verificar las reglas de la simulación. Las comprobaciones de frontend no acreditan seguridad ni persistencia del servidor futuro.

## Documentación

- [Plan por fases](PLAN_MARKETPLACE.md).
- [Alcance del MVP y mapa de actores](docs/fase-1/alcance.md).
- [Reglas comerciales y pendientes operativos](docs/fase-1/reglas-comerciales.md).
- [Catálogo de categorías y subcategorías confirmado](docs/fase-1/catalogo-categorias.md).
- [Reglas de publicación confirmadas](docs/fase-1/reglas-publicacion.md).
- [Objetivos, duración y responsables del piloto](docs/fase-1/piloto.md).
- [Backlog priorizado y criterios de aceptación](docs/fase-1/backlog.md).
- [Decisiones confirmadas, pendientes y cierre de fase](docs/fase-1/decisiones.md).
- [Normas de ingeniería y documentación en español](AGENTS.md).
- [Entregables de la fase 2](docs/fase-2/README.md).
- [Modelo de datos](docs/fase-2/modelo-datos.md) y [matriz de permisos](docs/fase-2/permisos.md).
- [Arquitectura prevista](docs/arquitectura.md) y [procedimiento de desarrollo](docs/desarrollo.md).

Los documentos distinguen decisiones confirmadas, supuestos de diseño y cuestiones pendientes. El prototipo implementa interacciones locales de revisión; las funcionalidades de Laravel, el almacenamiento y los servicios reales todavía no están implementados. Sus requisitos de instalación y comandos se añadirán en la fase 3.
