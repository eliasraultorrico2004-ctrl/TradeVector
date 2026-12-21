# Fase 2: experiencia, prototipo y modelo de datos

Estado: diseño desarrollado sobre las decisiones DC-01 a DC-13; el propietario autorizó avanzar a esta fase en DC-14. Los pendientes comerciales y de lanzamiento de la fase 1 se mantienen identificados. No se ha instalado Laravel ni creado una base de datos.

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

La revisión visual del propietario y las decisiones de lanzamiento pendientes permanecen abiertas. La implementación de la fase 3 será un trabajo separado.
