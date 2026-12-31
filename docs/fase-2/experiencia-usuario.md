# Fase 2: experiencia de usuario y recorridos

Estado: diseño del MVP, sin aplicación Laravel implementada. Referencias: [alcance](../fase-1/alcance.md), [publicación](../fase-1/reglas-publicacion.md), [permisos](permisos.md) y [supuestos](decisiones-diseno.md).

## Estructura de navegación

La navegación pública ofrece Explorar, Publicar, Mensajes y Ayuda. Publicar o escribir solicita acceso cuando no hay sesión verificada. Mis anuncios y los mensajes son privados. Moderación solo aparece a usuarios con ese permiso; ocultar el enlace no sustituye la autorización del servidor.

La búsqueda conserva texto, categoría, subcategoría, departamento, localidad y precio. Cambiar de categoría reinicia la subcategoría incompatible; cambiar de departamento reinicia la localidad. Filtros sin resultados muestran una explicación y una acción para limpiarlos. La paginación no debe perder la selección.

## Pantallas y estados

| ID | Pantalla | Información y acciones | Estados necesarios |
| --- | --- | --- | --- |
| UX-01 | Inicio y catálogo | Búsqueda, categorías, filtros, fichas con precio BOB, condición y ubicación | Carga, resultados, vacío, error y paginación. |
| UX-02 | Ficha de anuncio | Imágenes, descripción, condición, vendedor, precio, negociable y contacto | Publicado; no disponible sin contenido público si deja de estar publicado. |
| UX-03 | Acceso y verificación | Registro, acceso, recuperación, verificación y retorno al anuncio original | Credenciales incorrectas, correo pendiente y cuenta suspendida. El prototipo solo simula la entrada. |
| UX-04 | Perfil de vendedor | Particular o empresa, nombre visible, presentación y ubicación | Incompleto, editable por propietario y vista pública sin datos privados. |
| UX-05 | Publicación y edición | Producto, clasificación, condición, precio, ubicación y fotos; guardar borrador o enviar | Borrador incompleto permitido; errores localizados; fotos inválidas; cupos agotados; solicitud enviada. |
| UX-06 | Mis anuncios | Lista propia por estado y acciones permitidas | Borrador, revisión, rechazo con motivo, publicado, pausado, vendido y retirado. |
| UX-07 | Bandeja privada | Conversaciones propias, anuncio y último mensaje | Vacía, mensajes pendientes de lectura y cuenta sin acceso. |
| UX-08 | Conversación | Texto, contexto mínimo del anuncio, enviar, bloquear y reportar | Envío en curso, fallo con reintento, bloqueada, anuncio cerrado y cuenta suspendida. |
| UX-09 | Reporte | Objetivo, motivo y descripción del caso | Validación, confirmación y fallo; identidad del denunciante no se muestra al denunciado. |
| UX-10 | Revisión de anuncios | Solicitud y versión enviada, fotos, aprobar o rechazar con motivo | Cola vacía, solicitud retirada, decisión concurrente y error. |
| UX-11 | Reportes administrativos | Evidencia mínima, prioridad, primera evaluación y resolución motivada | Nuevo, evaluado, resuelto, desestimado y acceso denegado a conversaciones completas. |
| UX-12 | Ayuda y normas | Reglas, privacidad y días de atención | Horario confirmado 19:00–21:00 lunes–miércoles Bolivia y soporte implementado en fase 6; sin atención programada de jueves a domingo. |

## Recorridos de referencia

```mermaid
flowchart LR
    A[Explorar] --> B[Filtrar por categoría y ubicación]
    B --> C[Ficha publicada]
    C --> D{Cuenta verificada}
    D -->|No| E[Acceso y verificación]
    E --> F[Volver al anuncio]
    F --> G[Crear o recuperar conversación]
    D -->|Sí| G
    G --> H[Enviar y recibir texto]
    H --> I[Acuerdo fuera de la plataforma]
```

```mermaid
flowchart LR
    A[Perfil de vendedor] --> B[Borrador]
    B --> C[Validar y comprobar cupos]
    C --> D[Solicitud de revisión]
    D --> E{Moderación}
    E -->|Aprueba| F[Anuncio público]
    E -->|Rechaza con motivo| G[Corregir borrador]
    G --> C
    F --> H{Propietario}
    H -->|Edita oferta| D
    H -->|Pausa| I[Sin nuevas conversaciones]
    H -->|Marca vendido| I
```

## Reglas de interacción

- Iniciar una conversación requiere volver a comprobar que el anuncio sigue publicado y que ninguna cuenta esté bloqueada o suspendida. Mostrar «Enviado» solo después de persistir el mensaje en producción.
- Una conversación existente puede seguir, según el supuesto DD-05 y las reglas pendientes, aunque el anuncio se pause o venda, salvo bloqueo o suspensión. Mostrar que la oferta ya no está disponible; no exponer por esa vía una edición retirada del catálogo.
- La ficha pública no debe seguir mostrando contenido porque el usuario conserve una URL o exista una copia en caché. La revisión de imágenes y metadatos forma parte del control de publicación.
- Antes de pausar, vender o retirar, explicar el resultado y permitir cancelar la acción. Marcar vendido no registra un pago ni permite reactivar el mismo anuncio.
- Las actuaciones de moderación piden un motivo cuando corresponde y muestran el resultado registrado. Una decisión ya tomada por otra sesión exige refrescar; no sobrescribirla silenciosamente.
- Evitar perder la descripción ante un error de validación. Las imágenes seleccionadas se indican con nombre, orden y posibilidad de quitar; el borrador incompleto no se envía accidentalmente a revisión.

## Diseño visual y accesibilidad

Diseño móvil primero, con controles etiquetados, foco visible, mensajes de error asociados al campo, navegación por teclado y estados identificados por texto además de color. En escritorio el catálogo usa una cuadrícula; en móvil los filtros y las acciones se apilan sin ocultar funciones esenciales.

El prototipo emplea ilustraciones locales de productos y datos ficticios, sin fotografías de personas ni recursos externos. Una barra separada identifica la simulación y permite elegir perfil o reiniciar; estos controles de revisión no formarán parte del flujo de la aplicación pública.

## Qué representa el prototipo

Permite recorrer catálogo, detalle, acceso simulado, publicación, anuncios propios, conversaciones, bloqueo, reporte y moderación. La carga de fotos se valida localmente con fines de demostración; no existe un almacenamiento seguro de producción ni un envío real de correos.

Los procedimientos de alta real, recuperación de contraseña, verificaciones de identidad, cierre de cuenta y tratamiento definitivo de evidencias están documentados como límites; no se simulan como servicios ya disponibles.
