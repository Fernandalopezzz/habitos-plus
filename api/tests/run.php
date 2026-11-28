<?php
// Tests del backend (unitarios de rachas + integración de la API), sin librerías.
// Ejecutar desde la carpeta del proyecto:
//   C:\xampp\php\php.exe api\tests\run.php

require __DIR__ . '/../src/app.php';
date_default_timezone_set('America/Argentina/Buenos_Aires');

$ok = 0;
$fallos = 0;
function prueba($nombre, $fn)
{
    global $ok, $fallos;
    try {
        $fn();
        $ok++;
        echo "  OK    $nombre\n";
    } catch (Throwable $e) {
        $fallos++;
        echo "  FALLA $nombre\n        " . $e->getMessage() . "\n";
    }
}
function igual($esperado, $real, $msg = '')
{
    if ($esperado !== $real) throw new Exception($msg . ' esperado ' . json_encode($esperado) . ', obtenido ' . json_encode($real));
}

// ---------- API en memoria (archivo temporal) ----------
$archivo = sys_get_temp_dir() . '/habitos_test_' . getmypid() . '.json';
$config = ['archivoDatos' => $archivo, 'toleranciaHoy' => null];
function api($metodo, $ruta, $body = null, $query = [])
{
    global $config;
    return atenderPeticion($metodo, $ruta, $query, $body === null ? '' : (is_string($body) ? $body : json_encode($body)), $config);
}
function nuevoHabito($hoy, $extra = [])
{
    list($s, $h) = api('POST', '/habitos', $extra + ['nombre' => 'Leer 10 páginas', 'categoriaId' => 'c5', 'dias' => [0, 1, 2, 3, 4, 5, 6]], ['hoy' => $hoy]);
    igual(201, $s, 'crear hábito');
    return $h;
}

echo "\nRachas (funciones puras)\n";
$diario = ['creado' => '2026-10-26', 'dias' => [0, 1, 2, 3, 4, 5, 6]];
prueba('3 días seguidos: actual 3, máxima 3', function () use ($diario) {
    $f = ['2026-10-26' => true, '2026-10-27' => true, '2026-10-28' => true];
    igual(['actual' => 3, 'maxima' => 3], Rachas::calcular($diario, $f, '2026-10-28'));
});
prueba('hoy sin marcar no corta la racha', function () use ($diario) {
    $f = ['2026-10-26' => true, '2026-10-27' => true];
    igual(['actual' => 2, 'maxima' => 2], Rachas::calcular($diario, $f, '2026-10-28'));
});
prueba('un día salteado rompe la actual y conserva la máxima', function () use ($diario) {
    $f = ['2026-10-26' => true, '2026-10-27' => true, '2026-10-28' => true];
    igual(['actual' => 0, 'maxima' => 3], Rachas::calcular($diario, $f, '2026-10-30'));
});
prueba('días no programados no suman ni cortan (lunes y miércoles)', function () {
    $h = ['creado' => '2026-10-26', 'dias' => [0, 2]];
    $f = ['2026-10-26' => true, '2026-10-28' => true, '2026-11-02' => true];
    igual(['actual' => 3, 'maxima' => 3], Rachas::calcular($h, $f, '2026-11-03'));
});
prueba('hábito nuevo: 0 y 0', function () use ($diario) {
    igual(['actual' => 0, 'maxima' => 0], Rachas::calcular($diario, [], '2026-10-26'));
});
prueba('conteo del mes respeta creación y hoy', function () {
    $h = ['creado' => '2026-11-10', 'dias' => [0, 1, 2, 3, 4, 5, 6]];
    igual(['programados' => 6, 'cumplidos' => 1], Rachas::conteo($h, ['2026-11-12' => true], '2026-11-01', '2026-11-30', '2026-11-15'));
});

