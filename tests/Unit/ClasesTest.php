<?php

namespace Tests\Unit;

use App\Helpers\Clases;
use PHPUnit\Framework\TestCase;

class ClasesTest extends TestCase
{
    private function leer(string $texto): string
    {
        return implode(' | ', array_map(
            fn ($c) => Clases::etiqueta($c['grade'], $c['group']),
            Clases::parsear($texto)['clases']
        ));
    }

    public function test_entiende_las_formas_comunes_de_capturar_grados_y_grupos(): void
    {
        $casos = [
            '5°A, 5°B, 6°C'    => '5°A | 5°B | 6°C',
            '5A 5B 6C'         => '5°A | 5°B | 6°C',
            '5º a; 5 b / 6-C'  => '5°A | 5°B | 6°C',
            '1A, 1B, 2A, 2B'   => '1°A | 1°B | 2°A | 2°B',
            '3ABC'             => '3°A | 3°B | 3°C',
            '2 A y B'          => '2°A | 2°B',
            '5A, B'            => '5°A | 5°B',
            '1 y 2'            => '1° | 2°',
            '1 y 2 A'          => '1°A | 2°A',
            '1-3'              => '1° | 2° | 3°',
            '1° a 3°'          => '1° | 2° | 3°',
            '1ro A, 2do B'     => '1°A | 2°B',
            '3er grado grupo A' => '3°A',
            '1 Azul, 1 Verde'  => '1° Azul | 1° Verde',
            '1°, 2° Azul'      => '1° | 2° Azul',
            '2'                => '2°',
            'K1A, K2'          => 'K1A | K2',
            'A, B'             => 'A | B',
            '1A, 1A'           => '1°A',
            ''                 => '',
        ];

        foreach ($casos as $entrada => $esperado) {
            $this->assertSame($esperado, $this->leer((string) $entrada), "Entrada: {$entrada}");
        }
    }

    public function test_el_resumen_se_vuelve_a_leer_igual(): void
    {
        foreach (['1°A, 1°B, 2°', '1°, 2° Azul', 'Azul, 2°A', '1° Azul, 1° Verde, 3°C'] as $texto) {
            $clases = array_map(fn ($c) => $c + ['level' => '', 'subject' => ''], Clases::parsear($texto)['clases']);
            $resumen = Clases::resumen($clases);
            $otra = array_map(fn ($c) => $c + ['level' => '', 'subject' => ''], Clases::parsear($resumen)['clases']);
            $this->assertSame($resumen, Clases::resumen($otra), "Entrada: {$texto}");
        }
    }

    public function test_detecta_el_nivel_y_avisa_lo_que_no_entiende(): void
    {
        $leido = Clases::parsear('Primaria 25, 3B');

        $this->assertSame('Primaria', $leido['nivel']);
        $this->assertSame([['grade' => '3', 'group' => 'B']], $leido['clases']);
        $this->assertCount(1, $leido['avisos']);
    }
}
