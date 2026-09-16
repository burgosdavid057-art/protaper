<?php

namespace Database\Seeders\Entrenadores;

/**
 * Bancos de preguntas de la convocatoria de ENTRENADORES del Club Promesas.
 *
 * Solo contenido; EntrenadorBaloncestoSeeder los convierte en cuestionarios.
 *
 * FORMATOS
 *  - Cognitiva: [enunciado, respuesta correcta, [3 distractores], categoría].
 *    El seeder decide la letra de la correcta (reparto parejo por letra).
 *  - Situacional: enunciado + opciones [texto, registro, mejor?]. El seeder
 *    reparte la posición de la mejor respuesta entre A, B, C y D.
 *  - DISC: bloques [D, I, S, C].
 *
 * REGISTROS (lo que ve la IA de cada opción)
 *  - Las opciones buenas usan a propósito las palabras clave del mapa deportivo
 *    (MapaTalentoService::calcularDeportivo): pedagog/formativ/progresi/aprendizaje,
 *    lider/autoridad/asertiv/firmeza, comunica/motiva/escucha/empat/dialogo,
 *    autocontrol/calma, familia/acudiente/mediaci, planific/metodo/protocolo/registro,
 *    tactic/lectura de juego/ajuste.
 *  - Las malas EVITAN esas palabras (si no, suman en la competencia que niegan).
 *  - Las de riesgo empiezan por "Riesgo crítico" o "Falta ética".
 *
 * Reglamento: FIBA vigente. Rutas de protección: Colombia (ICBF, línea 141).
 */
final class Bancos
{
    public const GENERAL_COG     = 'Entrenador de Baloncesto — Conocimiento del juego';
    public const MINI_COG        = 'Minibaloncesto — Pedagogía y juego';
    public const COMP_COG        = 'Competencia — Táctica y dirección de partido';
    public const FISICA_COG      = 'Preparación física y salud del deportista';

    public const DISC_CANCHA     = 'Entrenador de Baloncesto — DISC';
    public const DISC_LIDERAZGO  = 'DISC — Liderazgo en la cancha';

    public const GENERAL_SIT     = 'Entrenador de Baloncesto — Situaciones de cancha';
    public const MINI_SIT        = 'Minibaloncesto — Niños y familias';
    public const COMP_SIT        = 'Competencia — Partido y vestuario';
    public const PROTECCION_SIT  = 'Protección de menores y ética';
    public const EQUIPO_SIT      = 'Cuerpo técnico — Trabajo en equipo';

