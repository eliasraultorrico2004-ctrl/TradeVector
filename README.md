# TradeVector

Marketplace de anuncios de productos físicos para toda Bolivia, con precios en bolivianos (BOB), particulares y empresas y categorías Tecnología, Ropa y Artículos para el hogar. El piloto será gratuito; la compra, el pago y la entrega se acordarán entre las partes. TradeVector es el nombre de trabajo; la marca pública sigue pendiente.

## Estado actual

La fase 6 añade suspensión y rehabilitación coordinadas con los anuncios, evaluación de reportes, soporte con seguimiento privado, incidencias, pausas de admisión y métricas con informes guardados. Se integra con publicación, catálogo y mensajería privada de fases anteriores, manteniendo permisos y 2FA sin acceso administrativo general a chats. El [prototipo independiente](prototipo/README.md) conserva la simulación histórica.

La verificación local comprende 155 pruebas de Laravel (748 aserciones), las 14 del prototipo y compilación del frontend. Incluye procesos SQLite concurrentes para publicación, contacto, bloqueo y suspensión, commit/rollback reales y revisión en navegador de soporte, medidas de cuenta, operación, métricas y vista móvil. PostgreSQL, CI remoto, SMTP y despliegue remoto siguen pendientes; ver [fase 6](docs/fase-6/README.md).

## Requisitos e instalación en Windows y VS Code

PHP 8.4 o superior compatible con `composer.lock`, Composer 2 y Node.js 24.x con npm. Se requieren las extensiones de Laravel, GD con soporte WebP, Fileinfo y PDO SQLite para desarrollo; PDO PostgreSQL para la integración opcional. Las herramientas portables preparadas para Windows x64 incluyen las extensiones necesarias y no cambian el PATH global.

Desde una copia nueva, abrir la carpeta en VS Code y ejecutar en PowerShell:

```powershell
.\scripts\Preparar-Herramientas.ps1
.\scripts\composer.ps1 install
.\scripts\npm.ps1 ci --ignore-scripts
```

El primer comando descarga PHP, Composer y Node desde sus proveedores oficiales y verifica sus sumas publicadas. Requiere HTTPS. Si ya se dispone de herramientas compatibles, usar `composer`, `npm` y `php` directamente en lugar de los lanzadores.

Preparar la configuración sin sobrescribir archivos existentes:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
if (-not (Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File | Out-Null }
```

**Solo para un entorno nuevo con `APP_KEY` vacío**, generar su clave; conservar la clave de cualquier entorno existente:

```powershell
.\scripts\php.ps1 artisan key:generate
```

Aplicar migraciones y preparar el frontend:

```powershell
.\scripts\php.ps1 artisan migrate --seed
.\scripts\npm.ps1 run build
.\scripts\php.ps1 artisan serve --host=127.0.0.1 --port=8000 --no-reload
```

Abrir [la aplicación local](http://127.0.0.1:8000), [el catálogo](http://127.0.0.1:8000/explorar) o [la bandeja autenticada](http://127.0.0.1:8000/cuenta/mensajes). El seeder crea roles, tres categorías, 24 subcategorías y la referencia nacional de ubicaciones, sin cuentas, anuncios ni administrador predeterminado. Los enlaces de verificación y recuperación se escriben en el log privado local. `MESSAGE_EMAIL_NOTICES=false` mantiene desactivado el correo opcional de mensajes; la bandeja funciona sin él. Ver [operación](docs/operacion.md) para correo, colas, scheduler, roles, fotografías, PostgreSQL y staging. Actualizar una instalación anterior con `artisan migrate --seed` y compilación, conservando su clave y datos.

En Linux/macOS, instalar las mismas dependencias fijadas con `composer install` y `npm ci --ignore-scripts`; copiar `.env.example` solo si no existe `.env`, crear `database/database.sqlite` si falta y usar los comandos Artisan equivalentes. El instalador portable y los lanzadores están preparados para Windows.

## Desarrollo y verificación

```powershell
.\scripts\Comprobar-Proyecto.ps1
.\scripts\npm.ps1 run build
```

El primer comando valida Composer, formato PHP y pruebas del backend y del prototipo usando una base independiente de la base local. Para recarga del frontend, ejecutar `.\scripts\npm.ps1 run dev` en otra terminal. Ver [convenciones y verificaciones](docs/desarrollo.md).

No versionar `.env`, claves, bases locales, archivos privados, herramientas descargadas ni logs. No ejecutar migraciones de borrado sobre datos que se necesiten conservar.

## Documentación

- [Plan por fases](PLAN_MARKETPLACE.md), [entrega de fase 6](docs/fase-6/README.md), [fase 5](docs/fase-5/README.md), [fase 4](docs/fase-4/README.md) y [base histórica de fase 3](docs/fase-3/README.md).
- [Arquitectura actual](docs/arquitectura.md), [reglas implementadas](docs/reglas-de-negocio.md), [desarrollo](docs/desarrollo.md) y [operación](docs/operacion.md).
- [Manual y contratos de operación del piloto](docs/operacion-del-piloto.md) y [ADR de soporte, medidas y medición](docs/decisiones/0004-operacion-del-piloto.md).
- [Contrato de mensajería y avisos](docs/mensajeria.md), [decisión de privacidad y reportes](docs/decisiones/0003-mensajeria-privada-y-reportes.md), [autenticación](docs/decisiones/0001-base-laravel-y-autenticacion.md), [revisiones y fotografías](docs/decisiones/0002-anuncios-revisiones-y-fotografias.md), [procedencia geográfica](database/data/README.md) y [normas de ingeniería](AGENTS.md).
- Fase 1: [alcance](docs/fase-1/alcance.md), [reglas comerciales](docs/fase-1/reglas-comerciales.md), [categorías](docs/fase-1/catalogo-categorias.md), [publicación](docs/fase-1/reglas-publicacion.md), [piloto](docs/fase-1/piloto.md), [backlog](docs/fase-1/backlog.md) y [decisiones](docs/fase-1/decisiones.md).
- Fase 2: [entregables](docs/fase-2/README.md), [modelo completo previsto](docs/fase-2/modelo-datos.md) y [permisos previstos](docs/fase-2/permisos.md).

El propietario operará el piloto solo, de lunes a miércoles de 19:00 a 21:00 en Bolivia (6 horas semanales). El plan ajustado propone 10 vendedores, 30 anuncios y 20 conversaciones durante seis semanas, con una semana previa de preparación. Fechas, excepciones y decisiones de apertura siguen pendientes; la base técnica no constituye el lanzamiento. [Soporte local](http://127.0.0.1:8000/soporte) permite seguimiento sin SMTP; **Área interna** ofrece las herramientas según permiso y desafío 2FA.
