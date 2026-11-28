// Validación inmediata en el navegador, solo para dar feedback rápido.
// La validación definitiva la hace el backend. Devuelven un texto de error, o '' si está bien.
const Validators = {
  habito({ nombre, categoriaId, dias }) {
    const n = (nombre || '').trim();
    if (!n) return 'Escribí el nombre del hábito.';
    if (n.length > 60) return 'El nombre es muy largo (máximo 60 caracteres).';
    if (!categoriaId) return 'Elegí una categoría.';
    if (!dias.length) return 'Elegí al menos un día.';
    return '';
  },
  categoria(nombre, cats, idActual) {
    const n = (nombre || '').trim();
    if (!n) return 'Escribí el nombre de la categoría.';
    if (n.length > 24) return 'Máximo 24 caracteres.';
    if (cats.some(c => c.id !== idActual && c.nombre.toLowerCase() === n.toLowerCase())) return 'Esa categoría ya existe.';
    return '';
  }
};
