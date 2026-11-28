<?php
// Único lugar que lee y escribe el archivo JSON.
// Funciona como "unidad de trabajo": abre el archivo una vez por pedido, bloquea
// (compartido para leer, exclusivo para escribir) y guarda una sola vez al final.

class JsonStore
{
    private $ruta;
    private $semilla;
    private $handle = null;
    private $datos = null;
    private $sucio = false;
    private $escritura = false;

    public function __construct($ruta, $semilla)
    {
        $this->ruta = $ruta;
        $this->semilla = $semilla;
    }

    public function abrir($escritura)
    {
        $this->escritura = $escritura;
        $dir = dirname($this->ruta);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new AppError(500, 'ERROR_INTERNO', 'No se pudo crear la carpeta de datos.');
        }
        $this->handle = @fopen($this->ruta, 'c+');
        if (!$this->handle) {
            throw new AppError(500, 'ERROR_INTERNO', 'No se pudo abrir el archivo de datos. Revisá los permisos de api/data.');
        }
        flock($this->handle, $escritura ? LOCK_EX : LOCK_SH);
        $texto = stream_get_contents($this->handle);
        $datos = $texto ? json_decode($texto, true) : null;
        if (!is_array($datos) || !isset($datos['categorias'], $datos['habitos'], $datos['cumplimientos'])) {
            $datos = $this->semilla;
            $this->sucio = true;
            // Si el archivo existía pero estaba roto, se guarda una copia antes de reemplazarlo.
            if ($texto) @file_put_contents($this->ruta . '.roto-' . date('Ymd-His'), $texto);
        }
        $this->datos = $datos;
    }

    public function &datos()
    {
        return $this->datos;
    }

    public function marcarCambio()
    {
        $this->sucio = true;
    }

    public function marcarSinCambios()
    {
        $this->sucio = false;
    }

    public function cerrar()
    {
        if (!$this->handle) return;
        if ($this->sucio && $this->escritura) {
            $json = json_encode($this->datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            ftruncate($this->handle, 0);
            rewind($this->handle);
            fwrite($this->handle, $json);
            fflush($this->handle);
        }
        flock($this->handle, LOCK_UN);
        fclose($this->handle);
        $this->handle = null;
    }
}
