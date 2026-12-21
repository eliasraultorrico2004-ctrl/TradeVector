# Prototipo navegable de TradeVector

Prototipo local de la fase 2, con datos ficticios y marca provisional. No es una aplicación Laravel ni incluye autenticación, servidor de mensajes o base de datos reales.

## Abrir

Abrir [index.html](index.html) en un navegador desde VS Code o el explorador de archivos. Los recursos están en la misma carpeta y no requieren instalación ni conexión a servicios externos.

Si se prefiere servirlo por HTTP, desde la raíz del proyecto ejecutar `python -m http.server 8766 --bind 127.0.0.1 --directory prototipo` y abrir `http://127.0.0.1:8766/`. Este comando sirve únicamente la carpeta del prototipo en la interfaz local y no inicia Laravel. Si ya está iniciado, utilizar la dirección existente sin abrir otro servidor en el mismo puerto.

## Recorridos

1. Como visitante, filtrar anuncios y abrir una ficha; intentar contactar y usar el acceso simulado.
2. Como vendedor, guardar un borrador o enviar una publicación con datos completos y una foto local válida.
3. Como moderador, revisar la solicitud y aprobarla o rechazarla con motivo.
4. Como interesado, escribir al vendedor; alternar entre las dos cuentas para responder, bloquear o reportar.
5. Volver al vendedor para pausar o marcar vendido y comprobar el resultado público y las conversaciones existentes.

La barra de simulación permite cambiar de perfil y reiniciar. No forma parte del producto final. Las acciones solo modifican memoria de la pestaña y se pierden al recargar. Las fotos elegidas no se envían y no se conserva su archivo entre recargas.

## Archivos

- `index.html`: estructura accesible y punto de entrada.
- `estilos.css`: diseño visual adaptable a móvil y escritorio.
- `datos.js`: ejemplos ficticios y catálogo de las 24 subcategorías.
- `dominio.js`: reglas puras de filtros, validación y transiciones de la simulación.
- `app.js`: navegación, vistas y acciones locales, con comentarios en español.
- `dominio.test.cjs`: escenarios de negocio ejecutables con `node --test prototipo/dominio.test.cjs` desde la raíz. No requieren instalar dependencias.
- `pruebas/imagen-valida.png`: imagen mínima sintética usada únicamente para comprobar la selección de fotos; no es una fotografía de producto publicable.

Los controles de frontend no sustituyen policies, transacciones o validación del futuro servidor. Las restricciones y el esquema real se describen en [fase 2](../docs/fase-2/README.md).
