# Hábitos+

Aplicación web para crear hábitos, marcarlos con un clic y seguir la racha de días cumplidos.
El frontend está hecho en HTML, CSS y JavaScript. El backend está hecho en PHP y guarda los datos en un archivo JSON.

| Modo claro | Modo oscuro |
|---|---|
| ![Modo claro](docs/capturas/modo-claro.png) | ![Modo oscuro](docs/capturas/modo-oscuro.png) |

## Cómo correrla

1. Copiar la carpeta del proyecto dentro de `C:\xampp\htdocs\` con el nombre `habitos-plus`.
2. Abrir el panel de XAMPP y encender **Apache**. MySQL no hace falta.
3. Entrar a `http://localhost/habitos-plus/`.

La configuración por defecto funciona sin cambios. Para cambiarla, copiar `.env.example` como `.env` y editar los valores.

Si se abre `index.html` con doble clic, la app avisa que no encuentra el servidor, porque PHP solo funciona a través de Apache.

## Tests

Desde la carpeta del proyecto:

```
C:\xampp\php\php.exe api\tests\run.php
```

Corre 20 tests unitarios y de integración sobre un archivo temporal.

## Estructura

```
habitos-plus/
├── index.html
├── css/estilos.css
├── js/
│   ├── api.js          comunicación con el backend (fetch)
│   ├── ui.js           tarjetas, calendario, modales y avisos
│   ├── validators.js   validación en el navegador
│   └── app.js          estado de la interfaz y eventos
├── img/                imágenes del carrusel
├── fonts/              tipografías locales
├── api/
│   ├── index.php       punto de entrada de la API
│   ├── config.php      configuración (lee el .env si existe)
│   ├── data/           habitos.json (se crea solo, no se sube al repo)
│   ├── src/            routes, controllers, services, repositories, domain, validators
│   └── tests/run.php
├── migraciones/        estructura inicial de los datos
├── docs/
│   ├── spec.md         especificación completa
│   └── capturas/
├── AGENTS.md           instrucciones para agentes de IA
├── .cursor/
│   ├── rules/          reglas de arquitectura y estilo
│   └── agents/         subagente revisor de código
└── .env.example
```

## Documentación

- [Especificación](docs/spec.md): funcionalidades, reglas de negocio, modelo de datos y API.
- [AGENTS.md](AGENTS.md): comandos, estilo y límites para agentes de IA.

## Autora

Fernanda López - Generación T, Stage 2.
