# Fase 1: catálogo de categorías y subcategorías

Estado: definición confirmada por el propietario, versión 1, registrada en DC-10. Las tres categorías y 24 subcategorías están cargadas en Laravel desde la fase 4; sus códigos y criterios se conservan. La cobertura nacional usa municipios/TIOC de la referencia INE, con [procedencia documentada](../../database/data/README.md).

## Organización del catálogo

Cada anuncio pertenece a una categoría principal y a una sola subcategoría habilitada. Se establece una estructura de dos niveles para el piloto. Los códigos de este documento identifican entradas del catálogo y deben mantenerse estables aunque se corrija un nombre visible.

No se incluye una subcategoría «Otros». Si un producto no encaja, soporte puede registrar una solicitud de ampliación; no se admite publicarlo en una categoría incorrecta. Pertenecer a una subcategoría no exime de las [reglas de publicación](reglas-publicacion.md).

## Tecnología

| Código | Subcategoría | Productos comprendidos |
| --- | --- | --- |
| TEC-01 | Celulares | Teléfonos móviles y smartphones completos. |
| TEC-02 | Computadoras | Computadoras de escritorio, portátiles y equipos todo en uno. |
| TEC-03 | Tablets y lectores electrónicos | Tablets y dispositivos de lectura electrónica. |
| TEC-04 | Componentes y periféricos | Procesadores, memorias, almacenamiento, tarjetas, monitores, impresoras, teclados, ratones y equipos de red. |
| TEC-05 | Audio | Auriculares, parlantes, micrófonos y equipos de sonido de consumo. |
| TEC-06 | Televisores y proyectores | Televisores, proyectores y reproductores multimedia físicos. |
| TEC-07 | Consolas y videojuegos físicos | Consolas, mandos y juegos en soporte físico; se excluyen cuentas, claves y descargas. |
| TEC-08 | Accesorios tecnológicos y wearables | Cargadores, cables, fundas, soportes, relojes inteligentes y pulseras de actividad. |

## Ropa

| Código | Subcategoría | Productos comprendidos |
| --- | --- | --- |
| ROP-01 | Prendas superiores | Camisas, camisetas, blusas y suéteres. |
| ROP-02 | Pantalones y shorts | Pantalones, jeans, shorts y bermudas. |
| ROP-03 | Vestidos y faldas | Vestidos, faldas y conjuntos cuyo elemento principal sea uno de estos. |
| ROP-04 | Abrigos y chaquetas | Abrigos, chaquetas, chamarras e impermeables. |
| ROP-05 | Ropa deportiva | Prendas diseñadas para practicar deporte, incluidos conjuntos deportivos. |
| ROP-06 | Calzado | Zapatos, zapatillas, botas y sandalias, incluido calzado deportivo. |
| ROP-07 | Bolsos y mochilas | Carteras, bolsos y mochilas de uso personal. |
| ROP-08 | Accesorios de vestir | Cinturones, bufandas, gorros, sombreros y guantes. |

La talla, el público de la prenda —adulto, infantil o bebé— y el color se describen como atributos; no crean subcategorías adicionales. No se incorporan joyería, relojes tradicionales, ropa interior ni trajes de baño en este piloto.

## Artículos para el hogar

| Código | Subcategoría | Productos comprendidos |
| --- | --- | --- |
| HOG-01 | Muebles | Mesas, sillas, sofás, escritorios, armarios, estanterías y estructuras de cama. |
| HOG-02 | Electrodomésticos grandes | Refrigeradores, lavadoras, cocinas domésticas y hornos grandes. |
| HOG-03 | Electrodomésticos pequeños | Licuadoras, cafeteras, microondas, aspiradoras, planchas y ventiladores. |
| HOG-04 | Cocina y vajilla | Ollas, sartenes, vajilla, cubiertos y utensilios domésticos sin motor. |
| HOG-05 | Decoración | Cuadros decorativos, espejos, jarrones y adornos. |
| HOG-06 | Iluminación | Lámparas, luminarias y focos domésticos, incluidos modelos inteligentes. |
| HOG-07 | Textiles del hogar | Cortinas, alfombras, manteles, fundas, sábanas y frazadas. |
| HOG-08 | Organización y útiles de limpieza | Organizadores, cajas, percheros, escobas y trapeadores; se excluyen sustancias químicas. |

## Criterios para resolver solapamientos

- Los televisores y equipos de audio pertenecen a Tecnología aunque se utilicen en casa. Los aparatos domésticos de cocina o limpieza pertenecen a Hogar aunque incorporen conectividad.
- Una lámpara inteligente pertenece a HOG-06; un reloj inteligente, a TEC-08.
- El calzado deportivo pertenece a ROP-06 y las mochilas deportivas a ROP-07. ROP-05 se reserva a prendas deportivas; estas tienen prioridad sobre la clasificación general por tipo de prenda.
- Un teléfono completo pertenece a TEC-01; su funda o cargador vendido por separado, a TEC-08. Un monitor pertenece a TEC-04.
- Un conjunto o lote se admite solo si forma una oferta coherente, encaja en una subcategoría y tiene un precio total explícito. Un lote heterogéneo de varias categorías debe separarse en anuncios.
- No duplicar un mismo producto en varias subcategorías o ubicaciones para obtener más visibilidad.

## Información específica de los anuncios

Además de los campos comunes de publicación, debe constar la siguiente información:

| Categoría | Información que debe constar en la descripción |
| --- | --- |
| Tecnología | Marca y modelo cuando correspondan; especificaciones principales, accesorios incluidos, estado funcional y defectos. En dispositivos con batería, describir su estado conocido sin inventar mediciones. |
| Ropa | Tipo de prenda, talla o medidas, público, color, material si se conoce y señales de uso o alteraciones. |
| Artículos para el hogar | Material y dimensiones cuando correspondan; estado, defectos y piezas incluidas. Para electrodomésticos, marca, modelo y funcionamiento. |

Para acotar el MVP, estos detalles se recogen en la descripción con ayuda contextual y revisión humana. Su conversión a campos estructurados y filtros adicionales queda para el diseño o una mejora posterior; no se presupone un formulario distinto para cada subcategoría.

## Mantenimiento del catálogo

La administración podrá deshabilitar una subcategoría para nuevas publicaciones sin borrar anuncios ni conversaciones. Deberá definir y registrar qué hacer con sus anuncios existentes, revisarlos antes de reclasificarlos y evitar su traslado silencioso a una categoría incorrecta. Añadir categorías fuera de las tres confirmadas supone un cambio de alcance.
