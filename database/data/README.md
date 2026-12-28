# Referencias geográficas del catálogo

`bolivia-localidades.json` contiene exclusivamente departamentos, nombres municipales/TIOC y referencias de la tabla pública del [Censo 2024 del INE](https://cpv2024.ine.gob.bo/), consultada el 28 de diciembre de 2026. Se extrajeron 343 entradas agrupadas en nueve departamentos, sin población, geometrías, datos personales ni código JavaScript ejecutable.

El archivo registra URL, fecha de consulta y SHA-256 del HTML fuente para identificar la instantánea. Los datos se incluyen en el repositorio: iniciar la web o ejecutar seeders no consulta servicios externos.

## Alcance y códigos

En la interfaz se utiliza **Municipio / TIOC** como ubicación aproximada. No es un catálogo de todos los barrios o asentamientos del país, una dirección de entrega ni una definición de límites territoriales. Una persona de una localidad rural puede seleccionar su unidad municipal.

Los códigos `BO-02-INEWEB-030`, por ejemplo, son identificadores propios de TradeVector derivados de departamento y ordinal de la página. **No son códigos geográficos oficiales del INE.** `source_reference` conserva el ordinal del origen únicamente como trazabilidad.

## Reproducción y actualización

Guardar el HTML de la fuente en una carpeta privada de trabajo y ejecutar:

```powershell
.\scripts\php.ps1 scripts/importar-ubicaciones.php .work/fase-4/ine-inicio.html .work/fase-4/ubicaciones-candidatas.json
```

El script extrae texto mediante una estructura conocida y rechaza referencias duplicadas o departamentos ausentes; no evalúa JavaScript. Su salida es candidata: no sobrescribir automáticamente el JSON del proyecto.

Antes de actualizar, comparar nombres, pertenencias y referencias con la fuente oficial, conservar los códigos propios ya usados por anuncios y documentar cualquier alta, cambio o deshabilitación. Si cambia el ordinal del sitio, mantener la correspondencia estable en vez de reasignar identificadores existentes. Las diferencias territoriales necesitan revisión del operador antes del piloto; no corregir ubicaciones históricas silenciosamente.

`GeographySeeder` actualiza etiquetas por código sin borrar entradas ni reactivar las deshabilitadas. Nuevos límites o geometrías no se deducen de esta tabla.
