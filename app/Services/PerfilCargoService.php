<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Perfiles de competencias requeridas por cargo/área (fijos en código).
 *
 * La IA usa estos perfiles para juzgar si las habilidades del candidato
 * son las necesarias para el cargo. La resolución es:
 *   1) coincidencia por cargo específico (texto normalizado, exacto o por prefijo)
 *   2) coincidencia por área
 *   3) perfil genérico de respaldo
 *
 * Para agregar un cargo puntual, añade una entrada en self::$porCargo con la
 * MISMA estructura que los perfiles de área.
 *
 * ÁMBITO. Cada perfil pertenece a un ámbito (self::$ambitos) que le dice a la
 * IA quién evalúa, para qué organización y qué reglas extra aplican. Los cargos
 * DEPORTIVOS del Club Promesas usan `deportivo`: evaluador = psicólogo deportivo
 * y la protección de menores es excluyente. Los perfiles heredados del cliente
 * anterior (planta de accesorios para moto) usan `empresarial`.
 */
class PerfilCargoService
{
    /** Perfiles por cargo específico (clave normalizada: minúsculas, sin acentos, guion simple). */
    private static array $porCargo = [
        'entrenador de baloncesto - minibaloncesto' => [
            'nombre'        => 'Entrenador de Minibaloncesto',
            'ambito'        => 'deportivo',
            'resumen'       => 'Entrenador de la etapa de Minibaloncesto (aprox. 6 a 11 años) del Club Promesas: iniciación, juego y habilidades motrices básicas. En esta etapa el resultado del partido NO es el objetivo.',
            'competencias'  => [
                'Pedagogía con niños: enseñar jugando, instrucciones cortas y demostración',
                'Paciencia y trato cálido; manejo de grupos numerosos e inquietos',
                'Fundamentos del minibaloncesto (bote, pase, lanzamiento, coordinación) y sus progresiones',
                'Protección de menores: trato respetuoso, nunca a solas con un niño, cero castigo físico o humillación',
                'Comunicación con las familias: clara, respetuosa y con límites',
                'Planificación de sesiones por edad, con mucho tiempo real de práctica',
                'Primeros auxilios básicos y prevención de lesiones',
            ],
            'disc_ideal'    => 'Alta S (paciencia, constancia) e I (entusiasmo, cercanía); C media para planificar; D baja-media (firmeza sin dureza).',
            'cognitivo_min' => 50,
            'riesgos'       => 'Priorizar ganar sobre enseñar, gritos o humillaciones, dar minutos solo a los mejores, impaciencia, cualquier conducta de riesgo con menores (excluyente).',
        ],
        'entrenador de baloncesto - formacion' => [
            'nombre'        => 'Entrenador de Formación',
            'ambito'        => 'deportivo',
            'resumen'       => 'Entrenador de la etapa de Formación (aprox. 12 a 15 años, categorías Sub-12 a Sub-15) del Club Promesas: consolidar fundamentos, introducir la táctica colectiva y formar personas "dentro y fuera de la cancha".',
            'competencias'  => [
                'Dominio técnico de los fundamentos y su corrección individual',
                'Enseñanza de táctica básica (1c1, 2c2, 3c3, defensa individual, sistemas simples)',
                'Planificación de la temporada y de la sesión (objetivos, cargas, progresiones)',
                'Liderazgo de grupo y manejo de adolescentes (disciplina con respeto)',
                'Autocontrol emocional en partido (árbitros, rivales, familias y marcador)',
                'Protección de menores y ética deportiva',
                'Comunicación con jugadores, familias y la coordinación',
                'Reglamento FIBA aplicado',
            ],
            'disc_ideal'    => 'S e I altas para formar y motivar; D media para liderar y decidir; C media para planificar y corregir con método.',
            'cognitivo_min' => 55,
            'riesgos'       => 'Descontrol emocional en partido, sobrecarga o especialización precoz, favoritismo, falta de planificación, cualquier conducta de riesgo con menores (excluyente).',
        ],
        'entrenador de baloncesto - competencia' => [
            'nombre'        => 'Entrenador de Competencia',
            'ambito'        => 'deportivo',
            'resumen'       => 'Entrenador de la etapa de Competencia (Sub-17 en adelante) del Club Promesas: rendimiento en torneos, incluida la Copa Internacional Promesas, con preparación táctica y dirección de partido, sin perder el enfoque formativo.',
            'competencias'  => [
                'Conocimiento táctico avanzado (ataque, defensa, ajustes, scouting del rival)',
                'Dirección de partido: tiempos muertos, rotaciones, faltas y decisiones bajo presión',
                'Planificación y periodización de la temporada con el preparador físico',
                'Uso de estadística y video para decidir',
                'Liderazgo de un grupo competitivo (roles, conflictos, disciplina)',
                'Autocontrol emocional propio y manejo emocional del equipo',
                'Protección de menores y ética deportiva (juego limpio, cero dopaje)',
                'Reglamento FIBA a profundidad',
            ],
            'disc_ideal'    => 'D alta (decisión, competitividad) con C media-alta (método, análisis); I media para motivar; S media para sostener el proceso.',
            'cognitivo_min' => 65,
            'riesgos'       => 'Ganar a cualquier costo (atajos éticos, hacer jugar a un lesionado), descontrol emocional, autoritarismo, cualquier conducta de riesgo con menores (excluyente).',
        ],
        'entrenador de baloncesto - convocatoria general' => [
            'nombre'        => 'Entrenador de baloncesto (convocatoria general)',
            'ambito'        => 'deportivo',
            'resumen'       => 'Convocatoria abierta del Club Promesas: todavía no se sabe en qué etapa (Minibaloncesto, Formación o Competencia) ni en qué grupo va a entrenar. Evalúa al candidato para TODAS y di en cuál encaja mejor.',
            'competencias'  => [
                'Conocimiento técnico-táctico del baloncesto y del reglamento FIBA',
                'Pedagogía adaptada a la edad (niños, adolescentes, juveniles)',
                'Planificación de sesiones y de la temporada',
                'Liderazgo de grupo y disciplina con respeto',
                'Autocontrol emocional en competencia',
                'Comunicación con jugadores, familias y el club',
                'Protección de menores y ética deportiva',
            ],
            'disc_ideal'    => 'Depende de la etapa: Minibaloncesto pide S e I altas; Formación, S e I con D media; Competencia, D alta con C media-alta.',
            'cognitivo_min' => 55,
            'riesgos'       => 'Descontrol emocional, priorizar el resultado sobre la formación en etapas de base, desorden, cualquier conducta de riesgo con menores (excluyente).',
        ],
        'asistente tecnico de baloncesto' => [
            'nombre'        => 'Asistente técnico de baloncesto',
            'ambito'        => 'deportivo',
            'resumen'       => 'Apoya al entrenador principal del Club Promesas: dirige grupos dentro de la sesión, lleva estadística y asistencia, corrige fundamentos y reemplaza al entrenador cuando hace falta.',
            'competencias'  => [
                'Fundamentos técnicos y capacidad de corregir',
                'Trabajo en equipo y lealtad con el cuerpo técnico',
                'Organización (asistencia, estadística, material)',
                'Disposición a aprender y a recibir retroalimentación',
                'Trato respetuoso con jugadores y familias',
                'Protección de menores',
            ],
            'disc_ideal'    => 'Alta S (apoyo, confiabilidad) y C (orden); I media; D baja-media.',
            'cognitivo_min' => 50,
            'riesgos'       => 'Desautorizar al entrenador principal, desorden, baja iniciativa, cualquier conducta de riesgo con menores (excluyente).',
        ],
        'preparador fisico' => [
            'nombre'        => 'Preparador físico',
            'ambito'        => 'deportivo',
            'resumen'       => 'Responsable de la preparación física de los deportistas del Club Promesas según su edad y etapa: prevención de lesiones, desarrollo de capacidades y control de cargas.',
            'competencias'  => [
                'Fisiología del ejercicio y desarrollo del deportista a largo plazo',
                'Planificación y control de cargas por edad y etapa',
                'Prevención y readaptación de lesiones, en coordinación con el área de salud',
                'Rigor en mediciones y seguimiento',
                'Comunicación con el entrenador y las familias',
                'Protección de menores y ética (cero dopaje; suplementos solo con criterio profesional)',
            ],
            'disc_ideal'    => 'Alta C (método, precisión); S media-alta; D media; I media.',
            'cognitivo_min' => 60,
            'riesgos'       => 'Cargas de adulto en niños, improvisar sin mediciones, recomendar sustancias o suplementos sin criterio, cualquier conducta de riesgo con menores (excluyente).',
        ],
        'coordinador deportivo de baloncesto' => [
            'nombre'        => 'Coordinador deportivo',
            'ambito'        => 'deportivo',
            'resumen'       => 'Coordina a los entrenadores y las categorías del Club Promesas: metodología común, calendario, evaluación de entrenadores y relación con las familias.',
            'competencias'  => [
                'Liderazgo de un cuerpo técnico',
                'Diseño y seguimiento de una metodología formativa común',
                'Planificación y organización (calendarios, escenarios, torneos)',
                'Resolución de conflictos con familias, entrenadores y jugadores',
                'Protección de menores: detectar, prevenir y activar la ruta de atención',
                'Comunicación institucional',
            ],
            'disc_ideal'    => 'D e I altas para liderar y convocar; C media-alta para ordenar; S media.',
            'cognitivo_min' => 65,
            'riesgos'       => 'Evitar los conflictos que exigen decisión, tapar las faltas de un entrenador, desorden, cualquier conducta de riesgo con menores (excluyente).',
        ],
    ];

