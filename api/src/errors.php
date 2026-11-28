<?php
// Errores de la aplicación. Cada uno sabe su código HTTP y su código de negocio.

class AppError extends Exception
{
    public $status;
    public $codigo;
    public $detalles;

    public function __construct($status, $codigo, $mensaje, $detalles = null)
    {
        parent::__construct($mensaje);
        $this->status = $status;
        $this->codigo = $codigo;
        $this->detalles = $detalles;
    }

    public function cuerpo()
    {
        $error = ['codigo' => $this->codigo, 'mensaje' => $this->getMessage()];
        if ($this->detalles) $error['detalles'] = $this->detalles;
        return ['error' => $error];
    }
}

function badRequest($mensaje, $detalles = null) { return new AppError(400, 'DATOS_INVALIDOS', $mensaje, $detalles); }
function notFound($mensaje) { return new AppError(404, 'NO_ENCONTRADO', $mensaje); }
function conflict($mensaje) { return new AppError(409, 'CONFLICTO', $mensaje); }
function unprocessable($mensaje) { return new AppError(422, 'REGLA_DE_NEGOCIO', $mensaje); }
