<?php

namespace Database\Seeders;

use App\Models\DiscBloque;
use App\Models\DiscPalabra;
use Illuminate\Database\Seeder;

class DiscSeeder extends Seeder
{
    public function run(): void
    {
        // 8 bloques DISC forced-choice, cada uno con 4 palabras
        // Eje D=Dominante, I=Influyente, S=Estable, C=Concienzudo
        $bloques = [
            [
                'orden' => 1,
                'palabras' => [
                    ['palabra' => 'Decidido',    'eje' => 'D', 'orden' => 1],
                    ['palabra' => 'Entusiasta',  'eje' => 'I', 'orden' => 2],
                    ['palabra' => 'Tranquilo',   'eje' => 'S', 'orden' => 3],
                    ['palabra' => 'Cuidadoso',   'eje' => 'C', 'orden' => 4],
                ],
            ],
            [
                'orden' => 2,
                'palabras' => [
                    ['palabra' => 'Directo',     'eje' => 'D', 'orden' => 1],
                    ['palabra' => 'Sociable',    'eje' => 'I', 'orden' => 2],
                    ['palabra' => 'Paciente',    'eje' => 'S', 'orden' => 3],
                    ['palabra' => 'Preciso',     'eje' => 'C', 'orden' => 4],
                ],
            ],
            [
                'orden' => 3,
                'palabras' => [
                    ['palabra' => 'Competitivo', 'eje' => 'D', 'orden' => 1],
                    ['palabra' => 'Optimista',   'eje' => 'I', 'orden' => 2],
                    ['palabra' => 'Leal',        'eje' => 'S', 'orden' => 3],
                    ['palabra' => 'Analítico',   'eje' => 'C', 'orden' => 4],
                ],
            ],
            [
                'orden' => 4,
                'palabras' => [
                    ['palabra' => 'Audaz',       'eje' => 'D', 'orden' => 1],
                    ['palabra' => 'Expresivo',   'eje' => 'I', 'orden' => 2],
                    ['palabra' => 'Servicial',   'eje' => 'S', 'orden' => 3],
                    ['palabra' => 'Sistemático', 'eje' => 'C', 'orden' => 4],
                ],
            ],
            [
                'orden' => 5,
                'palabras' => [
                    ['palabra' => 'Enérgico',    'eje' => 'D', 'orden' => 1],
                    ['palabra' => 'Persuasivo',  'eje' => 'I', 'orden' => 2],
                    ['palabra' => 'Constante',   'eje' => 'S', 'orden' => 3],
                    ['palabra' => 'Perfeccionista', 'eje' => 'C', 'orden' => 4],
                ],
            ],
            [
                'orden' => 6,
                'palabras' => [
                    ['palabra' => 'Resolutivo',  'eje' => 'D', 'orden' => 1],
                    ['palabra' => 'Animado',     'eje' => 'I', 'orden' => 2],
                    ['palabra' => 'Colaborador', 'eje' => 'S', 'orden' => 3],
                    ['palabra' => 'Metódico',    'eje' => 'C', 'orden' => 4],
                ],
            ],
            [
                'orden' => 7,
                'palabras' => [
                    ['palabra' => 'Independiente', 'eje' => 'D', 'orden' => 1],
                    ['palabra' => 'Carismático',   'eje' => 'I', 'orden' => 2],
                    ['palabra' => 'Estable',        'eje' => 'S', 'orden' => 3],
                    ['palabra' => 'Detallista',     'eje' => 'C', 'orden' => 4],
                ],
            ],
            [
                'orden' => 8,
                'palabras' => [
                    ['palabra' => 'Firme',       'eje' => 'D', 'orden' => 1],
                    ['palabra' => 'Creativo',    'eje' => 'I', 'orden' => 2],
                    ['palabra' => 'Empático',    'eje' => 'S', 'orden' => 3],
                    ['palabra' => 'Organizado',  'eje' => 'C', 'orden' => 4],
                ],
            ],
        ];

        foreach ($bloques as $b) {
            $bloque = DiscBloque::create(['orden' => $b['orden']]);
            foreach ($b['palabras'] as $p) {
                DiscPalabra::create(array_merge($p, ['disc_bloque_id' => $bloque->id]));
            }
        }
    }
}
