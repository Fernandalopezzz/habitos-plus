<?php
// Configuración del backend de Hábitos+.
// Los valores se pueden cambiar con variables de entorno o con un archivo .env
// en la raíz del proyecto (ver .env.example). Si no hay nada configurado, se usan
// los valores por defecto de abajo, así que la app funciona sin crear el .env.

$archivoEnv = __DIR__ . '/../.env';
if (is_file($archivoEnv)) {
    foreach (file($archivoEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);
        if ($linea === '' || $linea[0] === '#' || strpos($linea, '=') === false) continue;
        list($clave, $valor) = array_map('trim', explode('=', $linea, 2));
        if (getenv($clave) === false) putenv("$clave=$valor");
    }
}

$tolerancia = getenv('HABITOS_TOLERANCIA_HOY');

return [
    // Archivo donde se guardan categorías, hábitos y cumplimientos.
    'archivoDatos' => getenv('HABITOS_ARCHIVO_DATOS') ?: __DIR__ . '/data/habitos.json',
    // Diferencia máxima (en días) entre la fecha que manda el navegador y la del servidor. Vacío = sin control.
    'toleranciaHoy' => $tolerancia === false ? 1 : ($tolerancia === '' ? null : (int) $tolerancia),
    'zonaHoraria' => getenv('HABITOS_ZONA_HORARIA') ?: 'America/Argentina/Buenos_Aires',
];
