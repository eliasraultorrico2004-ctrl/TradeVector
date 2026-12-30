# Fase 2: experiencia, prototipo y modelo de datos

Estado: diseño desarrollado sobre las decisiones DC-01 a DC-13; avance autorizado en DC-14. Los pendientes comerciales y de lanzamiento se mantienen identificados. El prototipo permanece independiente de la aplicación y la base de datos incorporadas en [fase 3](../fase-3/README.md).

## Entregables

- [Experiencia de usuario y recorridos](experiencia-usuario.md).
- [Modelo de datos y relaciones](modelo-datos.md).
- [Matriz de permisos](permisos.md).
- [Decisiones y supuestos de diseño](decisiones-diseno.md).
- [Escenarios y resultados de validación](validacion.md).
- [Prototipo navegable](../../prototipo/index.html) e [instrucciones de uso](../../prototipo/README.md).

## Alcance del diseño

Publicación moderada de productos físicos en Tecnología, Ropa y Artículos para el hogar, con sus 24 subcategorías confirmadas, cobertura nacional, precios en BOB y mensajería privada. El piloto sigue siendo gratuito. No hay carrito, compras, cobros ni logística gestionada por la plataforma.

El prototipo funciona como una simulación local con datos ficticios. Cambiar de perfil permite revisar los recorridos; no constituye un mecanismo real de autenticación o autorización. Las reglas deberán verificarse de nuevo en el servidor al construir Laravel.

## Revisión de salida

- Publicación, contacto y moderación tienen pantallas, estados, responsables y restricciones descritos.
- Los datos distinguen revisiones de anuncios, solicitudes de moderación, participantes de conversaciones y evidencias reportadas.
- Los permisos se definen por identidad, pertenencia y estado, además del rol.
- Las hipótesis adicionales no se presentan como nuevas confirmaciones del propietario.
- La validación diferencia comprobaciones efectivamente ejecutadas de pruebas pendientes para Laravel.

La revisión visual del propietario y las decisiones de lanzamiento permanecen abiertas. La fase 3 implementa cuentas e infraestructura; la [fase 4](../fase-4/README.md) incorpora catálogo, anuncios y revisión previa. La [fase 5](../fase-5/README.md) implementa conversaciones, bloqueos y reportes, con evidencia mínima según ADR 0003. El prototipo conserva su alcance histórico y no es la aplicación real.
