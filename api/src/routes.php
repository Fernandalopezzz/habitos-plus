<?php
// URL -> método del controller.

function registrarRutas($r, $c)
{
    $r->get('/salud', function () { return [200, ['ok' => true, 'app' => 'Hábitos+', 'version' => '2.0']]; });

    $r->get('/categorias', [$c['categorias'], 'listar']);
    $r->post('/categorias', [$c['categorias'], 'crear']);
    $r->patch('/categorias/:id', [$c['categorias'], 'actualizar']);
    $r->delete('/categorias/:id', [$c['categorias'], 'eliminar']);

    $r->get('/habitos', [$c['habitos'], 'listar']);
    $r->post('/habitos', [$c['habitos'], 'crear']);
    $r->get('/habitos/:id', [$c['habitos'], 'obtener']);
    $r->put('/habitos/:id', [$c['habitos'], 'editar']);
    $r->delete('/habitos/:id', [$c['habitos'], 'eliminar']);
    $r->patch('/habitos/:id/favorito', [$c['habitos'], 'favorito']);
    $r->put('/habitos/:id/cumplimientos/:fecha', [$c['habitos'], 'marcar']);
    $r->delete('/habitos/:id/cumplimientos/:fecha', [$c['habitos'], 'desmarcar']);
    $r->get('/habitos/:id/rachas', [$c['habitos'], 'rachas']);

    $r->get('/resumen/mensual', [$c['resumen'], 'mensual']);
    $r->get('/resumen/semanal', [$c['resumen'], 'semanal']);

    $r->post('/importar', [$c['importar'], 'importar']);
}
