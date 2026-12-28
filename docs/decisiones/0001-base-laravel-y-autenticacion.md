# ADR 0001: base Laravel, autenticación y entorno local

Estado: implementada como decisión técnica de la fase 3 autorizada por el propietario.

## Contexto

El repositorio contenía documentación y un prototipo estático. El MVP exige cuentas verificadas, perfiles propios y permisos internos separados. PHP y Composer no estaban disponibles en PATH; Docker estaba instalado pero su servicio no estaba activo.

## Decisión

Usar Laravel 13 con PHP 8.4, Fortify para autenticación y segundo factor, Blade para las vistas de acceso y Livewire 4 para el editor privado de perfiles. Mantener una sola aplicación. No introducir una implementación propia de contraseñas, TOTP o recuperación.

Preparar herramientas portables dentro de `.tools`, descargadas de los proveedores oficiales con comprobación de sumas publicadas, sin cambiar PATH o credenciales globales. Utilizar SQLite en desarrollo inmediato y pruebas locales; conservar PostgreSQL 17 como entorno de integración mediante Compose y CI. No declarar equivalentes sus comportamientos de concurrencia.

Modelar roles internos en tablas propias pequeñas, con permisos centralizados en configuración. Una cuenta sin roles internos puede interesarse por productos y crear su perfil. No añadir un gate global que conceda todos los recursos a administración.

Exigir segundo factor tanto configurado como acreditado en la sesión administrativa. Una marca vinculada al usuario y a la credencial vigente impide que una sesión anterior a activarlo obtenga acceso automáticamente. Los secretos siguen cifrados por Fortify y ocultos en la serialización.

## Alternativas consideradas

- Instalar herramientas globalmente: innecesario para el objetivo y altera el equipo más allá del repositorio.
- Depender de Docker para arrancar la base: impediría verificarla mientras el servicio no esté activo.
- Copiar un starter kit completo con funciones adicionales: introduce interfaz y capacidades que el MVP no necesita; se integra Fortify sin passkeys, proveedores de identidad ni equipos.
- Crear autenticación o TOTP propios: aumenta responsabilidad y mantenimiento sin aportar valor.

## Consecuencias

El proyecto funciona localmente y dispone de archivos de bloqueo y scripts de entrada. El diseño de PostgreSQL sigue vigente para producción y deberá verificarse en integración antes de migraciones con restricciones específicas o concurrencia comercial.

Los envíos reales de correo, el despliegue de staging, la geografía completa y las funcionalidades de catálogo y conversaciones permanecen fuera de lo implementado en esta fase. El cierre definitivo y la conservación de cuentas siguen pendientes; solo se representan estados, sin activar borrado destructivo.

## Fuentes consultadas

[Laravel Fortify](https://laravel.com/php/docs/13.x/fortify), [instalación de Laravel](https://laravel.com/php/docs/installation), [descargas de PHP para Windows](https://windows.php.net/download/), [Composer](https://getcomposer.org/download/) y [política de versiones de PostgreSQL](https://www.postgresql.org/support/versioning/).
