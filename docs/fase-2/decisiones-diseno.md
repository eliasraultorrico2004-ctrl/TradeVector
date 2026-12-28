# Fase 2: decisiones y supuestos de diseño

Estado: base técnica y de experiencia definida para desarrollar el diseño autorizado. Estas decisiones no cambian las reglas de publicación confirmadas ni representan funciones de producción ya implementadas.

| ID | Decisión de diseño | Motivo y alcance |
| --- | --- | --- |
| DD-01 | Aplicación Laravel organizada por cuentas, catálogo, anuncios, conversaciones y moderación | Mantener responsabilidades claras y evitar servicios distribuidos innecesarios para el piloto. Versión y dependencias se verificarán al instalar. |
| DD-02 | Diseñar el esquema relacional tomando PostgreSQL como base de trabajo | Expresar relaciones, restricciones e índices; sigue siendo una elección técnica de diseño, sin proveedor contratado ni base instalada. |
| DD-03 | Una cuenta puede interesarse por productos y tener un perfil de vendedor | Evitar cuentas distintas para comprar y vender. Los permisos de moderación y administración se asignan explícitamente y no se obtienen desde el registro público. |
| DD-04 | Revisiones inmutables de las ofertas y solicitudes de revisión separadas | Conservar qué se envió y aprobó. Editar una oferta publicada la retira del catálogo mientras se revisa, según RP-09. |
| DD-05 | Conversación única por anuncio e interesado, con dos participantes | Resolver duplicados, acceso privado y continuidad del historial. No permitir conversaciones con uno mismo ni una tercera persona añadida por una petición manipulada. |
| DD-06 | Mensajes de texto inmutables y actualización periódica cuando la bandeja esté visible | Evitar archivos y complejidad de tiempo real en el MVP. No editar ni borrar mensajes directamente; la conservación definitiva requiere política pendiente. El intervalo operativo será configurable. La simulación usa un límite de 2.000 caracteres por mensaje; los límites reales de longitud y frecuencia se fijarán de forma centralizada antes de implementación. |
| DD-07 | Moderación consulta el mensaje reportado y la evidencia mínima del caso, sin explorar el resto de conversaciones | Aplicar acceso mínimo. Los administradores no reciben una puerta de acceso global a mensajes por su rol. El procedimiento de conservación y acceso a evidencias requiere revisión antes de implementación. |
| DD-08 | Perfil público con nombre visible, tipo de vendedor y ubicación aproximada | No publicar email, teléfono ni dirección exacta. Para empresas, el nombre comercial no es una certificación; no recoger documentos fiscales ni de identidad hasta definir necesidad y procedimiento. |
| DD-09 | Sin borrado definitivo automático de cuentas con historial | Ofrecer solicitud de cierre y deshabilitar nuevas acciones según el proceso que se defina. Retención, anonimización y evidencias deben resolverse antes de implementar eliminaciones permanentes. |
| DD-10 | Ubicación como departamento y localidad, sin limitar el piloto a ciudades elegidas | Mantener cobertura nacional. Las localidades del prototipo son ejemplos, no el catálogo completo para producción. Preparar y validar el catálogo nacional antes de cargar datos reales. |
| DD-11 | Operación administrativa dentro de las sesiones de lunes a miércoles | Mostrar horarios reales y medir primeras actuaciones con el calendario del piloto. La respuesta del vendedor mantiene su indicador independiente en horas transcurridas. |
| DD-12 | Prototipo sin servicios externos ni persistencia entre recargas | Permitir inspección local sin cuentas, envío de correos ni exposición de datos. Los cambios de la simulación se pierden al recargar y no se suben a GitHub automáticamente. |

## Límites que siguen pendientes

Los umbrales de nuevos contactos y mensajes deberán fijarse de forma configurable antes de abrir la mensajería real. No se inventa una aprobación de estos límites. Los cupos de 20 anuncios activos y 10 solicitudes de revisión por 24 horas sí están confirmados y se conservan.

La precisión pública de la ubicación se fija para este diseño en departamento y localidad, sin domicilio. El canal efectivo de soporte y las franjas de las sesiones de atención todavía deben determinarse. No se muestra un número, correo o horario concreto inexistente.

DD-07 y DD-09 permiten diseñar estructura y permisos, pero no autorizan acceso indiscriminado a conversaciones, conservación indefinida ni borrado destructivo. Deben convertirse en políticas operativas explícitas antes de construir esos procedimientos. La fase 3 solo incorpora estados de cuenta y permisos, sin automatizar conservación, evidencias ni eliminación.

## Consecuencias para la implementación

Separar autorización de presentación, centralizar reglas y parámetros, tratar transiciones como acciones de negocio y usar transacciones en operaciones que compiten. Los identificadores públicos difíciles de adivinar pueden reducir exposición incidental, pero nunca sustituyen comprobar permisos.

La experiencia visual utiliza TradeVector como marca provisional. La paleta, tipografía y distribución son propuestas de diseño revisables y no una identidad comercial aprobada.
