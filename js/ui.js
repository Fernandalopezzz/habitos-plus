// Funciones que dibujan en pantalla. No tocan los datos: solo muestran lo que reciben.

function h(tag, attrs = {}, ...kids) {
  const e = document.createElement(tag);
  for (const [k, v] of Object.entries(attrs || {})) {
    if (k === 'class') e.className = v;
    else if (k === 'style' && typeof v === 'object') Object.assign(e.style, v);
    else if (k.startsWith('on') && typeof v === 'function') e.addEventListener(k.slice(2), v);
    else if (k === 'html') e.innerHTML = v;
    else if (v !== false && v != null) e.setAttribute(k, v === true ? '' : v);
  }
  kids.flat().forEach(c => { if (c != null && c !== false) e.append(c); });
  return e;
}
function svg(markup, cls = '') {
  const t = document.createElement('template');
  t.innerHTML = `<svg class="${cls}" viewBox="0 0 24 24" aria-hidden="true">${markup}</svg>`;
  return t.content.firstChild;
}
const ICONOS = {
  check: '<path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>',
  estrella: '<path d="M12 3.2l2.6 5.5 6 .8-4.4 4.2 1.1 6-5.3-2.9-5.3 2.9 1.1-6L3.4 9.5l6-.8z"/>',
  editar: '<path d="M4 20h4L19 9l-4-4L4 16v4zM14 6l4 4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>',
  borrar: '<path d="M5 7h14M10 7V5h4v2M7 7l1 13h8l1-13" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>',
  llama: '<path d="M12 2.5c.6 3.3 4.9 5.6 4.9 10.6A4.9 4.9 0 0 1 12 18a4.9 4.9 0 0 1-4.9-4.9c0-2.5 1.4-3.7 2.2-5.2.4 1.5 1 2.4 2 2.9-.4-3 0-5.6.7-8.3z"/><path d="M12 21.5c-2.6 0-4.3-1.6-4.3-3.6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" opacity=".5"/>'
};

const LETRAS = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];
const NOMBRE_DIA = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
const diaSem = f => { const [a, m, d] = f.split('-').map(Number); return (new Date(a, m - 1, d).getDay() + 6) % 7; };
const fechaLarga = f => { const [a, m, d] = f.split('-').map(Number); return new Date(a, m - 1, d).toLocaleDateString('es-AR', { weekday: 'long', day: 'numeric', month: 'long' }); };

function textoDias(dias) {
  if (dias.length === 7) return 'Todos los días';
  if (dias.join() === '0,1,2,3,4') return 'Lunes a viernes';
  if (dias.join() === '5,6') return 'Fines de semana';
  return dias.map(i => LETRAS[i]).join(' · ');
}

