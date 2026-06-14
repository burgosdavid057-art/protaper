<?php

namespace Database\Seeders;

use App\Models\CognitivoPregunta;
use Illuminate\Database\Seeder;

class CognitivoSeeder extends Seeder
{
    public function run(): void
    {
        $preguntas = [
            [
                'orden' => 1,
                'enunciado' => 'Si una empresa produce 150 unidades en 5 días, ¿cuántas unidades producirá en 12 días?',
                'opcion_a' => '300',
                'opcion_b' => '360',
                'opcion_c' => '380',
                'opcion_d' => '420',
                'respuesta_correcta' => 'B',
                'categoria' => 'razonamiento_numerico',
            ],
            [
                'orden' => 2,
                'enunciado' => 'Completa la serie: 2, 6, 18, 54, ___',
                'opcion_a' => '108',
                'opcion_b' => '162',
                'opcion_c' => '216',
                'opcion_d' => '270',
                'respuesta_correcta' => 'B',
                'categoria' => 'series_numericas',
            ],
            [
                'orden' => 3,
                'enunciado' => 'Si todos los operarios son responsables y Carlos es operario, ¿cuál de las siguientes afirmaciones es correcta?',
                'opcion_a' => 'Carlos puede ser irresponsable',
                'opcion_b' => 'Carlos es responsable',
                'opcion_c' => 'Algunos operarios no son responsables',
                'opcion_d' => 'La responsabilidad no depende del cargo',
                'respuesta_correcta' => 'B',
                'categoria' => 'razonamiento_logico',
            ],
            [
                'orden' => 4,
                'enunciado' => 'Un trabajador gana $1.800.000 al mes. Si recibe un aumento del 15%, ¿cuánto ganará?',
                'opcion_a' => '$2.000.000',
                'opcion_b' => '$2.050.000',
                'opcion_c' => '$2.070.000',
                'opcion_d' => '$2.100.000',
                'respuesta_correcta' => 'C',
                'categoria' => 'razonamiento_numerico',
            ],
            [
                'orden' => 5,
                'enunciado' => '¿Cuál de las siguientes palabras NO pertenece al grupo?',
                'opcion_a' => 'Torno',
                'opcion_b' => 'Fresadora',
                'opcion_c' => 'Soldadora',
                'opcion_d' => 'Termómetro',
                'respuesta_correcta' => 'D',
                'categoria' => 'clasificacion',
            ],
            [
                'orden' => 6,
                'enunciado' => 'Si A > B y B > C, entonces:',
                'opcion_a' => 'C > A',
                'opcion_b' => 'A = C',
                'opcion_c' => 'A > C',
                'opcion_d' => 'No se puede determinar',
                'respuesta_correcta' => 'C',
                'categoria' => 'razonamiento_logico',
            ],
            [
                'orden' => 7,
                'enunciado' => 'Una motocicleta recorre 80 km en 2 horas. ¿Cuántos kilómetros recorre en 5 horas a la misma velocidad?',
                'opcion_a' => '160 km',
                'opcion_b' => '180 km',
                'opcion_c' => '200 km',
                'opcion_d' => '240 km',
                'respuesta_correcta' => 'C',
                'categoria' => 'razonamiento_numerico',
            ],
            [
                'orden' => 8,
                'enunciado' => 'Completa la analogía: LLANTA es a MOTO como RUEDA es a:',
                'opcion_a' => 'Carretera',
                'opcion_b' => 'Carro',
                'opcion_c' => 'Motor',
                'opcion_d' => 'Freno',
                'respuesta_correcta' => 'B',
                'categoria' => 'analogias',
            ],
            [
                'orden' => 9,
                'enunciado' => 'En una bodega hay 240 piezas. Si se utilizan el 35% de ellas, ¿cuántas quedan?',
                'opcion_a' => '84',
                'opcion_b' => '144',
                'opcion_c' => '156',
                'opcion_d' => '168',
                'respuesta_correcta' => 'C',
                'categoria' => 'razonamiento_numerico',
            ],
            [
                'orden' => 10,
                'enunciado' => 'Si se invierten las letras de la palabra CALIDAD, ¿cuál sería el resultado?',
                'opcion_a' => 'DADILAC',
                'opcion_b' => 'DADICLAC',
                'opcion_c' => 'DADILCA',
                'opcion_d' => 'DADICLA',
                'respuesta_correcta' => 'A',
                'categoria' => 'atencion_detalle',
            ],
            [
                'orden' => 11,
                'enunciado' => 'Un proceso de producción tiene 4 etapas. Si cada etapa tarda 45 minutos, ¿cuántas horas tarda el proceso completo?',
                'opcion_a' => '2 horas',
                'opcion_b' => '2.5 horas',
                'opcion_c' => '3 horas',
                'opcion_d' => '3.5 horas',
                'respuesta_correcta' => 'C',
                'categoria' => 'razonamiento_numerico',
            ],
            [
                'orden' => 12,
                'enunciado' => 'Si en un grupo de trabajo hay 5 hombres y 3 mujeres, ¿qué porcentaje son mujeres?',
                'opcion_a' => '30%',
                'opcion_b' => '37.5%',
                'opcion_c' => '40%',
                'opcion_d' => '62.5%',
                'respuesta_correcta' => 'B',
                'categoria' => 'razonamiento_numerico',
            ],
        ];

        foreach ($preguntas as $p) {
            CognitivoPregunta::create($p);
        }
    }
}
