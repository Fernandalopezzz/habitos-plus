(function () {
'use strict';
const $ = id => document.getElementById(id);
const PALETA = ['#14b8a6', '#ef4444', '#a855f7', '#84cc16', '#0ea5e9', '#f43f5e', '#f59e0b'];
const SLIDES = [1, 2, 3, 4, 5];
const SLIDE_MS = 7000;

// ---------- estado de la interfaz (los datos viven en el servidor) ----------
let cats = [], habitos = [], resumen = null;
let filtro = { cat: '', fav: false, texto: '' };
let editId = null, selCat = null, dias = [0, 1, 2, 3, 4, 5, 6];
let ddAbierto = false, agregandoCat = false, ocupado = false;
let mesVisto = Api.fechaLocal().slice(0, 7);

const hoy = () => Api.fechaLocal();
const catDe = id => cats.find(c => c.id === id) || { nombre: 'Sin categoría', color: '#8a87b8' };

function errorAToast(e) {
  if (e.codigo === 'SIN_CONEXION') return mostrarSinServidor(e.message);
  UI.toast(e.detalles && e.detalles.length ? e.detalles.join(' ') : e.message, 'error');
}

// ---------- carga ----------
async function cargarTodo() {
  [cats, habitos] = await Promise.all([Api.categorias(), Api.habitos()]);
  renderForm(); renderHabitos();
  await cargarMes();
}
async function recargarHabitos() {
  [cats, habitos] = await Promise.all([Api.categorias(), Api.habitos()]);
  renderHabitos(); renderDD(); syncColor();
  cargarMes();
}
async function cargarMes() {
  try {
    resumen = await Api.resumenMensual(mesVisto);
    const [a, m] = mesVisto.split('-').map(Number);
    const nombre = new Date(a, m - 1, 1).toLocaleDateString('es-AR', { month: 'long', year: 'numeric' });
    UI.mes(resumen, nombre.charAt(0).toUpperCase() + nombre.slice(1));
    $('mes-sig').disabled = mesVisto >= hoy().slice(0, 7);
    $('at-mes').textContent = resumen.porcentaje == null || mesVisto !== hoy().slice(0, 7) ? 'Cómo vas este mes' : `${resumen.porcentaje} % cumplido este mes`;
  } catch (e) { errorAToast(e); }
}

// ---------- lista de hábitos ----------
function vistaHabitos() {
  const t = filtro.texto.trim().toLowerCase();
  return habitos
    .filter(x => (!filtro.cat || x.categoriaId === filtro.cat) && (!filtro.fav || x.favorito) && (!t || x.nombre.toLowerCase().includes(t) || (x.nota || '').toLowerCase().includes(t)))
    .map(x => { const c = catDe(x.categoriaId); return { ...x, categoria: c.nombre, color: c.color }; });
}
function renderHabitos() {
  renderChips();
  const items = vistaHabitos();
  UI.cards($('lista'), items, acciones, hoy());
  const prog = habitos.filter(x => x.programadoHoy), hechos = prog.filter(x => x.hechoHoy).length;
  UI.hoy(hechos, prog.length);
  $('at-hab').textContent = prog.length ? `${hechos} de ${prog.length} hechos hoy` : 'Tu lista de hoy';
}
function renderChips() {
  const chip = (id, nombre, color, n) => h('button', {
    type: 'button', class: 'chip' + (filtro.cat === id ? ' on' : ''), 'aria-pressed': String(filtro.cat === id), style: color ? `--c:${color}` : '',
    onclick: () => { filtro.cat = filtro.cat === id && id ? '' : id; renderHabitos(); }
  }, color ? h('i') : null, nombre, n != null ? h('small', {}, String(n)) : null);
  const usadas = cats.filter(c => habitos.some(x => x.categoriaId === c.id));
  $('chips').replaceChildren(chip('', 'Todas', null, habitos.length), ...usadas.map(c => chip(c.id, c.nombre, c.color, habitos.filter(x => x.categoriaId === c.id).length)));
  $('f-fav').classList.toggle('on', filtro.fav);
  $('f-fav').setAttribute('aria-pressed', String(filtro.fav));
}

const acciones = {
  get hayFiltros() { return !!(filtro.cat || filtro.fav || filtro.texto.trim()); },
  limpiarFiltros() { filtro = { cat: '', fav: false, texto: '' }; $('buscar').value = ''; renderHabitos(); },

  async toggle(hb, fecha, boton) { return acciones.toggleDia(hb, fecha, !hb.hechoHoy, boton); },

  async toggleDia(hb, fecha, marcar, boton) {
    if (ocupado) return;
    ocupado = true;
    const antes = habitos.filter(x => x.programadoHoy && !x.hechoHoy).length;
    if (boton) boton.classList.add('cargando');
    try {
      const r = marcar ? await Api.marcar(hb.id, fecha) : await Api.desmarcar(hb.id, fecha);
      if (marcar) UI.estallido(boton, catDe(hb.categoriaId).color);
      await recargarHabitos();
      const despues = habitos.filter(x => x.programadoHoy && !x.hechoHoy).length;
      if (marcar && antes > 0 && despues === 0) { UI.festejo(); UI.toast('¡Día completo! Cumpliste todo lo de hoy.'); }
      else if (marcar && fecha === hoy() && r.rachas.actual > 1 && r.rachas.actual === r.rachas.maxima) UI.toast(`Nuevo récord en "${hb.nombre}": ${r.rachas.actual} días.`);
    } catch (e) { errorAToast(e); if (boton) boton.classList.remove('cargando'); }
    finally { ocupado = false; }
  },

  async fav(hb) {
    try { await Api.favorito(hb.id, !hb.favorito); await recargarHabitos(); }
    catch (e) { errorAToast(e); }
  },

  edit(hb) {
    editId = hb.id; selCat = hb.categoriaId; dias = [...hb.dias];
    $('nombre').value = hb.nombre; $('nota').value = hb.nota || '';
    $('form-titulo').textContent = 'Editar hábito'; $('guardar').textContent = 'Guardar cambios'; $('cancelar').hidden = false;
    $('form').classList.add('editando');
    renderForm();
    $('inicio').scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => $('nombre').focus({ preventScroll: true }), 400);
  },

  async del(hb) {
    const ok = await UI.confirmar('Eliminar hábito', `Se va a eliminar "${hb.nombre}" junto con todo su historial (${hb.totalCumplidos} ${hb.totalCumplidos === 1 ? 'día marcado' : 'días marcados'}). Esta acción no se puede deshacer.`);
    if (!ok) return;
    try {
      await Api.borrarHabito(hb.id);
      if (editId === hb.id) resetForm();
      UI.toast(`Hábito "${hb.nombre}" eliminado.`);
      await recargarHabitos();
    } catch (e) { errorAToast(e); }
  }
};

// ---------- formulario ----------
function renderForm() { renderDias(); renderDD(); syncColor(); contarNombre(); }
function contarNombre() { $('nombre-cont').textContent = `${$('nombre').value.length}/60`; }
function renderDias() {
  $('dias').replaceChildren(...LETRAS.map((n, i) => h('button', {
    type: 'button', class: dias.includes(i) ? 'on' : '', 'aria-pressed': String(dias.includes(i)), 'aria-label': NOMBRE_DIA[i], title: NOMBRE_DIA[i],
    onclick: () => { dias = dias.includes(i) ? dias.filter(x => x !== i) : [...dias, i].sort(); renderDias(); }
  }, n)));
  const clave = dias.join();
  document.querySelectorAll('[data-preset]').forEach(b => b.classList.toggle('on',
    ({ todos: '0,1,2,3,4,5,6', semana: '0,1,2,3,4', finde: '5,6' })[b.dataset.preset] === clave));
}
document.querySelectorAll('[data-preset]').forEach(b => b.addEventListener('click', () => {
  dias = ({ todos: [0, 1, 2, 3, 4, 5, 6], semana: [0, 1, 2, 3, 4], finde: [5, 6] })[b.dataset.preset]; renderDias();
}));

function syncColor() {
  const c = cats.find(x => x.id === selCat), inp = $('cat-color');
  inp.disabled = !c; inp.value = c ? c.color : '#8a87b8';
}
$('cat-color').addEventListener('change', async e => {
  const c = cats.find(x => x.id === selCat); if (!c) return;
  try { await Api.editarCategoria(c.id, { color: e.target.value }); await recargarHabitos(); UI.toast(`Color de "${c.nombre}" actualizado.`); }
  catch (er) { errorAToast(er); }
});

function renderDD() {
  const cat = cats.find(c => c.id === selCat), p = $('dd-panel');
  $('dd-btn').replaceChildren(...[cat ? h('i', { class: 'punto', style: `background:${cat.color}` }) : null, h('span', {}, cat ? cat.nombre : 'Elegí una categoría')].filter(Boolean));
  $('dd-btn').classList.toggle('sin-sel', !cat);
  $('dd-btn').setAttribute('aria-expanded', String(ddAbierto));
  p.hidden = !ddAbierto;
  if (!ddAbierto) return;
  p.replaceChildren(...cats.map(c => h('button', {
    type: 'button', role: 'option', class: 'dd-op' + (c.id === selCat ? ' on' : ''), 'aria-selected': String(c.id === selCat),
    onclick: () => { selCat = c.id; ddAbierto = false; agregandoCat = false; renderDD(); syncColor(); $('dd-btn').focus(); }
  }, h('i', { class: 'punto', style: `background:${c.color}` }), c.nombre)));
  if (!agregandoCat) {
    p.append(h('button', { type: 'button', class: 'dd-op nueva', onclick: () => { agregandoCat = true; renderDD(); $('nc-nombre').focus(); } }, '+ Nueva categoría'));
  } else {
    const enviar = () => nuevaCategoria($('nc-nombre').value, $('nc-color').value, $('nc-err')).then(c => {
      if (!c) return; selCat = c.id; agregandoCat = false; ddAbierto = false; renderDD(); syncColor();
    });
    p.append(h('div', { class: 'dd-nueva' },
      h('input', { id: 'nc-nombre', placeholder: 'Nombre', maxlength: 24, 'aria-label': 'Nombre de la nueva categoría',
        onkeydown: e => { if (e.key === 'Enter') { e.preventDefault(); enviar(); } } }),
      h('input', { type: 'color', id: 'nc-color', value: PALETA[cats.length % PALETA.length], 'aria-label': 'Color de la nueva categoría' }),
      h('button', { type: 'button', class: 'btn-mini', onclick: enviar }, 'Añadir'),
      h('small', { id: 'nc-err', class: 'err' })));
  }
}
async function nuevaCategoria(nombre, color, errEl) {
  const err = Validators.categoria(nombre, cats);
  if (err) { errEl.textContent = err; return null; }
  try {
    const c = await Api.crearCategoria({ nombre: nombre.trim(), color });
    cats.push(c); renderChips(); UI.toast(`Categoría "${c.nombre}" creada.`);
    return c;
  } catch (e) { errEl.textContent = e.message; return null; }
}
$('dd-btn').addEventListener('click', () => { ddAbierto = !ddAbierto; if (!ddAbierto) agregandoCat = false; renderDD(); });
document.addEventListener('click', e => {
  if (ddAbierto && !e.composedPath().includes($('dd'))) { ddAbierto = false; agregandoCat = false; renderDD(); }
});
$('dd').addEventListener('keydown', e => {
  if (e.key === 'Escape' && ddAbierto) { ddAbierto = false; agregandoCat = false; renderDD(); $('dd-btn').focus(); }
});

function resetForm() {
  editId = null; selCat = null; dias = [0, 1, 2, 3, 4, 5, 6]; agregandoCat = false; ddAbierto = false;
  $('nombre').value = ''; $('nota').value = ''; $('err').textContent = '';
  $('form-titulo').textContent = 'Crear hábito'; $('guardar').textContent = 'Agregar hábito'; $('cancelar').hidden = true;
  $('form').classList.remove('editando');
  renderForm();
}
$('cancelar').addEventListener('click', resetForm);
$('nombre').addEventListener('input', () => { contarNombre(); $('err').textContent = ''; });

$('form').addEventListener('submit', async e => {
  e.preventDefault();
  const datos = { nombre: $('nombre').value.trim(), categoriaId: selCat, dias: [...dias].sort(), nota: $('nota').value.trim() };
  const err = Validators.habito(datos);
  $('err').textContent = err;
  if (err) return;
  const btn = $('guardar'); btn.disabled = true;
  try {
    const eraEdicion = !!editId;
    if (editId) await Api.editarHabito(editId, datos);
    else await Api.crearHabito(datos);
    UI.toast(eraEdicion ? `Cambios guardados en "${datos.nombre}".` : `Hábito "${datos.nombre}" agregado.`);
    resetForm();
    await recargarHabitos();
    if (!eraEdicion) $('habitos').scrollIntoView({ behavior: 'smooth' });
  } catch (er) {
    if (er.codigo === 'SIN_CONEXION') errorAToast(er);
    else $('err').textContent = er.detalles.length ? er.detalles.join(' ') : er.message;
  } finally { btn.disabled = false; }
});

// ---------- filtros ----------
$('f-fav').addEventListener('click', () => { filtro.fav = !filtro.fav; renderHabitos(); });
$('buscar').addEventListener('input', e => { filtro.texto = e.target.value; renderHabitos(); });

// ---------- Tu mes ----------
function moverMes(n) {
  const [a, m] = mesVisto.split('-').map(Number), d = new Date(a, m - 1 + n, 1);
  mesVisto = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
  cargarMes();
}
$('mes-ant').addEventListener('click', () => moverMes(-1));
$('mes-sig').addEventListener('click', () => moverMes(1));

// ---------- gestor de categorías ----------
function abrirCategorias() {
  const lista = h('ul', { class: 'cat-lista' });
  const pintar = () => lista.replaceChildren(...cats.map(c => {
    const nombre = h('input', { value: c.nombre, maxlength: 24, 'aria-label': 'Nombre de ' + c.nombre });
    const guardarNombre = async () => {
      const v = nombre.value.trim();
      if (v === c.nombre) return;
      const err = Validators.categoria(v, cats, c.id);
      if (err) { UI.toast(err, 'error'); nombre.value = c.nombre; return; }
      try { await Api.editarCategoria(c.id, { nombre: v }); UI.toast('Categoría renombrada.'); await recargarHabitos(); pintar(); }
      catch (e) { errorAToast(e); nombre.value = c.nombre; }
    };
    nombre.addEventListener('blur', guardarNombre);
    nombre.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); nombre.blur(); } });
    const usada = c.cantidadHabitos > 0;
    return h('li', { style: `--c:${c.color}` },
      h('input', { type: 'color', value: c.color, 'aria-label': 'Color de ' + c.nombre,
        onchange: async e => { try { await Api.editarCategoria(c.id, { color: e.target.value }); await recargarHabitos(); pintar(); } catch (er) { errorAToast(er); } } }),
      nombre,
      h('small', {}, usada ? `${c.cantidadHabitos} ${c.cantidadHabitos === 1 ? 'hábito' : 'hábitos'}` : 'sin uso'),
      h('button', { type: 'button', class: 'ico peligro', disabled: usada,
        title: usada ? 'Tiene hábitos: mové o eliminá esos hábitos primero' : 'Eliminar categoría', 'aria-label': 'Eliminar ' + c.nombre,
        onclick: async () => {
          try { await Api.borrarCategoria(c.id); if (selCat === c.id) selCat = null; await recargarHabitos(); pintar(); UI.toast(`Categoría "${c.nombre}" eliminada.`); }
          catch (e) { errorAToast(e); }
        } }, svg(ICONOS.borrar)));
  }));
  const nNombre = h('input', { placeholder: 'Nueva categoría', maxlength: 24, 'aria-label': 'Nombre de la nueva categoría' });
  const nColor = h('input', { type: 'color', value: PALETA[cats.length % PALETA.length], 'aria-label': 'Color' });
  const nErr = h('small', { class: 'err' });
  const agregar = async () => {
    const c = await nuevaCategoria(nNombre.value, nColor.value, nErr);
    if (c) { nNombre.value = ''; nErr.textContent = ''; nColor.value = PALETA[cats.length % PALETA.length]; await recargarHabitos(); pintar(); }
  };
  nNombre.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); agregar(); } });
  pintar();
  UI.abrirModal('Categorías',
    h('p', { class: 'modal-txt' }, 'Cambiá el nombre o el color. El color se aplica a todos los hábitos de la categoría. Solo se pueden borrar las categorías sin hábitos.'),
    lista,
    h('div', { class: 'cat-nueva' }, nColor, nNombre, h('button', { type: 'button', class: 'btn-mini', onclick: agregar }, 'Añadir')),
    nErr);
}
$('btn-cat').addEventListener('click', abrirCategorias);
$('modal-x').addEventListener('click', () => UI.cerrarModal());
$('modal').addEventListener('click', e => { if (e.target === $('modal')) UI.cerrarModal(); });

