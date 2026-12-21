/**
 * Datos ficticios del prototipo: catálogo confirmado y escenario inicial.
 * No contienen cuentas reales ni constituyen el catálogo geográfico nacional.
 */
globalThis.TradeVectorDatos = (() => {
  const categorias = [
    { id: 'TEC', nombre: 'Tecnología', etiqueta: 'Tecnología', ilustracion: 'telefono', subcategorias: [
      ['TEC-01', 'Celulares'], ['TEC-02', 'Computadoras'], ['TEC-03', 'Tablets y lectores electrónicos'],
      ['TEC-04', 'Componentes y periféricos'], ['TEC-05', 'Audio'], ['TEC-06', 'Televisores y proyectores'],
      ['TEC-07', 'Consolas y videojuegos físicos'], ['TEC-08', 'Accesorios tecnológicos y wearables']
    ] },
    { id: 'ROP', nombre: 'Ropa', etiqueta: 'Ropa', ilustracion: 'chaqueta', subcategorias: [
      ['ROP-01', 'Prendas superiores'], ['ROP-02', 'Pantalones y shorts'], ['ROP-03', 'Vestidos y faldas'],
      ['ROP-04', 'Abrigos y chaquetas'], ['ROP-05', 'Ropa deportiva'], ['ROP-06', 'Calzado'],
      ['ROP-07', 'Bolsos y mochilas'], ['ROP-08', 'Accesorios de vestir']
    ] },
    { id: 'HOG', nombre: 'Artículos para el hogar', etiqueta: 'Hogar', ilustracion: 'silla', subcategorias: [
      ['HOG-01', 'Muebles'], ['HOG-02', 'Electrodomésticos grandes'], ['HOG-03', 'Electrodomésticos pequeños'],
      ['HOG-04', 'Cocina y vajilla'], ['HOG-05', 'Decoración'], ['HOG-06', 'Iluminación'],
      ['HOG-07', 'Textiles del hogar'], ['HOG-08', 'Organización y útiles de limpieza']
    ] }
  ];
  const ubicaciones = [
    { departamento: 'La Paz', localidad: 'La Paz' }, { departamento: 'Santa Cruz', localidad: 'Santa Cruz de la Sierra' },
    { departamento: 'Cochabamba', localidad: 'Cochabamba' }, { departamento: 'Tarija', localidad: 'Tarija' },
    { departamento: 'Oruro', localidad: 'Oruro' }, { departamento: 'Potosí', localidad: 'Potosí' },
    { departamento: 'Chuquisaca', localidad: 'Sucre' }, { departamento: 'Beni', localidad: 'Trinidad' },
    { departamento: 'Pando', localidad: 'Cobija' }
  ];
  const personas = {
    diego: { id: 'diego', nombre: 'Diego Rojas', estado: 'activo', verificado: true, perfil: null, moderador: false },
    ana: { id: 'ana', nombre: 'Ana Mendoza', estado: 'activo', verificado: true, perfil: 'particular', moderador: false },
    bruno: { id: 'bruno', nombre: 'Bruno, Casa Norte', estado: 'activo', verificado: true, perfil: 'empresa', moderador: false },
    carla: { id: 'carla', nombre: 'Carla Flores', estado: 'activo', verificado: true, perfil: 'particular', moderador: false },
    luz: { id: 'luz', nombre: 'Luz, moderación', estado: 'activo', verificado: true, perfil: null, moderador: true }
  };
  const ofertas = [
    [1, 'Samsung Galaxy A54 de 128 GB', 'TEC', 'TEC-01', 145000, 'telefono', 'ana', 0, 'usado'],
    [2, 'Laptop Lenovo para estudiar y trabajar', 'TEC', 'TEC-02', 285000, 'portatil', 'bruno', 1, 'usado'],
    [3, 'Auriculares inalámbricos con estuche', 'TEC', 'TEC-05', 24000, 'audio', 'carla', 2, 'nuevo'],
    [4, 'Chaqueta de abrigo color terracota', 'ROP', 'ROP-04', 18000, 'chaqueta', 'ana', 3, 'usado'],
    [5, 'Vestido azul de algodón, talla M', 'ROP', 'ROP-03', 12000, 'vestido', 'bruno', 4, 'nuevo'],
    [6, 'Mochila urbana de lona verde', 'ROP', 'ROP-07', 9500, 'mochila', 'carla', 5, 'usado'],
    [7, 'Silla de madera para comedor', 'HOG', 'HOG-01', 45000, 'silla', 'ana', 6, 'usado'],
    [8, 'Lámpara de mesa con pantalla de lino', 'HOG', 'HOG-06', 8500, 'lampara', 'carla', 7, 'nuevo'],
    [9, 'Mesa auxiliar de madera natural', 'HOG', 'HOG-01', 65000, 'mesa', 'bruno', 8, 'usado']
  ];
  const anuncios = ofertas.map(([id, titulo, categoria, subcategoria, precio, ilustracion, vendedor, lugar, condicion]) => ({
    id, titulo, categoria, subcategoria, precio, ilustracion, vendedor, condicion,
    ...ubicaciones[lugar], estado: 'publicado', negociable: id % 2 === 1,
    descripcion: `${titulo}. Producto de ejemplo en buen estado y con detalles visibles en la ilustración. Consulta características, medidas y disponibilidad con el vendedor antes de acordar la entrega. Datos ficticios para explorar el diseño.`,
    fotos: [{ nombre: 'Producto ilustrado', demostracion: true }], creado: id, motivo: ''
  }));
  anuncios.push(
    { ...anuncios[6], id: 10, titulo: 'Estantería de madera de tres niveles', descripcion: 'Estantería de madera de tres niveles, 90 cm de alto y 60 cm de ancho. Tiene pequeñas señales de uso en una esquina. Se entrega armada; el traslado se acuerda con la persona interesada. Oferta ficticia de demostración.', estado: 'en_revision', ilustracion: 'mesa', creado: 10 },
    { ...anuncios[3], id: 11, titulo: 'Chaqueta azul para temporada de frío', descripcion: 'Chaqueta azul usada, con cierre frontal y dos bolsillos. Faltan medidas y detalles de las señales de uso, que se incorporarán al corregir este anuncio ficticio antes de volver a enviarlo a revisión.', estado: 'rechazado', motivo: 'Describe las medidas y las señales de uso de la prenda.', creado: 11 },
    { ...anuncios[0], id: 12, titulo: 'Mi siguiente anuncio', estado: 'borrador', descripcion: '', fotos: [], precio: null, creado: 12 }
  );
  return { categorias, ubicaciones, personas, anuncios,
    conversaciones: [
      { id: 1, anuncio: 1, interesado: 'diego', vendedor: 'ana', titulo: anuncios[0].titulo, mensajes: [
        { id: 1, autor: 'diego', texto: 'Hola, Ana. ¿El teléfono sigue disponible?', hora: '10:20' },
        { id: 2, autor: 'ana', texto: '¡Hola! Sí, está disponible. Puedo contarte más sobre su estado.', hora: '10:24' }
      ] },
      { id: 2, anuncio: 8, interesado: 'bruno', vendedor: 'carla', titulo: anuncios[7].titulo, mensajes: [
        { id: 3, autor: 'bruno', texto: 'Conversación privada de otras dos cuentas de ejemplo.', hora: '11:00' }
      ] }
    ], bloqueos: [], reportes: [], solicitudes: [], historial: [] };
})();
