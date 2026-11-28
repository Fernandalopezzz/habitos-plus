<?php
// Controllers: traducen HTTP <-> service. No tienen reglas de negocio.
// Cada método recibe la petición ($req) y devuelve [status, cuerpo].

class CategoriasController
{
    private $service;
    public function __construct($service) { $this->service = $service; }

    public function listar($req) { return [200, $this->service->listar()]; }
    public function crear($req) { return [201, $this->service->crear($req->body())]; }
    public function actualizar($req) { return [200, $this->service->actualizar($req->param('id'), $req->body())]; }
    public function eliminar($req) { $this->service->eliminar($req->param('id')); return [204, null]; }
}

class HabitosController
{
    private $habitos;
    private $cumplimientos;

    public function __construct($habitos, $cumplimientos)
    {
        $this->habitos = $habitos;
        $this->cumplimientos = $cumplimientos;
    }

    public function listar($req)
    {
        return [200, $this->habitos->listar(['categoriaId' => $req->query('categoriaId'), 'favorito' => $req->query('favorito')], $req->hoy())];
    }
    public function obtener($req) { return [200, $this->habitos->obtener($req->param('id'), $req->hoy())]; }
    public function crear($req) { return [201, $this->habitos->crear($req->body(), $req->hoy())]; }
    public function editar($req) { return [200, $this->habitos->editar($req->param('id'), $req->body(), $req->hoy())]; }
    public function favorito($req) { return [200, $this->habitos->favorito($req->param('id'), $req->body(true), $req->hoy())]; }
    public function eliminar($req) { $this->habitos->eliminar($req->param('id')); return [204, null]; }

    public function marcar($req) { return [200, $this->cumplimientos->marcar($req->param('id'), $req->param('fecha'), $req->hoy())]; }
    public function desmarcar($req) { return [200, $this->cumplimientos->desmarcar($req->param('id'), $req->param('fecha'), $req->hoy())]; }
    public function rachas($req) { return [200, $this->cumplimientos->rachas($req->param('id'), $req->hoy())]; }
}

class ResumenController
{
    private $service;
    public function __construct($service) { $this->service = $service; }

    public function mensual($req) { return [200, $this->service->mensual($req->query('mes'), $req->hoy())]; }
    public function semanal($req) { return [200, $this->service->semanal($req->hoy())]; }
}

class ImportarController
{
    private $service;
    public function __construct($service) { $this->service = $service; }

    public function importar($req) { return [200, $this->service->importar($req->body(), $req->hoy())]; }
}