// ---------- importar datos de la versión anterior (localStorage) ----------
async function ofrecerImportacion() {
  let viejo = null;
  try { viejo = JSON.parse(localStorage.getItem('habitos_plus_v1')); } catch (e) { return; }
  let ya = false;
  try { ya = localStorage.getItem('habitos_importado') === '1'; } catch (e) { /* sin storage */ }
  if (ya || !viejo || !Array.isArray(viejo.habitos) || !viejo.habitos.length || habitos.length) return;
  const n = viejo.habitos.length;
  const recordar = () => { try { localStorage.setItem('habitos_importado', '1'); } catch (e) { /* sin storage */ } };
  UI.abrirModal('Hábitos guardados en este navegador',
    h('p', { class: 'modal-txt' }, `La versión anterior guardó ${n} ${n === 1 ? 'hábito' : 'hábitos'} en este navegador. ¿Pasarlos al servidor con su historial?`),
    h('div', { class: 'modal-acc' },
      h('button', { type: 'button', class: 'btn-sec', onclick: () => { recordar(); UI.cerrarModal(); } }, 'Empezar de cero'),
      h('button', { type: 'button', class: 'btn-prim', onclick: async () => {
        try {
          const r = await Api.importar(viejo); recordar(); UI.cerrarModal();
          UI.toast(`Importados: ${r.habitosImportados} hábitos y ${r.cumplimientosImportados} días marcados.`);
          await cargarTodo();
        } catch (e) { errorAToast(e); }
      } }, 'Importar')));
}

