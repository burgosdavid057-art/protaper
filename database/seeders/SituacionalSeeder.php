<?php

namespace Database\Seeders;

use App\Models\SituacionalSituacion;
use App\Models\SituacionalOpcion;
use Illuminate\Database\Seeder;

class SituacionalSeeder extends Seeder
{
    public function run(): void
    {
        $situaciones = [
            [
                'orden' => 1,
                'enunciado' => 'Estás en tu puesto de trabajo y un compañero comete un error que podría afectar la calidad del producto final. ¿Qué harías?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'Le digo inmediatamente al supervisor para que tome acción correctiva.', 'rasgo_personalidad' => 'orientado_a_normas_y_autoridad'],
                    ['letra' => 'B', 'texto' => 'Hablo directamente con mi compañero y le explico el error para que lo corrija.', 'rasgo_personalidad' => 'proactivo_colaborativo_asertivo'],
                    ['letra' => 'C', 'texto' => 'Corrijo el error yo mismo sin decir nada para no generar conflictos.', 'rasgo_personalidad' => 'evitacion_conflicto_autonomo'],
                    ['letra' => 'D', 'texto' => 'Espero a ver si alguien más lo nota antes de actuar.', 'rasgo_personalidad' => 'pasivo_reactivo_bajo_iniciativa'],
                ],
            ],
            [
                'orden' => 2,
                'enunciado' => 'Tu supervisor te asigna una tarea urgente justo antes de que termine tu turno. ¿Qué haces?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'Me quedo el tiempo necesario para terminar la tarea sin importar el horario.', 'rasgo_personalidad' => 'alta_responsabilidad_orientacion_resultados'],
                    ['letra' => 'B', 'texto' => 'Le pregunto al supervisor qué parte es prioritaria para avanzar lo más posible antes de salir.', 'rasgo_personalidad' => 'inteligencia_practica_comunicacion_asertiva'],
                    ['letra' => 'C', 'texto' => 'La dejo para el turno siguiente y lo informo por escrito.', 'rasgo_personalidad' => 'respeto_limites_responsabilidad_moderada'],
                    ['letra' => 'D', 'texto' => 'Salgo a mi hora y no menciono nada porque no era parte de mi turno.', 'rasgo_personalidad' => 'baja_responsabilidad_desvinculacion'],
                ],
            ],
            [
                'orden' => 3,
                'enunciado' => 'Durante una jornada de trabajo hay una falla en un equipo que usas. Esto detiene tu producción. ¿Qué haces?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'Intento repararlo yo mismo para no perder tiempo.', 'rasgo_personalidad' => 'autonomia_resolucion_problemas_impulsividad'],
                    ['letra' => 'B', 'texto' => 'Reporto de inmediato al área de mantenimiento y mientras tanto reviso si puedo continuar con otra tarea.', 'rasgo_personalidad' => 'proactividad_gestion_tiempo_adaptabilidad'],
                    ['letra' => 'C', 'texto' => 'Espero a que alguien más lo reporte o llegue a solucionarlo.', 'rasgo_personalidad' => 'pasividad_baja_iniciativa'],
                    ['letra' => 'D', 'texto' => 'Aprovecho la pausa para descansar hasta que el equipo funcione.', 'rasgo_personalidad' => 'baja_orientacion_productividad'],
                ],
            ],
            [
                'orden' => 4,
                'enunciado' => 'Un cliente interno (de otro área) te solicita información urgente sobre un proceso que manejas, pero no tienes autorización para compartirlo directamente. ¿Qué haces?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'Le comparto la información porque sé que la necesita urgente y es de confianza.', 'rasgo_personalidad' => 'confianza_relacional_baja_adherencia_protocolos'],
                    ['letra' => 'B', 'texto' => 'Le explico que no tengo autorización y le indico a quién debe dirigirse para obtener esa información.', 'rasgo_personalidad' => 'orientacion_procesos_asertividad_comunicacion'],
                    ['letra' => 'C', 'texto' => 'Consulto con mi supervisor antes de dar cualquier respuesta.', 'rasgo_personalidad' => 'dependencia_jerarquica_cautela_apropiada'],
                    ['letra' => 'D', 'texto' => 'Le digo que no puedo ayudarle y no explico nada más.', 'rasgo_personalidad' => 'comunicacion_deficiente_baja_orientacion_servicio'],
                ],
            ],
        ];

        foreach ($situaciones as $s) {
            $situacion = SituacionalSituacion::create([
                'orden' => $s['orden'],
                'enunciado' => $s['enunciado'],
            ]);
            foreach ($s['opciones'] as $o) {
                SituacionalOpcion::create(array_merge($o, [
                    'situacional_situacion_id' => $situacion->id,
                ]));
            }
        }
    }
}
