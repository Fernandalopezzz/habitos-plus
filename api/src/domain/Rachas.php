<?php
// Funciones puras de rachas y conteos. Reciben el hábito, el conjunto de fechas
// cumplidas (array asociativo fecha => true) y la fecha de hoy.
// Las rachas no se guardan: se calculan siempre a partir de los cumplimientos.

require_once __DIR__ . '/Fechas.php';

class Rachas
{
    public static function tocaEseDia($habito, $fecha)
    {
        return in_array(Fechas::diaSemana($fecha), $habito['dias'], true);
    }

    // Días programados consecutivos cumplidos, hacia atrás desde hoy.
    // Los días no programados no suman ni cortan. Si hoy toca y todavía no se marcó, no corta.
    public static function actual($habito, $cumplidas, $hoy)
    {
        $n = 0;
        $d = $hoy;
        if (self::tocaEseDia($habito, $d) && !isset($cumplidas[$d])) $d = Fechas::sumarDias($d, -1);
        for (; $d >= $habito['creado']; $d = Fechas::sumarDias($d, -1)) {
            if (!self::tocaEseDia($habito, $d)) continue;
            if (isset($cumplidas[$d])) $n++;
            else break;
        }
        return $n;
    }

    // Secuencia más larga de días programados cumplidos desde la creación.
    // Un día programado pasado sin cumplir la reinicia; hoy sin marcar no la reinicia.
    public static function maxima($habito, $cumplidas, $hoy)
    {
        $actual = 0;
        $mejor = 0;
        for ($d = $habito['creado']; $d <= $hoy; $d = Fechas::sumarDias($d, 1)) {
            if (!self::tocaEseDia($habito, $d)) continue;
            if (isset($cumplidas[$d])) {
                $actual++;
                $mejor = max($mejor, $actual);
            } elseif ($d < $hoy) {
                $actual = 0;
            }
        }
        return $mejor;
    }

    public static function calcular($habito, $cumplidas, $hoy)
    {
        return [
            'actual' => self::actual($habito, $cumplidas, $hoy),
            'maxima' => self::maxima($habito, $cumplidas, $hoy),
        ];
    }

    // Días programados y cumplidos entre dos fechas (inclusive), sin pasar de hoy ni antes de la creación.
    public static function conteo($habito, $cumplidas, $desde, $hasta, $hoy)
    {
        $t = 0;
        $c = 0;
        $ini = Fechas::max($desde, $habito['creado']);
        $fin = Fechas::min($hasta, $hoy);
        for ($d = $ini; $d <= $fin; $d = Fechas::sumarDias($d, 1)) {
            if (!self::tocaEseDia($habito, $d)) continue;
            $t++;
            if (isset($cumplidas[$d])) $c++;
        }
        return ['programados' => $t, 'cumplidos' => $c];
    }
}
