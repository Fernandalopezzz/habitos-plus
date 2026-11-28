<?php
// Resumen mensual ("Tu mes") y semanal. Todo se calcula a partir de los cumplimientos.

class ResumenService
{
    private $habitos;
    private $categorias;
    private $cumplimientos;

    public function __construct($habitos, $categorias, $cumplimientos)
    {
        $this->habitos = $habitos;
        $this->categorias = $categorias;
        $this->cumplimientos = $cumplimientos;
    }

    private static function porcentaje($c, $t) { return $t ? (int)round($c / $t * 100) : null; }

    public function mensual($mes, $hoy)
    {
        if ($mes === null || $mes === '') $mes = substr($hoy, 0, 7);
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) throw badRequest('El mes debe tener formato YYYY-MM.');
        $ini = Fechas::inicioMes($mes);
        $fin = Fechas::finMes($mes);
        $antes = Fechas::mesAnterior($mes);

        $cats = [];
        foreach ($this->categorias->listar() as $c) $cats[$c['id']] = $c;

        $porHabito = [];
        $tot = ['p' => 0, 'c' => 0];
        $totAnt = ['p' => 0, 'c' => 0];
        $mejorRacha = 0;
        $hechosHoy = 0;
        $programadosHoy = 0;
        $dias = [];
        for ($d = $ini; $d <= $fin; $d = Fechas::sumarDias($d, 1)) $dias[$d] = ['fecha' => $d, 'programados' => 0, 'cumplidos' => 0, 'futuro' => $d > $hoy];

        foreach ($this->habitos->listar() as $h) {
            $f = $this->cumplimientos->fechasDe($h['id']);
            $a = Rachas::conteo($h, $f, $ini, $fin, $hoy);
            $p = Rachas::conteo($h, $f, Fechas::inicioMes($antes), Fechas::finMes($antes), $hoy);
            $tot['p'] += $a['programados']; $tot['c'] += $a['cumplidos'];
            $totAnt['p'] += $p['programados']; $totAnt['c'] += $p['cumplidos'];
            $r = Rachas::calcular($h, $f, $hoy);
            $mejorRacha = max($mejorRacha, $r['maxima']);
            if (Rachas::tocaEseDia($h, $hoy) && $hoy >= $h['creado']) {
                $programadosHoy++;
                if (isset($f[$hoy])) $hechosHoy++;
            }
            $hastaDia = Fechas::min($fin, $hoy);
            for ($d = Fechas::max($ini, $h['creado']); $d <= $hastaDia; $d = Fechas::sumarDias($d, 1)) {
                if (!Rachas::tocaEseDia($h, $d)) continue;
                $dias[$d]['programados']++;
                if (isset($f[$d])) $dias[$d]['cumplidos']++;
            }
            if ($a['programados'] > 0) {
                $cat = isset($cats[$h['categoriaId']]) ? $cats[$h['categoriaId']] : ['nombre' => 'Sin categoría', 'color' => '#999999'];
                $porHabito[] = [
                    'id' => $h['id'], 'nombre' => $h['nombre'], 'color' => $cat['color'], 'categoria' => $cat['nombre'],
                    'programados' => $a['programados'], 'cumplidos' => $a['cumplidos'],
                    'porcentaje' => self::porcentaje($a['cumplidos'], $a['programados']),
                    'rachaActual' => $r['actual'],
                ];
            }
        }

        $pct = self::porcentaje($tot['c'], $tot['p']);
        $pctAnt = self::porcentaje($totAnt['c'], $totAnt['p']);
        $top = $porHabito;
        usort($top, function ($a, $b) { return $b['porcentaje'] - $a['porcentaje'] ?: $b['cumplidos'] - $a['cumplidos']; });
        $mejorar = array_values(array_filter($porHabito, function ($x) { return $x['porcentaje'] < 100; }));
        usort($mejorar, function ($a, $b) { return $a['porcentaje'] - $b['porcentaje']; });

        return [
            'mes' => $mes,
            'hoy' => $hoy,
            'porcentaje' => $pct,
            'porcentajeMesAnterior' => $pctAnt,
            'mejora' => ($pct !== null && $pctAnt !== null) ? $pct - $pctAnt : null,
            'programados' => $tot['p'],
            'cumplidos' => $tot['c'],
            'mejorRacha' => $mejorRacha,
            'habitosAl100' => count(array_filter($porHabito, function ($x) { return $x['porcentaje'] === 100; })),
            'hechosHoy' => $hechosHoy,
            'programadosHoy' => $programadosHoy,
            'top' => array_slice($top, 0, 3),
            'paraMejorar' => array_slice($mejorar, 0, 3),
            'porHabito' => $porHabito,
            'dias' => array_values($dias),
        ];
    }

    public function semanal($hoy)
    {
        $ini = Fechas::inicioSemana($hoy);
        $fin = Fechas::sumarDias($ini, 6);
        $res = [];
        foreach ($this->habitos->listar() as $h) {
            $f = $this->cumplimientos->fechasDe($h['id']);
            $c = Rachas::conteo($h, $f, $ini, $fin, $hoy);
            $res[] = ['id' => $h['id'], 'nombre' => $h['nombre']] + $c + ['porcentaje' => self::porcentaje($c['cumplidos'], $c['programados'])];
        }
        return ['desde' => $ini, 'hasta' => $fin, 'habitos' => $res];
    }
}