    /**
     * Ámbitos: quién evalúa, para quién y con qué reglas extra. Se inyecta en
     * TODOS los prompts de ReporteIAService.
     */
    private static array $ambitos = [
        'deportivo' => [
            'evaluador'      => 'Eres un psicólogo deportivo y formador de entrenadores con 20 años de experiencia en baloncesto formativo y de competencia en Colombia.',
            'organizacion'   => 'Evalúas candidatos para el Club Deportivo Promesas de Antioquia (Medellín), un club formativo de baloncesto con tres etapas —Minibaloncesto, Formación y Competencia— y organizador de la Copa Internacional Promesas. Su lema es "formando promesas dentro y fuera de la cancha": se forma a la persona, no solo al jugador. La mayoría de los deportistas son MENORES DE EDAD.',
            'principios'     => [
                'LA PROTECCIÓN DE MENORES ES EXCLUYENTE. Cualquier señal de riesgo con menores (comunicación privada inapropiada, quedarse a solas con un niño sin necesidad, castigo físico, humillación, encubrir la falta de otro adulto) lleva a "No se recomienda", sin importar el resto de resultados. Nómbrala textualmente.',
                'En las etapas formativas, priorizar ganar sobre enseñar (minutos solo para los mejores, hacer jugar a un lesionado, gritar o humillar) es una alerta seria. Nómbrala.',
                'El autocontrol emocional en partido (con árbitros, rivales, familias y el marcador) es una competencia central del cargo, no un detalle.',
                'En el CV valora: formación en ciencias del deporte, educación física o afines; cursos o licencias de entrenador (FIBA, federación, liga); experiencia con la etapa del cargo; experiencia como jugador (suma, pero NO reemplaza la formación como entrenador); primeros auxilios.',
                'La prueba cognitiva de este proceso mide conocimiento del juego, del reglamento, de metodología y razonamiento aplicado al entrenamiento. Un puntaje bajo señala vacíos de conocimiento que se pueden formar; dilo así.',
                'Lee los campos del informe en clave de cancha: "estilo_trabajo" = cómo planifica y dirige una sesión; "manejo_presion" = cómo se comporta en partido, con el marcador en contra, ante una lesión o un conflicto; "relaciones_interpersonales" = trato con jugadores, familias, cuerpo técnico y árbitros; "liderazgo_y_toma_decisiones" = autoridad sobre el grupo y decisiones de juego.',
            ],
            'ejemplos_roles' => 'Entrenador de Minibaloncesto, Entrenador de Formación, Entrenador de Competencia, Asistente técnico, Preparador físico, Coordinador deportivo, Estadística y scouting',
            'destinatario'   => 'la Dirección Deportiva del Club',
        ],
        'empresarial' => [
            'evaluador'      => 'Eres un psicólogo organizacional senior con 20 años de experiencia evaluando talento humano en empresas manufactureras colombianas.',
            'organizacion'   => 'Trabajas para una empresa fabricante de accesorios y lujos para motocicletas, con operación en producción, logística, administrativo, financiero y comercial.',
            'principios'     => [],
            'ejemplos_roles' => 'Coordinación, Supervisión, Fuerza Comercial, Analista, Inspector de Calidad',
            'destinatario'   => 'el área de Gestión Humana',
        ],
    ];

