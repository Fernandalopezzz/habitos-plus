<?php
// Punto de entrada de la API. Apache (XAMPP) recibe /api/index.php/<ruta>
// y este archivo se la pasa a la aplicación.
//   Ej.: GET http://localhost/HABITOS+/api/index.php/habitos?hoy=2026-11-27

$config = require __DIR__ . '/config.php';
date_default_timezone_set($config['zonaHoraria']);
require __DIR__ . '/src/app.php';

$ruta = isset($_SERVER['PATH_INFO']) ? $_SERVER['PATH_INFO'] : (isset($_GET['ruta']) ? $_GET['ruta'] : '/salud');
$metodo = $_SERVER['REQUEST_METHOD'];

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if ($metodo === 'OPTIONS') {
    http_response_code(204);
    exit;
}

list($status, $cuerpo) = atenderPeticion($metodo, $ruta, $_GET, file_get_contents('php://input'), $config);
http_response_code($status);
if ($cuerpo !== null) echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
