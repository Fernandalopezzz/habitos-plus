<?php
// Validación definitiva de los datos que llegan. Devuelven una lista de errores (vacía si está todo bien).

class Validadores
{
    public static function largo($s)
    {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : preg_match_all('/./us', $s);
    }

    public static function habito($body, $categoriasRepo)
    {
        $errores = [];
        $nombre = isset($body['nombre']) && is_string($body['nombre']) ? trim($body['nombre']) : '';
        if ($nombre === '') $errores[] = 'El nombre del hábito es obligatorio.';
        elseif (self::largo($nombre) > 60) $errores[] = 'El nombre del hábito tiene más de 60 caracteres.';

        $categoriaId = isset($body['categoriaId']) && is_string($body['categoriaId']) ? $body['categoriaId'] : '';
        if ($categoriaId === '' || !$categoriasRepo->buscarPorId($categoriaId)) $errores[] = 'La categoría indicada no existe.';

        $dias = isset($body['dias']) ? $body['dias'] : null;
        $diasOk = is_array($dias) && count($dias) > 0 && count($dias) === count(array_unique($dias));
        if ($diasOk) foreach ($dias as $d) if (!is_int($d) || $d < 0 || $d > 6) $diasOk = false;
        if (!$diasOk) $errores[] = 'Elegí al menos un día (números 0=lunes a 6=domingo, sin repetir).';

        $nota = isset($body['nota']) && is_string($body['nota']) ? trim($body['nota']) : '';
        if (isset($body['nota']) && !is_string($body['nota']) && $body['nota'] !== null) $errores[] = 'La nota tiene que ser un texto.';
        elseif (self::largo($nota) > 120) $errores[] = 'La nota tiene más de 120 caracteres.';

        if ($errores) return [$errores, null];
        sort($dias);
        return [[], ['nombre' => $nombre, 'categoriaId' => $categoriaId, 'dias' => $dias, 'nota' => $nota]];
    }

    public static function color($c)
    {
        return is_string($c) && preg_match('/^#[0-9a-fA-F]{6}$/', $c);
    }

    public static function categoria($body, $parcial)
    {
        $errores = [];
        $datos = [];
        if (!$parcial || array_key_exists('nombre', $body)) {
            $nombre = isset($body['nombre']) && is_string($body['nombre']) ? trim($body['nombre']) : '';
            if ($nombre === '') $errores[] = 'El nombre de la categoría es obligatorio.';
            elseif (self::largo($nombre) > 24) $errores[] = 'El nombre de la categoría tiene más de 24 caracteres.';
            else $datos['nombre'] = $nombre;
        }
        if (!$parcial || array_key_exists('color', $body)) {
            $color = isset($body['color']) ? $body['color'] : null;
            if (!self::color($color)) $errores[] = 'El color tiene que tener formato #RRGGBB.';
            else $datos['color'] = strtolower($color);
        }
        if ($parcial && !$datos && !$errores) $errores[] = 'No hay cambios para guardar (nombre o color).';
        return [$errores, $datos];
    }
}
