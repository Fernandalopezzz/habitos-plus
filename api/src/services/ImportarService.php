<?php
// Pasa al servidor los datos que la versión anterior guardaba en el localStorage del navegador
// (formato { categorias, habitos: [{ catId, fav, ... }], logs: { idHabito: { fecha: true } } }).

class ImportarService
{
    private $habitos;
    private $categorias;
    private $cumplimientos;

    public function __construct($habitos, $categorias, $cumplimientos)
    {
        $this->habitos = $habitos;
        $this->categorias = $categorias;
        $this->cumplimientos = $cumplimientos;
    }

    public function importar($body, $hoy)
    {
        if (count($this->habitos->listar()) > 0) throw conflict('El servidor ya tiene hábitos cargados. La importación solo se hace sobre una lista vacía.');
        if (!isset($body['habitos']) || !is_array($body['habitos'])) throw badRequest('No se encontraron hábitos para importar.');

        // Categorías: se reutilizan las que tienen el mismo nombre y se crean las que faltan.
        $mapa = [];
        foreach ((isset($body['categorias']) && is_array($body['categorias']) ? $body['categorias'] : []) as $c) {
            if (!isset($c['id'], $c['nombre'])) continue;
            list($err, $datos) = Validadores::categoria(['nombre' => $c['nombre'], 'color' => isset($c['color']) ? $c['color'] : '#6366f1'], false);
            if ($err) continue;
            $existente = $this->categorias->buscarPorNombre($datos['nombre']);
            if ($existente) {
                $this->categorias->actualizar($existente['id'], ['color' => $datos['color']]);
                $mapa[$c['id']] = $existente['id'];
            } else {
                $nueva = $this->categorias->crear(['id' => 'c' . substr(bin2hex(random_bytes(6)), 0, 10)] + $datos);
                $mapa[$c['id']] = $nueva['id'];
            }
        }

        $logs = isset($body['logs']) && is_array($body['logs']) ? $body['logs'] : [];
        $nHab = 0;
        $nLogs = 0;
        foreach ($body['habitos'] as $h) {
            $catVieja = isset($h['catId']) ? $h['catId'] : (isset($h['categoriaId']) ? $h['categoriaId'] : '');
            $entrada = [
                'nombre' => isset($h['nombre']) ? $h['nombre'] : '',
                'categoriaId' => isset($mapa[$catVieja]) ? $mapa[$catVieja] : $catVieja,
                'dias' => isset($h['dias']) && is_array($h['dias']) ? array_map('intval', $h['dias']) : [],
                'nota' => isset($h['nota']) ? (string)$h['nota'] : '',
            ];
            list($err, $datos) = Validadores::habito($entrada, $this->categorias);
            if ($err) continue;
            $creado = isset($h['creado']) && Fechas::esValida($h['creado']) && $h['creado'] <= $hoy ? $h['creado'] : $hoy;
            $nuevo = $this->habitos->crear(['id' => 'h' . substr(bin2hex(random_bytes(6)), 0, 10)] + $datos + [
                'favorito' => !empty($h['fav']) || !empty($h['favorito']),
                'creado' => $creado,
            ]);
            $nHab++;
            $idViejo = isset($h['id']) ? $h['id'] : null;
            if ($idViejo !== null && isset($logs[$idViejo]) && is_array($logs[$idViejo])) {
                foreach ($logs[$idViejo] as $fecha => $ok) {
                    if (!$ok || !Fechas::esValida($fecha) || $fecha > $hoy || $fecha < $creado) continue;
                    if (!Rachas::tocaEseDia($nuevo, $fecha)) continue;
                    $this->cumplimientos->agregar($nuevo['id'], $fecha);
                    $nLogs++;
                }
            }
        }
        return ['habitosImportados' => $nHab, 'cumplimientosImportados' => $nLogs];
    }
}
