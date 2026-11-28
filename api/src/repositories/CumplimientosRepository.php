<?php
// Acceso a los cumplimientos ({ habitoId, fecha }). Sin reglas de negocio.

class CumplimientosRepository
{
    private $store;
    private $indice = null;

    public function __construct($store) { $this->store = $store; }

    // Devuelve [habitoId => [fecha => true]] para consultar rápido.
    private function indice()
    {
        if ($this->indice === null) {
            $this->indice = [];
            $d = &$this->store->datos();
            foreach ($d['cumplimientos'] as $c) $this->indice[$c['habitoId']][$c['fecha']] = true;
        }
        return $this->indice;
    }

    public function fechasDe($habitoId)
    {
        $i = $this->indice();
        return isset($i[$habitoId]) ? $i[$habitoId] : [];
    }

    public function existe($habitoId, $fecha)
    {
        $i = $this->indice();
        return isset($i[$habitoId][$fecha]);
    }

    // Idempotente: si ya existe, no lo duplica.
    public function agregar($habitoId, $fecha)
    {
        if ($this->existe($habitoId, $fecha)) return;
        $d = &$this->store->datos();
        $d['cumplimientos'][] = ['habitoId' => $habitoId, 'fecha' => $fecha];
        $this->indice[$habitoId][$fecha] = true;
        $this->store->marcarCambio();
    }

    public function quitar($habitoId, $fecha)
    {
        if (!$this->existe($habitoId, $fecha)) return;
        $d = &$this->store->datos();
        $d['cumplimientos'] = array_values(array_filter($d['cumplimientos'], function ($c) use ($habitoId, $fecha) {
            return !($c['habitoId'] === $habitoId && $c['fecha'] === $fecha);
        }));
        unset($this->indice[$habitoId][$fecha]);
        $this->store->marcarCambio();
    }

    public function eliminarDeHabito($habitoId)
    {
        $d = &$this->store->datos();
        $d['cumplimientos'] = array_values(array_filter($d['cumplimientos'], function ($c) use ($habitoId) {
            return $c['habitoId'] !== $habitoId;
        }));
        unset($this->indice[$habitoId]);
        $this->store->marcarCambio();
    }
}
