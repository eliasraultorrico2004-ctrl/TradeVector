# Fase 2: escenarios y resultados de validación

Estado: comprobaciones del diseño y del prototipo local. Los resultados no equivalen a pruebas de una aplicación Laravel, una base de datos o una infraestructura de producción.

## Verificaciones ejecutadas

Se ejecutó comprobación de sintaxis de los tres archivos JavaScript y la suite `node --test prototipo/dominio.test.cjs`, con 14 escenarios aprobados. La suite compara además los 24 códigos y nombres del catálogo con la documentación confirmada.

Se abrió el prototipo mediante un servidor restringido a su carpeta y a 127.0.0.1, y se revisó en navegador. El primer intento de servidor dentro del entorno restringido no respondió; la validación HTTP se completó con el servidor local autorizado. No se alteraron ajustes del navegador ni del sistema.

| Escenario | Resultado observado |
| --- | --- |
| Inicio sin fragmento de navegación | Se corrigió la ruta inicial vacía y se verificó que muestra el catálogo. |
| Categoría Tecnología y subcategoría Celulares | El catálogo pasa de nueve ofertas públicas a tres y después a una, conservando clasificación coherente. |
| Contacto como visitante | Solicita acceso simulado y recupera el destino tras elegir una cuenta. |
| Envío de mensaje | El texto aparece como enviado en la conversación propia y permanece en memoria. |
| Bloqueo | El historial sigue visible y se deshabilita el envío. |
| Cambio a moderación sobre una URL de conversación ajena | La conversación se muestra como no disponible, sin exponer su texto. |
| Reporte de un mensaje | Moderación muestra exclusivamente el texto reportado y el motivo del caso, sin el resto del historial. |
| Publicación incompleta | Marca campos inválidos, mantiene el formulario y enfoca el primer error. |
| Edición de una oferta publicada | Pasa a revisión; la URL pública anterior deja de mostrar la oferta. |
| Nueva publicación completa con archivo PNG local | Conserva tipo de vendedor al cambiar de categoría, acepta la foto válida y crea una solicitud pendiente. |
| Aprobación y cierre como vendido | La solicitud aprobada aparece como propia publicada; marcar vendido la cierra y no ofrece reactivación. |
| Inspección y rechazo de una solicitud | El moderador despliega las imágenes y rechaza con motivo; el propietario ve ese motivo y la opción de corregir. |
| Conversación existente tras pausar el anuncio | Se mantiene el historial y el envío entre participantes activos; aparece el aviso de que la oferta ya no está disponible. |
| Catálogo en viewport de 390 y 320 píxeles | Sin desbordamiento horizontal en las mediciones de ancho del documento. |
| Publicación y mensajería en viewport de 320 píxeles | Sin desbordamiento horizontal; las funciones mantienen su estructura accesible. |
| Consola del navegador durante los recorridos | Sin advertencias ni errores registrados en las comprobaciones realizadas. |

## Cobertura automatizada

Catálogo, visibilidad pública, búsqueda combinada, importes en centavos, validación de oferta, condición reacondicionada, transiciones, pertenencia a conversaciones, bloqueos en ambas direcciones, cierre de anuncios, suspensión, cupos activos, ventana móvil de 24 horas y vencimiento por sesiones. Son 14 pruebas, algunas con varias verificaciones dentro de un mismo escenario.

## Correcciones durante la revisión

Se corrigieron la ruta de inicio vacía, la preservación del tipo de vendedor al refrescar selectores, el enlace para saltar al contenido y descripciones de ejemplo inconsistentes. La revisión de ofertas incorpora una sección desplegable para inspeccionar sus imágenes, comprobada en la revisión final de interfaz junto con el rechazo motivado.

## Límites y comprobaciones del backend

La [fase 3](../fase-3/README.md) verifica cuentas, perfiles propios, segundo factor y cola persistida. Los escenarios comerciales siguientes se mantienen para las fases que implementen cada dominio; no son funcionalidades presentes en la base actual.

- Mantener las pruebas de propiedad de perfiles y ampliar policies y filtrado real a anuncios y conversaciones; el selector de la simulación no es autenticación.
- Probar transacciones y carreras al enviar solicitudes, decidir moderación, iniciar contactos, bloquear y enviar mensajes. Las pruebas puras no ejecutan concurrencia en base de datos.
- Implementar revisiones inmutables y auditoría persistente. El prototipo conserva solo el estado actual y un historial local simplificado.
- Implementar almacenamiento privado, derivados, eliminación de metadatos, rechazo de imágenes animadas y análisis seguro de archivos. El prototipo comprueba formato básico, tamaño y dimensiones; no sustituye un procesamiento de imágenes de producción.
- Validar idempotencia con reintentos reales, colas y notificaciones, además de fallos de red.
- Completar pruebas de teclado, lectores de pantalla, contraste y navegadores antes de declarar conformidad de accesibilidad. El reflujo sin desbordamiento no acredita por sí solo esa conformidad.
- Resolver conservación de datos, cierre de cuentas y acceso a evidencias antes de automatizar procedimientos definitivos.
- Validar y cargar ubicaciones de todo el país; el prototipo solo utiliza ejemplos.

La revisión visual del propietario permanece pendiente y podrá ajustar presentación sin reabrir automáticamente las reglas de negocio confirmadas.
