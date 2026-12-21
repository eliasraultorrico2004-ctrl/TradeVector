# Fase 1: registro de decisiones y pendientes

Estado de la fase: en curso. Fuente de las confirmaciones: respuestas del propietario durante la definición inicial. Las propuestas del equipo no equivalen a confirmaciones del propietario.

## Decisiones confirmadas

| ID | Decisión | Consecuencia en el alcance |
| --- | --- | --- |
| DC-01 | Utilizar Laravel y documentar el código propio en español | Aplicar las normas de AGENTS.md durante todo el desarrollo. |
| DC-02 | Ofrecer productos físicos | Modelar anuncios de productos; excluir servicios, reservas y descargas. |
| DC-03 | Lanzar para Bolivia con precios en bolivianos | Usar BOB en precios; la cobertura nacional se concreta en DC-09. |
| DC-04 | Permitir vendedores particulares y empresas | Incluir ambos tipos de perfil; determinar sus datos y verificaciones. |
| DC-05 | Acordar las ventas fuera de la web | Excluir carrito, checkout, pagos de productos, comisiones y liquidaciones. |
| DC-06 | Contacto mediante mensajería interna | Incluir conversaciones privadas y controles contra abuso en el MVP. |
| DC-07 | Piloto gratuito y monetización posterior | No incorporar cobros por publicación ni por contacto en el piloto. |
| DC-08 | Empezar con Tecnología, Ropa y Artículos para el hogar | Limitar el catálogo inicial a estas tres categorías; concretar las subcategorías y los productos excluidos o restringidos. |
| DC-09 | Lanzar en toda Bolivia | Permitir publicación, búsqueda y contacto con cobertura nacional, sin restringir el piloto a ciudades específicas; no implica logística gestionada por la plataforma. |

## Decisiones pendientes

| ID | Tema | Información o propuesta a resolver | Momento necesario |
| --- | --- | --- | --- |
| DP-01 | Detalle de categorías y restricciones | Definir subcategorías y productos excluidos o restringidos dentro de las tres categorías confirmadas; concretar el público prioritario. | Cierre de fase 1 |
| DP-03 | Normas operativas | Revisar las propuestas de publicación, precio, contacto, bloqueo y moderación. | Cierre de fase 1 |
| DP-04 | Piloto y responsables | Definir quién incorpora vendedores, revisa anuncios y atiende reportes; fijar objetivos y duración del piloto. | Cierre de fase 1 |
| DP-05 | Capacidad y calendario | Equipo, dedicación, presupuesto disponible y fecha objetivo, si existe. | Cierre de fase 1 para estimar el desarrollo |
| DP-06 | Identidad del producto | Nombre público, imagen y comunicación del servicio. TradeVector es solo un nombre de trabajo. | Antes del diseño visual definitivo |
| DP-07 | Datos y verificaciones | Definir datos públicos y privados de particulares y empresas y qué verificaciones se realizarán. | Antes de implementar perfiles |
| DP-08 | Privacidad y evidencias | Definir acceso a mensajes reportados, conservación, cierre de cuenta y tratamiento de evidencias. | Antes de implementar moderación y eliminación |
| DP-09 | Condiciones de uso | Asignar revisión de requisitos aplicables y preparar privacidad, normas y responsabilidades según las categorías elegidas. | Antes del lanzamiento |
| DP-10 | Proveedores y versiones | Validar versión de Laravel, interfaz, correo, almacenamiento y alojamiento. | Antes de instalar e integrar servicios |

## Resoluciones y seguimiento de pendientes

- DP-02, cobertura: resuelto por el propietario con lanzamiento en toda Bolivia, registrado en DC-09.
- DP-01, elección de categorías iniciales: resuelta mediante DC-08. El identificador sigue abierto únicamente para su detalle, restricciones y público prioritario.

## Propuestas de producto que aún no son confirmaciones

Catálogo consultable sin registro, correo verificado para publicar y escribir, revisión previa de anuncios, precio fijo positivo, mensajes de texto sin adjuntos y actualización periódica de la bandeja. Se proponen como una base acotada para el piloto y se detallan en las [reglas comerciales](reglas-comerciales.md).

## Lista de cierre de la fase 1

- [x] Tipo de marketplace, país y moneda confirmados.
- [x] Tipos de vendedor, canal de contacto y gratuidad inicial confirmados.
- [x] Preparados alcance, mapa de actores, reglas propuestas y backlog.
- [x] Categorías iniciales confirmadas: Tecnología, Ropa y Artículos para el hogar.
- [x] Cobertura inicial confirmada: toda Bolivia.
- [ ] Subcategorías y productos excluidos o restringidos definidos.
- [ ] Reglas operativas revisadas y decisiones pendientes resueltas para el diseño.
- [ ] Responsables, duración y objetivos medibles del piloto definidos.
- [ ] Capacidad del equipo y restricciones de presupuesto y calendario identificadas.
- [ ] Estimación y alcance actualizados tras resolver los puntos anteriores.

La fase no se declara cerrada mientras falten los puntos anteriores. Pueden seguir refinándose los documentos con las respuestas disponibles; no se inician decisiones de diseño que dependan de información todavía pendiente.
