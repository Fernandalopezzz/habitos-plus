# Especificación - Hábitos+

## Objetivo

Hábitos+ ayuda a una persona a sostener hábitos diarios. Permite crear hábitos, marcarlos como cumplidos con un clic y ver la racha de días seguidos. La app funciona en una computadora con XAMPP, sin instalar nada más y sin conexión a internet.

## Usuario

Una sola persona que usa la app desde el navegador de su computadora. No hay cuentas ni inicio de sesión.

## Funcionalidades

### Hábitos
- Crear un hábito con nombre, categoría y días de la semana en que se hace.
- Editar y eliminar un hábito. Al eliminarlo se borra también su historial.
- Marcar o desmarcar un hábito como favorito. Los favoritos aparecen primero.
- Filtrar la lista por categoría, por favoritos o por texto.

### Cumplimientos y rachas
- Marcar y desmarcar el cumplimiento de un día.
- Ver la racha actual y la racha máxima de cada hábito.
- Ver los últimos siete días de cada hábito.

### Categorías
- La app arranca con seis categorías: Salud, Trabajo, Hogar, Bienestar, Personal y Estudio.
- Crear, renombrar y cambiar el color de una categoría.
- Borrar una categoría solo si no tiene hábitos.

### Resúmenes
- Panel "Tu mes" con el calendario del mes y el cumplimiento de cada día.
- Resumen semanal con el porcentaje de cumplimiento de cada hábito.

### Importación
- Si el navegador tiene datos de la versión anterior (guardada en localStorage), la app ofrece pasarlos al servidor la primera vez que se abre.

## Reglas de negocio

1. Las rachas no se guardan. Se calculan a partir de los cumplimientos cada vez que se consultan.
2. Solo cuentan los días programados del hábito. Si hoy toca y todavía no se marcó, la racha no se corta.
3. No se puede marcar una fecha futura, una fecha anterior a la creación del hábito ni un día no programado. El servidor responde 422.
4. Marcar dos veces el mismo día no duplica el registro.
5. No puede haber dos categorías con el mismo nombre. El servidor responde 409.
6. Una categoría con hábitos no se puede borrar. El servidor responde 409.
7. El navegador manda su fecha local en cada pedido (`?hoy=YYYY-MM-DD`). El servidor la acepta si difiere en un día como máximo de la suya.

## Modelo de datos

Los datos se guardan en `api/data/habitos.json`. La estructura inicial está en `migraciones/001_estructura_inicial.json`.

| Colección | Campos principales |
|---|---|
| `categorias` | `id`, `nombre`, `color` |
| `habitos` | `id`, `nombre`, `categoriaId`, `dias` (0 a 6), `favorito`, `creado` |
| `cumplimientos` | `habitoId`, `fecha` (YYYY-MM-DD) |

## API

Todas las rutas van detrás de `api/index.php`. Ejemplo: `GET /api/index.php/habitos`.

| Método | Ruta | Qué hace |
|---|---|---|
| GET | /salud | Comprueba que el servidor responde |
| GET | /categorias | Lista las categorías con su cantidad de hábitos |
| POST | /categorias | Crea una categoría |
| PATCH | /categorias/:id | Cambia nombre o color |
| DELETE | /categorias/:id | Borra una categoría sin hábitos |
| GET | /habitos?categoriaId=&favorito=true | Lista hábitos con rachas y últimos 7 días |
| POST | /habitos | Crea un hábito |
| GET | /habitos/:id | Detalle de un hábito |
| PUT | /habitos/:id | Edita un hábito |
| PATCH | /habitos/:id/favorito | Marca o desmarca favorito |
| DELETE | /habitos/:id | Elimina el hábito y su historial |
| PUT | /habitos/:id/cumplimientos/:fecha | Marca un día y devuelve las rachas |
| DELETE | /habitos/:id/cumplimientos/:fecha | Desmarca un día y devuelve las rachas |
| GET | /habitos/:id/rachas | Racha actual y máxima |
| GET | /resumen/mensual?mes=YYYY-MM | Datos del panel "Tu mes" |
| GET | /resumen/semanal | Cumplimiento de la semana por hábito |
| POST | /importar | Pasa al servidor los datos de la versión anterior |

Los errores siempre tienen la misma forma: `{"error": {"codigo": "...", "mensaje": "...", "detalles": [...]}}`, con 400, 404, 405, 409 o 422 según el caso.

## Arquitectura

- Frontend: `index.html`, `css/estilos.css` y cuatro archivos de JavaScript (`api.js`, `ui.js`, `validators.js`, `app.js`).
- Backend: Routes → Controller → Service → Repository. Las rachas son funciones puras en `api/src/domain/`.
- Persistencia: un archivo JSON con bloqueo de lectura y escritura, manejado solo por `JsonStore`.

## Requisitos no funcionales

- Funciona sin internet. Las tipografías y las imágenes son locales.
- Funciona con XAMPP sin instalar dependencias.
- Las carpetas `api/data`, `api/src` y `api/tests` no se pueden abrir desde el navegador.
- La validación se hace en el navegador y se repite en el servidor.

## Pruebas

`api/tests/run.php` tiene 20 tests unitarios y de integración. Usan un archivo temporal, así que no tocan los datos reales.
