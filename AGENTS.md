# Instrucciones de ingeniería y documentación del proyecto

## Alcance

Estas instrucciones se aplican a todo el código propio que se genere, modifique o refactorice en este repositorio, incluidos backend, frontend, migraciones, pruebas, scripts y configuración. Las establece el propietario del proyecto y deben seguirse durante el desarrollo en VS Code y con asistentes de programación.

Trabajar con criterios de ingeniería de software senior: claridad, mantenibilidad, seguridad, escalabilidad proporcional a las necesidades y documentación técnica profesional. El objetivo es que cualquier desarrollador pueda comprender y mantener el proyecto sin depender de su autor original.

## Idioma y calidad de la documentación

- Escribir en español los comentarios, PHPDoc, JSDoc y la documentación técnica propia del proyecto.
- Respetar los nombres, etiquetas y sintaxis que exijan Laravel, PHP, JavaScript y las herramientas utilizadas. No traducir identificadores públicos de dependencias ni modificar código de terceros para cumplir esta norma.
- Explicar la intención, las reglas de negocio, las restricciones y las decisiones relevantes. Evitar comentarios que únicamente repitan lo que ya expresa una instrucción evidente.
- Mantener comentarios y documentación sincronizados con el comportamiento real en el mismo cambio que modifica el código. Corregir o eliminar explicaciones obsoletas.
- Usar lenguaje preciso, ejemplos concretos y terminología consistente. Identificar expresamente los supuestos y las decisiones pendientes; no describir funciones futuras como si ya estuvieran implementadas.

## Documentación del código

- Documentar la responsabilidad de las clases, servicios, componentes y módulos propios mediante el formato adecuado al lenguaje.
- Documentar el propósito y contrato de las funciones y métodos propios: parámetros, resultado, excepciones relevantes, efectos secundarios y precondiciones cuando correspondan. Utilizar PHPDoc o JSDoc según proceda y evitar duplicar tipos que ya estén expresados de forma suficiente por el lenguaje.
- Comentar los bloques con lógica de negocio o técnica no evidente, indicando por qué existen y qué condiciones deben preservar.
- En controladores y acciones, explicar las reglas y transiciones que se aplican; en policies y middleware, los criterios de autorización; en jobs y eventos, los efectos, condiciones de ejecución y comportamiento ante reintentos.
- En pagos, pedidos e inventario, documentar estados, comisiones, redondeos, transacciones, concurrencia, reservas, idempotencia y tratamiento de fallos cuando formen parte del cambio.
- En migraciones, explicar las restricciones, índices o decisiones de modelado que no resulten evidentes, así como las consecuencias de una reversión cuando sean relevantes.
- En frontend, documentar las responsabilidades y contratos de los componentes, sus estados y los comportamientos no evidentes de accesibilidad o interacción.
- En pruebas, describir en español el comportamiento o escenario comprobado mediante nombres o descripciones compatibles con la herramienta; explicar preparaciones o verificaciones complejas cuando sea necesario.
- No incluir contraseñas, tokens, datos personales ni otros secretos en comentarios, documentación o ejemplos. Usar valores ficticios claramente identificados.

## Documentación del proyecto

Crear y mantener los siguientes documentos conforme se implementen sus contenidos:

- `README.md`: objetivo, requisitos, instalación, configuración, ejecución local y comandos de verificación. Las instrucciones deben poder seguirse desde una copia nueva del repositorio.
- `docs/arquitectura.md`: estructura y responsabilidades de los módulos, dependencias, modelo de datos y flujos principales.
- `docs/reglas-de-negocio.md`: reglas implementadas, estados, transiciones, permisos y excepciones del dominio.
- `docs/desarrollo.md`: convenciones de código y documentación, pruebas y flujo de trabajo.
- `docs/operacion.md`: despliegue, colas, tareas programadas, observabilidad, copias de seguridad, restauración y gestión de incidencias, cuando estos elementos existan.
- `docs/decisiones/`: registros breves de decisiones arquitectónicas relevantes, con contexto, alternativas, elección y consecuencias.
- Documentación de contratos e integraciones cuando existan APIs, webhooks o servicios externos: autenticación, entradas, salidas, errores y reintentos aplicables.

Mantener ejemplos de configuración sin secretos y documentar las variables de entorno propias cuando se incorporen. Enlazar los documentos desde el README conforme se creen. Evitar documentos vacíos o descripciones de una arquitectura aún no implementada.

## Criterios para completar un cambio

1. El código es comprensible, mantiene responsabilidades claras y respeta las convenciones del proyecto y del framework.
2. Los comentarios y la documentación exigidos están escritos en español y explican el comportamiento real.
3. Las reglas, contratos, configuración y decisiones afectados se actualizan junto con el código.
4. Las verificaciones adecuadas al cambio se ejecutan y sus resultados se comunican; si alguna no puede realizarse, se indica la limitación.
5. La entrega explica qué cambió, por qué, cómo se verificó y qué limitaciones relevantes permanecen.
