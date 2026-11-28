<?php
// Composición: conecta store -> repositories -> services -> controllers -> rutas,
// y atiende una petición devolviendo [status, cuerpo].

require_once __DIR__ . '/errors.php';
require_once __DIR__ . '/http.php';
require_once __DIR__ . '/routes.php';
require_once __DIR__ . '/domain/Fechas.php';
require_once __DIR__ . '/domain/Rachas.php';
require_once __DIR__ . '/validators/Validadores.php';
require_once __DIR__ . '/repositories/JsonStore.php';
require_once __DIR__ . '/repositories/CategoriasRepository.php';
require_once __DIR__ . '/repositories/HabitosRepository.php';
require_once __DIR__ . '/repositories/CumplimientosRepository.php';
require_once __DIR__ . '/services/CategoriasService.php';
require_once __DIR__ . '/services/HabitosService.php';
require_once __DIR__ . '/services/CumplimientosService.php';
require_once __DIR__ . '/services/ResumenService.php';
require_once __DIR__ . '/services/ImportarService.php';
require_once __DIR__ . '/controllers/Controllers.php';

function semillaInicial()
{
    $cats = [['Salud', '#22c55e'], ['Trabajo', '#f97316'], ['Hogar', '#eab308'], ['Bienestar', '#38bdf8'], ['Personal', '#ec4899'], ['Estudio', '#6366f1']];
    $categorias = [];
    foreach ($cats as $i => $c) $categorias[] = ['id' => 'c' . $i, 'nombre' => $c[0], 'color' => $c[1]];
    return ['version' => 2, 'categorias' => $categorias, 'habitos' => [], 'cumplimientos' => []];
}

function atenderPeticion($metodo, $ruta, $query, $bodyCrudo, $config)
{
    $store = new JsonStore($config['archivoDatos'], semillaInicial());
    try {
        $req = new Request($metodo, $ruta, $query, $bodyCrudo, $config);
        $store->abrir($req->metodo !== 'GET');

        $categoriasRepo = new CategoriasRepository($store);
        $habitosRepo = new HabitosRepository($store);
        $cumplimientosRepo = new CumplimientosRepository($store);

        $controllers = [
            'categorias' => new CategoriasController(new CategoriasService($categoriasRepo, $habitosRepo)),
            'habitos' => new HabitosController(
                new HabitosService($habitosRepo, $categoriasRepo, $cumplimientosRepo),
                new CumplimientosService($habitosRepo, $cumplimientosRepo)
            ),
            'resumen' => new ResumenController(new ResumenService($habitosRepo, $categoriasRepo, $cumplimientosRepo)),
            'importar' => new ImportarController(new ImportarService($habitosRepo, $categoriasRepo, $cumplimientosRepo)),
        ];
        $router = new Router();
        registrarRutas($router, $controllers);

        $accion = $router->resolver($req);
        $resultado = call_user_func($accion, $req);
        $store->cerrar();
        return $resultado;
    } catch (AppError $e) {
        // Ante un error de negocio no se guarda nada a medias.
        $store->marcarSinCambios();
        $store->cerrar();
        return [$e->status, $e->cuerpo()];
    } catch (Throwable $e) {
        $store->marcarSinCambios();
        $store->cerrar();
        error_log('[Hábitos+] ' . $e);
        return [500, ['error' => ['codigo' => 'ERROR_INTERNO', 'mensaje' => 'Ocurrió un error inesperado en el servidor.']]];
    }
}
