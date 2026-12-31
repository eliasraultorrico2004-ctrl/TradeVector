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
| DC-08 | Empezar con Tecnología, Ropa y Artículos para el hogar | Limitar el catálogo inicial a estas tres categorías; el detalle confirmado se registra en DC-10 y DC-11. |
| DC-09 | Lanzar en toda Bolivia | Permitir publicación, búsqueda y contacto con cobertura nacional, sin restringir el piloto a ciudades específicas; no implica logística gestionada por la plataforma. |
| DC-10 | Aceptar el catálogo de 24 subcategorías, versión 1 | Ocho subcategorías por categoría, con criterios de clasificación, ejemplos y límites confirmados en catálogo de categorías. |
| DC-11 | Aceptar las reglas RP-01 a RP-14, versión 1 | Confirmar campos, precio negociable con importe público, fotos, exclusiones, cupos, revisión, transiciones y suspensiones. La aceptación no equivale a implementación. |
| DC-12 | Operar el piloto personalmente, sin colaboradores al inicio | El propietario asume las funciones operativas con la disponibilidad de DC-13. El asistente no sustituye una guardia humana. |
| DC-13 | Dedicar 2 horas al día de lunes a miércoles a operar el piloto | Confirmar 6 horas semanales; no hay cobertura humana programada de jueves a domingo. DC-19 concreta el horario. Esta disponibilidad no define la dedicación al desarrollo. |
| DC-14 | Autorizar continuar con la fase 2 | Desarrollar experiencia, prototipo, modelo de datos y permisos con los supuestos documentados en fase 2. Mantener identificados los pendientes de fase 1 sin atribuirles una aprobación inexistente. |
| DC-15 | Autorizar continuar con la fase 3 | Implementar la base Laravel y cuentas. Documentar las decisiones técnicas y los límites de integración sin dar por aprobadas políticas comerciales, proveedores ni condiciones de apertura pendientes. |
| DC-16 | Autorizar continuar con la fase 4 | Implementar catálogo, publicación, fotografías, revisión previa y búsqueda con las reglas confirmadas, sin adelantar mensajería ni declarar abierto el piloto. |
| DC-17 | Autorizar continuar con la fase 5 e implementar mensajería interna | Implementar conversaciones, bloqueos, reportes y avisos con decisiones técnicas explícitas en ADR 0003; no equivale a aprobar cifras comerciales, conservación ni apertura del piloto. |
| DC-18 | Autorizar continuar con la fase 6 | Implementar operación, cuentas, soporte, incidencias y métricas según ADR 0004, manteniendo pendientes de lanzamiento identificados. |
| DC-19 | Atender lunes a miércoles, de 19:00 a 21:00 en Bolivia | Concretar las sesiones de dos horas de DC-13 para comunicación de soporte y cálculo de vencimientos; no fija T0 ni excepciones. |

## Decisiones pendientes

Avance actual: el propietario autorizó la fase 6 (DC-18) y confirmó horario en DC-19. Cuentas, soporte, incidencias y métricas se implementan según [ADR 0004](../decisiones/0004-operacion-del-piloto.md). Conservación, titularidad en soporte sensible, excepciones, proveedores y apertura permanecen pendientes. La autorización no implica una fecha de lanzamiento.

| ID | Tema | Información o propuesta a resolver | Momento necesario |
| --- | --- | --- | --- |
| DP-01 | Público prioritario | Concretar los perfiles de interesados y vendedores a captar; el catálogo y las exclusiones ya están confirmados en DC-10 y DC-11. | Cierre de fase 1 |
| DP-03 | Normas operativas restantes | Fase 5 aplica contacto, bloqueo y cuotas mediante ADR 0003. Revisar parámetros técnicos y condiciones antes del piloto, sin reabrir publicación ya aceptada. | Antes de abrir el piloto |
| DP-04 | Preparación operativa del piloto | PR-03 conserva una semana de preparación y seis de operación. Horario confirmado en DC-19; fase 6 implementa soporte y pausas. Resolver excepciones, ausencias y verificación de titularidad para soporte sensible. | Antes de abrir el piloto |
| DP-05 | Capacidad de desarrollo y calendario | Definir dedicación al desarrollo, presupuesto disponible y fecha objetivo. Las 6 horas semanales confirmadas corresponden a operación del piloto y no deben reutilizarse como estimación de desarrollo. | Cierre de fase 1 para estimar el desarrollo |
| DP-06 | Identidad del producto | Nombre público, imagen y comunicación del servicio. TradeVector es solo un nombre de trabajo. | Antes del diseño visual definitivo |
| DP-07 | Datos y verificaciones | La fase 3 implementa nombre público, tipo declarado y presentación, sin identidad certificada. Resolver datos adicionales y verificaciones antes de incorporarlos. | Antes de ampliar perfiles o mostrar certificaciones |
| DP-08 | Privacidad y evidencias | Fase 5 limita acceso al revisor asignado, sin conflicto, con 2FA, evidencia mínima y auditoría. Resolver política definitiva de privacidad, conservación, cierre de cuenta y eliminación. | Antes del piloto y de implementar eliminaciones definitivas |
| DP-09 | Condiciones de uso | Asignar revisión de requisitos aplicables y preparar privacidad, normas y responsabilidades según las categorías elegidas. | Antes del lanzamiento |
| DP-10 | Proveedores e integración | Versiones y base local resueltas técnicamente en la fase 3. Validar PostgreSQL, proveedor de correo, almacenamiento de anuncios y alojamiento antes de integrar servicios externos. | Antes de integrar servicios y desplegar |

