<?php

namespace App\Services;

use App\Support\Compatibilidad;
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

        // ── Áreas de apoyo del Club (ámbito `club`) ─────────────────────────
        'auxiliar administrativo del club' => [
            'nombre'        => 'Auxiliar administrativo del Club',
            'ambito'        => 'club',
            'resumen'       => 'Apoya la operación administrativa del Club Promesas: recaudo de mensualidades, soportes, archivo, inscripciones y atención a familias en la sede.',
            'competencias'  => [
                'Orden y precisión con dinero, soportes y registros (bajo margen de error)',
                'Hojas de cálculo (sumas, filtros, búsquedas) y herramientas ofimáticas',
                'Atención a familias presencial y por WhatsApp, con calma y claridad',
                'Manejo confidencial de datos de familias y menores (habeas data)',
                'Seguimiento de procedimientos y priorización de tareas simultáneas',
                'Redacción clara de avisos y respuestas',
            ],
            'disc_ideal'    => 'Alta C (orden, precisión) y S (constancia, servicio); I media para el trato; D baja-media.',
            'cognitivo_min' => 55,
            'riesgos'       => 'Descuido con dinero o soportes, saltarse controles por presión, entregar datos de familias o menores, trato frío o defensivo con los acudientes. Una falta ética con el dinero o con menores es excluyente.',
        ],
        'asistente contable y de cartera' => [
            'nombre'        => 'Asistente contable y de cartera',
            'ambito'        => 'club',
            'resumen'       => 'Lleva la cartera de mensualidades, las conciliaciones bancarias, la caja menor y los soportes contables, y apoya a la contadora del Club Promesas (facturación electrónica, pagos a proveedores).',
            'competencias'  => [
                'Conciliación bancaria y control de cartera',
                'Razonamiento numérico (porcentajes, comisiones, recaudo)',
                'Facturación electrónica y soportes según la DIAN',
                'Integridad absoluta con el dinero y los registros',
                'Detección de inconsistencias y reporte oportuno',
                'Cobro respetuoso a las familias',
            ],
            'disc_ideal'    => 'Muy alta C (precisión, normas); S media-alta; D media para cobrar y decidir; I baja-media.',
            'cognitivo_min' => 65,
            'riesgos'       => 'Maquillar cifras para cuadrar, encubrir un desvío de dinero, rudeza al cobrar, cognitivo bajo el umbral (riesgo alto en este cargo). Una falta ética con el dinero es excluyente.',
        ],
        'recepcion y atencion a familias' => [
            'nombre'        => 'Recepción y atención a familias',
            'ambito'        => 'club',
            'resumen'       => 'Primera cara del Club Promesas en la sede y en los canales de mensajería: informa, recibe inscripciones y pagos, canaliza quejas y controla quién entra y quién recoge a los niños.',
            'competencias'  => [
                'Servicio y empatía con familias, incluso molestas',
                'Comunicación clara, cálida y respetuosa',
                'Control de acceso y de salida de menores según el protocolo',
                'Confidencialidad de los datos de familias y menores',
                'Orden en registros y en el manejo de efectivo',
                'Saber cuándo escalar un caso a la coordinación',
            ],
            'disc_ideal'    => 'Alta S e I (servicio, calidez); C media para el orden; D baja-media.',
            'cognitivo_min' => 50,
            'riesgos'       => 'Trato defensivo, entregar información o a un niño a quien no corresponde, comentar datos de familias, desorden con el efectivo. Cualquier conducta de riesgo con menores es excluyente.',
        ],
        'coordinador administrativo del club' => [
            'nombre'        => 'Coordinador administrativo del Club',
            'ambito'        => 'club',
            'resumen'       => 'Dirige el área administrativa del Club Promesas: recaudo, pagos, procesos, personal administrativo, proveedores e informes a la Dirección.',
            'competencias'  => [
                'Liderazgo de un equipo administrativo',
                'Planificación, control de procesos y de indicadores (recaudo, cartera)',
                'Criterio financiero y lectura de cifras',
                'Integridad y control interno',
                'Resolución de conflictos con familias y proveedores',
                'Protección de datos personales (Ley 1581) y de menores',
            ],
            'disc_ideal'    => 'D y C altas (decisión con control); S media; I media para negociar.',
            'cognitivo_min' => 65,
            'riesgos'       => 'Tapar errores o desvíos del equipo, decidir sin datos, autoritarismo, poca rendición de cuentas. Una falta ética con el dinero o con datos de menores es excluyente.',
        ],
        'community manager' => [
            'nombre'        => 'Community manager',
            'ambito'        => 'club',
            'resumen'       => 'Gestiona las redes del Club Promesas y de la Copa Internacional Promesas: contenido diario, comunidad, mensajes y crisis, cuidando siempre la imagen de los menores.',
            'competencias'  => [
                'Creación de contenido (Reels, historias, copys) con el estilo de la marca',
                'Gestión de comunidad y de crisis con serenidad',
                'Protección de la imagen de menores (autorización de los padres)',
                'Lectura de métricas de redes (alcance, interacción, crecimiento)',
                'Redacción y ortografía impecables',
                'Planificación de un calendario de contenidos',
            ],
            'disc_ideal'    => 'Alta I (comunicación, creatividad); S media para sostener la comunidad; C media para el método; D media.',
            'cognitivo_min' => 55,
            'riesgos'       => 'Publicar menores sin permiso de los padres, discutir en público, borrar quejas, usar contenido ajeno sin derechos, improvisar sin métricas. Exponer a un menor es excluyente.',
        ],
        'disenador grafico y audiovisual' => [
            'nombre'        => 'Diseñador gráfico y audiovisual',
            'ambito'        => 'club',
            'resumen'       => 'Diseña piezas, edita videos y cubre eventos del Club Promesas y de la Copa, respetando el manual de marca y los derechos de imagen.',
            'competencias'  => [
                'Diseño gráfico y edición de video para redes',
                'Respeto del manual de marca (logo, colores, tipografías)',
                'Creatividad con recursos limitados',
                'Uso legal de imágenes, música y fuentes (licencias)',
                'Protección de la imagen de menores',
                'Cumplimiento de entregas y trabajo con marketing',
            ],
            'disc_ideal'    => 'I y C altas (creatividad con detalle); S media; D baja-media.',
            'cognitivo_min' => 50,
            'riesgos'       => 'Usar material sin licencia, deformar la marca, publicar o compartir imágenes de menores sin permiso, incumplir entregas. Exponer a un menor es excluyente.',
        ],
        'analista de pauta digital' => [
            'nombre'        => 'Analista de pauta digital',
            'ambito'        => 'club',
            'resumen'       => 'Planea, ejecuta y optimiza la pauta del Club Promesas (Meta Ads, Google) para inscripciones, campamentos y la Copa, midiendo de punta a punta.',
            'competencias'  => [
                'Métricas de pauta: CTR, CPC, CPA, ROAS, conversión del embudo',
                'Segmentación, públicos y píxel de conversión',
                'Análisis de datos y pruebas A/B',
                'Razonamiento numérico y manejo del presupuesto',
                'Veracidad publicitaria (Estatuto del Consumidor) y datos personales',
                'Comunicación de resultados a la Dirección',
            ],
            'disc_ideal'    => 'Alta C (análisis) y D (resultados); I media; S media.',
            'cognitivo_min' => 65,
            'riesgos'       => 'Gastar sin medir, decidir sin datos, inflar cifras, prometer en anuncios lo que no se cumple, usar bases de datos sin autorización.',
        ],
        'coordinador de marketing' => [
            'nombre'        => 'Coordinador de marketing',
            'ambito'        => 'club',
            'resumen'       => 'Lidera la marca, el contenido, la pauta y las alianzas del Club Promesas y de la Copa Internacional Promesas.',
            'competencias'  => [
                'Estrategia de marca y de comunicación',
                'Liderazgo del equipo creativo',
                'Gestión de la pauta por métricas y presupuesto',
                'Manejo de crisis y reputación',
                'Relación con patrocinadores con criterio ético',
                'Protección de la imagen y los datos de menores',
            ],
            'disc_ideal'    => 'I y D altas (convocar y decidir); C media-alta para medir; S media.',
            'cognitivo_min' => 65,
            'riesgos'       => 'Aceptar contenido inadecuado para menores por presión de un patrocinador, decidir sin datos, manejo impulsivo de crisis. Exponer a un menor es excluyente.',
        ],
        'asesor de experiencias' => [
            'nombre'        => 'Asesor de experiencias (ventas)',
            'ambito'        => 'club',
            'resumen'       => 'Vende los programas del Club Promesas (escuela, campamentos, vacaciones recreativas) a las familias: atiende prospectos, cierra inscripciones y hace seguimiento posventa.',
            'competencias'  => [
                'Orientación a la meta y al cierre',
                'Indagación de necesidades y manejo de objeciones',
                'Comunicación clara y honesta del valor (sin prometer de más)',
                'Seguimiento disciplinado en el CRM',
                'Servicio y posventa con las familias',
                'Respeto de los datos personales y de la autorización de contacto',
            ],
            'disc_ideal'    => 'Alta I (influencia) y D (resultados); S media para el servicio; C media para el seguimiento.',
            'cognitivo_min' => 50,
            'riesgos'       => 'Vender con promesas falsas, inflar inscripciones, desprestigiar a la competencia, presionar a las familias, contactar a quien no autorizó. Las faltas éticas son excluyentes.',
        ],
        'ejecutivo de eventos y torneos' => [
            'nombre'        => 'Ejecutivo de eventos y torneos',
            'ambito'        => 'club',
            'resumen'       => 'Vende y atiende la Copa Internacional Promesas y los eventos del Club: clubes y delegaciones, hoteles, patrocinadores y logística el día del evento.',
            'competencias'  => [
                'Venta consultiva a clubes, delegaciones y patrocinadores',
                'Servicio y resolución de imprevistos en el evento',
                'Coordinación con logística, hoteles y el comité del torneo',
                'Negociación con criterio y cuidado del margen',
                'Manejo confidencial de datos de delegaciones y menores',
                'Seguimiento y trazabilidad de compromisos',
            ],
            'disc_ideal'    => 'D e I altas (vender y resolver); S media; C media-alta para la logística.',
            'cognitivo_min' => 55,
            'riesgos'       => 'Prometer lo que el torneo no incluye, dejar solas a las delegaciones ante un problema, compartir datos de deportistas con terceros. Exponer a un menor es excluyente.',
        ],
        'coordinador de experiencias' => [
            'nombre'        => 'Coordinador de experiencias',
            'ambito'        => 'club',
            'resumen'       => 'Dirige el área de experiencias (ventas) del Club Promesas: metas, equipo de asesores, campañas comerciales y servicio posventa.',
            'competencias'  => [
                'Liderazgo y seguimiento de un equipo comercial',
                'Planificación de metas y lectura de indicadores',
                'Ética comercial: vender sin engañar',
                'Diseño de ofertas y campañas',
                'Servicio y retención de familias',
                'Coordinación con marketing y administración',
            ],
            'disc_ideal'    => 'D e I altas; C media para medir; S media.',
            'cognitivo_min' => 60,
            'riesgos'       => 'Tolerar promesas falsas por la meta, presión excesiva al equipo, decidir sin datos. Las faltas éticas son excluyentes.',
        ],
        'desarrollador de software' => [
            'nombre'        => 'Desarrollador de software',
            'ambito'        => 'club',
            'resumen'       => 'Construye y mantiene los sistemas propios del Club Promesas (CRM, portal de familias y deportistas, ERP de la Copa, pagos en línea, automatizaciones) en PHP/Laravel, JavaScript y SQL.',
            'competencias'  => [
                'Programación web (PHP/Laravel, JavaScript) y APIs',
                'Bases de datos SQL (consultas, joins, índices)',
                'Seguridad: inyección SQL, XSS, contraseñas, secretos fuera del código',
                'Git, ramas, revisión de código y pruebas antes de producción',
                'Protección de datos de menores y familias (Ley 1581)',
                'Entender la necesidad del usuario antes de construir',
            ],
            'disc_ideal'    => 'Alta C (rigor, calidad); S media-alta (constancia); D media para decidir; I media para entender al usuario.',
            'cognitivo_min' => 65,
            'riesgos'       => 'Subir a producción sin probar, dejar claves en el repositorio, exponer datos de menores, ocultar errores, construir sin entender la necesidad. Exponer datos de menores es excluyente.',
        ],
        'ingeniero de soporte e infraestructura' => [
            'nombre'        => 'Ingeniero de soporte e infraestructura',
            'ambito'        => 'club',
            'resumen'       => 'Mantiene servidores, dominios, correos, respaldos y equipos del Club Promesas, y da soporte a los usuarios de las sedes.',
            'competencias'  => [
                'Servidores Linux, DNS, certificados SSL y hosting',
                'Respaldos (regla 3-2-1) y recuperación ante fallos',
                'Seguridad: accesos SSH, 2FA, phishing, manejo de credenciales',
                'Soporte a usuarios con paciencia y método',
                'Diagnóstico con logs y métricas',
                'Documentación de procedimientos',
            ],
            'disc_ideal'    => 'Alta C (método) y S (servicio, constancia); D media; I media.',
            'cognitivo_min' => 60,
            'riesgos'       => 'Parches sin diagnóstico, compartir credenciales, ocultar incidentes, trato impaciente con los usuarios, respaldos sin probar.',
        ],
        'practicante de desarrollo de software' => [
            'nombre'        => 'Practicante de desarrollo de software',
            'ambito'        => 'club',
            // No selecciona: el informe mide el nivel y dice qué enseñarle (NivelConocimientoService).
            'proposito'     => 'nivel',
            'resumen'       => 'Estudiante en práctica que entra al equipo de ingeniería del Club Promesas a apoyar el CRM y GRID (la plataforma de gestión de clubes) en PHP, JavaScript y SQL, siempre en ramas, con revisión y en entornos de prueba con datos anonimizados. ESTA EVALUACIÓN NO DECIDE SU INGRESO: mide en qué nivel llega para planear su acompañamiento. Ubica su nivel por tema (inicial, intermedio o avanzado para un practicante), di qué tareas puede tomar desde el primer mes y qué debe aprender primero.',
            'competencias'  => [
                'Fundamentos de programación (PHP, JavaScript) y lectura de código',
                'SQL básico: filtros, agrupaciones y transacciones',
                'Seguridad básica: consultas preparadas y credenciales fuera del código',
                'Git: ramas y pull requests, nunca directo a la rama principal',
                'Protección de datos de menores aunque el entorno sea de pruebas',
                'Pedir ayuda a tiempo y avisar sus errores',
            ],
            'disc_ideal'    => 'C media-alta (cuidado del detalle) y S media-alta (constancia); D e I medias. En un practicante pesa más la actitud de aprendizaje que el perfil.',
            'cognitivo_min' => 45,
            'riesgos'       => 'Tocar producción por su cuenta, usar o difundir credenciales, ocultar sus errores, subir código que no entiende. Exponer datos de menores es excluyente también para un practicante.',
        ],
        'analista de datos' => [
            'nombre'        => 'Analista de datos',
            'ambito'        => 'club',
            'resumen'       => 'Convierte los datos del Club Promesas (asistencia, recaudo, inscripciones, rendimiento, pauta) en indicadores y tableros para decidir, sin exponer datos de menores.',
            'competencias'  => [
                'SQL y hojas de cálculo avanzadas',
                'Estadística básica (promedio, mediana, correlación frente a causalidad)',
                'Visualización y comunicación de hallazgos',
                'Anonimización y protección de datos de menores',
                'Rigor y verificación de la calidad del dato',
                'Entender la pregunta del negocio',
            ],
            'disc_ideal'    => 'Muy alta C (análisis); S media; D media; I media para comunicar.',
            'cognitivo_min' => 65,
            'riesgos'       => 'Confundir correlación con causa, concluir sin verificar, compartir datos personales de menores con terceros.',
        ],
        'lider tecnico de software' => [
            'nombre'        => 'Líder técnico de software',
            'ambito'        => 'club',
            'resumen'       => 'Lidera el equipo de ingeniería del Club Promesas: arquitectura, prioridades, calidad, seguridad y relación con la Dirección.',
            'competencias'  => [
                'Arquitectura y decisiones técnicas con criterio',
                'Liderazgo y desarrollo del equipo',
                'Seguridad y continuidad del servicio',
                'Traducir necesidades de la Dirección en entregas',
                'Gestión de incidentes con transparencia',
                'Protección de datos de menores y familias',
            ],
            'disc_ideal'    => 'D y C altas; I media para negociar con la Dirección; S media.',
            'cognitivo_min' => 70,
            'riesgos'       => 'Ceder ante la presión sin advertir los riesgos, ocultar incidentes, culpar al equipo en público, decidir sin datos.',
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
        'club' => [
            'evaluador'      => 'Eres un psicólogo organizacional con 20 años de experiencia en selección de personal para organizaciones deportivas, educativas y de servicios en Colombia.',
            'organizacion'   => 'Evalúas candidatos para las áreas de apoyo del Club Deportivo Promesas de Antioquia (Medellín): un club formativo de baloncesto con cientos de deportistas —la mayoría MENORES DE EDAD—, campamentos y vacaciones recreativas, y organizador de la Copa Internacional Promesas. Sus áreas de apoyo son Administrativa, Marketing, Experiencias (ventas de programas y eventos) e Ingeniería (sistemas propios: CRM, portal de familias y deportistas, ERP de la Copa, pagos en línea).',
            'principios'     => [
                'El Club trabaja con menores de edad: cualquier conducta de riesgo con menores (exponer sus datos o su imagen sin permiso de los padres, facilitar que un adulto esté a solas con un niño, ocultar una señal de riesgo) lleva a "No se recomienda", sea cual sea el cargo. Nómbrala textualmente.',
                'El Club maneja datos personales de familias y menores (Ley 1581 de 2012, habeas data) y dinero de las familias. La integridad, la confidencialidad y el respeto de los procedimientos son competencias centrales en TODAS las áreas, no un detalle.',
                'Lee las respuestas en clave del área del cargo: en Administrativa pesa el rigor con el dinero y los soportes; en Marketing, la imagen de los menores, la veracidad y las métricas; en Experiencias (ventas), vender sin engañar y el servicio a las familias; en Ingeniería, la seguridad, probar antes de producción y proteger los datos.',
                'En el CV valora la formación y la experiencia afines al cargo, las herramientas que nombra (hojas de cálculo, software contable, Meta Ads, CRM, lenguajes y frameworks) y la experiencia en organizaciones de servicio, educativas o deportivas. No infieras habilidades que no aparezcan.',
                'La prueba de conocimiento mide saberes del área del cargo y razonamiento aplicado. Un puntaje bajo en un tema concreto es una brecha formable; dilo por tema.',
                'Lee los campos del informe en clave del Club: "estilo_trabajo" = organización y ritmo; "manejo_presion" = cierres de mes, picos de inscripciones, crisis en redes o caídas del sistema; "relaciones_interpersonales" = trato con familias, compañeros, entrenadores, aliados y patrocinadores; "liderazgo_y_toma_decisiones" = autonomía y criterio para decidir.',
            ],
            'ejemplos_roles' => 'Auxiliar administrativo, Asistente contable y de cartera, Recepción y atención a familias, Community manager, Diseñador gráfico y audiovisual, Analista de pauta digital, Asesor de experiencias, Ejecutivo de eventos y torneos, Desarrollador de software, Ingeniero de soporte e infraestructura, Analista de datos',
            'destinatario'   => 'la Dirección del Club',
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
        // Áreas de apoyo del Club. Van primero: "Administrativa (Club)" no debe
        // caer en el perfil "administrativo" del cliente anterior.
        'administrativa (club)' => [
            'nombre'        => 'Administrativa (Club)',
            'ambito'        => 'club',
            'resumen'       => 'Cargos administrativos del Club Promesas: recaudo, cartera, soportes, archivo y atención a familias.',
            'competencias'  => [
                'Orden y precisión con dinero y soportes',
                'Herramientas ofimáticas y razonamiento numérico',
                'Atención a familias con calma y claridad',
                'Confidencialidad de los datos de familias y menores',
                'Integridad y respeto de los procedimientos',
            ],
            'disc_ideal'    => 'Alta C y S; I media para el trato; D baja-media.',
            'cognitivo_min' => 55,
            'riesgos'       => 'Descuido con el dinero, saltarse controles, entregar datos de familias o menores. Una falta ética es excluyente.',
        ],
        'marketing' => [
            'nombre'        => 'Marketing (Club)',
            'ambito'        => 'club',
            'resumen'       => 'Cargos de marca, contenido, redes y pauta del Club Promesas y de la Copa Internacional Promesas.',
            'competencias'  => [
                'Contenido y comunicación de marca',
                'Lectura de métricas de redes y de pauta',
                'Protección de la imagen de menores',
                'Creatividad con recursos limitados',
                'Veracidad publicitaria y uso legal de contenido',
            ],
            'disc_ideal'    => 'I alta; C media-alta para medir; D media; S media.',
            'cognitivo_min' => 55,
            'riesgos'       => 'Publicar menores sin permiso, discutir en público, contenido ajeno sin derechos, decidir sin métricas. Exponer a un menor es excluyente.',
        ],
        'experiencias' => [
            'nombre'        => 'Experiencias / ventas (Club)',
            'ambito'        => 'club',
            'resumen'       => 'Cargos de venta y atención de los programas y eventos del Club Promesas: escuela, campamentos, vacaciones y la Copa.',
            'competencias'  => [
                'Orientación a la meta y al cierre',
                'Manejo de objeciones y comunicación honesta del valor',
                'Servicio y posventa con las familias',
                'Seguimiento disciplinado en el CRM',
                'Respeto de los datos personales y del protocolo con menores',
            ],
            'disc_ideal'    => 'I y D altas; S media; C media.',
            'cognitivo_min' => 50,
            'riesgos'       => 'Promesas falsas, inflar cifras, presionar a las familias. Las faltas éticas son excluyentes.',
        ],
        'ingenieria' => [
            'nombre'        => 'Ingeniería (Club)',
            'ambito'        => 'club',
            'resumen'       => 'Cargos de software, infraestructura y datos de los sistemas propios del Club Promesas.',
            'competencias'  => [
                'Programación, bases de datos o infraestructura según el cargo',
                'Seguridad de la información y manejo de credenciales',
                'Pruebas antes de producción y control de versiones',
                'Protección de datos de menores y familias',
                'Diagnóstico con evidencia y comunicación de incidentes',
            ],
            'disc_ideal'    => 'C alta; S media-alta; D media; I media.',
            'cognitivo_min' => 65,
            'riesgos'       => 'Producción sin pruebas, claves expuestas, ocultar incidentes, exponer datos de menores (excluyente).',
        ],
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

    /**
     * Devuelve el perfil de competencias para un cargo/área dados. El mínimo
     * cognitivo puede venir cambiado desde Ajustes (Administración, 25-nov).
     */
    public function resolver(?string $area, ?string $cargo = null): array
    {
        $clave  = $this->claveCargo($cargo);
        $perfil = $clave !== null ? self::$porCargo[$clave] : $this->porAreaOGenerico($area);

        $minimos = Compatibilidad::minimos();
        if ($clave !== null && isset($minimos[$clave])) {
            $perfil['cognitivo_min'] = $minimos[$clave];
        }

        return $perfil;
    }

    /** La clave del perfil propio del cargo, o null si el cargo cae al perfil del área. */
    private function claveCargo(?string $cargo): ?string
    {
        $cargoKey = self::normalizar($cargo);
        if ($cargoKey === '') {
            return null;
        }
        if (isset(self::$porCargo[$cargoKey])) {
            return $cargoKey;
        }

        // Un cargo escrito con más detalle ("Entrenador de baloncesto - Formación
        // Sub-15") empieza por la clave. Al revés no: "Entrenador de baloncesto"
        // a secas no dice la etapa y cae al perfil del área.
        foreach (array_keys(self::$porCargo) as $clave) {
            if (str_starts_with($cargoKey, $clave)) {
                return $clave;
            }
        }

        return null;
    }

    private function porAreaOGenerico(?string $area): array
    {
        $areaKey = self::normalizar($area);
        foreach (self::$porArea as $clave => $perfil) {
            if ($areaKey !== '' && str_contains($areaKey, $clave)) {
                return $perfil;
            }
        }

        return self::$generico;
    }

    /**
     * Los cargos con perfil propio, para la pantalla de Ajustes: clave, nombre,
     * ámbito, el mínimo de fábrica y el que rige hoy.
     *
     * @return list<array{clave:string, nombre:string, ambito:string, defecto:int, actual:int}>
     */
    public function cargosConMinimo(): array
    {
        $minimos = Compatibilidad::minimos();

        return collect(self::$porCargo)->map(fn ($p, $clave) => [
            'clave'   => $clave,
            'nombre'  => $p['nombre'],
            'ambito'  => $p['ambito'] ?? 'empresarial',
            'defecto' => (int) $p['cognitivo_min'],
            'actual'  => $minimos[$clave] ?? (int) $p['cognitivo_min'],
        ])->sortBy([['ambito', 'asc'], ['nombre', 'asc']])->values()->all();
    }

    /**
     * Ámbito del perfil: quién evalúa, para qué organización y reglas extra.
     *
     * @return array{evaluador:string, organizacion:string, principios:string[], ejemplos_roles:string, destinatario:string}
     */
    public function contexto(?string $area, ?string $cargo = null): array
    {
        return self::$ambitos[$this->ambito($area, $cargo)] ?? self::$ambitos['empresarial'];
    }

    public function ambito(?string $area, ?string $cargo = null): string
    {
        return $this->resolver($area, $cargo)['ambito'] ?? 'empresarial';
    }

    public function esDeportivo(?string $area, ?string $cargo = null): bool
    {
        return $this->ambito($area, $cargo) === 'deportivo';
    }

    /** Áreas de apoyo del Club (administrativa, marketing, experiencias, ingeniería). */
    public function esClub(?string $area, ?string $cargo = null): bool
    {
        return $this->ambito($area, $cargo) === 'club';
    }

    /**
     * Perfiles que no seleccionan sino que miden el nivel con que llega alguien
     * (el practicante): el informe trae nivel por tema y qué enseñarle.
     */
    public function midePorNivel(?string $area, ?string $cargo = null): bool
    {
        return ($this->resolver($area, $cargo)['proposito'] ?? null) === 'nivel';
    }

    /**
     * Cargos donde el Club responde por menores: entrenadores y áreas de apoyo.
     * Ahí una falta ética o de riesgo crítico es excluyente.
     */
    public function conMenores(?string $area, ?string $cargo = null): bool
    {
        return in_array($this->ambito($area, $cargo), ['deportivo', 'club'], true);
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