// ---------- tema, fecha, navegación, carrusel ----------
function aplicarTema(claro) {
  document.body.classList.toggle('claro', claro);
  $('tema').setAttribute('aria-label', claro ? 'Cambiar a tema oscuro' : 'Cambiar a tema claro');
  document.querySelector('meta[name=theme-color]').content = claro ? '#f4f3fb' : '#13103f';
  try { localStorage.setItem('habitos_tema_v2', claro ? 'claro' : 'oscuro'); } catch (e) { /* sin storage */ }
}
$('tema').addEventListener('click', () => aplicarTema(!document.body.classList.contains('claro')));
try { aplicarTema(localStorage.getItem('habitos_tema_v2') === 'claro'); } catch (e) { aplicarTema(false); }

let diaPintado = hoy();
function pintarFecha() {
  const t = new Date().toLocaleDateString('es-AR', { weekday: 'long', day: 'numeric', month: 'long' });
  $('fecha').textContent = t.charAt(0).toUpperCase() + t.slice(1);
  if (hoy() !== diaPintado) { diaPintado = hoy(); mesVisto = hoy().slice(0, 7); recargarHabitos().catch(errorAToast); } // pasó la medianoche
}
pintarFecha(); setInterval(pintarFecha, 30000);

const secciones = ['inicio', 'habitos', 'mes'];
const obs = new IntersectionObserver(ents => ents.forEach(en => {
  if (en.isIntersecting) document.querySelectorAll('.menu a').forEach(a => a.classList.toggle('on', a.dataset.sec === en.target.id));
}), { rootMargin: '-45% 0px -50% 0px' });
secciones.forEach(s => obs.observe($(s)));

