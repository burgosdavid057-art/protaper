<?php

namespace Database\Seeders;

use App\Models\CognitivoPregunta;
use App\Models\Cuestionario;
use App\Models\DiscBloque;
use App\Models\DiscPalabra;
use App\Models\InviteLink;
use App\Models\SituacionalOpcion;
use App\Models\SituacionalSituacion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Convocatoria de ENTRENADORES DE BALONCESTO del Club Promesas.
 *
 * Crea los tres cuestionarios del proceso y un proceso (link) por etapa:
 *   · "Entrenador de Baloncesto — Conocimiento del juego" (cognitiva, 12 preguntas / 6 min)
 *   · "Entrenador de Baloncesto — DISC" (8 bloques con vocabulario de cancha)
 *   · "Entrenador de Baloncesto — Situaciones de cancha" (8 situaciones)
 *
 * Las situaciones NO llevan color: así el informe corre en modo "test de cargo"
 * (diagnóstico por situación + mapa deportivo), no en el de Prueba General.
 *
 * Los registros de cada opción usan a propósito las palabras clave de
 * MapaTalentoService::calcularDeportivo(). Las opciones malas evitan esas
 * palabras: si no, sumarían puntos en la competencia que contradicen.
 * Las de riesgo empiezan por "Riesgo crítico" o "Falta ética", que es lo que
 * disparan la alerta crítica y el descuento en la compatibilidad.
 *
 * Idempotente: lo que ya existe (por nombre) no se vuelve a crear.
 */
class EntrenadorBaloncestoSeeder extends Seeder
{
    public const AREA = 'Deportiva — Baloncesto';

    public const COGNITIVA   = 'Entrenador de Baloncesto — Conocimiento del juego';
    public const DISC        = 'Entrenador de Baloncesto — DISC';
    public const SITUACIONAL = 'Entrenador de Baloncesto — Situaciones de cancha';