    /** Perfiles por área. `deportiv` cubre "Deportiva — Baloncesto" y similares. */
    private static array $porArea = [
        'deportiv' => [
            'nombre'        => 'Deportiva (baloncesto)',
            'ambito'        => 'deportivo',
            'resumen'       => 'Cargos del área deportiva del Club Promesas: entrenadores y cuerpo técnico de baloncesto formativo y de competencia.',
            'competencias'  => [
                'Conocimiento técnico-táctico del baloncesto y del reglamento FIBA',
                'Pedagogía y metodología de entrenamiento por edades',
                'Planificación de sesiones y de la temporada',
                'Liderazgo de grupo y comunicación con jugadores y familias',
                'Autocontrol emocional en competencia',
                'Protección de menores y ética deportiva',
            ],
            'disc_ideal'    => 'Perfil equilibrado: S e I para formar y motivar, D para liderar, C para planificar.',
            'cognitivo_min' => 55,
            'riesgos'       => 'Descontrol emocional, priorizar el resultado sobre la formación, desorden, cualquier conducta de riesgo con menores (excluyente).',
        ],
        'logistica' => [
            'nombre'        => 'Logística',
            'resumen'       => 'Cargos de cadena de suministro, bodega, inventarios y despachos en una planta de accesorios para motocicletas.',
            'competencias'  => [
                'Organización y planeación de inventarios y despachos',
                'Atención al detalle y precisión en conteos/registros',
                'Cumplimiento estricto de procesos y normas de seguridad',
                'Gestión de tiempos y cumplimiento de entregas',
                'Capacidad de trabajo bajo presión operativa',
                'Coordinación con producción y proveedores',
                'Capacidad numérica básica (control de stock)',
            ],
            'disc_ideal'    => 'Alta C (cumplimiento y precisión) y S (constancia/confiabilidad); D moderada para resolver imprevistos; I baja-media.',
            'cognitivo_min' => 55,
            'riesgos'       => 'Baja atención al detalle, desorganización, dificultad para seguir procedimientos, descuido en seguridad.',
        ],
        'administrativo' => [
            'nombre'        => 'Administrativo',
            'resumen'       => 'Cargos de apoyo administrativo, gestión documental y soporte a las áreas internas.',
            'competencias'  => [
                'Organización documental y del puesto de trabajo',
                'Atención al detalle y bajo margen de error',
                'Manejo de herramientas ofimáticas',
                'Comunicación escrita clara',
                'Confiabilidad y manejo de información confidencial',
                'Gestión del tiempo y multitarea',
                'Servicio al cliente interno',
            ],
            'disc_ideal'    => 'Alta C y S; I media para el trato; D baja-media.',
            'cognitivo_min' => 60,
            'riesgos'       => 'Errores por descuido, dificultad para seguir instrucciones, desorganización, baja confiabilidad.',
        ],
        'financiero' => [
            'nombre'        => 'Financiero',
            'resumen'       => 'Cargos de contabilidad, tesorería, costos y análisis financiero. Alto rigor numérico.',
            'competencias'  => [
                'Razonamiento numérico y analítico',
                'Precisión, rigor y exactitud en cifras',
                'Conciliaciones y control de cuentas',
                'Pensamiento crítico y detección de inconsistencias',
                'Ética e integridad en el manejo de recursos',
                'Atención al detalle',
                'Manejo de presión en cierres y plazos',
            ],
            'disc_ideal'    => 'Muy alta C (precisión/normas); S media; D media para decisiones; I baja.',
            'cognitivo_min' => 65,
            'riesgos'       => 'Score cognitivo bajo (riesgo alto en este cargo), baja precisión, impulsividad, atajos éticos.',
        ],
        'comercial' => [
            'nombre'        => 'Comercial',
            'resumen'       => 'Cargos de ventas, atención a clientes/distribuidores y desarrollo de negocio.',
            'competencias'  => [
                'Orientación a resultados y al cierre de ventas',
                'Comunicación persuasiva',
                'Relacionamiento e influencia',
                'Resiliencia ante el rechazo y tolerancia a la frustración',
                'Negociación',
                'Iniciativa y autonomía',
                'Orientación al cliente',
            ],
            'disc_ideal'    => 'Alta I (influencia) y D (orientación a resultados); S media-baja; C media.',
            'cognitivo_min' => 50,
            'riesgos'       => 'Baja iniciativa, evasión del conflicto, perfil demasiado pasivo (alta S/C con baja D/I), baja tolerancia a la frustración.',
        ],
    ];