## Resoluciones y seguimiento de pendientes

- DP-02, cobertura: resuelto por el propietario con lanzamiento en toda Bolivia, registrado en DC-09.
- DP-01, categorías, subcategorías y restricciones: confirmadas en DC-08, DC-10 y DC-11; el identificador permanece abierto solo para el público prioritario.
- DP-03, publicación y moderación de anuncios: reglas RP-01 a RP-14 confirmadas en DC-11; las políticas no cubiertas por ellas permanecen pendientes.
- DP-04, funciones y disponibilidad: resueltas mediante DC-12, DC-13 y horario DC-19. PR-03 mantiene metas ajustadas a 6 horas semanales. Soporte y pausa técnica están implementados; quedan excepciones, ausencias, titularidad y preparación de apertura.
- DP-10, base de desarrollo: Laravel, Fortify, Livewire y herramientas instalados conforme a la [decisión técnica](../decisiones/0001-base-laravel-y-autenticacion.md). Los proveedores externos y las comprobaciones remotas siguen pendientes; no se atribuye al propietario una elección expresa de versiones.

## Historial de propuestas y estado actual

| ID | Propuesta | Estado |
| --- | --- | --- |
| PR-01 | Catálogo de 24 subcategorías, ocho por categoría, con ejemplos, límites y criterios de clasificación | Aceptado expresamente por el propietario y registrado en DC-10; [catálogo confirmado](catalogo-categorias.md), versión 1. |
| PR-02 | Reglas RP-01 a RP-14: campos, precios, fotos, exclusiones, cupos, revisión, transiciones y tratamiento de suspensiones | Aceptadas expresamente por el propietario y registradas en DC-11; [reglas confirmadas](reglas-publicacion.md), versión 1. |
| PR-03 | Plan del piloto: calendario, metas, medición y distribución de funciones | [Plan de trabajo](piloto.md), versión 2, ajustado por instrucción del propietario a DC-13: 10 vendedores, 30 anuncios, 20 conversaciones y 6 entrevistas en seis semanas, con una semana previa de preparación. La atención administrativa se mide por dos sesiones programadas. Son objetivos de planificación, no resultados garantizados ni una aceptación expresa atribuida de cifras elegidas por el equipo. |

## Propuestas de producto que aún no son confirmaciones

Las reglas de publicación y el catálogo quedan confirmados, incluidos correo verificado para publicar, revisión previa, precio público negociable y cupos. El propietario, disponibilidad y horario están confirmados en DC-12, DC-13 y DC-19. PR-03 mantiene sus hipótesis de evaluación. DC-17/DC-18 autorizan mensajería y operación; cuotas, credenciales de soporte y método de capturas son decisiones técnicas de ADR 0003/0004, no nuevas cifras comerciales confirmadas. La política definitiva de privacidad, conservación, excepciones y verificación humana de titularidad siguen pendientes.

## Lista de cierre de la fase 1

- [x] Tipo de marketplace, país y moneda confirmados.
- [x] Tipos de vendedor, canal de contacto y gratuidad inicial confirmados.
- [x] Preparados alcance, mapa de actores, reglas propuestas y backlog.
- [x] Categorías iniciales confirmadas: Tecnología, Ropa y Artículos para el hogar.
- [x] Cobertura inicial confirmada: toda Bolivia.
- [x] Subcategorías, productos excluidos y reglas de publicación confirmados en DC-10 y DC-11.
- [x] Propietario confirmado como operador único inicial en DC-12.
- [x] Disponibilidad de operación confirmada: 2 horas diarias de lunes a miércoles, 6 horas semanales, en DC-13.
- [x] Duración de trabajo, objetivos, medición y responsabilidades del piloto ajustados a esa capacidad en PR-03, versión 2.
- [ ] Reglas operativas revisadas y decisiones pendientes resueltas para el diseño.
- [x] Horario confirmado: lunes a miércoles, 19:00–21:00 Bolivia; soporte y pausas implementados en fase 6.
- [ ] Excepciones, ausencias y titularidad en soporte sensible preparados antes de la apertura.
- [ ] Capacidad del equipo y restricciones de presupuesto y calendario identificadas.
- [ ] Estimación y alcance actualizados tras resolver los puntos anteriores.

La fase 1 conserva los pendientes anteriores. El propietario autorizó las fases 2 y 3 en DC-14 y DC-15. Los [supuestos de diseño](../fase-2/decisiones-diseno.md) y la [base implementada](../fase-3/README.md) permiten continuar sin dar por resueltas condiciones de lanzamiento abiertas. La implementación no incorpora procedimientos definitivos de conservación o borrado.
