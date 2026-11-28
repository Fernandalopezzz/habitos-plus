<?php
// Reglas de negocio de hábitos: validar, crear, editar, favoritos, borrar en cascada
// y armar la vista que recibe el frontend (rachas y últimos días ya calculados).

class HabitosService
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

    public function vista($h, $hoy)
    {
        $fechas = $this->cumplimientos->fechasDe($h['id']);
        $ultimos = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = Fechas::sumarDias($hoy, -$i);
            $ultimos[] = [
                'fecha' => $d,
                'programado' => Rachas::tocaEseDia($h, $d),
                'cumplido' => isset($fechas[$d]),
                'disponible' => $d >= $h['creado'],
            ];
        }
        $semana = Rachas::conteo($h, $fechas, Fechas::inicioSemana($hoy), Fechas::sumarDias(Fechas::inicioSemana($hoy), 6), $hoy);
        return $h + [
            'hechoHoy' => isset($fechas[$hoy]),
            'programadoHoy' => Rachas::tocaEseDia($h, $hoy),
            'rachas' => Rachas::calcular($h, $fechas, $hoy),
            'ultimosDias' => $ultimos,
            'semana' => $semana,
            'totalCumplidos' => count($fechas),
        ];
    }

    public function listar($filtros, $hoy)
    {
        $lista = $this->habitos->listar();
        if (!empty($filtros['categoriaId'])) {
            $lista = array_filter($lista, function ($h) use ($filtros) { return $h['categoriaId'] === $filtros['categoriaId']; });
        }
        if (isset($filtros['favorito']) && $filtros['favorito'] === 'true') {
            $lista = array_filter($lista, function ($h) { return $h['favorito']; });
        }
        $lista = array_values($lista);
        // Favoritos primero; dentro de cada grupo, el orden de creación.
        $orden = array_flip(array_column($lista, 'id'));
        usort($lista, function ($a, $b) use ($orden) {
            if ($a['favorito'] !== $b['favorito']) return $a['favorito'] ? -1 : 1;
            return $orden[$a['id']] - $orden[$b['id']];
        });
        $self = $this;
        return array_map(function ($h) use ($self, $hoy) { return $self->vista($h, $hoy); }, $lista);
    }

    public function obtener($id, $hoy)
    {
        return $this->vista($this->buscar($id), $hoy);
    }

    public function buscar($id)
    {
        $h = $this->habitos->buscarPorId($id);
        if (!$h) throw notFound('El hábito no existe.');
        return $h;
    }

    public function crear($body, $hoy)
    {
        list($errores, $datos) = Validadores::habito($body, $this->categorias);
        if ($errores) throw badRequest('Datos del hábito inválidos.', $errores);
        $nuevo = ['id' => 'h' . substr(bin2hex(random_bytes(6)), 0, 10)] + $datos + [
            'favorito' => !empty($body['favorito']),
            'creado' => $hoy,
        ];
        return $this->vista($this->habitos->crear($nuevo), $hoy);
    }

    public function editar($id, $body, $hoy)
    {
        $this->buscar($id);
        list($errores, $datos) = Validadores::habito($body, $this->categorias);
        if ($errores) throw badRequest('Datos del hábito inválidos.', $errores);
        return $this->vista($this->habitos->actualizar($id, $datos), $hoy);
    }

    public function favorito($id, $body, $hoy)
    {
        $h = $this->buscar($id);
        $valor = isset($body['favorito']) ? (bool)$body['favorito'] : !$h['favorito'];
        return $this->vista($this->habitos->actualizar($id, ['favorito' => $valor]), $hoy);
    }

    // Al eliminar un hábito se borra también todo su historial.
    public function eliminar($id)
    {
        $this->buscar($id);
        $this->cumplimientos->eliminarDeHabito($id);
        $this->habitos->eliminar($id);
    }
}
