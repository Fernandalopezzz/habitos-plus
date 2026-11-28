<?php
// Acceso a hábitos. Sin reglas de negocio.

class HabitosRepository
{
    private $store;

    public function __construct($store) { $this->store = $store; }

    public function listar()
    {
        $d = &$this->store->datos();
        return $d['habitos'];
    }

    public function buscarPorId($id)
    {
        foreach ($this->listar() as $h) if ($h['id'] === $id) return $h;
        return null;
    }

    public function contarPorCategoria($categoriaId)
    {
        $n = 0;
        foreach ($this->listar() as $h) if ($h['categoriaId'] === $categoriaId) $n++;
        return $n;
    }

    public function crear($habito)
    {
        $d = &$this->store->datos();
        $d['habitos'][] = $habito;
        $this->store->marcarCambio();
        return $habito;
    }

    public function actualizar($id, $cambios)
    {
        $d = &$this->store->datos();
        foreach ($d['habitos'] as $i => $h) {
            if ($h['id'] === $id) {
                $d['habitos'][$i] = array_merge($h, $cambios);
                $this->store->marcarCambio();
                return $d['habitos'][$i];
            }
        }
        return null;
    }

    public function eliminar($id)
    {
        $d = &$this->store->datos();
        $d['habitos'] = array_values(array_filter($d['habitos'], function ($h) use ($id) { return $h['id'] !== $id; }));
        $this->store->marcarCambio();
    }
}
