# Operación local y preparación de staging

Estado: procedimientos de la base implementada. Staging no está desplegado y no hay proveedor de correo externo configurado.

La fase 6 incorpora el [manual de operación del piloto](operacion-del-piloto.md): suspensión/rehabilitación, reportes, soporte, incidencias, pausas y métricas. El horario confirmado es lunes a miércoles, 19:00–21:00 Bolivia. No hay guardia programada fuera de esas sesiones ni fecha de apertura fijada.

## Desarrollo local

El punto de entrada HTTP es `public/index.php`. El servidor no debe exponer la raíz del repositorio, `.env`, `.tools`, bases de datos o logs. En Windows, con las herramientas preparadas:

```powershell
.\scripts\php.ps1 artisan serve --host=127.0.0.1 --port=8000 --no-reload
```

El build de frontend debe existir antes de revisar páginas con assets: `scripts/npm.ps1 run build`. Para trabajar con Vite y la cola junto al servidor se puede utilizar `scripts/composer.ps1 run dev`. Cerrar esos procesos termina la sesión de desarrollo, sin borrar datos.

El correo de desarrollo usa `MAIL_MAILER=log`. Los enlaces se consultan en el archivo local `storage/logs/laravel.log`; no compartirlo ni publicarlo porque puede contener enlaces de acceso o recuperación.

## Colas, caché y almacenamiento

Las tablas de trabajos, fallos, caché y sesiones se crean con las migraciones. En Windows local puede ejecutarse:

```powershell
.\scripts\php.ps1 artisan queue:work --sleep=1 --tries=3 --timeout=0
```

El timeout cero es una adaptación del trabajador de desarrollo a Windows. En un servidor Linux debe fijarse un límite apropiado, menor que `retry_after`, y supervisar el proceso. No reutilizar el comando local como configuración de producción sin ajustarlo.

El disco `local` utiliza `storage/app/private`. `listing_media` guarda originales y derivados comerciales en `storage/app/private/listings`, sin enlaces temporales automáticos. La variable opcional `LISTING_MEDIA_ROOT` permite otra ruta privada por entorno. No ejecutar `storage:link` para publicar esos archivos ni apuntar la variable a `public/`.

PHP necesita GD con soporte WebP y Fileinfo, declarados en Composer. Configurar `upload_max_filesize` de al menos 5 MiB y `post_max_size` suficiente para ocho archivos más el formulario (48 MiB en herramientas portables). Ajustar también el límite del proxy: un rechazo anterior a PHP no recupera los archivos. El entorno portable usa `memory_limit=512M` para procesar las fotos secuencialmente. Validar los límites en staging.

Las fotos se procesan durante el formulario; no hay worker adicional ni limpieza automática de originales o historial. Definir conservación y borrado antes del piloto. Al eliminar un borrador nunca enviado se confirma primero la base y luego se limpian archivos sin referencias. Un fallo de disco requiere revisar objetos huérfanos, sin borrar carpetas por antigüedad ignorando sus vínculos.

Para actualizar desde una fase anterior, conservar `.env` y `APP_KEY`, ejecutar `artisan migrate --seed` y compilar. Las migraciones añaden catálogo y mensajería sin borrar cuentas. Los seeders no crean anuncios, mensajes ni asignan roles. Ver el [recorrido de fase 5](fase-5/README.md).

## Mensajería y correo opcional

La bandeja y las conversaciones funcionan sin correo. `MESSAGE_EMAIL_NOTICES=false` es el valor inicial en `config/tradevector.php` y las plantillas; los avisos pendientes se conservan sin encolarse. Los límites de contacto, mensajes, reportes, sondeo y antigüedad son parámetros técnicos en esa configuración. No modificar cuotas sin revisar pruebas y capacidad de atención.

Para habilitar avisos genéricos, configurar y comprobar primero el transporte de correo, activar la variable y limpiar caché de configuración si procede. Mantener un worker y, en otra terminal local, el scheduler:

```powershell
.\scripts\php.ps1 artisan schedule:work
```

La tarea registrada ejecuta cada minuto `app:dispatch-message-alerts --limit=100`, sin solaparse durante cinco minutos. Para una recuperación manual acotada:

```powershell
.\scripts\php.ps1 artisan app:dispatch-message-alerts --limit=100
```

El comando admite de 1 a 1.000 avisos por ejecución. Un pendiente puede reencolarse tras cinco minutos o al vencer su reserva. El job reserva por 120 segundos, tiene timeout de 30 segundos y tres intentos con backoff de 10/60/300 segundos; en Linux el timeout debe ser menor que `retry_after`. El worker revalida ambas cuentas, bloqueo, restricción, consulta y antigüedad de 24 horas y suprime avisos inelegibles. Un SMTP ambiguo puede duplicar el correo genérico, sin duplicar el mensaje. No se ha configurado ni comprobado SMTP externo.

En Linux se necesita la invocación habitual de `php artisan schedule:run` cada minuto por el programador del servidor y supervisión/reinicio del worker tras despliegues. No se ha instalado un programador permanente en este equipo. `queue:retry` por sí solo no sustituye revisar los pendientes de `message_alerts`; ambos caminos son repetibles por ID. Revisar antigüedad y fallos sin copiar texto privado a incidencias. Los detalles del contrato están en [mensajería](mensajeria.md).

