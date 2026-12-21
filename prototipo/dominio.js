/**
 * Reglas puras de la simulación. El futuro servidor deberá aplicarlas de nuevo.
 * El espacio global permite abrir los archivos sin un servidor de módulos.
 */
globalThis.TradeVectorDominio = (() => {
  'use strict';
  /** Normaliza texto de búsqueda sin distinguir mayúsculas ni tildes. @returns {string} Texto comparable. */
  function normalizar(valor) {
    return String(valor ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  }
  /** Convierte una entrada BOB válida a centavos, sin redondear decimales excedentes. @returns {number|null} Importe o entrada inválida. */
  function precioEnCentavos(valor) {
    const texto = String(valor ?? '').trim().replace(',', '.');
    if (!/^\d+(?:\.\d{1,2})?$/.test(texto)) return null;
    const [entero, decimal = ''] = texto.split('.');
    const resultado = Number(entero) * 100 + Number(decimal.padEnd(2, '0'));
    return Number.isSafeInteger(resultado) && resultado > 0 ? resultado : null;
  }
  /** Filtra únicamente anuncios públicos y ordena el resultado sin modificar la colección original. @returns {Array} Ofertas visibles. */
  function filtrarAnuncios(anuncios, filtros = {}) {
    return anuncios.filter((anuncio) => anuncio.estado === 'publicado'
      && (!filtros.texto || normalizar(`${anuncio.titulo} ${anuncio.descripcion}`).includes(normalizar(filtros.texto)))
      && (!filtros.categoria || anuncio.categoria === filtros.categoria)
      && (!filtros.subcategoria || anuncio.subcategoria === filtros.subcategoria)
      && (!filtros.departamento || anuncio.departamento === filtros.departamento)
      && (!filtros.localidad || anuncio.localidad === filtros.localidad)
      && (filtros.minimo == null || anuncio.precio >= filtros.minimo)
      && (filtros.maximo == null || anuncio.precio <= filtros.maximo))
      .sort((a, b) => filtros.orden === 'precio' ? a.precio - b.precio : b.creado - a.creado);
  }
  /** Valida una oferta completa según RP-01 a RP-05. Los borradores se guardan por separado. @returns {Object} Errores por campo. */
  function validarPublicacion(oferta, catalogo, ubicaciones) {
    const errores = {};
    const longitudTitulo = Array.from((oferta.titulo || '').trim()).length;
    const longitudDescripcion = Array.from((oferta.descripcion || '').trim()).length;
    if (longitudTitulo < 10 || longitudTitulo > 100) errores.titulo = 'Escribe un título de 10 a 100 caracteres.';
    if (longitudDescripcion < 50 || longitudDescripcion > 5000) errores.descripcion = 'Describe el producto en 50 a 5.000 caracteres.';
    const categoria = catalogo.find((item) => item.id === oferta.categoria);
    if (!categoria) errores.categoria = 'Selecciona una categoría.';
    if (!categoria?.subcategorias.some(([id]) => id === oferta.subcategoria)) errores.subcategoria = 'Selecciona una subcategoría de esa categoría.';
    if (!Number.isSafeInteger(oferta.precio) || oferta.precio <= 0) errores.precio = 'Indica un precio positivo con hasta dos decimales.';
    if (!['nuevo', 'usado', 'reacondicionado'].includes(oferta.condicion)) errores.condicion = 'Selecciona la condición del producto.';
    if (oferta.condicion === 'reacondicionado' && oferta.categoria !== 'TEC' && !['HOG-02', 'HOG-03'].includes(oferta.subcategoria)) {
      errores.condicion = 'Reacondicionado solo se admite en Tecnología y electrodomésticos.';
    }
    if (!ubicaciones.some((item) => item.departamento === oferta.departamento && item.localidad === oferta.localidad)) errores.localidad = 'Selecciona departamento y localidad.';
    if (!oferta.fotos?.length || oferta.fotos.length > 8) errores.fotos = 'Añade entre 1 y 8 imágenes válidas.';
    return errores;
  }
  /** Obtiene el destino de una transición permitida por RP-10. @returns {string|null} Estado siguiente o denegación. */
  function siguienteEstado(actual, accion, relacion) {
    const propias = {
      borrador: { enviar: 'en_revision' }, en_revision: { corregir: 'borrador' },
      publicado: { editar: 'en_revision', pausar: 'pausado', vender: 'vendido' },
      pausado: { enviar: 'en_revision', vender: 'vendido' }, rechazado: { corregir: 'borrador' }
    };
    const moderacion = {
      en_revision: { aprobar: 'publicado', rechazar: 'rechazado', retirar: 'retirado' },
      publicado: { retirar: 'retirado' }, pausado: { retirar: 'retirado' }, retirado: { revisar: 'en_revision' }
    };
    return (relacion === 'propietario' ? propias : relacion === 'moderador' ? moderacion : {})[actual]?.[accion] || null;
  }
  /** Comprueba pertenencia por identidad, sin privilegio implícito del moderador. @returns {boolean} Acceso a la conversación. */
  function puedeLeerConversacion(conversacion, usuario) {
    return Boolean(usuario && usuario.estado === 'activo' && [conversacion.interesado, conversacion.vendedor].includes(usuario.id));
  }
  /** Detecta un bloqueo en cualquiera de las dos direcciones. @returns {boolean} Relación bloqueada. */
  function estanBloqueados(primero, segundo, bloqueos) {
    return bloqueos.some((item) => (item.de === primero && item.a === segundo) || (item.de === segundo && item.a === primero));
  }
  /** Explica por qué un envío no puede realizarse; una cadena vacía permite enviar. @returns {string} Motivo de denegación. */
  function motivoEnvio(conversacion, usuario, personas, bloqueos) {
    if (!puedeLeerConversacion(conversacion, usuario)) return 'No tienes acceso a esta conversación.';
    if (!usuario.verificado) return 'Verifica tu correo antes de escribir.';
    if ([conversacion.interesado, conversacion.vendedor].some((id) => personas[id]?.estado !== 'activo')) return 'Una de las cuentas no está disponible.';
    if (estanBloqueados(conversacion.interesado, conversacion.vendedor, bloqueos)) return 'La conversación está bloqueada. Puedes consultar el historial.';
    return '';
  }
  /** Revalida la apertura de un contacto antes de crear participantes. @returns {string} Motivo o permiso vacío. */
  function motivoContacto(anuncio, usuario, personas, bloqueos) {
    if (!usuario || usuario.estado !== 'activo' || !usuario.verificado) return 'Accede con una cuenta verificada para contactar.';
    if (!anuncio || anuncio.estado !== 'publicado') return 'El anuncio ya no está disponible.';
    if (anuncio.vendedor === usuario.id) return 'Este es tu propio anuncio.';
    if (personas[anuncio.vendedor]?.estado !== 'activo') return 'El vendedor no está disponible.';
    if (estanBloqueados(usuario.id, anuncio.vendedor, bloqueos)) return 'Existe un bloqueo entre estas cuentas.';
    return '';
  }
  /** Comprueba cupos excluyendo el anuncio que ya ocupa una plaza activa. @returns {string} Motivo o permiso vacío. */
  function motivoCupo(anuncios, solicitudes, usuarioId, anuncioId, ahora) {
    const activos = anuncios.filter((item) => item.vendedor === usuarioId && item.id !== anuncioId && ['publicado', 'pausado', 'en_revision'].includes(item.estado)).length;
    if (activos >= 20) return 'Has alcanzado el límite de 20 anuncios activos.';
    const envios = solicitudes.filter((item) => item.usuario === usuarioId && item.fecha > ahora - 86400000 && item.fecha <= ahora).length;
    return envios >= 10 ? 'Has alcanzado 10 solicitudes de revisión en las últimas 24 horas.' : '';
  }
  /** Calcula el fin de la segunda sesión programada posterior al evento, incluido el tiempo restante de la actual. @returns {number|null} Instante de vencimiento o calendario insuficiente. */
  function vencimientoAtencion(instante, sesiones) {
    const proximas = sesiones.filter((item) => item.fin > instante).sort((a, b) => a.inicio - b.inicio);
    return proximas[1]?.fin ?? null;
  }
  return Object.freeze({ normalizar, precioEnCentavos, filtrarAnuncios, validarPublicacion, siguienteEstado,
    puedeLeerConversacion, estanBloqueados, motivoEnvio, motivoContacto, motivoCupo, vencimientoAtencion });
})();
