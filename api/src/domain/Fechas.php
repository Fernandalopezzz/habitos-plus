<?php
// Funciones puras sobre fechas 'YYYY-MM-DD'. No leen el reloj: todo entra por parámetro.

class Fechas
{
    public static function esValida($fecha)
    {
        if (!is_string($fecha) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $m)) return false;
        return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
    }

    public static function sumarDias($fecha, $n)
    {
        $d = new DateTimeImmutable($fecha . ' 12:00:00', new DateTimeZone('UTC'));
        return $d->modify(($n >= 0 ? '+' : '') . $n . ' day')->format('Y-m-d');
    }

    public static function diasEntre($a, $b)
    {
        $da = new DateTimeImmutable($a, new DateTimeZone('UTC'));
        $db = new DateTimeImmutable($b, new DateTimeZone('UTC'));
        return (int)$da->diff($db)->format('%r%a');
    }

    // Lunes = 0 ... domingo = 6
    public static function diaSemana($fecha)
    {
        $d = new DateTimeImmutable($fecha, new DateTimeZone('UTC'));
        return ((int)$d->format('N')) - 1;
    }

    public static function inicioMes($mes) { return $mes . '-01'; }

    public static function finMes($mes)
    {
        $d = new DateTimeImmutable($mes . '-01', new DateTimeZone('UTC'));
        return $d->format('Y-m-t');
    }

    public static function mesAnterior($mes)
    {
        $d = new DateTimeImmutable($mes . '-01', new DateTimeZone('UTC'));
        return $d->modify('-1 month')->format('Y-m');
    }

    public static function inicioSemana($fecha)
    {
        return self::sumarDias($fecha, -self::diaSemana($fecha));
    }

    public static function min($a, $b) { return $a < $b ? $a : $b; }
    public static function max($a, $b) { return $a > $b ? $a : $b; }
}
