# Desarrollo y verificación del proyecto

## Estado del repositorio

Contiene la planificación, el diseño de la fase 2 y un prototipo local. No contiene todavía una instalación de Laravel. No ejecutar comandos de Composer o Artisan suponiendo que la aplicación ya existe.

## Revisar el prototipo

Abrir [su punto de entrada](../prototipo/index.html) o seguir el [procedimiento HTTP local](../prototipo/README.md). Los datos son ficticios, no se envían mensajes reales ni se almacenan cambios entre recargas.

Con Node.js disponible, ejecutar desde la raíz:

```powershell
node --check prototipo/datos.js
node --check prototipo/dominio.js
node --check prototipo/app.js
node --test prototipo/dominio.test.cjs
```

Las pruebas verifican contratos de la simulación; no acreditan autenticación, permisos, transacciones o cargas seguras del servidor futuro. La matriz de validación diferencia estas capas.

## Convenciones

Aplicar [AGENTS.md](../AGENTS.md): comentarios y documentación propios en español, responsabilidades claras, contratos explícitos y cambios documentados junto con el código. Mantener nombres técnicos compatibles con las herramientas y no traducir identificadores públicos de dependencias.

No incluir secretos, datos personales reales ni archivos de usuarios en ejemplos o fixtures. Mantener el catálogo del prototipo alineado con el catálogo confirmado. Si una decisión cambia, registrar su motivo y actualizar alcance, criterios y pruebas afectados.

GitHub está vinculado como `origin`; los cambios de esta fase permanecen locales salvo instrucción de commit y publicación. No dar por hecho que modificar archivos implica haberlos subido.