    private static array $generico = [
        'nombre'        => 'General',
        'resumen'       => 'Cargo operativo/administrativo general en planta de accesorios para motocicletas.',
        'competencias'  => [
            'Cumplimiento de procesos y normas de seguridad',
            'Atención al detalle',
            'Trabajo en equipo',
            'Responsabilidad y confiabilidad',
            'Adaptación y disposición al aprendizaje',
        ],
        'disc_ideal'    => 'Perfil equilibrado con buena C y S; D e I según las funciones específicas.',
        'cognitivo_min' => 50,
        'riesgos'       => 'Baja confiabilidad, dificultad para seguir procesos, baja disposición al trabajo en equipo.',
    ];

    /** Devuelve el perfil de competencias para un cargo/área dados. */
    public function resolver(?string $area, ?string $cargo = null): array
    {
        $cargoKey = self::normalizar($cargo);
        if ($cargoKey !== '' && isset(self::$porCargo[$cargoKey])) {
            return self::$porCargo[$cargoKey];
        }

        // Un cargo escrito con más detalle ("Entrenador de baloncesto - Formación
        // Sub-15") empieza por la clave. Al revés no: "Entrenador de baloncesto"
        // a secas no dice la etapa y cae al perfil del área.
        foreach (self::$porCargo as $clave => $perfil) {
            if ($cargoKey !== '' && str_starts_with($cargoKey, $clave)) {
                return $perfil;
            }
        }

        $areaKey = self::normalizar($area);
        foreach (self::$porArea as $clave => $perfil) {
            if ($areaKey !== '' && str_contains($areaKey, $clave)) {
                return $perfil;
            }
        }

        return self::$generico;
    }

