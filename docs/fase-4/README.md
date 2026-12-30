# Fase 4: publicación, búsqueda y revisión de anuncios

Estado histórico de la entrega de fase 4: implementada localmente sobre la base Laravel de fase 3. Sus cifras de pruebas y pendientes describen ese momento. La [fase 5](../fase-5/README.md) añade mensajería y reportes; gestión integral de cuentas y despliegue siguen pendientes. Consultar [README actual](../../README.md) para el estado acumulado.

## Comportamiento implementado

- Catálogo de tres categorías y 24 subcategorías confirmadas; seeder repetible sin reactivar entradas deshabilitadas.
- Ubicación por nueve departamentos y 343 municipios/TIOC de la instantánea nacional del INE, sin domicilio o coordenadas públicos. Ver [procedencia y mantenimiento](../../database/data/README.md).
- Creación idempotente por clave de formulario, borradores incompletos y revisiones de contenido inmutables.
- Precio positivo en BOB representado por centavos enteros; coma o punto decimal, sin redondear decimales sobrantes. El precio negociable conserva el importe público.
- Condición nueva, usada o reacondicionada; esta última solo en Tecnología y electrodomésticos, explicando la intervención.
- Entre una y ocho fotos por envío, hasta 5 MiB y 20 megapíxeles cada una. JPEG, PNG y WebP estáticos; rechazo de SVG, formatos simulados y chunks de animación. Recodificación a WebP, retirada de metadatos y reducción del lado mayor a 1600 píxeles.
- Originales y derivados privados. Cada entrega comprueba anuncio, revisión, imagen y visibilidad actual; respuestas sin caché. Retirar, pausar o editar impide nuevas entregas públicas desde el servidor, aunque el visitante conserve la URL.
- Veinte anuncios activos por cuenta y diez envíos por ventana móvil de 24 horas, con control transaccional y mensaje de reintento. Pausados consumen cupo; solicitudes retiradas o rechazadas siguen contando en la ventana.
- Revisión previa por personal con permiso y 2FA de sesión. Aprobación con seis comprobaciones humanas explícitas, rechazo motivado, retirada y admisión de revisión de una medida. Se prohíbe decidir sobre ofertas propias.
- Búsqueda pública paginada por texto sin distinguir tildes o mayúsculas, categoría, subcategoría, departamento, municipio/TIOC, precio, condición y tipo de vendedor; orden por fecha o precio.
- Ficha pública y perfil de vendedor mínimo, con nombre comercial declarado y tipo, sin email, nombre privado de cuenta o bio no moderada.
- Gestión propia: retirar una solicitud, corregir, pausar, reenviar y declarar vendido. Vendido no se reactiva. Solo se eliminan directamente borradores nunca enviados.

## Recorrido local

Seguir [instalación](../../README.md). Sobre una instalación anterior de fase 3, ejecutar:

```powershell
.\scripts\php.ps1 artisan migrate --seed
.\scripts\npm.ps1 run build
```

No regenerar `APP_KEY` ni ejecutar `migrate:fresh` sobre datos existentes. Los seeders no crean cuentas, anuncios o permisos asignados.

1. Registrar y verificar una cuenta; preparar su perfil de vendedor.
2. Abrir **Mis anuncios → Crear anuncio**, guardar borrador o completar datos, fotos y declaración de reglas y enviar a revisión.
3. Con otra cuenta, asignar explícitamente el rol interno según [operación](../operacion.md); configurar y confirmar 2FA y acceder de nuevo superando el desafío.
4. Abrir **Área interna → Revisar anuncios**, inspeccionar el contenido enviado y sus fotos y aprobar o rechazar con motivo.
5. Como visitante, abrir `/explorar`, filtrar y consultar la ficha. Modificar o pausar como propietario para comprobar la retirada pública.

No hay cuenta administrativa predeterminada. El correo local sigue en log; los enlaces no deben compartirse.

## Verificaciones

Suite total: 80 pruebas del backend con 314 aserciones, más 14 escenarios del prototipo independiente. Comprueba HTTP, permisos ajenos, instantáneas, conflictos de versión, cuotas, ventana de 24 horas, formato de imágenes, metadatos, pérdida de acceso a fotos y restricciones relacionales.

Una prueba abre dos procesos PHP contra SQLite temporal, los libera mediante una barrera y comprueba que solo uno ocupa la última plaza. La conexión de producción/desarrollo y su disco de fotos no participan en esa prueba. Esta comprobación no acredita concurrencia PostgreSQL, cuya ejecución sigue pendiente.

Revisión real de navegador en base y disco aislados: acceso de vendedor ficticio, selectores dependientes, subida de PNG y envío; acceso de otro usuario con segundo factor, inspección y aprobación; visitante encuentra la oferta por texto sin tilde y rango de precio y abre su ficha con fotografía. Catálogo y ficha comprobados a 320 píxeles, sin desbordamiento horizontal. Sin errores o advertencias de consola en el recorrido. La base principal no recibió cuentas ni anuncios ficticios.

Al cerrar la entrega, Composer detectó dos avisos recién publicados del validador de correo. Se actualizó únicamente `egulias/email-validator` de 4.0.5 a 4.0.7; la auditoría posterior quedó sin avisos. GD y Fileinfo se declararon como requisitos explícitos de la aplicación.

## Límites y pendientes

Las comprobaciones semánticas de producto excluido, duplicación, autenticidad de fotos, precio engañoso y datos privados en imágenes son humanas; no se anuncia un detector automático. La aprobación no certifica identidad, titularidad o calidad.

Una cuenta no operativa queda fuera del catálogo y no puede enviar o aprobar ofertas. La retirada masiva con motivo al suspender y la rehabilitación coordinada pertenecen a la gestión de cuentas de fase 6; cambiar el estado de cuenta por SQL no constituye ese procedimiento.

La mensajería interna se implementará en fase 5. No hay teléfono o WhatsApp como sustituto, pagos, pedidos ni inventario transaccional. Tampoco hay borrado automático de historial, política definitiva de conservación o gestión completa de soporte y apelaciones. La admisión de una revisión es una herramienta de moderación, no un canal de soporte ya contratado.

PostgreSQL, CI remoto, SMTP, respaldo/restauración y staging siguen pendientes de validación. Antes del piloto se requiere revisión humana de accesibilidad, catálogo geográfico y reglas de privacidad y conservación. La base local no supone apertura al público.

## Documentos relacionados

[Arquitectura](../arquitectura.md), [reglas implementadas](../reglas-de-negocio.md), [desarrollo](../desarrollo.md), [operación](../operacion.md) y [decisión arquitectónica](../decisiones/0002-anuncios-revisiones-y-fotografias.md).