const UI = {
  // ---------- avisos ----------
  toast(texto, tipo = 'ok') {
    const t = h('div', { class: 'toast ' + tipo, role: tipo === 'error' ? 'alert' : 'status' }, texto);
    document.getElementById('toasts').append(t);
    setTimeout(() => t.classList.add('sale'), tipo === 'error' ? 5200 : 2800);
    setTimeout(() => t.remove(), tipo === 'error' ? 5600 : 3200);
  },

  // ---------- modal ----------
  abrirModal(titulo, ...contenido) {
    const m = document.getElementById('modal');
    document.getElementById('modal-titulo').textContent = titulo;
    document.getElementById('modal-cuerpo').replaceChildren(...contenido);
    if (!m.open) m.showModal();
    return m;
  },
  cerrarModal() { const m = document.getElementById('modal'); if (m.open) m.close(); },
  confirmar(titulo, texto, accion = 'Eliminar') {
    return new Promise(res => {
      let r = false;
      const m = UI.abrirModal(titulo,
        h('p', { class: 'modal-txt' }, texto),
        h('div', { class: 'modal-acc' },
          h('button', { type: 'button', class: 'btn-sec', onclick: () => UI.cerrarModal() }, 'Cancelar'),
          h('button', { type: 'button', class: 'btn-peligro', onclick: () => { r = true; UI.cerrarModal(); } }, accion)));
      m.addEventListener('close', () => res(r), { once: true });
      m.querySelector('.btn-sec').focus();
    });
  },

  // ---------- tarjetas de hábitos ----------
  cards(box, items, A, hoy) {
    box.replaceChildren();
    if (!items.length) {
      box.append(h('div', { class: 'vacio' },
        h('b', {}, A.hayFiltros ? 'No hay hábitos con ese filtro' : 'Todavía no hay hábitos'),
        h('p', {}, A.hayFiltros ? 'Probá con otra categoría o borrá la búsqueda.' : 'Escribí el primero en el formulario de arriba. Marcarlo cada día lleva un solo clic.'),
        A.hayFiltros ? h('button', { type: 'button', class: 'btn-sec', onclick: A.limpiarFiltros }, 'Ver todos') :
          h('a', { href: '#inicio', class: 'btn-prim' }, 'Crear un hábito')));
      return;
    }
    items.forEach((i, n) => {
      const r = i.rachas;
      const chk = h('button', {
        class: 'chk' + (i.hechoHoy ? ' on' : ''), type: 'button',
        'aria-pressed': String(i.hechoHoy),
        'aria-label': (i.hechoHoy ? 'Desmarcar ' : 'Marcar como cumplido hoy: ') + i.nombre,
        disabled: !i.programadoHoy && !i.hechoHoy,
        title: i.programadoHoy ? (i.hechoHoy ? 'Hecho hoy. Clic para desmarcar' : 'Marcar como cumplido hoy') : 'Hoy no está programado',
        onclick: e => A.toggle(i, hoy, e.currentTarget)
      }, svg('<circle cx="12" cy="12" r="10.5" class="chk-aro"/>' + ICONOS.check, 'chk-ico'));

      const semana = h('ol', { class: 'semana', 'aria-label': 'Últimos 7 días' },
        i.ultimosDias.map(d => {
          const ds = diaSem(d.fecha), esHoy = d.fecha === hoy;
          const estado = !d.disponible ? 'na' : d.cumplido ? 'si' : d.programado ? (esHoy ? 'pend' : 'no') : 'libre';
          const etiqueta = `${fechaLarga(d.fecha)}: ` + ({ na: 'antes de crear el hábito', si: 'cumplido', no: 'no cumplido', pend: 'pendiente', libre: 'no programado' })[estado];
          const clickeable = d.disponible && (d.programado || d.cumplido);
          return h('li', { class: 'd ' + estado + (esHoy ? ' hoy' : '') },
            h('button', { type: 'button', disabled: !clickeable, title: etiqueta, 'aria-label': etiqueta,
              onclick: e => A.toggleDia(i, d.fecha, !d.cumplido, e.currentTarget) },
              h('span', { class: 'd-l' }, LETRAS[ds]), h('i')));
        }));

      box.append(h('article', { class: 'hab' + (i.hechoHoy ? ' hecho' : '') + (!i.programadoHoy ? ' libre' : ''), style: `--c:${i.color};--i:${n}`, 'data-id': i.id },
        h('div', { class: 'hab-cab' },
          chk,
          h('div', { class: 'hab-tit' },
            h('h3', {}, i.nombre),
            h('span', { class: 'cat' }, h('i'), i.categoria)),
          h('button', { type: 'button', class: 'star' + (i.favorito ? ' on' : ''), 'aria-pressed': String(i.favorito),
            'aria-label': (i.favorito ? 'Quitar de favoritos: ' : 'Marcar como favorito: ') + i.nombre, title: 'Favorito',
            onclick: () => A.fav(i) }, svg(ICONOS.estrella))),
        h('div', { class: 'hab-medio' },
          h('div', { class: 'racha' + (r.actual > 0 ? ' viva' : '') },
            svg(ICONOS.llama, 'llama'),
            h('b', {}, String(r.actual)),
            h('span', {}, r.actual === 1 ? 'día de racha' : 'días de racha', h('small', {}, `Récord ${r.maxima}`))),
          semana),
        i.nota ? h('p', { class: 'nota' }, i.nota) : null,
        h('div', { class: 'hab-pie' },
          h('span', { class: 'frec' }, textoDias(i.dias), !i.programadoHoy ? h('em', {}, ' · hoy descansa') : null),
          h('div', { class: 'acc' },
            h('button', { type: 'button', class: 'ico', title: 'Editar', 'aria-label': 'Editar ' + i.nombre, onclick: () => A.edit(i) }, svg(ICONOS.editar)),
            h('button', { type: 'button', class: 'ico peligro', title: 'Eliminar', 'aria-label': 'Eliminar ' + i.nombre, onclick: () => A.del(i) }, svg(ICONOS.borrar))))));
    });
  },

  hoy(hechos, total) {
    document.getElementById('hoy-n').textContent = `${hechos} de ${total}`;
    document.getElementById('hoy-msg').textContent = !total ? 'nada programado para hoy'
      : hechos === total ? 'Día completo' : `para hoy · faltan ${total - hechos}`;
    document.getElementById('hoy-box').classList.toggle('completo', total > 0 && hechos === total);
    const barra = document.getElementById('hoy-barra');
    barra.replaceChildren(...Array.from({ length: total }, (_, k) => h('i', { class: k < hechos ? 'on' : '' })));
  },

  // ---------- Tu mes ----------
  mes(d, nombreMes) {
    const $ = id => document.getElementById(id);
    $('mes-nombre').textContent = nombreMes;
    const pct = d.porcentaje == null ? 0 : d.porcentaje;
    const circ = 2 * Math.PI * 52;
    $('a-valor').style.strokeDasharray = circ;
    $('a-valor').style.strokeDashoffset = circ * (1 - pct / 100);
    UI.contar($('a-pct'), pct, '%');
    $('a-sub').textContent = d.programados
      ? `${d.cumplidos} de ${d.programados} días programados cumplidos`
      : 'Todavía no hay días programados en este mes.';
    UI.contar($('k-racha'), d.mejorRacha);
    UI.contar($('k-100'), d.habitosAl100);
    UI.contar($('k-hoy'), d.hechosHoy);
    $('k-hoy-de').textContent = `de ${d.programadosHoy} para hoy`;
    const mj = $('k-mejora');
    mj.textContent = d.mejora == null ? '—' : (d.mejora > 0 ? '+' : '') + d.mejora + ' %';
    mj.className = d.mejora > 0 ? 'sube' : d.mejora < 0 ? 'baja' : '';
    UI.calendario(d);
    UI.rank('top', d.top, 'Marcá algunos días y acá aparecen tus mejores hábitos.');
    UI.rank('mejorar', d.paraMejorar, d.porHabito.length ? 'Todos tus hábitos están al 100 %.' : 'Sin datos todavía.');
  },
  calendario(d) {
    const cal = document.getElementById('cal');
    const vacios = diaSem(d.dias[0].fecha);
    cal.replaceChildren(
      ...Array.from({ length: vacios }, () => h('span', { class: 'c vacio-c' })),
      ...d.dias.map(x => {
        const r = x.programados ? x.cumplidos / x.programados : 0;
        const nivel = !x.programados ? 0 : r === 0 ? 0 : r < 0.34 ? 1 : r < 0.67 ? 2 : r < 1 ? 3 : 4;
        const txt = x.futuro ? `${fechaLarga(x.fecha)}: todavía no llegó`
          : x.programados ? `${fechaLarga(x.fecha)}: ${x.cumplidos} de ${x.programados}` : `${fechaLarga(x.fecha)}: sin hábitos programados`;
        return h('span', { class: `c n${nivel}` + (x.futuro ? ' fut' : '') + (x.fecha === d.hoy ? ' hoy' : '') + (x.programados && !x.futuro ? '' : ' sin'), title: txt, 'aria-label': txt },
          String(Number(x.fecha.slice(8))));
      }));
  },
  rank(id, lista, vacio) {
    const ul = document.getElementById(id);
    ul.replaceChildren();
    if (!lista.length) { ul.append(h('li', { class: 'r-vacio' }, vacio)); return; }
    lista.forEach(x => ul.append(h('li', { style: `--c:${x.color}` },
      h('span', { class: 'r-nom' }, h('i'), x.nombre),
      h('em', {}, x.porcentaje + ' %'),
      h('div', { class: 'r-barra' }, h('b', { style: `width:${x.porcentaje}%` })),
      h('small', {}, `${x.cumplidos} de ${x.programados} días`))));
  },

  // Número que sube hasta su valor (respeta "reducir movimiento").
  contar(el, valor, sufijo = '') {
    const desde = Number(el.dataset.v || 0);
    el.dataset.v = valor;
    if (matchMedia('(prefers-reduced-motion: reduce)').matches || desde === valor) { el.textContent = valor + sufijo; return; }
    const t0 = performance.now(), dur = 700;
    const paso = t => {
      const p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(desde + (valor - desde) * e) + sufijo;
      if (p < 1) requestAnimationFrame(paso);
    };
    requestAnimationFrame(paso);
  },

  // Pequeña explosión de partículas desde un botón (al completar).
  estallido(origen, color, cantidad = 14) {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches || !origen) return;
    const r = origen.getBoundingClientRect();
    const cx = r.left + r.width / 2, cy = r.top + r.height / 2;
    for (let k = 0; k < cantidad; k++) {
      const p = h('i', { class: 'chispa' });
      const ang = (Math.PI * 2 * k) / cantidad + Math.random() * 0.4, dist = 30 + Math.random() * 34;
      p.style.cssText = `left:${cx}px;top:${cy}px;background:${k % 3 ? color : 'var(--verde)'};--x:${Math.cos(ang) * dist}px;--y:${Math.sin(ang) * dist}px`;
      document.body.append(p);
      setTimeout(() => p.remove(), 700);
    }
  },
  // Lluvia de papelitos cuando se completa todo el día.
  festejo() {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const colores = ['#2fff2f', '#6d63ff', '#ffffff', '#ff4fa3', '#ffd23f'];
    for (let k = 0; k < 80; k++) {
      const p = h('i', { class: 'papel' });
      p.style.cssText = `left:${Math.random() * 100}vw;background:${colores[k % colores.length]};animation-delay:${Math.random() * 0.5}s;animation-duration:${1.8 + Math.random() * 1.4}s;--g:${(Math.random() - 0.5) * 220}px;--r:${Math.random() * 720}deg`;
      document.body.append(p);
      setTimeout(() => p.remove(), 3800);
    }
  }
};