const chico = matchMedia('(max-width: 760px)').matches;
SLIDES.forEach((n, i) => $('slides').append(h('div', { class: 'slide' + (i ? '' : ' on'), style: `background-image:url('img/hero-${n}${chico ? '-m' : ''}.jpg')` })));
let actual = 0, timer = null;
function irA(i) {
  const s = document.querySelectorAll('.slide'), p = document.querySelectorAll('.puntos button');
  s[actual].classList.remove('on'); p[actual].classList.remove('on'); p[actual].setAttribute('aria-selected', 'false');
  actual = (i + s.length) % s.length;
  s[actual].classList.add('on');
  void p[actual].offsetWidth; // reinicia la animación de la barrita
  p[actual].classList.add('on'); p[actual].setAttribute('aria-selected', 'true');
  clearTimeout(timer); timer = setTimeout(() => irA(actual + 1), SLIDE_MS);
}
$('puntos').append(...SLIDES.map((n, i) => h('button', { type: 'button', role: 'tab', class: i ? '' : 'on', 'aria-selected': String(!i), 'aria-label': `Imagen ${i + 1}`, style: `--dur:${SLIDE_MS}ms`, onclick: () => irA(i) }, h('i'))));
timer = setTimeout(() => irA(1), SLIDE_MS);

// ---------- sin servidor ----------
function mostrarSinServidor(det) {
  $('ss-det').textContent = location.protocol === 'file:' ? 'Abriste el archivo directamente (file://). Usá la dirección de localhost.' : (det || '');
  $('sin-servidor').hidden = false;
  $('estado').className = 'estado mal'; $('estado').querySelector('b').textContent = 'Sin servidor';
}
$('reintentar').addEventListener('click', iniciar);

async function iniciar() {
  try {
    await Api.salud();
    $('sin-servidor').hidden = true;
    $('estado').className = 'estado ok'; $('estado').querySelector('b').textContent = 'Servidor conectado';
    await cargarTodo();
    ofrecerImportacion();
  } catch (e) {
    mostrarSinServidor(e.message);
  }
}
renderForm();
iniciar();
})();