    /**
     * Ámbito del perfil: quién evalúa, para qué organización y reglas extra.
     *
     * @return array{evaluador:string, organizacion:string, principios:string[], ejemplos_roles:string, destinatario:string}
     */
    public function contexto(?string $area, ?string $cargo = null): array
    {
        $ambito = $this->resolver($area, $cargo)['ambito'] ?? 'empresarial';

        return self::$ambitos[$ambito] ?? self::$ambitos['empresarial'];
    }

    public function esDeportivo(?string $area, ?string $cargo = null): bool
    {
        return ($this->resolver($area, $cargo)['ambito'] ?? null) === 'deportivo';
    }

    /** Bloque de texto listo para inyectar en el prompt de la IA. */
    public function bloquePrompt(?string $area, ?string $cargo = null): string
    {
        $p = $this->resolver($area, $cargo);
        $competencias = collect($p['competencias'])->map(fn ($c) => "   - {$c}")->join("\n");

        return <<<TXT
PERFIL REQUERIDO DEL CARGO (familia: {$p['nombre']}):
{$p['resumen']}

Competencias/habilidades requeridas para este cargo:
{$competencias}

Perfil DISC ideal para el cargo: {$p['disc_ideal']}
Umbral cognitivo esperado: {$p['cognitivo_min']}/100
Señales de riesgo específicas del cargo: {$p['riesgos']}
TXT;
    }

    private static function normalizar(?string $valor): string
    {
        // Raya y semirraya → guion, y espacios colapsados: "Entrenador de
        // baloncesto — Formación" y "entrenador de baloncesto - formacion" son
        // la misma clave.
        $v = str_replace(['—', '–'], '-', (string) $valor);
        $v = trim(Str::lower(Str::ascii($v)));

        return (string) preg_replace('/\s+/', ' ', $v);
    }
}