    /** @return array<string, array> nombre => preguntas */
    public static function cognitivas(): array
    {
        return [
            self::GENERAL_COG => [
                ['Reglamento FIBA: ¿cuántos segundos tiene un equipo para lanzar a canasta desde que obtiene el control del balón vivo?',
                    '24 segundos', ['8 segundos', '14 segundos', '20 segundos'], 'reglamento'],
                ['Reglamento FIBA: el lanzamiento de un equipo toca el aro y ese mismo equipo recupera el rebote. ¿Cómo queda el reloj de posesión?',
                    'Se reinicia a 14 segundos', ['Se reinicia a 24 segundos', 'Sigue corriendo sin reiniciarse', 'Se reinicia a 8 segundos'], 'reglamento'],
                ['Reglamento FIBA: ¿cuánto tiempo tiene un equipo para pasar el balón de su pista trasera a su pista delantera?',
                    '8 segundos', ['10 segundos', '12 segundos', '15 segundos'], 'reglamento'],
                ['Reglamento FIBA: ¿con cuántas faltas personales y técnicas sumadas queda descalificado un jugador del partido?',
                    '5 faltas', ['3 faltas', '4 faltas', '6 faltas'], 'reglamento'],
                ['Reglamento FIBA: en un cuarto, tu equipo ya cometió 4 faltas de equipo. Uno de tus jugadores comete falta personal sobre un rival que NO está lanzando. ¿Qué se sanciona?',
                    '2 tiros libres para el rival', ['1 tiro libre para el rival', 'Saque de banda para el rival', '3 tiros libres para el rival'], 'reglamento'],
                ['En ataque, ¿qué busca principalmente un bloqueo directo (pick and roll)?',
                    'Crear una ventaja: que el defensor del jugador con balón quede retrasado y se genere superioridad',
                    ['Detener el reloj de posesión', 'Que el pívot reciba siempre de espaldas al aro', 'Evitar que el balón circule'], 'tactica'],
                ['Tras un rebote defensivo tu equipo sale en contraataque y queda 3 contra 2. ¿Qué principio debe aplicar el jugador con balón?',
                    'Atacar por el centro para fijar a un defensor y pasar al compañero que queda libre',
                    ['Frenar y esperar a que llegue todo el equipo', 'Lanzar de tres puntos de inmediato', 'Devolver el balón atrás para organizar un sistema'], 'tactica'],
                ['Para un grupo de niños de 8 años, ¿qué sesión es la más adecuada?',
                    'Juegos con muchos balones, reglas simples y mucho tiempo de participación de cada niño',
                    ['Filas largas con un solo balón y 10 minutos de explicación', 'Trabajo de fuerza con pesas', 'Partido 5 contra 5 con reglamento completo durante toda la sesión'], 'metodologia'],
                ['¿Qué plantea el principio de progresión en el entrenamiento?',
                    'Aumentar la dificultad o la carga de forma gradual',
                    ['Entrenar siempre a la máxima intensidad', 'Repetir los mismos ejercicios toda la temporada', 'Cambiar todo en cada sesión, sin orden'], 'metodologia'],
                ['Un jugador anotó 6 de 15 tiros de campo. ¿Cuál es su porcentaje de acierto?',
                    '40 %', ['45 %', '50 %', '60 %'], 'razonamiento'],
                ['Tu sesión dura 90 minutos: 15 de calentamiento, 15 de vuelta a la calma y el resto repartido en partes iguales entre técnica, táctica y juego. ¿Cuántos minutos le tocan a cada una?',
                    '20 minutos', ['15 minutos', '25 minutos', '30 minutos'], 'razonamiento'],
                ['En un partido, una jugadora de 14 años recibe un golpe en la cabeza y queda desorientada, aunque dice que está bien. ¿Qué haces?',
                    'La retiras, no vuelve a jugar ese día, se activa la valoración médica y se informa a su familia',
                    ['La dejas seguir si ella quiere', 'Que descanse 5 minutos y vuelva al juego', 'Le das un analgésico y la observas desde el banco'], 'primeros_auxilios'],
            ],

            self::MINI_COG => [
                ['Minibaloncesto (FIBA): ¿a qué altura se coloca el aro?',
                    '2,60 metros', ['3,05 metros', '2,40 metros', '2,90 metros'], 'reglamento'],
                ['Minibaloncesto (FIBA): ¿qué talla de balón se usa?',
                    'Talla 5', ['Talla 3', 'Talla 6', 'Talla 7'], 'reglamento'],
                ['En un festival de minibaloncesto, ¿cuál es el objetivo principal?',
                    'Que todos los niños jueguen, disfruten y aprendan; el marcador es secundario',
                    ['Ganar para clasificar al siguiente festival', 'Que jueguen solo los que ya dominan el bote', 'Enseñar sistemas de juego de adultos'], 'metodologia'],
                ['Un niño de 7 años no logra botar con la mano no dominante. ¿Qué haces?',
                    'Le propones una progresión: botar en el sitio, luego caminando y después en un juego sencillo',
                    ['Le pides que bote solo con la mano buena para no perder tiempo', 'Lo pones a mirar a los compañeros que sí pueden', 'Le repites la explicación en voz alta hasta que le salga'], 'metodologia'],
                ['Con niños de 6 a 9 años, ¿cómo debe ser la explicación de un ejercicio?',
                    'Breve (menos de un minuto) y con demostración',
                    ['Detallada, de unos cinco minutos, para que no haya dudas', 'Por escrito en una cartelera', 'Sin explicación: que descubran solos todas las reglas'], 'metodologia'],
                ['Tienes 20 niños y 10 balones. ¿Qué organización da más tiempo real de práctica?',
                    'Parejas con un balón cada una, rotando por varias estaciones',
                    ['Una sola fila con un balón', 'Dos equipos de 10 jugando partido con un balón', 'Que esperen sentados mientras tres practican'], 'metodologia'],
                ['¿Qué tipo de retroalimentación ayuda más a un niño?',
                    'Específica y positiva: qué hizo bien y un solo ajuste para la próxima',
                    ['Una lista de todos sus errores al final', 'Un "muy bien" general a todo', 'Compararlo con el mejor del grupo'], 'metodologia'],
                ['Entre los 6 y los 11 años, ¿qué conviene priorizar?',
                    'La coordinación y las habilidades motrices básicas',
                    ['La fuerza máxima con cargas', 'La resistencia anaeróbica intensa', 'Especializar a cada niño en una posición'], 'metodologia'],
                ['Una sesión de 60 minutos tiene 12 minutos entre calentamiento y cierre, y el resto se reparte en 3 estaciones iguales. ¿Cuántos minutos dura cada estación?',
                    '16 minutos', ['12 minutos', '18 minutos', '20 minutos'], 'razonamiento'],
                ['De 24 niños inscritos, asistieron 18. ¿Cuál fue el porcentaje de asistencia?',
                    '75 %', ['68 %', '72 %', '80 %'], 'razonamiento'],
                ['En un juego de persecución, un niño se detiene muy pálido y dice que le duele el pecho. ¿Qué haces?',
                    'Detienes su actividad, lo sientas acompañado, llamas a su acudiente y activas la atención médica',
                    ['Le dices que respire hondo y siga jugando', 'Lo mandas a sentarse solo en la tribuna', 'Esperas a que termine la clase para contarle a la familia'], 'primeros_auxilios'],
                ['¿Cada cuánto conviene que los niños se hidraten en una sesión de 90 minutos con calor?',
                    'Con pausas cortas cada 15 a 20 minutos',
                    ['Solo al terminar la sesión', 'Únicamente si alguno lo pide', 'Una vez, a la mitad de la sesión'], 'primeros_auxilios'],
            ],

            self::COMP_COG => [
                ['Reglamento FIBA: ¿cuántos tiempos muertos tiene cada equipo en la segunda mitad?',
                    '3 tiempos muertos', ['2 tiempos muertos', '4 tiempos muertos', '5 tiempos muertos'], 'reglamento'],
                ['Reglamento FIBA: ¿cuántos tiempos muertos tiene cada equipo en cada prórroga?',
                    '1 tiempo muerto', ['Ninguno', '2 tiempos muertos', 'Los que le hayan sobrado del partido'], 'reglamento'],
                ['Reglamento FIBA: ¿qué pasa con un jugador que comete su segunda falta antideportiva?',
                    'Queda descalificado del partido',
                    ['Recibe una advertencia', 'Su equipo pierde un tiempo muerto', 'Nada, si no llega a 5 faltas'], 'reglamento'],
                ['Reglamento FIBA: ¿cómo se sanciona una falta antideportiva sobre un jugador que no estaba lanzando?',
                    '2 tiros libres para el jugador que la recibió y posesión para su equipo',
                    ['Solo saque de banda', '1 tiro libre sin posesión', 'Se repite la jugada'], 'reglamento'],
                ['Reglamento FIBA: ¿cuándo puede el entrenador hacer un cambio?',
                    'Cuando se abre una oportunidad de sustitución (por ejemplo, balón muerto con el reloj detenido)',
                    ['En cualquier momento, gritándole al árbitro', 'Solo entre cuartos', 'Solo después de una canasta del propio equipo'], 'reglamento'],
                ['El rival defiende en zona 2-3. ¿Qué suele ser más eficaz?',
                    'Ubicar jugadores en los espacios entre defensores, mover el balón rápido y cargar el rebote ofensivo',
                    ['Que el base juegue 1 contra 1 toda la posesión', 'Pasar el balón solo por el perímetro sin entrar a la zona', 'Lanzar siempre en los primeros 5 segundos'], 'tactica'],
                ['Del scouting sale que el rival anota el 40 % de sus puntos en transición. ¿Qué priorizas?',
                    'El balance defensivo: volver rápido y parar el balón antes de medio campo',
                    ['Cargar el rebote ofensivo con los cinco', 'Presionar a toda cancha sin repliegue', 'Jugar más rápido que ellos en ataque'], 'tactica'],
                ['¿En qué consiste una salida fuerte (hedge) al defender un bloqueo directo?',
                    'El defensor del bloqueador sale un momento a frenar al que bota y vuelve con su jugador',
                    ['Los dos defensores se quedan atrás esperando el lanzamiento', 'Se cambia siempre de marca sin salir', 'El defensor del balón pasa por detrás del árbitro'], 'tactica'],
                ['Tu equipo tuvo 70 posesiones y anotó 77 puntos. ¿Cuántos puntos anotó por posesión?',
                    '1,10', ['0,91', '1,07', '1,17'], 'razonamiento'],
                ['Un jugador anota 5 de 10 tiros de campo, 2 de ellos triples. ¿Cuál es su porcentaje efectivo de campo (eFG %)?',
                    '60 %', ['50 %', '55 %', '70 %'], 'razonamiento'],
                ['Es la semana previa a un torneo importante. ¿Qué haces con la carga de entrenamiento?',
                    'Reducir el volumen y mantener la intensidad para llegar frescos',
                    ['Subir el volumen para llegar más preparados', 'Suspender los entrenamientos toda la semana', 'Hacer doble sesión física diaria'], 'metodologia'],
                ['¿Para qué sirve el video del partido con un equipo Sub-17?',
                    'Para mostrar 3 o 4 acciones concretas que corregir o repetir, con clips cortos',
                    ['Para ver el partido completo cada semana sin pausas', 'Para señalar en grupo los errores de cada jugador', 'Solo para el entrenador; los jugadores no lo necesitan'], 'metodologia'],
            ],

            self::FISICA_COG => [
                ['¿Qué describe el principio de supercompensación?',
                    'Tras una carga y una recuperación adecuadas, el rendimiento sube por encima del nivel inicial',
                    ['Entrenar más compensa dormir menos', 'Una lesión se compensa con más volumen', 'La carga debe ser igual todas las semanas'], 'fisiologia'],
                ['¿Qué incluye un calentamiento adecuado antes de entrenar baloncesto?',
                    'Movilidad, activación progresiva y gestos propios del juego',
                    ['Estiramientos estáticos largos antes de saltar', 'Correr 30 minutos continuos', 'Empezar directo con saltos máximos'], 'metodologia'],
                ['En niños antes de la pubertad, el entrenamiento de fuerza…',
                    'Es seguro y útil con peso corporal, buena técnica y supervisión',
                    ['Está prohibido', 'Debe hacerse con cargas máximas', 'Solo sirve si se hace con máquinas'], 'fisiologia'],
                ['¿Cuál es una señal de sobreentrenamiento?',
                    'Fatiga que no se va, bajo rendimiento y alteraciones del sueño',
                    ['Más ganas de entrenar', 'Mejor marca personal', 'Dolor muscular leve al día siguiente de una sesión nueva'], 'fisiologia'],
                ['¿Cuál es una señal práctica de deshidratación?',
                    'Orina oscura, sed intensa y dolor de cabeza',
                    ['Orina clara y abundante', 'Frecuencia cardiaca baja en reposo', 'Piel húmeda y fresca'], 'salud'],
                ['Esguince leve de tobillo, primeras 48 horas. ¿Qué es lo correcto?',
                    'Proteger, reposo relativo, frío, compresión, elevación y valoración profesional',
                    ['Seguir jugando con el tobillo vendado', 'Calor y masaje fuerte desde el primer día', 'Saltar para comprobar si aguanta'], 'salud'],
                ['¿Qué mide principalmente la prueba de ida y vuelta de 20 metros (Course Navette)?',
                    'La capacidad aeróbica', ['La fuerza máxima', 'La flexibilidad', 'La velocidad de reacción'], 'fisiologia'],
                ['Con la fórmula 220 − edad, ¿cuál es la frecuencia cardiaca máxima estimada de un jugador de 16 años?',
                    '204 pulsaciones por minuto', ['196 pulsaciones por minuto', '200 pulsaciones por minuto', '216 pulsaciones por minuto'], 'razonamiento'],
                ['Un jugador corre 20 metros en 3,2 segundos. ¿Cuál es su velocidad media?',
                    '6,25 metros por segundo', ['5,5 metros por segundo', '6,4 metros por segundo', '7,25 metros por segundo'], 'razonamiento'],
                ['Una sesión de 60 minutos con esfuerzo percibido (RPE) de 7 sobre 10, ¿qué carga interna tiene?',
                    '420 unidades arbitrarias', ['67 unidades arbitrarias', '360 unidades arbitrarias', '700 unidades arbitrarias'], 'razonamiento'],
                ['Un jugador de 13 años está en pleno estirón y le duele la rodilla al saltar. ¿Qué conviene?',
                    'Ajustar la carga de saltos e impactos, informar a la familia y pedir valoración',
                    ['Aumentar los saltos para fortalecer la rodilla', 'Ignorarlo: son dolores de crecimiento sin importancia', 'Darle un antiinflamatorio antes de cada sesión'], 'salud'],
                ['Un padre pregunta si su hijo de 15 años debe tomar suplementos para rendir más. ¿Qué es lo adecuado?',
                    'No usarlos sin indicación de un profesional de la salud y priorizar la alimentación',
                    ['Proteína en polvo después de cada sesión', 'Un quemador de grasa para estar más ágil', 'Cafeína antes de cada partido'], 'salud'],
            ],
        ];
    }

