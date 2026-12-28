# Operación local y preparación de staging

Estado: procedimientos de la base implementada. Staging no está desplegado y no hay proveedor de correo externo configurado.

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

El disco `local` utiliza `storage/app/private`. No ejecutar `storage:link` como solución para publicar datos privados. El almacenamiento de fotografías comerciales y los derivados autorizados se implementarán al desarrollar anuncios.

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
