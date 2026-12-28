# Desarrollo y verificación del proyecto

## Entorno y ejecución

La aplicación Laravel de la fase 3 convive con el prototipo independiente de la fase 2. Seguir la [instalación desde una copia nueva](../README.md); las versiones reproducibles están fijadas en `composer.lock` y `package-lock.json`. Las herramientas de Windows viven en `.tools`, sin modificar el PATH global. Ejecutar los lanzadores desde la raíz.

```powershell
.\scripts\php.ps1 artisan serve --host=127.0.0.1 --port=8000 --no-reload
```

En otra terminal, usar `.\scripts\npm.ps1 run dev` para recarga de estilos o `.\scripts\npm.ps1 run build` para usar archivos compilados. El frontend no depende de fuentes remotas. Ver [operación](operacion.md) para el worker local. `composer dev` coordina servidor, cola y Vite cuando las herramientas están disponibles en el PATH del proceso.

## Verificaciones

```powershell
.\scripts\Comprobar-Proyecto.ps1
.\scripts\npm.ps1 run build
.\scripts\composer.ps1 audit
.\scripts\npm.ps1 audit --audit-level=high
```

El script comprueba manifiesto Composer, Pint, 36 pruebas de Laravel y 14 del prototipo. Con herramientas instaladas: `composer validate --strict`, `vendor/bin/pint --test`, `php artisan test --compact` y `node --test prototipo/dominio.test.cjs`. Para aplicar formato: `.\scripts\php.ps1 vendor/bin/pint`.

PHPUnit utiliza SQLite en memoria, correo simulado, caché en memoria y colas síncronas salvo las pruebas de infraestructura que seleccionan la cola de base de datos. No apuntar las pruebas a datos de desarrollo o producción. Las pruebas del backend omiten Vite; la compilación es una comprobación separada. La prueba de cola persiste y procesa un trabajo ficticio, sin notificaciones externas.

Las pruebas de autenticación cubren verificación firmada, recuperación, revocación de sesiones y segundo factor. Las de autorización comprueban propiedad del perfil, bloqueo de cuentas, permisos separados y ausencia de acceso global del administrador a perfiles privados. No verifican publicación, conversaciones ni moderación comercial, que todavía no existen en Laravel.

El flujo [CI](../.github/workflows/ci.yml) repite comprobaciones sobre SQLite y PostgreSQL 17 con datos efímeros. Está preparado, pero no se ha ejecutado en GitHub. La integración PostgreSQL local tampoco se ha ejecutado porque Docker no estaba activo. No considerar validada esa base hasta disponer de una ejecución satisfactoria.

## Prototipo independiente

Abrir [su punto de entrada](../prototipo/index.html) o seguir el [procedimiento HTTP local](../prototipo/README.md). Sus datos son ficticios y los cambios se pierden al recargar. Sus 14 pruebas comprueban la simulación; las reglas del catálogo y la mensajería deberán probarse en el servidor al implementarlas.

## Convenciones y flujo de trabajo

Aplicar [AGENTS.md](../AGENTS.md): comentarios, PHPDoc, JSDoc, escenarios y documentación propios en español; respetar identificadores de dependencias. Explicar responsabilidades, reglas y contratos sin repetir instrucciones evidentes. Mantener documentación y comportamiento sincronizados.

La entrada HTTP se valida con Form Requests o acciones de Fortify; la autorización se decide en policies, gates y middleware. Livewire vuelve a autorizar al guardar y no confía en identificadores del cliente. Los roles internos se gestionan mediante el comando documentado, nunca desde registro público.

Añadir pruebas cuando cambien reglas o límites de autorización. Mantener ejemplos y fixtures ficticios, sin datos personales ni credenciales reales. Revisar el diff, ejecutar las verificaciones afectadas y actualizar reglas, arquitectura y decisiones antes de entregar.

El correo local usa log: sus enlaces contienen credenciales temporales y no se comparten. `.env`, bases de datos, cachés, archivos privados y binarios descargados están excluidos de Git. `origin` está vinculado a GitHub; los cambios permanecen locales salvo instrucción de commit y publicación.