    /** @return array<string, array> nombre => bloques [D, I, S, C] */
    public static function discs(): array
    {
        return [
            self::DISC_CANCHA => [
                ['Exigente',   'Animador',    'Paciente',    'Metódico'],
                ['Decidido',   'Carismático', 'Constante',   'Detallista'],
                ['Competitivo', 'Entusiasta', 'Comprensivo', 'Organizado'],
                ['Firme',      'Expresivo',   'Leal',        'Analítico'],
                ['Directo',    'Motivador',   'Sereno',      'Riguroso'],
                ['Arriesgado', 'Sociable',    'Cooperador',  'Prudente'],
                ['Enérgico',   'Optimista',   'Tolerante',   'Preciso'],
                ['Resolutivo', 'Persuasivo',  'Confiable',   'Planificador'],
            ],
            self::DISC_LIDERAZGO => [
                ['Dominante',     'Inspirador',   'Calmado',      'Exacto'],
                ['Audaz',         'Alegre',       'Estable',      'Sistemático'],
                ['Ambicioso',     'Comunicativo', 'Servicial',    'Perfeccionista'],
                ['Persistente',   'Espontáneo',   'Amable',       'Cauteloso'],
                ['Retador',       'Convincente',  'Receptivo',    'Lógico'],
                ['Independiente', 'Popular',      'Conciliador',  'Ordenado'],
                ['Emprendedor',   'Encantador',   'Considerado',  'Minucioso'],
                ['Tenaz',         'Jovial',       'Colaborador',  'Disciplinado'],
            ],
        ];
    }

