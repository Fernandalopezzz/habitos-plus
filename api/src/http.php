<?php
// Petición HTTP y router mínimo (sin librerías).

class Request
{
    public $metodo;
    public $ruta;
    private $query;
    private $bodyCrudo;
    private $params = [];
    private $config;

    public function __construct($metodo, $ruta, $query, $bodyCrudo, $config)
    {
        $this->metodo = strtoupper($metodo);
        $this->ruta = '/' . trim($ruta, '/');
        $this->query = $query;
        $this->bodyCrudo = $bodyCrudo;
        $this->config = $config;
    }

    public function query($k) { return isset($this->query[$k]) ? $this->query[$k] : null; }
    public function param($k) { return isset($this->params[$k]) ? $this->params[$k] : null; }
    public function setParams($p) { $this->params = $p; }

    // Si el JSON está roto responde 400 (no 500). $opcional: un cuerpo vacío vale como {}.
    public function body($opcional = false)
    {
        $texto = trim((string)$this->bodyCrudo);
        if ($texto === '') {
            if ($opcional) return [];
            throw badRequest('Falta el cuerpo de la petición (JSON).');
        }
        $datos = json_decode($texto, true);
        if (!is_array($datos)) throw badRequest('El cuerpo de la petición no es un JSON válido.');
        return $datos;
    }

    // Fecha local del cliente (?hoy=YYYY-MM-DD). Si falta, se usa la del servidor.
    // Se acepta una diferencia de hasta un día con el servidor, por las zonas horarias.
    public function hoy()
    {
        $servidor = date('Y-m-d');
        $hoy = $this->query('hoy');
        if ($hoy === null || $hoy === '') return $servidor;
        if (!Fechas::esValida($hoy)) throw badRequest('El parámetro hoy debe tener formato YYYY-MM-DD.');
        $tolerancia = $this->config['toleranciaHoy'];
        if ($tolerancia !== null && abs(Fechas::diasEntre($servidor, $hoy)) > $tolerancia) {
            throw unprocessable('La fecha del dispositivo no coincide con la del servidor. Revisá la fecha de tu computadora.');
        }
        return $hoy;
    }
}

class Router
{
    private $rutas = [];

    public function agregar($metodo, $patron, $accion)
    {
        $regex = '#^' . preg_replace('#:([a-zA-Z]+)#', '(?P<$1>[^/]+)', $patron) . '$#';
        $this->rutas[] = [$metodo, $regex, $accion];
    }

    public function get($p, $a) { $this->agregar('GET', $p, $a); }
    public function post($p, $a) { $this->agregar('POST', $p, $a); }
    public function put($p, $a) { $this->agregar('PUT', $p, $a); }
    public function patch($p, $a) { $this->agregar('PATCH', $p, $a); }
    public function delete($p, $a) { $this->agregar('DELETE', $p, $a); }

    public function resolver($req)
    {
        $metodosPermitidos = [];
        foreach ($this->rutas as $r) {
            list($metodo, $regex, $accion) = $r;
            if (!preg_match($regex, $req->ruta, $m)) continue;
            if ($metodo !== $req->metodo) { $metodosPermitidos[] = $metodo; continue; }
            $params = [];
            foreach ($m as $k => $v) if (is_string($k)) $params[$k] = urldecode($v);
            $req->setParams($params);
            return $accion;
        }
        if ($metodosPermitidos) throw new AppError(405, 'METODO_NO_PERMITIDO', 'Método no permitido. Usá: ' . implode(', ', array_unique($metodosPermitidos)) . '.');
        throw new AppError(404, 'RUTA_INEXISTENTE', 'La ruta ' . $req->ruta . ' no existe.');
    }
}