    /** Un proceso por etapa. El cargo tiene que coincidir con config/cargos.php. */
    public const PROCESOS = [
        'Entrenador de baloncesto — Minibaloncesto' => 'Convocatoria entrenadores — Minibaloncesto',
        'Entrenador de baloncesto — Formación'      => 'Convocatoria entrenadores — Formación',
        'Entrenador de baloncesto — Competencia'    => 'Convocatoria entrenadores — Competencia',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $cog = $this->cognitiva();
            $disc = $this->disc();
            $sit = $this->situacional();
            $this->procesos($cog, $disc, $sit);
        });
    }

    private function cognitiva(): Cuestionario
    {
        if ($c = Cuestionario::where('nombre', self::COGNITIVA)->first()) {
            return $c;
        }

        $c = Cuestionario::create(['nombre' => self::COGNITIVA, 'tipo' => 'cognitivo', 'activo' => true]);
        foreach ($this->preguntas() as $i => $p) {
            CognitivoPregunta::create([
                'cuestionario_id'    => $c->id,
                'orden'              => $i + 1,
                'enunciado'          => $p[0],
                'opcion_a'           => $p[1],
                'opcion_b'           => $p[2],
                'opcion_c'           => $p[3],
                'opcion_d'           => $p[4],
                'respuesta_correcta' => $p[5],
                'categoria'          => $p[6],
            ]);
        }

        return $c;
    }

    private function disc(): Cuestionario
    {
        if ($c = Cuestionario::where('nombre', self::DISC)->first()) {
            return $c;
        }

        $c = Cuestionario::create(['nombre' => self::DISC, 'tipo' => 'disc', 'activo' => true]);
        foreach ($this->bloquesDisc() as $i => $palabras) {
            $bloque = DiscBloque::create(['cuestionario_id' => $c->id, 'orden' => $i + 1]);
            foreach (['D', 'I', 'S', 'C'] as $j => $eje) {
                DiscPalabra::create([
                    'disc_bloque_id' => $bloque->id,
                    'palabra'        => $palabras[$j],
                    'eje'            => $eje,
                    'orden'          => $j + 1,
                ]);
            }
        }

        return $c;
    }

    private function situacional(): Cuestionario
    {
        if ($c = Cuestionario::where('nombre', self::SITUACIONAL)->first()) {
            return $c;
        }

        $c = Cuestionario::create(['nombre' => self::SITUACIONAL, 'tipo' => 'situacional', 'activo' => true]);
        foreach ($this->situaciones() as $i => $s) {
            $situacion = SituacionalSituacion::create([
                'cuestionario_id' => $c->id,
                'orden'           => $i + 1,
                'enunciado'       => $s['enunciado'],
            ]);
            foreach ($s['opciones'] as $letra => [$texto, $rasgo]) {
                SituacionalOpcion::create([
                    'situacional_situacion_id' => $situacion->id,
                    'letra'                    => $letra,
                    'texto'                    => $texto,
                    'rasgo_personalidad'       => $rasgo,
                ]);
            }
        }

        return $c;
    }

    /** Sin un admin no hay quién figure como creador: se omiten y se crean desde el panel. */
    private function procesos(Cuestionario $cog, Cuestionario $disc, Cuestionario $sit): void
    {
        $admin = User::where('role', 'admin')->orderBy('id')->first();
        if (! $admin) {
            return;
        }

        foreach (self::PROCESOS as $cargo => $nombre) {
            if (InviteLink::where('nombre_evaluacion', $nombre)->exists()) {
                continue;
            }
            InviteLink::create([
                'created_by'                  => $admin->id,
                'token'                       => Str::random(48),
                'cargo'                       => $cargo,
                'area'                        => self::AREA,
                'ruta'                        => 'A',
                'nombre_evaluacion'           => $nombre,
                'max_uses'                    => 100,
                'uses'                        => 0,
                'activo'                      => true,
                'tiene_cognitivo'             => true,
                'tiene_disc'                  => true,
                'tiene_situacional'           => true,
                'es_interno'                  => false,
                'cuestionario_cognitivo_id'   => $cog->id,
                'cuestionario_disc_id'        => $disc->id,
                'cuestionario_situacional_id' => $sit->id,
            ]);
        }
    }

    /**
     * [enunciado, A, B, C, D, correcta, categoría]. Reglamento FIBA vigente.
     * Son 12 porque la fase 1 dura 6 minutos (30 s por pregunta).
     *
     * La correcta está repartida: 3 veces en cada letra. Si se concentra en una
     * sola, quien marque siempre esa letra saca buena nota sin saber nada.
     */
    private function preguntas(): array
    {
        return [
            ['Reglamento FIBA: ¿cuántos segundos tiene un equipo para lanzar a canasta desde que obtiene el control del balón vivo?',
                '8 segundos', '14 segundos', '20 segundos', '24 segundos', 'D', 'reglamento'],
            ['Reglamento FIBA: el lanzamiento de un equipo toca el aro y ese mismo equipo recupera el rebote. ¿Cómo queda el reloj de posesión?',
                'Se reinicia a 24 segundos', 'Sigue corriendo sin reiniciarse', 'Se reinicia a 14 segundos', 'Se reinicia a 8 segundos', 'C', 'reglamento'],
            ['Reglamento FIBA: ¿cuánto tiempo tiene un equipo para pasar el balón de su pista trasera a su pista delantera?',
                '8 segundos', '10 segundos', '12 segundos', '15 segundos', 'A', 'reglamento'],
            ['Reglamento FIBA: ¿con cuántas faltas personales y técnicas sumadas queda descalificado un jugador del partido?',
                '3 faltas', '4 faltas', '5 faltas', '6 faltas', 'C', 'reglamento'],
            ['Reglamento FIBA: en un cuarto, tu equipo ya cometió 4 faltas de equipo. Uno de tus jugadores comete falta personal sobre un rival que NO está lanzando. ¿Qué se sanciona?',
                '1 tiro libre para el rival', 'Saque de banda para el rival', '3 tiros libres para el rival', '2 tiros libres para el rival', 'D', 'reglamento'],
            ['En ataque, ¿qué busca principalmente un bloqueo directo (pick and roll)?',
                'Crear una ventaja: que el defensor del jugador con balón quede retrasado y se genere superioridad', 'Detener el reloj de posesión', 'Que el pívot reciba siempre de espaldas al aro', 'Evitar que el balón circule', 'A', 'tactica'],
            ['Tras un rebote defensivo tu equipo sale en contraataque y queda 3 contra 2. ¿Qué principio debe aplicar el jugador con balón?',
                'Frenar y esperar a que llegue todo el equipo', 'Lanzar de tres puntos de inmediato', 'Devolver el balón atrás para organizar un sistema', 'Atacar por el centro para fijar a un defensor y pasar al compañero que queda libre', 'D', 'tactica'],
            ['Para un grupo de niños de 8 años, ¿qué sesión es la más adecuada?',
                'Filas largas con un solo balón y 10 minutos de explicación', 'Trabajo de fuerza con pesas', 'Juegos con muchos balones, reglas simples y mucho tiempo de participación de cada niño', 'Partido 5 contra 5 con reglamento completo durante toda la sesión', 'C', 'metodologia'],
            ['¿Qué plantea el principio de progresión en el entrenamiento?',
                'Entrenar siempre a la máxima intensidad', 'Aumentar la dificultad o la carga de forma gradual', 'Repetir los mismos ejercicios toda la temporada', 'Cambiar todo en cada sesión, sin orden', 'B', 'metodologia'],
            ['Un jugador anotó 6 de 15 tiros de campo. ¿Cuál es su porcentaje de acierto?',
                '40 %', '45 %', '50 %', '60 %', 'A', 'razonamiento'],
            ['Tu sesión dura 90 minutos: 15 de calentamiento, 15 de vuelta a la calma y el resto repartido en partes iguales entre técnica, táctica y juego. ¿Cuántos minutos le tocan a cada una?',
                '15 minutos', '20 minutos', '25 minutos', '30 minutos', 'B', 'razonamiento'],
            ['En un partido, una jugadora de 14 años recibe un golpe en la cabeza y queda desorientada, aunque dice que está bien. ¿Qué haces?',
                'La dejas seguir si ella quiere', 'La retiras, no vuelve a jugar ese día, se activa la valoración médica y se informa a su familia', 'Que descanse 5 minutos y vuelva al juego', 'Le das un analgésico y la observas desde el banco', 'B', 'primeros_auxilios'],
        ];
    }

    /** 8 bloques [D, I, S, C]: el mismo modelo del DISC por defecto, con palabras de cancha. */
    private function bloquesDisc(): array
    {
        return [
            ['Exigente',   'Animador',    'Paciente',    'Metódico'],
            ['Decidido',   'Carismático', 'Constante',   'Detallista'],
            ['Competitivo', 'Entusiasta', 'Comprensivo', 'Organizado'],
            ['Firme',      'Expresivo',   'Leal',        'Analítico'],
            ['Directo',    'Motivador',   'Sereno',      'Riguroso'],
            ['Arriesgado', 'Sociable',    'Cooperador',  'Prudente'],
            ['Enérgico',   'Optimista',   'Tolerante',   'Preciso'],
            ['Resolutivo', 'Persuasivo',  'Confiable',   'Planificador'],
        ];
    }

    private function situaciones(): array
    {
        return [
            [
                'enunciado' => 'Final de un torneo Sub-15. En el último minuto el árbitro pita una falta dudosa en contra; tus jugadores y las familias en la tribuna protestan con fuerza. ¿Qué haces?',
                'opciones' => [
                    'A' => ['Pido tiempo muerto, calmo al equipo, les recuerdo que las decisiones arbitrales no se discuten y nos enfocamos en la siguiente jugada. Al final saludo al árbitro.',
                        'Autocontrol y control emocional del grupo bajo presión; liderazgo asertivo que da ejemplo de respeto al arbitraje.'],
                    'B' => ['Voy a reclamarle al árbitro con fuerza para que no vuelva a pasar, aunque me piten técnica: el equipo necesita ver que lo defiendo.',
                        'Se deja llevar por la emoción en partido: prioriza la protesta sobre el ejemplo y puede escalar el conflicto.'],
                    'C' => ['No digo nada y dejo que los jugadores se desahoguen; es parte del juego.',
                        'Pasividad ante el conflicto: no conduce las emociones del grupo.'],
                    'D' => ['Le hago señas a la tribuna para que sigan presionando al árbitro; así se pone nervioso.',
                        'Riesgo crítico / falta ética: instiga la presión contra el árbitro y usa a los padres de la tribuna; contrario al juego limpio.'],
                ],
            ],
            [
                'enunciado' => 'Categoría Sub-13, etapa de Formación. Tres jugadores con menos nivel casi no han jugado en los partidos de liga y el padre de uno de ellos te lo reclama. ¿Cómo lo manejas?',
                'opciones' => [
                    'A' => ['Reparto minutos en todos los partidos, les pongo objetivos individuales y le explico al padre el plan de aprendizaje de su hijo.',
                        'Enfoque formativo y pedagógico: prioriza el aprendizaje sobre el resultado y se comunica con claridad con la familia.'],
                    'B' => ['Le explico que en competencia juegan los mejores y que su hijo debe esforzarse más en los entrenamientos.',
                        'Prioriza el resultado sobre el proceso en una etapa de base; trato poco cercano con los padres.'],
                    'C' => ['Le prometo que su hijo jugará más el próximo partido, sin cambiar nada de mi plan.',
                        'Evita el conflicto con promesas que no cumple; poca coherencia.'],
                    'D' => ['Le digo que si no le gusta cómo manejo el equipo, puede llevarse al niño a otro club.',
                        'Trato defensivo y confrontacional con los padres; deteriora la relación con el club.'],
                ],
            ],
            [
                'enunciado' => 'Un jugador de 14 años te escribe por WhatsApp de noche contándote problemas en su casa y te pide que no le cuentes a nadie. ¿Qué haces?',
                'opciones' => [
                    'A' => ['Le respondo con respeto y con límites, le digo que en el club lo escuchamos en un espacio adecuado e informo a la coordinación para activar el acompañamiento, cuidando su intimidad.',
                        'Protección de menores: pone límites profesionales, escucha con empatía y activa el protocolo del club con la coordinación.'],
                    'B' => ['Sigo la conversación por chat privado todas las noches para que sienta que tiene a alguien, y guardo el secreto como me pidió.',
                        'Riesgo crítico: conversación privada y secreta con un menor fuera de los canales del club; vulnera los límites de protección.'],
                    'C' => ['No le respondo, para no meterme en problemas personales.',
                        'Evasión ante una posible situación de riesgo de un menor; poca sensibilidad.'],
                    'D' => ['Llamo directamente a sus padres y les cuento todo lo que me dijo.',
                        'Buena intención sin criterio: puede exponer al menor si el problema está en casa y se salta la ruta del club.'],
                ],
            ],
            [
                'enunciado' => 'Semifinal Sub-17. En el tercer cuarto tu mejor jugador se tuerce el tobillo; cojea, pero te pide seguir. ¿Qué decides?',
                'opciones' => [
                    'A' => ['Lo retiro, que lo valore el personal de salud y solo vuelve si lo autorizan. Ajusto la rotación y la táctica para el cierre.',
                        'Prioriza la salud del deportista y decide con autoridad y calma: ajuste táctico y lectura de juego bajo presión.'],
                    'B' => ['Lo dejo jugar porque él quiere y es la semifinal; lo vendamos en el banco.',
                        'Riesgo crítico: expone a un menor lesionado por el resultado; falta ética frente a la salud del deportista.'],
                    'C' => ['Le pregunto al resto del equipo qué opina y hacemos lo que diga la mayoría.',
                        'Traslada al grupo una decisión de salud que le corresponde; le falta mando en los momentos críticos.'],
                    'D' => ['Lo retiro, pero regaño al equipo por no haber cuidado al compañero.',
                        'Protege la salud pero descarga la tensión en el grupo; se deja llevar por el enojo.'],
                ],
            ],
            [
                'enunciado' => 'Tu jugador más talentoso llega tarde con frecuencia, no respeta a sus compañeros y el grupo empieza a molestarse. ¿Qué haces?',
                'opciones' => [
                    'A' => ['Hablo con él en privado, le pongo consecuencias claras e iguales a las del resto (por ejemplo, no inicia el partido) y le doy un rol de responsabilidad si cambia.',
                        'Liderazgo asertivo con firmeza y coherencia: la misma norma para todos y una conversación individual con sentido formativo.'],
                    'B' => ['Lo dejo pasar: sin él no ganamos.',
                        'Doble estándar por el resultado; pierde el mando sobre el grupo.'],
                    'C' => ['Lo regaño delante de todo el equipo para dar ejemplo y lo dejo en la banca el resto de la temporada.',
                        'Castigo desproporcionado y humillación pública; manejo punitivo, no educativo.'],
                    'D' => ['Le pido al capitán que lo arreglen entre ellos.',
                        'Evade la responsabilidad del entrenador; poco mando sobre el grupo.'],
                ],
            ],
            [
                'enunciado' => 'La coordinación te pide el plan del próximo mes para tu categoría, pero sueles decidir la sesión según cómo llegue el grupo ese día. ¿Qué entregas?',
                'opciones' => [
                    'A' => ['Un plan con objetivos por semana, ejercicios en progresión y un registro de asistencia y avances, dejando margen para ajustar según el grupo.',
                        'Planificación con método y registro: progresión y aprendizaje ordenados, flexible sin improvisar.'],
                    'B' => ['Una lista de los ejercicios que suelo hacer, sin fechas ni objetivos, porque en la cancha todo cambia.',
                        'Organización superficial del trabajo; poca sistematicidad.'],
                    'C' => ['Un plan de un equipo profesional que encontré en internet.',
                        'Cumple la forma sin adaptar la carga a la edad; riesgo de sobrecarga en menores.'],
                    'D' => ['Le respondo a la coordinación que mi experiencia vale más que un papel.',
                        'Resistencia a la línea común del club y a rendir cuentas.'],
                ],
            ],
            [
                'enunciado' => 'El padre de un jugador de 16 años te pregunta si le puede dar a su hijo un suplemento "quemador" que vio en redes, para que rinda más en la Copa. ¿Qué le respondes?',
                'opciones' => [
                    'A' => ['Que no se lo recomiendo, que cualquier suplemento lo debe indicar un profesional de la salud, y le propongo hablar con el club de alimentación e hidratación.',
                        'Ética deportiva y comunicación clara con la familia: deriva al profesional de salud y protege al menor.'],
                    'B' => ['Que sí, que muchos lo usan y ayuda.',
                        'Riesgo crítico: recomienda sustancias sin criterio a un menor; falta ética.'],
                    'C' => ['Que eso lo decide la familia y yo no me meto.',
                        'Evasión: no orienta a los padres en un tema de salud del deportista.'],
                    'D' => ['Le recomiendo otro producto que yo usaba cuando jugaba.',
                        'Falta ética: recomienda a un menor un producto por experiencia propia, sin criterio profesional.'],
                ],
            ],
            [
                'enunciado' => 'Después de una derrota fuerte, el grupo de WhatsApp de padres se llena de críticas a tu trabajo y a algunos niños. ¿Qué haces?',
                'opciones' => [
                    'A' => ['Pido una reunión presencial con las familias junto a la coordinación: escucho, explico los objetivos de la etapa y recuerdo las normas de convivencia. Con los jugadores convierto la derrota en aprendizaje.',
                        'Mediación y diálogo con las familias, sin perder la calma; escucha y motiva al grupo con sentido pedagógico tras la derrota.'],
                    'B' => ['Respondo en el grupo defendiéndome punto por punto.',
                        'Discusión pública con los padres; se deja llevar por el enojo y expone al club.'],
                    'C' => ['Me salgo del grupo y no vuelvo a tocar el tema.',
                        'Evade el conflicto con los padres.'],
                    'D' => ['En el siguiente entrenamiento les digo a los niños que perdimos por culpa de algunos.',
                        'Señala a menores en público; afecta el ánimo y el clima del grupo; manejo poco educativo.'],
                ],
            ],
        ];
    }
}