Los mensajes, detalles de reportes, notas y motivos privados están cifrados con APP_KEY mediante Laravel. La base por sí sola no basta para recuperarlos: custodiar copia segura y separada de la clave del entorno, probar descifrado en restauración y no ejecutar `key:generate` sobre datos existentes. Es cifrado de almacenamiento, no de extremo a extremo. No habilitar trazas o analítica que capturen cuerpos, explicaciones o bindings SQL privados. No existe limpieza automática por antigüedad ni política definitiva de conservación.

El revisor toma un caso desde **Área interna → Revisar reportes** con permiso y 2FA; no puede involucrarle. Solo obtiene evidencia del objetivo denunciado, con auditoría de acceso. Debe registrar evaluación con prioridad antes de cerrar y restaurar una restricción propia de contacto. Un operador único no puede revisar casos propios: necesita una persona distinta autorizada o mantenerlos sin resolver hasta definir cobertura. El canal público de soporte permite solicitar revisión, sin acreditar por sí solo identidad o titularidad. Ver el [procedimiento](operacion-del-piloto.md).

## PostgreSQL local opcional

Se proporciona [compose.yaml](../compose.yaml) con PostgreSQL 17 ligado únicamente a 127.0.0.1. Requiere Docker Desktop en funcionamiento y una variable privada `TV_POSTGRES_PASSWORD`. Sus variables `TV_POSTGRES_DATABASE`, `TV_POSTGRES_USERNAME` y `TV_POSTGRES_PORT` permiten ajustar el servicio sin editar la plantilla.

```powershell
docker compose up -d postgres
```

Después configurar `DB_CONNECTION=pgsql`, host, puerto, base, usuario y contraseña en `.env`, ejecutar `php artisan config:clear` y las migraciones sobre esa base vacía de desarrollo. Los datos SQLite no se transfieren automáticamente. `docker compose stop postgres` detiene el servicio conservando el volumen. No utilizar opciones que eliminen volúmenes si se desean conservar datos.

El contenedor es una comodidad de desarrollo e integración; sus privilegios de inicialización no son un modelo de usuario de aplicación para producción. El proveedor de producción debe conceder solo los permisos necesarios sobre la base del proyecto.

## Roles internos

Tras registrar y verificar la cuenta que deba operar internamente, un operador con acceso autorizado a la consola puede ejecutar:

```powershell
.\scripts\php.ps1 artisan app:assign-role persona@example.invalid moderator
```

El correo es un ejemplo ficticio: debe sustituirse por una cuenta existente bajo control del operador. El comando pide confirmar; `--force` representa una confirmación explícita para automatizaciones autorizadas. `--revoke` revoca la asignación. El cambio no elimina la obligación de configurar 2FA y completar un nuevo acceso con código.

## Preparación de staging

La plantilla [deploy/staging.env.example](../deploy/staging.env.example) no contiene secretos ni un destino real. Antes de desplegar, definir servidor, dominio, HTTPS, almacenamiento privado, PostgreSQL con validación TLS, certificado raíz cuando proceda y proveedor SMTP. No se ha contratado ni modificado ningún servicio externo.

En el servidor Linux, preparar una copia aislada de la aplicación, dependencias y assets; usar el document root `public`; crear el `.env` privado, establecer una clave única del entorno y ejecutar migraciones y seeder de roles sobre su propia base. No compartir `APP_KEY` entre entornos ni regenerarla sobre datos existentes sin un procedimiento de rotación.

Comandos de preparación una vez configurado el entorno y aprobado su destino:

```bash
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci --ignore-scripts
npm run build
php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force
php artisan optimize
```

Mantener `APP_DEBUG=false`, sesiones cifradas y cookies seguras. Configurar supervisión del trabajador y su reinicio tras desplegar; no se ha creado una guardia permanente ni existe atención de jueves a domingo por el piloto.

## Recuperación y observabilidad

La ruta `/up` comprueba que la aplicación puede arrancar; no acredita por sí sola el funcionamiento del correo, colas o la base. Revisar errores, trabajos fallidos y entrega de correo de manera independiente.

Antes de staging, definir copias de base y almacenamiento y comprobar una restauración en un entorno aislado. Esta entrega no afirma que se haya realizado esa restauración ni un despliegue remoto. Las migraciones pueden destruir datos al revertirse: priorizar corrección hacia delante y respaldo verificado frente a ejecutar reversiones sin revisar.

## Respaldo del catálogo y moderación

Respaldar base y `LISTING_MEDIA_ROOT` de manera coordinada para conservar referencias e historial. Incluir originales y derivados privados, configuración cifrada y la gestión segura de la clave del entorno. Probar restauración en otra ubicación antes de prometer recuperación; aún no se ha realizado esa comprobación remota.

La cola de revisión requiere una cuenta distinta del vendedor, rol explícito, correo verificado y desafío 2FA. La lista humana comprueba datos completos, clasificación, precio, fotos fieles/autorizadas, privacidad, duplicados y producto permitido. No marcar controles sin inspección ni tratar la aprobación como certificación. Registrar motivo y orientación al vendedor sin datos privados innecesarios.