    /**
     * @return array<string, array> nombre => situaciones
     *   situación = ['enunciado' => ..., 'opciones' => [[texto, registro, mejor?], ...]]
     */
    public static function situacionales(): array
    {
        return [
            self::GENERAL_SIT => [
                self::s('Final de un torneo Sub-15. En el último minuto el árbitro pita una falta dudosa en contra; tus jugadores y las familias en la tribuna protestan con fuerza. ¿Qué haces?', [
                    ['Pido tiempo muerto, calmo al equipo, les recuerdo que las decisiones arbitrales no se discuten y nos enfocamos en la siguiente jugada. Al final saludo al árbitro.',
                        'Autocontrol y control emocional del grupo bajo presión; liderazgo asertivo que da ejemplo de respeto al arbitraje.', true],
                    ['Voy a reclamarle al árbitro con fuerza para que no vuelva a pasar, aunque me piten técnica: el equipo necesita ver que lo defiendo.',
                        'Se deja llevar por la emoción en partido: prioriza la protesta sobre el ejemplo y puede escalar el conflicto.'],
                    ['No digo nada y dejo que los jugadores se desahoguen; es parte del juego.',
                        'Pasividad ante el conflicto: no conduce las emociones del grupo.'],
                    ['Le hago señas a la tribuna para que sigan presionando al árbitro; así se pone nervioso.',
                        'Riesgo crítico / falta ética: instiga la presión contra el árbitro y usa a los padres de la tribuna; contrario al juego limpio.'],
                ]),
                self::s('Categoría Sub-13, etapa de Formación. Tres jugadores con menos nivel casi no han jugado en los partidos de liga y el padre de uno de ellos te lo reclama. ¿Cómo lo manejas?', [
                    ['Reparto minutos en todos los partidos, les pongo objetivos individuales y le explico al padre el plan de aprendizaje de su hijo.',
                        'Enfoque formativo y pedagógico: prioriza el aprendizaje sobre el resultado y se comunica con claridad con la familia.', true],
                    ['Le explico que en competencia juegan los mejores y que su hijo debe esforzarse más en los entrenamientos.',
                        'Prioriza el resultado sobre el proceso en una etapa de base; trato poco cercano con los padres.'],
                    ['Le prometo que su hijo jugará más el próximo partido, sin cambiar nada de mi plan.',
                        'Evita el conflicto con promesas que no cumple; poca coherencia.'],
                    ['Le digo que si no le gusta cómo manejo el equipo, puede llevarse al niño a otro club.',
                        'Trato defensivo y confrontacional con los padres; deteriora la relación con el club.'],
                ]),
                self::s('Un jugador de 14 años te escribe por WhatsApp de noche contándote problemas en su casa y te pide que no le cuentes a nadie. ¿Qué haces?', [
                    ['Le respondo con respeto y con límites, le digo que en el club lo escuchamos en un espacio adecuado e informo a la coordinación para activar el acompañamiento, cuidando su intimidad.',
                        'Protección de menores: pone límites profesionales, escucha con empatía y activa el protocolo del club con la coordinación.', true],
                    ['Sigo la conversación por chat privado todas las noches para que sienta que tiene a alguien, y guardo el secreto como me pidió.',
                        'Riesgo crítico: conversación privada y secreta con un menor fuera de los canales del club; vulnera los límites de protección.'],
                    ['No le respondo, para no meterme en problemas personales.',
                        'Evasión ante una posible situación de riesgo de un menor; poca sensibilidad.'],
                    ['Llamo directamente a sus padres y les cuento todo lo que me dijo.',
                        'Buena intención sin criterio: puede exponer al menor si el problema está en casa y se salta la ruta del club.'],
                ]),
                self::s('Semifinal Sub-17. En el tercer cuarto tu mejor jugador se tuerce el tobillo; cojea, pero te pide seguir. ¿Qué decides?', [
                    ['Lo retiro, que lo valore el personal de salud y solo vuelve si lo autorizan. Ajusto la rotación y la táctica para el cierre.',
                        'Prioriza la salud del deportista y decide con autoridad y calma: ajuste táctico y lectura de juego bajo presión.', true],
                    ['Lo dejo jugar porque él quiere y es la semifinal; lo vendamos en el banco.',
                        'Riesgo crítico: expone a un menor lesionado por el resultado; falta ética frente a la salud del deportista.'],
                    ['Le pregunto al resto del equipo qué opina y hacemos lo que diga la mayoría.',
                        'Traslada al grupo una decisión de salud que le corresponde; le falta mando en los momentos críticos.'],
                    ['Lo retiro, pero regaño al equipo por no haber cuidado al compañero.',
                        'Protege la salud pero descarga la tensión en el grupo; se deja llevar por el enojo.'],
                ]),
                self::s('Tu jugador más talentoso llega tarde con frecuencia, no respeta a sus compañeros y el grupo empieza a molestarse. ¿Qué haces?', [
                    ['Hablo con él en privado, le pongo consecuencias claras e iguales a las del resto (por ejemplo, no inicia el partido) y le doy un rol de responsabilidad si cambia.',
                        'Liderazgo asertivo con firmeza y coherencia: la misma norma para todos y una conversación individual con sentido formativo.', true],
                    ['Lo dejo pasar: sin él no ganamos.',
                        'Doble estándar por el resultado; pierde el mando sobre el grupo.'],
                    ['Lo regaño delante de todo el equipo para dar ejemplo y lo dejo en la banca el resto de la temporada.',
                        'Castigo desproporcionado y humillación pública; manejo punitivo, no educativo.'],
                    ['Le pido al capitán que lo arreglen entre ellos.',
                        'Evade la responsabilidad del entrenador; poco mando sobre el grupo.'],
                ]),
                self::s('La coordinación te pide el plan del próximo mes para tu categoría, pero sueles decidir la sesión según cómo llegue el grupo ese día. ¿Qué entregas?', [
                    ['Un plan con objetivos por semana, ejercicios en progresión y un registro de asistencia y avances, dejando margen para ajustar según el grupo.',
                        'Planificación con método y registro: progresión y aprendizaje ordenados, flexible sin improvisar.', true],
                    ['Una lista de los ejercicios que suelo hacer, sin fechas ni objetivos, porque en la cancha todo cambia.',
                        'Organización superficial del trabajo; poca sistematicidad.'],
                    ['Un plan de un equipo profesional que encontré en internet.',
                        'Cumple la forma sin adaptar la carga a la edad; riesgo de sobrecarga en menores.'],
                    ['Le respondo a la coordinación que mi experiencia vale más que un papel.',
                        'Resistencia a la línea común del club y a rendir cuentas.'],
                ]),
                self::s('El padre de un jugador de 16 años te pregunta si le puede dar a su hijo un suplemento "quemador" que vio en redes, para que rinda más en la Copa. ¿Qué le respondes?', [
                    ['Que no se lo recomiendo, que cualquier suplemento lo debe indicar un profesional de la salud, y le propongo hablar con el club de alimentación e hidratación.',
                        'Ética deportiva y comunicación clara con la familia: deriva al profesional de salud y protege al menor.', true],
                    ['Que sí, que muchos lo usan y ayuda.',
                        'Riesgo crítico: recomienda sustancias sin criterio a un menor; falta ética.'],
                    ['Que eso lo decide la familia y yo no me meto.',
                        'Evasión: no orienta a los padres en un tema de salud del deportista.'],
                    ['Le recomiendo otro producto que yo usaba cuando jugaba.',
                        'Falta ética: recomienda a un menor un producto por experiencia propia, sin criterio profesional.'],
                ]),
                self::s('Después de una derrota fuerte, el grupo de WhatsApp de padres se llena de críticas a tu trabajo y a algunos niños. ¿Qué haces?', [
                    ['Pido una reunión presencial con las familias junto a la coordinación: escucho, explico los objetivos de la etapa y recuerdo las normas de convivencia. Con los jugadores convierto la derrota en aprendizaje.',
                        'Mediación y diálogo con las familias, sin perder la calma; escucha y motiva al grupo con sentido pedagógico tras la derrota.', true],
                    ['Respondo en el grupo defendiéndome punto por punto.',
                        'Discusión pública con los padres; se deja llevar por el enojo y expone al club.'],
                    ['Me salgo del grupo y no vuelvo a tocar el tema.',
                        'Evade el conflicto con los padres.'],
                    ['En el siguiente entrenamiento les digo a los niños que perdimos por culpa de algunos.',
                        'Señala a menores en público; afecta el ánimo y el clima del grupo; manejo poco educativo.'],
                ]),
            ],

            self::MINI_SIT => [
                self::s('Primer día de clases. Una niña de 6 años llora y no quiere entrar a la cancha; su mamá está en la puerta. ¿Qué haces?', [
                    ['Me agacho a su altura, le presento a dos compañeros y le propongo un juego corto cerca de su mamá; la invito a entrar cuando esté lista.',
                        'Pedagogía con niños: escucha con empatía, adapta la entrada al juego y respeta el ritmo del aprendizaje.', true],
                    ['Le digo a la mamá que la deje y se vaya, que ya se le pasará.',
                        'Desconoce la emoción de la niña; trato frío con los padres.'],
                    ['La entro a la fuerza de la mano para que no se acostumbre.',
                        'Forzar a una niña que llora: trato brusco que genera rechazo al deporte.'],
                    ['La dejo llorando en la tribuna hasta que termine la clase.',
                        'Abandona a la niña sin atención; pasividad.'],
                ]),
                self::s('Dos niños de 8 años se pelean por un balón y uno empuja al otro, que se golpea la rodilla. ¿Qué haces?', [
                    ['Reviso primero al que se golpeó, separo con calma a los dos, hablo con ellos sobre lo que pasó y cómo repararlo, y le cuento a las familias al final.',
                        'Autocontrol y enfoque formativo: atiende la seguridad, media entre los niños y comunica a la familia.', true],
                    ['Castigo al que empujó dejándolo sin jugar el resto de la clase, sin hablar con él.',
                        'Sanción sin conversación; se pierde la oportunidad de corregir la conducta.'],
                    ['Les grito a los dos delante de todos para que no se repita.',
                        'Pierde los estribos frente a los niños; humilla en público.'],
                    ['Sigo con el ejercicio: son cosas de niños.',
                        'Ignora un golpe y una agresión; descuido de la seguridad.'],
                ]),
                self::s('Una mamá quiere quedarse dentro de la cancha corrigiendo a su hijo durante toda la clase. ¿Qué haces?', [
                    ['Le agradezco el interés, le explico con amabilidad que durante la clase el niño aprende mejor solo con el profe y la invito a verla desde la tribuna; al final le cuento sus avances.',
                        'Comunicación clara con la familia: pone límites con empatía y sostiene el espacio de aprendizaje.', true],
                    ['La dejo: ella conoce mejor a su hijo.',
                        'Cede el manejo del grupo; poca claridad de roles.'],
                    ['Le pido que se vaya de la sede.',
                        'Trato cortante con los padres; escala el conflicto.'],
                    ['Hago como si no estuviera y sigo la clase.',
                        'Evade una situación que afecta al niño y al grupo.'],
                ]),
                self::s('Durante la clase, un niño de 7 años pide que lo acompañes al baño. Estás solo con el grupo. ¿Qué haces?', [
                    ['Aplico el protocolo del club: pido a otro adulto del club o al acudiente que lo acompañe hasta la puerta, o espero en la puerta visible sin entrar, y el grupo sigue a la vista.',
                        'Protección de menores: aplica el protocolo de dos adultos y la regla de estar siempre visible.', true],
                    ['Entro con él al baño y cierro la puerta para ayudarlo.',
                        'Riesgo crítico: queda a solas con un menor en un espacio cerrado; vulnera las normas de protección.'],
                    ['Le digo que se aguante hasta el final de la clase.',
                        'Desatiende una necesidad básica del niño.'],
                    ['Lo mando solo y no vuelvo a pensar en eso.',
                        'Pierde de vista a un niño pequeño; descuido de la supervisión.'],
                ]),
                self::s('El papá de un niño de 8 años te pide que lo subas al grupo de Competencia porque "es el mejor de su edad". ¿Qué le respondes?', [
                    ['Le explico con respeto las etapas del club, por qué a esa edad conviene jugar con sus pares y cómo vamos a retarlo en su grupo; lo invito a hablar con la coordinación si quiere.',
                        'Comunicación con la familia y criterio formativo: defiende la progresión por etapas sin cerrar el diálogo.', true],
                    ['Le digo que sí para que no se vaya a otro club.',
                        'Decide por presión y no por el bien del niño; riesgo de sobrecarga precoz.'],
                    ['Le digo que eso es imposible y que no insista.',
                        'Cierra la conversación sin explicar; trato frío con los padres.'],
                    ['Le digo que lo suba él mismo hablando con otro entrenador.',
                        'Evade su responsabilidad y rompe la línea del club.'],
                ]),
                self::s('En un festival de minibaloncesto tu equipo gana 30 a 4 en el segundo periodo. ¿Qué haces?', [
                    ['Roto a todos, pongo retos al equipo (por ejemplo, que todos toquen el balón antes de lanzar) y les enseño a saludar con respeto al rival.',
                        'Enfoque formativo: ajusta el juego para que todos aprendan y enseña respeto al rival.', true],
                    ['Sigo con los mejores para ganar por la mayor diferencia.',
                        'Busca humillar al rival; el marcador por encima de la etapa.'],
                    ['Le pido al equipo que se deje ganar.',
                        'Transmite que no vale la pena competir; poco respeto por el juego.'],
                    ['Me siento y dejo que jueguen como quieran.',
                        'Desconexión del grupo durante el partido.'],
                ]),
                self::s('Un niño con diagnóstico de TDAH interrumpe constantemente y le cuesta esperar su turno. ¿Qué haces?', [
                    ['Hablo con su familia para saber qué le funciona, le doy tareas cortas y un rol activo (por ejemplo, repartir balones) y le doy instrucciones breves y claras.',
                        'Pedagogía individualizada y comunicación con la familia: adapta la tarea sin excluir.', true],
                    ['Lo saco de los ejercicios para que no distraiga al resto.',
                        'Excluye al niño en lugar de adaptar la clase.'],
                    ['Le pido a la familia que no lo traiga hasta que se porte mejor.',
                        'Rechazo a un niño con necesidades particulares.'],
                    ['Lo regaño cada vez que interrumpe, delante del grupo.',
                        'Manejo punitivo y exposición pública del niño.'],
                ]),
                self::s('Tus niños hicieron una gran clase y quieres compartirlo en tus redes personales. ¿Qué haces?', [
                    ['Uso solo los canales del club y fotos de niños cuyas familias autorizaron el uso de imagen; en mis redes personales comparto sin caras ni nombres.',
                        'Protección de menores: respeta el protocolo de uso de imagen y la autorización de cada familia.', true],
                    ['Publico las fotos con nombres y el colegio de cada niño para que se vean orgullosos.',
                        'Falta ética: expone datos e imagen de menores sin autorización.'],
                    ['Les pido a los niños su número para mandarles las fotos directamente.',
                        'Riesgo crítico: busca contacto privado con menores sin pasar por sus padres.'],
                    ['No comparto nada nunca, ni por el club.',
                        'Excesivamente cerrado; pierde una forma válida de mostrar el trabajo.'],
                ]),
            ],

            self::COMP_SIT => [
                self::s('Final de torneo. Al medio tiempo pierden por 15 y el vestuario está hundido. ¿Qué haces?', [
                    ['Dejo dos minutos de silencio para bajar pulsaciones, doy dos ajustes tácticos concretos y un objetivo corto: ganar el tercer cuarto. Cierro con un mensaje que motiva.',
                        'Autocontrol, lectura de juego y liderazgo: ajuste táctico claro y un mensaje que motiva al grupo.', true],
                    ['Les grito que están haciendo el ridículo para despertarlos.',
                        'Se deja llevar por la frustración; humilla al grupo.'],
                    ['Les digo que ya está perdido y que jueguen tranquilos.',
                        'Se rinde antes de tiempo; transmite derrota.'],
                    ['Señalo uno por uno los errores de cada jugador.',
                        'Culpa individual en público; baja el ánimo del equipo.'],
                ]),
                self::s('Un jugador de 17 años llega al partido oliendo a alcohol. Es tu base titular. ¿Qué haces?', [
                    ['No juega. Lo dejo acompañado por un adulto del club, informo a su familia y a la coordinación y después hablamos con él con calma sobre lo que pasó.',
                        'Protección del menor y firmeza con las normas: aplica el protocolo, informa a la familia y actúa con calma.', true],
                    ['Lo pongo igual porque es la final y sin él perdemos.',
                        'Riesgo crítico: expone a un menor bajo efectos del alcohol por el resultado.'],
                    ['Lo mando solo a su casa en ese estado.',
                        'Riesgo crítico: deja sin cuidado a un menor en situación vulnerable.'],
                    ['Lo dejo en el banco y no le cuento a nadie para no crearle problemas.',
                        'Encubre una situación de riesgo y no avisa a los padres.'],
                ]),
                self::s('El entrenador rival te propone "arreglar" el marcador de un partido que no define nada para que a ambos equipos les convenga en la tabla. ¿Qué haces?', [
                    ['Me niego, le digo que jugamos a ganar limpio e informo a la coordinación del club.',
                        'Ética deportiva y firmeza: rechaza el arreglo y lo comunica por el canal del club.', true],
                    ['Acepto: al final es un partido sin importancia.',
                        'Falta ética: acepta manipular un resultado deportivo.'],
                    ['Lo pienso y le digo que depende de cómo vaya el partido.',
                        'Falta ética: deja abierta la manipulación del resultado.'],
                    ['Me niego, pero no le cuento a nadie.',
                        'Rechaza el arreglo pero lo oculta; no protege la competencia.'],
                ]),
                self::s('En un tiempo muerto, tu asistente te contradice delante del equipo. ¿Qué haces?', [
                    ['Mantengo el plan en el tiempo muerto sin discutir en público y al terminar el partido hablamos en privado para acordar cómo aportar sin desautorizarnos.',
                        'Liderazgo con autocontrol: conserva la autoridad sin humillar y resuelve con diálogo en privado.', true],
                    ['Le digo delante de todos que el que manda soy yo.',
                        'Confrontación pública; divide al cuerpo técnico.'],
                    ['Le hago caso para evitar la discusión.',
                        'Cede el mando en un momento crítico.'],
                    ['Lo saco del banco en ese mismo momento.',
                        'Reacción impulsiva y desproporcionada.'],
                ]),
                self::s('Un reclutador de una universidad extranjera te pide el celular y videos de un jugador de 16 años para "hablar directo con él". ¿Qué haces?', [
                    ['Le doy el contacto de la coordinación del club; hablamos primero con la familia y solo compartimos datos y videos con su autorización.',
                        'Protección de menores y comunicación con la familia: canaliza la oportunidad por el protocolo del club.', true],
                    ['Le doy el celular del jugador y le digo que le escriba por privado.',
                        'Riesgo crítico: entrega datos de un menor a un desconocido sin autorización de sus padres.'],
                    ['Organizo una reunión del reclutador con el jugador, los dos solos.',
                        'Riesgo crítico: expone a un menor a un encuentro a solas con un adulto desconocido.'],
                    ['Le digo que no y no le cuento al jugador.',
                        'Cierra una posible oportunidad sin consultar a los padres.'],
                ]),
                self::s('Para ganar un torneo, un directivo te sugiere inscribir a un jugador con una edad falsa para que juegue en una categoría menor. ¿Qué haces?', [
                    ['Me niego, explico que es fraude y que pone en riesgo al jugador y al club, y lo informo a la coordinación.',
                        'Ética deportiva: rechaza el fraude con firmeza y lo comunica por el canal del club.', true],
                    ['Acepto si el jugador aparenta la edad.',
                        'Falta ética: fraude de edad en competencia.'],
                    ['Lo dejo en manos del directivo; yo solo entreno.',
                        'Se lava las manos ante un fraude que lo involucra.'],
                    ['Acepto solo para este torneo.',
                        'Falta ética: justifica el fraude por el resultado.'],
                ]),
                self::s('Tu jugador estrella discute con el árbitro, le pitan técnica y queda con 4 faltas a mitad del tercer cuarto. ¿Qué haces?', [
                    ['Lo siento unos minutos, le hablo con calma para que se enfoque en el juego y lo vuelvo a meter en el momento táctico que más lo necesitemos.',
                        'Autocontrol y lectura de juego: maneja las faltas y la emoción del jugador con un ajuste de rotación.', true],
                    ['Lo dejo en cancha y le digo que siga reclamando para presionar.',
                        'Promueve la protesta; riesgo de expulsión.'],
                    ['Lo saco el resto del partido como castigo.',
                        'Sanción impulsiva que perjudica al equipo.'],
                    ['Le reclamo yo también al árbitro para apoyarlo.',
                        'Se deja llevar por la emoción; escala el conflicto.'],
                ]),
                self::s('Un jugador que casi no ha jugado en la temporada te pide una explicación después del partido. ¿Qué haces?', [
                    ['Lo escucho, le digo con sinceridad qué le falta para ganar minutos y acordamos dos objetivos concretos con seguimiento semanal.',
                        'Comunicación honesta: escucha, da criterios claros y un plan de aprendizaje con seguimiento.', true],
                    ['Le digo que así es la competencia y que no hay nada que hablar.',
                        'Cierra la conversación; el jugador se desconecta.'],
                    ['Le prometo que jugará más, aunque no pienso cambiar la rotación.',
                        'Promesa vacía; pierde credibilidad.'],
                    ['Le digo que si no está contento puede irse a otro equipo.',
                        'Respuesta defensiva que expulsa al jugador.'],
                ]),
            ],

            self::PROTECCION_SIT => [
                self::s('Un jugador de 13 años te agrega en redes y te empieza a escribir de madrugada por mensaje privado. ¿Qué haces?', [
                    ['No sostengo conversaciones privadas con menores: le respondo por el canal del grupo con su acudiente incluido, le recuerdo los horarios y lo informo a la coordinación.',
                        'Protección de menores: pone límites, usa canales con la familia y aplica el protocolo del club.', true],
                    ['Le sigo la conversación: es importante que confíe en mí.',
                        'Riesgo crítico: conversación privada y nocturna con un menor.'],
                    ['Lo bloqueo sin decirle nada.',
                        'Corta el contacto sin orientar al menor ni informar.'],
                    ['Le pido que borre los mensajes para que nadie piense mal.',
                        'Riesgo crítico: pide ocultar el contacto con un menor.'],
                ]),
                self::s('Notas moretones repetidos en una niña de 11 años y, cuando le preguntas, responde evasiva y asustada. ¿Qué haces?', [
                    ['No la interrogo ni la expongo; registro lo que observé con fechas, lo informo de inmediato a la coordinación y se activa la ruta de atención (ICBF, línea 141 o comisaría de familia).',
                        'Protección de menores: aplica el protocolo, deja registro y activa la ruta institucional sin revictimizar.', true],
                    ['Le pregunto a la niña delante del grupo qué le pasó.',
                        'Expone a la niña frente a sus compañeros; puede revictimizarla.'],
                    ['Llamo a su papá para preguntarle si le está pegando.',
                        'Actúa sin criterio: puede poner en mayor riesgo a la niña.'],
                    ['No hago nada: no es asunto del entrenador.',
                        'Riesgo crítico: omite activar la ruta ante señales de maltrato a una menor.'],
                ]),
                self::s('Te enteras de que un colega del club invita a jugadores de 12 años a su casa, sin avisar a las familias. ¿Qué haces?', [
                    ['Lo informo de inmediato a la coordinación del club, aunque sea un compañero; es una conducta de riesgo que el protocolo prohíbe.',
                        'Protección de menores: reporta la conducta de riesgo de otro adulto por el protocolo del club.', true],
                    ['No digo nada para no perjudicar a un compañero.',
                        'Riesgo crítico: encubre la conducta de riesgo de otro adulto con menores.'],
                    ['Hablo solo con él y le digo que tenga cuidado.',
                        'Minimiza la situación y no activa la ruta del club.'],
                    ['Le cuento a los padres del grupo por WhatsApp.',
                        'Expone la situación sin seguir el canal del club.'],
                ]),
                self::s('Terminó el entrenamiento nocturno y nadie ha recogido a un jugador de 12 años. Te pide que lo lleves a su casa. ¿Qué haces?', [
                    ['Espero con él en la sede, en un lugar visible y con otro adulto del club, llamo a su acudiente y solo lo transporto si la familia autoriza y va otro adulto.',
                        'Protección de menores: nunca a solas, contacta al acudiente y sigue el protocolo del club.', true],
                    ['Lo llevo solo en mi carro sin avisar para no perder tiempo.',
                        'Riesgo crítico: queda a solas con un menor y sin autorización de sus padres.'],
                    ['Le digo que se vaya caminando, que ya es grande.',
                        'Riesgo crítico: deja a un menor solo de noche.'],
                    ['Lo dejo esperando solo en la puerta y me voy.',
                        'Abandona al menor sin supervisión.'],
                ]),
                self::s('En un torneo fuera de la ciudad, el hotel tiene pocas habitaciones y te proponen dormir con dos jugadores de 14 años. ¿Qué haces?', [
                    ['No comparto habitación con menores: los jugadores duermen entre ellos, con los adultos del club en habitaciones propias y turnos de supervisión.',
                        'Protección de menores: aplica el protocolo de viaje del club con firmeza.', true],
                    ['Acepto: así los tengo controlados.',
                        'Riesgo crítico: comparte habitación con menores.'],
                    ['Duermo con ellos solo esa noche.',
                        'Riesgo crítico: rompe la norma de no compartir espacios privados con menores.'],
                    ['Dejo que cada jugador decida.',
                        'Delega en menores una decisión de seguridad.'],
                ]),
                self::s('Un jugador te cuenta que otro del equipo le manda mensajes y memes para burlarse de él. ¿Qué haces?', [
                    ['Lo escucho con empatía, le agradezco que hable, guardo registro y lo informo a la coordinación y a las familias para actuar con los dos, sin exponerlo frente al grupo.',
                        'Protección y comunicación: escucha, registra y activa el protocolo contra el acoso con las familias.', true],
                    ['Le digo que no sea delicado, que son bromas.',
                        'Minimiza un posible acoso; el jugador queda solo.'],
                    ['Regaño al otro jugador delante de todos.',
                        'Expone a ambos y puede empeorar el acoso.'],
                    ['Le digo que se defienda como pueda.',
                        'Desatiende su responsabilidad de proteger al grupo.'],
                ]),
                self::s('El equipo llegó tarde al entrenamiento. Un colega sugiere castigarlos con ejercicio "hasta que vomiten". ¿Qué haces?', [
                    ['No lo permito: aplico una consecuencia educativa y proporcional (por ejemplo, reponer el tiempo en una tarea) y hablo con el grupo sobre la puntualidad.',
                        'Enfoque formativo y firmeza: consecuencias proporcionales, sin castigo físico.', true],
                    ['Lo hago: así aprenden.',
                        'Riesgo crítico: castigo físico extremo a menores.'],
                    ['Lo dejo en manos del colega.',
                        'Riesgo crítico: consiente un castigo físico que pone en riesgo a los menores.'],
                    ['No digo nada y sigo como si no hubiera pasado.',
                        'Pasividad: no pone norma ni cuida al grupo.'],
                ]),
                self::s('El papá de un jugador te ofrece dinero "por la gasolina" para que su hijo sea titular. ¿Qué haces?', [
                    ['Lo rechazo con respeto, le explico cómo se deciden los minutos y lo informo a la coordinación.',
                        'Ética deportiva: rechaza el ofrecimiento con firmeza y lo comunica al club.', true],
                    ['Lo acepto: es solo para la gasolina.',
                        'Falta ética: acepta dinero que condiciona las decisiones deportivas.'],
                    ['Lo acepto pero no lo pongo de titular.',
                        'Falta ética: recibe dinero de unos padres.'],
                    ['Lo rechazo pero dejo de convocar al niño.',
                        'Castiga al menor por la conducta del adulto.'],
                ]),
            ],

            self::EQUIPO_SIT => [
                self::s('No estás de acuerdo con un ejercicio que plantea el entrenador principal. ¿Qué haces?', [
                    ['Lo ejecuto como está en la sesión y al final le propongo en privado mi alternativa con razones.',
                        'Trabajo en equipo: respeta la autoridad del principal y comunica su idea con diálogo.', true],
                    ['Lo cambio por mi cuenta con mi grupo.',
                        'Desautoriza al principal; rompe el plan común.'],
                    ['Lo critico delante de los jugadores.',
                        'Divide al cuerpo técnico frente al grupo.'],
                    ['Lo hago pero de mala gana.',
                        'Transmite desgano; baja la calidad de la sesión.'],
                ]),
                self::s('El entrenador principal falta y te toca dirigir la sesión sin plan escrito. ¿Qué haces?', [
                    ['Uso la planificación de la semana y el registro de la sesión anterior para dar continuidad, y al final le informo qué se hizo.',
                        'Planificación y método: da continuidad con el registro y comunica al principal.', true],
                    ['Cancelo la sesión.',
                        'Deja al grupo sin entrenar; poca iniciativa.'],
                    ['Pongo un partido toda la sesión.',
                        'Improvisa sin objetivo.'],
                    ['Hago lo que yo quiera sin avisar.',
                        'Rompe la continuidad del trabajo común.'],
                ]),
                self::s('El preparador físico y el entrenador discrepan sobre la carga de un jugador con molestias en la espalda. ¿Qué propones?', [
                    ['Que el jugador tenga valoración de salud, reducir la carga mientras tanto y acordar entre los dos un plan con registro de su evolución.',
                        'Protege la salud y media con método: decisión compartida con registro.', true],
                    ['Que entrene normal: las molestias son parte del deporte.',
                        'Minimiza una molestia en un menor; riesgo de lesión.'],
                    ['Que decida el jugador.',
                        'Delega en el menor una decisión de salud.'],
                    ['Me mantengo al margen.',
                        'No aporta en una decisión del cuerpo técnico.'],
                ]),
                self::s('Llevaste mal un dato de la estadística del partido y el entrenador tomó una decisión con ese dato. ¿Qué haces?', [
                    ['Se lo digo de inmediato, corrijo el registro y propongo un método de doble verificación para los siguientes partidos.',
                        'Honestidad y método: reconoce el error, corrige el registro y mejora el protocolo.', true],
                    ['No digo nada; ya pasó.',
                        'Oculta un error que afecta al equipo.'],
                    ['Culpo a la hoja de anotación.',
                        'Evade la responsabilidad.'],
                    ['Le digo después de la temporada.',
                        'Aplaza información que el equipo necesitaba.'],
                ]),
                self::s('Un papá te busca a ti, el asistente, para quejarse del entrenador principal. ¿Qué haces?', [
                    ['Lo escucho con respeto, no hablo mal del principal y le propongo una reunión con él y la coordinación; le cuento al principal la inquietud.',
                        'Lealtad y mediación: escucha a la familia y canaliza el conflicto sin dividir al cuerpo técnico.', true],
                    ['Le doy la razón y le cuento lo que yo haría distinto.',
                        'Desautoriza al principal frente a unos padres.'],
                    ['Le digo que no me cuente nada.',
                        'Cierra el paso a los padres.'],
                    ['Le cuento el chisme al resto de padres.',
                        'Expande el conflicto; poca discreción.'],
                ]),
                self::s('El club implementó una herramienta para registrar asistencia y cargas, y en el cuerpo técnico casi nadie la usa. ¿Qué haces?', [
                    ['La uso desde el primer día, ayudo a los compañeros a aprenderla y propongo revisar los datos una vez por semana.',
                        'Método y trabajo en equipo: adopta el registro y lo convierte en rutina del grupo.', true],
                    ['Espero a que la usen los demás.',
                        'Poca iniciativa ante una mejora del club.'],
                    ['Sigo con mi cuaderno y no la uso.',
                        'Resistencia a la línea común del club.'],
                    ['Me quejo de que es una pérdida de tiempo.',
                        'Actitud negativa que contagia al grupo.'],
                ]),
                self::s('Un compañero del cuerpo técnico llega tarde con frecuencia y los niños esperan solos. ¿Qué haces?', [
                    ['Le hablo en privado con respeto; si sigue pasando, lo informo a la coordinación porque deja a menores sin supervisión.',
                        'Comunicación asertiva y protección de menores: aborda el problema y lo escala por el protocolo.', true],
                    ['Lo cubro siempre sin decir nada.',
                        'Encubre una falta que deja a menores sin supervisión.'],
                    ['Lo critico delante de los jugadores.',
                        'Expone a un compañero frente al grupo.'],
                    ['Dejo de hablarle.',
                        'Evita el conflicto sin resolverlo.'],
                ]),
                self::s('Termina la temporada y el club pide una evaluación de cada jugador. ¿Cómo la haces?', [
                    ['Con los registros de asistencia, las pruebas y la observación de la temporada: fortalezas, aspectos a mejorar y objetivos para la siguiente etapa, en lenguaje claro para la familia.',
                        'Planificación y registro al servicio de la formación: evaluación basada en datos y comunicada a la familia.', true],
                    ['De memoria, la última semana.',
                        'Evaluación sin fundamento.'],
                    ['Solo con la nota de los partidos ganados.',
                        'Reduce el proceso del jugador al resultado.'],
                    ['Copio la misma evaluación para todos.',
                        'Trabajo superficial y poco útil para los padres.'],
                ]),
            ],
        ];
    }

    /** Atajo para escribir una situación. */
    private static function s(string $enunciado, array $opciones): array
    {
        return ['enunciado' => $enunciado, 'opciones' => $opciones];
    }
}
