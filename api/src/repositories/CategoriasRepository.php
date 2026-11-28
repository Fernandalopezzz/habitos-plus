<?php
// Acceso a categorías. Sin reglas de negocio.

class CategoriasRepository
{
    private $store;

    public function __construct($store) { $this->store = $store; }

    public function listar()
    {
        $d = &$this->store->datos();
        return $d['categorias'];
    }

    public function buscarPorId($id)
    {
        foreach ($this->listar() as $c) if ($c['id'] === $id) return $c;
        return null;
    }

    public function buscarPorNombre($nombre)
    {
        $n = self::normalizar($nombre);
        foreach ($this->listar() as $c) if (self::normalizar($c['nombre']) === $n) return $c;
        return null;
    }

    public function crear($categoria)
    {
        $d = &$this->store->datos();
        $d['categorias'][] = $categoria;
        $this->store->marcarCambio();
        return $categoria;
    }

    public function actualizar($id, $cambios)
    {
        $d = &$this->store->datos();
        foreach ($d['categorias'] as $i => $c) {
            if ($c['id'] === $id) {
                $d['categorias'][$i] = array_merge($c, $cambios);
                $this->store->marcarCambio();
                return $d['categorias'][$i];
            }
        }
        return null;
    }

    public function eliminar($id)
    {
        $d = &$this->store->datos();
        $d['categorias'] = array_values(array_filter($d['categorias'], function ($c) use ($id) { return $c['id'] !== $id; }));
        $this->store->marcarCambio();
    }

    private static function normalizar($s)
    {
        return function_exists('mb_strtolower') ? mb_strtolower(trim($s), 'UTF-8') : strtolower(trim($s));
    }
}
