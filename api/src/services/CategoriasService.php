<?php
// Reglas de negocio de categorías.

class CategoriasService
{
    private $categorias;
    private $habitos;

    public function __construct($categorias, $habitos)
    {
        $this->categorias = $categorias;
        $this->habitos = $habitos;
    }

    private function vista($c)
    {
        $c['cantidadHabitos'] = $this->habitos->contarPorCategoria($c['id']);
        return $c;
    }

    public function listar()
    {
        return array_map([$this, 'vista'], $this->categorias->listar());
    }

    public function crear($body)
    {
        list($errores, $datos) = Validadores::categoria($body, false);
        if ($errores) throw badRequest('Datos de la categoría inválidos.', $errores);
        if ($this->categorias->buscarPorNombre($datos['nombre'])) throw conflict('Ya existe una categoría con ese nombre.');
        $nueva = ['id' => 'c' . substr(bin2hex(random_bytes(6)), 0, 10)] + $datos;
        return $this->vista($this->categorias->crear($nueva));
    }

    public function actualizar($id, $body)
    {
        if (!$this->categorias->buscarPorId($id)) throw notFound('La categoría no existe.');
        list($errores, $datos) = Validadores::categoria($body, true);
        if ($errores) throw badRequest('Datos de la categoría inválidos.', $errores);
        if (isset($datos['nombre'])) {
            $otra = $this->categorias->buscarPorNombre($datos['nombre']);
            if ($otra && $otra['id'] !== $id) throw conflict('Ya existe una categoría con ese nombre.');
        }
        return $this->vista($this->categorias->actualizar($id, $datos));
    }

    // Una categoría con hábitos no se borra: primero hay que mover o eliminar esos hábitos.
    public function eliminar($id)
    {
        if (!$this->categorias->buscarPorId($id)) throw notFound('La categoría no existe.');
        $n = $this->habitos->contarPorCategoria($id);
        if ($n > 0) throw conflict("La categoría tiene $n " . ($n === 1 ? 'hábito' : 'hábitos') . '. Mové o eliminá esos hábitos antes de borrarla.');
        $this->categorias->eliminar($id);
    }
}
