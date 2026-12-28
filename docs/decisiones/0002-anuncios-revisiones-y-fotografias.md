# ADR 0002: revisiones, cupos y fotografías de anuncios

Estado: implementada en fase 4, autorizada por el propietario. No cambia RP-01 a RP-14 ni declara resueltos proveedores o condiciones de lanzamiento.

## Contexto

Una oferta solo puede mostrarse tras revisión y cualquier edición pública necesita otra aprobación. Los cupos se aplican por cuenta incluso con peticiones simultáneas. Retirar enlaces del HTML no basta para revocar fotografías públicas. La aplicación local utiliza SQLite; la integración PostgreSQL sigue preparada pero no ejecutada.

## Elección

Conservar identidad y disponibilidad en `listings`, contenido en `listing_revisions`, imágenes ordenadas por revisión y cada envío en `review_requests`. El enlace a la revisión actual tiene clave foránea compuesta que exige pertenencia al mismo anuncio. Un índice único parcial admite una sola solicitud pendiente por oferta. Las decisiones de moderación se añaden al historial, sin sobrescribirlo.

Adquirir bloqueos en orden cuenta vendedora → anuncio → solicitud. Serializar cupos por cuenta en PostgreSQL y usar transacciones SQLite `IMMEDIATE` con espera de bloqueo de cinco segundos. Revalidar versión esperada, permisos, estado y catálogo dentro de la transacción. Reintentar conflictos de concurrencia reconocidos por Laravel como máximo tres veces; un formulario obsoleto responde 409 y no repite la acción.

El precio se convierte con operaciones de cadena y enteros, sin floats. Su techo técnico es el entero seguro del prototipo (9.007.199.254.740.991 centavos), no una política comercial de precios. Se cuentan caracteres Unicode con las reglas de Laravel/mbstring. La explicación del reacondicionamiento necesita 20 caracteres; los motivos registrados, 10, como validación técnica de contenido mínimo.

Procesar fotografías con GD y límites de bytes/píxeles antes de decodificar. Detectar chunks de animación PNG/WebP, generar WebP nuevo sin metadatos y mantener original y derivado privados. Preparar archivos antes de bloquear; compensar objetos nuevos si falla la validación o persistencia. Una ruta comprueba pertenencia y visibilidad actual para cada entrega, sin caché y sin aceptar rutas del navegador. Compartir la comprobación de 2FA entre middleware e imágenes de revisión.

El catálogo geográfico se incluye como instantánea nacional del INE sin geometrías. Municipio/TIOC aproxima la ubicación; los códigos son propios y no se anuncian como códigos oficiales. Ver [procedencia](../../database/data/README.md).

## Alternativas y consecuencias

- Sobrescribir anuncios: simplifica tablas, pero pierde qué contenido se evaluó y permite publicar versiones no revisadas. Se descarta.
- Archivos públicos permanentes: facilitan CDN, pero no comprueban retiradas en cada entrega. Se descartan para este piloto.
- Motor externo de búsqueda: no se necesita todavía. Se consulta SQL con paginación, texto normalizado y comodines escapados; medir antes de sustituirlo.
- Usar solo comprobaciones de interfaz: no protege cupos, pertenencias o ediciones simultáneas. La autoridad permanece en el servidor y la base.

Los instantes de anuncios, solicitudes y moderación se guardan en UTC mediante un cast explícito y se presentan en hora de Bolivia. La auditoría de cuentas preexistente conserva su convención temporal para no reinterpretar registros anteriores sin migración.

Las comprobaciones semánticas son humanas, con lista obligatoria para aprobar; no se promete detección automática de documentos, QR, falsificaciones o duplicados. La retención de originales e historial necesita política antes del piloto; no se incorpora limpieza destructiva automática.

## Evidencia y límites

Pruebas HTTP y binarias, integridad relacional y competencia real entre dos procesos SQLite. La matriz CI conserva PostgreSQL, pero no se ha ejecutado remotamente ni se ha acreditado concurrencia sobre esa base.

Fuentes: [validación Laravel](https://laravel.com/php/docs/13.x/validation), [transacciones Laravel](https://laravel.com/php/docs/13.x/database) y [fuente pública INE](https://cpv2024.ine.gob.bo/).
