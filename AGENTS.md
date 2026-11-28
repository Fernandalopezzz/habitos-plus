# AGENTS.md

## Project
Hábitos+ - App web para crear hábitos, marcarlos con un clic y seguir la racha de días cumplidos.
Frontend en HTML, CSS y JavaScript. Backend en PHP que guarda los datos en un archivo JSON.
La especificación completa está en `docs/spec.md`.

## Commands
- Levantar la app: encender Apache en XAMPP y abrir `http://localhost/habitos-plus/`
- Correr los tests: `php api/tests/run.php` (en Windows con XAMPP: `C:\xampp\php\php.exe api\tests\run.php`)
- Configuración local: copiar `.env.example` como `.env` (opcional)

## Code style
- Nombres en español, claros y descriptivos
- Clases: PascalCase
- Variables y funciones: camelCase
- Backend en capas: Routes → Controller → Service → Repository (ver `.cursor/rules/arquitectura.mdc`)
- Las rachas se calculan siempre con las funciones puras de `api/src/domain/Rachas.php`
- Sin frameworks ni dependencias externas

## Agent behavior

### Puede hacer
- Crear y editar archivos dentro de `api/src/`, `js/` y `css/`
- Agregar tests en `api/tests/run.php` para código nuevo
- Corregir errores y sugerir mejoras de legibilidad
- Usar el subagente `revisor` (`.cursor/agents/revisor.md`) antes de dar por terminado un cambio en el backend

### NO debe hacer sin permiso
- Borrar archivos o carpetas
- Modificar o leer el `.env`, o los datos reales de `api/data/`
- Cambiar el formato de `habitos.json` sin agregar una migración en `migraciones/`
- Hacer commit o push a la rama main
- Agregar dependencias o librerías externas
- Cambiar reglas de negocio de `docs/spec.md` sin explicarlo primero
