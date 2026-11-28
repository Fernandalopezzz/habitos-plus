// Comunicación con el backend PHP. Todas las funciones devuelven promesas.
// Envía siempre la fecha local del navegador (?hoy=YYYY-MM-DD) para respetar la zona horaria.
const Api = (() => {
  const BASE = 'api/index.php';

  const fechaLocal = (d = new Date()) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

  class ApiError extends Error {
    constructor(status, codigo, mensaje, detalles) {
      super(mensaje); this.status = status; this.codigo = codigo; this.detalles = detalles || [];
    }
  }

  async function pedir(metodo, ruta, { body, query = {} } = {}) {
    const params = new URLSearchParams({ hoy: fechaLocal(), ...query });
    let res;
    try {
      res = await fetch(`${BASE}${ruta}?${params}`, {
        method: metodo,
        headers: body !== undefined ? { 'Content-Type': 'application/json' } : {},
        body: body !== undefined ? JSON.stringify(body) : undefined
      });
    } catch (e) {
      throw new ApiError(0, 'SIN_CONEXION', 'No se pudo conectar con el servidor. Revisá que Apache esté encendido en XAMPP.');
    }
    if (res.status === 204) return null;
    const texto = await res.text();
    let datos;
    try { datos = texto ? JSON.parse(texto) : null; }
    catch (e) { throw new ApiError(res.status, 'RESPUESTA_INVALIDA', 'El servidor respondió algo inesperado. ¿Está PHP funcionando en XAMPP?'); }
    if (!res.ok) {
      const er = (datos && datos.error) || {};
      throw new ApiError(res.status, er.codigo || 'ERROR', er.mensaje || `Error ${res.status}`, er.detalles);
    }
    return datos;
  }

  const id = encodeURIComponent;
  return {
    ApiError, fechaLocal,
    salud: () => pedir('GET', '/salud'),
    categorias: () => pedir('GET', '/categorias'),
    crearCategoria: datos => pedir('POST', '/categorias', { body: datos }),
    editarCategoria: (cid, datos) => pedir('PATCH', `/categorias/${id(cid)}`, { body: datos }),
    borrarCategoria: cid => pedir('DELETE', `/categorias/${id(cid)}`),
    habitos: () => pedir('GET', '/habitos'),
    crearHabito: datos => pedir('POST', '/habitos', { body: datos }),
    editarHabito: (hid, datos) => pedir('PUT', `/habitos/${id(hid)}`, { body: datos }),
    favorito: (hid, valor) => pedir('PATCH', `/habitos/${id(hid)}/favorito`, { body: { favorito: valor } }),
    borrarHabito: hid => pedir('DELETE', `/habitos/${id(hid)}`),
    marcar: (hid, fecha) => pedir('PUT', `/habitos/${id(hid)}/cumplimientos/${fecha}`),
    desmarcar: (hid, fecha) => pedir('DELETE', `/habitos/${id(hid)}/cumplimientos/${fecha}`),
    resumenMensual: mes => pedir('GET', '/resumen/mensual', { query: { mes } }),
    importar: datos => pedir('POST', '/importar', { body: datos })
  };
})();