echo "\nAPI\n";
prueba('salud y categorías iniciales', function () {
    list($s, $b) = api('GET', '/salud');
    igual(200, $s);
    list($s, $cats) = api('GET', '/categorias');
    igual(6, count($cats));
});
prueba('flujo completo: marcar, saltear, desmarcar', function () {
    $h = nuevoHabito('2026-10-26');
    $id = $h['id'];
    foreach (['2026-10-26' => 1, '2026-10-27' => 2, '2026-10-28' => 3] as $f => $n) {
        list($s, $r) = api('PUT', "/habitos/$id/cumplimientos/$f", null, ['hoy' => $f]);
        igual(200, $s); igual($n, $r['rachas']['actual']);
    }
    list($s, $r) = api('GET', "/habitos/$id/rachas", null, ['hoy' => '2026-10-30']);
    igual(['actual' => 0, 'maxima' => 3], ['actual' => $r['actual'], 'maxima' => $r['maxima']]);
    list($s, $r) = api('DELETE', "/habitos/$id/cumplimientos/2026-10-28", null, ['hoy' => '2026-10-28']);
    igual(['actual' => 2, 'maxima' => 2], $r['rachas']);
});
prueba('marcar dos veces no duplica', function () {
    $h = nuevoHabito('2026-10-26');
    api('PUT', "/habitos/{$h['id']}/cumplimientos/2026-10-26", null, ['hoy' => '2026-10-26']);
    api('PUT', "/habitos/{$h['id']}/cumplimientos/2026-10-26", null, ['hoy' => '2026-10-26']);
    list($s, $v) = api('GET', "/habitos/{$h['id']}", null, ['hoy' => '2026-10-26']);
    igual(1, $v['totalCumplidos']);
});
prueba('hábito inexistente: 404', function () {
    list($s, $b) = api('PUT', '/habitos/xyz/cumplimientos/2026-10-26', null, ['hoy' => '2026-10-26']);
    igual(404, $s); igual('NO_ENCONTRADO', $b['error']['codigo']);
});
prueba('fechas inválidas: 400', function () {
    $h = nuevoHabito('2026-10-26');
    foreach (['hoy', '26-10-2026', '2026-02-31'] as $f) {
        list($s) = api('PUT', "/habitos/{$h['id']}/cumplimientos/$f", null, ['hoy' => '2026-10-30']);
        igual(400, $s, $f);
    }
});
prueba('fecha futura, previa a la creación o día no programado: 422', function () {
    $h = nuevoHabito('2026-10-26', ['dias' => [0, 1, 2, 3, 4]]);
    foreach (['2026-12-31', '2026-10-20', '2026-10-31'] as $f) {
        list($s, $b) = api('PUT', "/habitos/{$h['id']}/cumplimientos/$f", null, ['hoy' => '2026-11-02']);
        igual(422, $s, $f); igual('REGLA_DE_NEGOCIO', $b['error']['codigo']);
    }
});
prueba('hábito inválido: 400 con los 3 errores', function () {
    list($s, $b) = api('POST', '/habitos', ['nombre' => '', 'categoriaId' => 'zz', 'dias' => []]);
    igual(400, $s); igual(3, count($b['error']['detalles']));
});
prueba('JSON roto: 400 (no 500)', function () {
    list($s) = api('POST', '/habitos', '{nombre:');
    igual(400, $s);
});
prueba('editar, favorito primero y eliminar con historial', function () {
    $a = nuevoHabito('2026-11-01', ['nombre' => 'Tomar agua']);
    $b = nuevoHabito('2026-11-01', ['nombre' => 'Meditar']);
    list($s, $e) = api('PUT', "/habitos/{$a['id']}", ['nombre' => 'Tomar 2 L de agua', 'categoriaId' => 'c0', 'dias' => [0, 2, 4], 'nota' => 'Con botella'], ['hoy' => '2026-11-01']);
    igual(200, $s); igual('Tomar 2 L de agua', $e['nombre']); igual([0, 2, 4], $e['dias']);
    list($s, $f) = api('PATCH', "/habitos/{$b['id']}/favorito", ['favorito' => true], ['hoy' => '2026-11-01']);
    igual(true, $f['favorito']);
    list($s, $lista) = api('GET', '/habitos', null, ['hoy' => '2026-11-01']);
    igual($b['id'], $lista[0]['id'], 'favorito primero');
    list($s, $solo) = api('GET', '/habitos', null, ['hoy' => '2026-11-01', 'favorito' => 'true']);
    igual(1, count($solo));
    api('PUT', "/habitos/{$b['id']}/cumplimientos/2026-11-01", null, ['hoy' => '2026-11-01']);
    list($s) = api('DELETE', "/habitos/{$b['id']}");
    igual(204, $s);
    list($s) = api('GET', "/habitos/{$b['id']}");
    igual(404, $s);
});
prueba('categorías: crear, nombre repetido, editar, borrar en uso', function () {
    list($s, $c) = api('POST', '/categorias', ['nombre' => 'Música', 'color' => '#AA00FF']);
    igual(201, $s); igual('#aa00ff', $c['color']);
    list($s) = api('POST', '/categorias', ['nombre' => 'música', 'color' => '#000000']);
    igual(409, $s);
    list($s, $c2) = api('PATCH', "/categorias/{$c['id']}", ['color' => '#123456']);
    igual(200, $s); igual('#123456', $c2['color']);
    nuevoHabito('2026-11-01', ['categoriaId' => $c['id']]);
    list($s) = api('DELETE', "/categorias/{$c['id']}");
    igual(409, $s);
    list($s, $c3) = api('POST', '/categorias', ['nombre' => 'Temporal', 'color' => '#111111']);
    list($s) = api('DELETE', "/categorias/{$c3['id']}");
    igual(204, $s);
});
prueba('resumen mensual', function () {
    list($s, $r) = api('GET', '/resumen/mensual', null, ['hoy' => '2026-11-03', 'mes' => '2026-11']);
    igual(200, $s); igual(30, count($r['dias']));
    if (!is_int($r['porcentaje'])) throw new Exception('porcentaje no calculado');
    list($s) = api('GET', '/resumen/mensual', null, ['mes' => '2026-13']);
    igual(400, $s);
});
prueba('ruta inexistente: 404, método incorrecto: 405', function () {
    list($s) = api('GET', '/nada');
    igual(404, $s);
    list($s) = api('POST', '/resumen/mensual');
    igual(405, $s);
});
prueba('persistencia: los datos siguen en el archivo', function () {
    global $archivo;
    $d = json_decode(file_get_contents($archivo), true);
    if (count($d['habitos']) < 3) throw new Exception('no se guardaron los hábitos');
});
prueba('importar datos del localStorage anterior', function () {
    global $config, $archivo;
    $otro = $archivo . '.imp';
    $config['archivoDatos'] = $otro;
    $viejo = [
        'categorias' => [['id' => 'c0', 'nombre' => 'Salud', 'color' => '#00ff00'], ['id' => 'c99', 'nombre' => 'Arte', 'color' => '#ff00ff']],
        'habitos' => [['id' => 'h1', 'nombre' => 'Dibujar', 'catId' => 'c99', 'dias' => [0, 1, 2, 3, 4, 5, 6], 'nota' => '', 'fav' => true, 'creado' => '2026-11-01']],
        'logs' => ['h1' => ['2026-11-01' => true, '2026-11-02' => true, '2030-01-01' => true]],
    ];
    list($s, $r) = api('POST', '/importar', $viejo, ['hoy' => '2026-11-03']);
    igual(200, $s); igual(1, $r['habitosImportados']); igual(2, $r['cumplimientosImportados']);
    list($s) = api('POST', '/importar', $viejo, ['hoy' => '2026-11-03']);
    igual(409, $s);
    @unlink($otro);
    $config['archivoDatos'] = $archivo;
});

@unlink($archivo);
echo "\n# tests " . ($ok + $fallos) . "\n# pass $ok\n# fail $fallos\n";
exit($fallos ? 1 : 0);
