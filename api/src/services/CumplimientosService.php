<?php
// Reglas para marcar y desmarcar un día. Cada respuesta trae las rachas recalculadas.

class CumplimientosService
{
    private $habitos;
    private $cumplimientos;

    public function __construct($habitos, $cumplimientos)
    {
        $this->habitos = $habitos;
        $this->cumplimientos = $cumplimientos;
    }

    private function validar($habitoId, $fecha, $hoy)
    {
        $habito = $this->habitos->buscarPorId($habitoId);
        if (!$habito) throw notFound('El hábito no existe.');
        if (!Fechas::esValida($fecha)) throw badRequest('La fecha debe tener formato YYYY-MM-DD y ser una fecha real.');
        if ($fecha > $hoy) throw unprocessable('No se puede registrar un cumplimiento en una fecha futura.');
        if ($fecha < $habito['creado']) throw unprocessable('La fecha es anterior a la creación del hábito.');
        return $habito;
    }

    public function marcar($habitoId, $fecha, $hoy)
    {
        $habito = $this->validar($habitoId, $fecha, $hoy);
        // Decisión: solo se marcan días programados. Una marca en otro día no sumaría a la racha y confunde.
        if (!Rachas::tocaEseDia($habito, $fecha)) throw unprocessable('Ese día no está programado para este hábito.');
        $this->cumplimientos->agregar($habitoId, $fecha);
        return $this->respuesta($habito, $fecha, true, $hoy);
    }

    public function desmarcar($habitoId, $fecha, $hoy)
    {
        $habito = $this->validar($habitoId, $fecha, $hoy);
        $this->cumplimientos->quitar($habitoId, $fecha);
        return $this->respuesta($habito, $fecha, false, $hoy);
    }

    public function rachas($habitoId, $hoy)
    {
        $habito = $this->habitos->buscarPorId($habitoId);
        if (!$habito) throw notFound('El hábito no existe.');
        return ['habitoId' => $habitoId, 'hoy' => $hoy] + Rachas::calcular($habito, $this->cumplimientos->fechasDe($habitoId), $hoy);
    }

    private function respuesta($habito, $fecha, $cumplido, $hoy)
    {
        return [
            'habitoId' => $habito['id'],
            'fecha' => $fecha,
            'cumplido' => $cumplido,
            'rachas' => Rachas::calcular($habito, $this->cumplimientos->fechasDe($habito['id']), $hoy),
        ];
    }
}
