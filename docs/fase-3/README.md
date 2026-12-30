# Fase 3: base Laravel y cuentas

Registro histórico de la entrega de fase 3. La evolución de catálogo y anuncios se documenta en [fase 4](../fase-4/README.md) y la mensajería en [fase 5](../fase-5/README.md); sus referencias a funcionalidades futuras describen el estado de esta entrega original.

Estado: base implementada y verificada localmente. No se ha realizado un despliegue remoto ni ejecutado todavía el flujo de GitHub Actions. El propietario autorizó desarrollar esta fase; la publicación en GitHub no se ha solicitado en este turno.

## Componentes instalados

Laravel 13.49.0, Fortify 1.45.0, Livewire 4.4.13, PHP 8.4.29, Composer 2.11.4 y Node 24.24.0. El frontend utiliza Tailwind CSS 4 y Vite 8, con sus resoluciones exactas fijadas en `package-lock.json`. PHP requiere 8.4 o superior dentro de la rama compatible y Node requiere 24.x.

Las versiones efectivas son las de `composer.lock` y `package-lock.json`; este registro describe la instalación verificada, no una promesa de que las versiones no cambiarán. Las herramientas portables y sus cachés están en directorios ignorados por Git.

## Funcionalidades implementadas

- Registro público sin privilegios, acceso, cierre de sesión y correo normalizado.
- Verificación de correo y recuperación de contraseña mediante los flujos estándar de Fortify.
- Contraseñas de al menos 12 caracteres para nuevas altas y recuperación, guardadas mediante el cast de hash de Laravel.
- Estado de cuenta activo, suspendido o cierre solicitado; las cuentas no operativas no inician sesión y pierden acceso al realizar una nueva petición.
- Perfil propio de particular o empresa con nombre visible y presentación, creado mediante controlador y editado con Livewire.
- Roles internos de moderación y administración, permisos separados y policy de perfil sin bypass global de administrador.
- Segundo factor con aplicación autenticadora, confirmación inicial, códigos de recuperación y prueba de desafío en la sesión para el área interna.
- Asignación o revocación de roles mediante comando explícito, con auditoría mínima y sin usuario administrador predeterminado.
- Sesiones, caché y colas con tablas; almacenamiento privado; correo local por log; frontend compilado.
- Flujo CI para SQLite y PostgreSQL y plantilla de configuración de staging, preparados para revisión y ejecución posterior.

## Datos creados localmente

Se ejecutaron las seis migraciones y el seeder de roles sobre `database/database.sqlite`. El seeder no crea cuentas, contraseñas o asignaciones internas. Los usuarios de las pruebas se crean en una base temporal y no se trasladan a la base local.

El prototipo de la fase 2 permanece independiente. No se ha convertido su catálogo ficticio en anuncios reales ni se han implementado todavía publicación, mensajería o moderación comercial de las fases posteriores.

## Verificación realizada

- 36 pruebas de Laravel aprobadas, con 129 aserciones, sobre SQLite temporal.
- 14 pruebas del prototipo aprobadas como comprobación de regresión de la fase 2.
- Compilación Vite finalizada correctamente.
- `composer validate --strict` correcto, auditoría Composer sin avisos y auditoría npm sin vulnerabilidades detectadas durante la instalación.
- Pint correcto después de aplicar formato.
- Requisitos de plataforma correctos y seis migraciones aplicadas en la base local. YAML de CI y Compose analizado correctamente; `docker compose config --quiet` correcto sin iniciar contenedores.
- Revisión real en navegador con datos ficticios y base aislada: acceso, creación de perfil de empresa, edición mediante Livewire, persistencia visible al volver a la cuenta y cierre de sesión. Sin errores de consola durante el recorrido.

Las pruebas cubren registro y normalización, verificación firmada, acceso y limitación, recuperación y revocación de sesiones, aislamiento de perfiles, permisos, segundo factor y un ciclo real de cola persistida. La compilación se verifica de forma independiente de las pruebas del backend.

## Límites de la entrega

PostgreSQL está configurado para integración, pero no se ha ejecutado localmente: Docker está instalado y su servicio no estaba activo. El flujo CI contempla ambas bases; su ejecución remota queda pendiente de publicar los cambios y disponer de Actions habilitado.

El correo local se registra en `storage/logs/laravel.log`; no se ha configurado ni probado entrega SMTP externa. El archivo de log puede contener enlaces de verificación o recuperación y no debe compartirse. Staging requiere servidor, dominio, HTTPS, base de datos y credenciales privados que aún no se han proporcionado.

## Documentación relacionada

- [Instalación y desarrollo](../desarrollo.md).
- [Reglas actualmente implementadas](../reglas-de-negocio.md).
- [Arquitectura actual](../arquitectura.md).
- [Operación y staging](../operacion.md).
- [Decisión técnica de la fase 3](../decisiones/0001-base-laravel-y-autenticacion.md).
