<?php

namespace Database\Seeders;

use App\Models\CognitivoPregunta;
use App\Models\Cuestionario;
use App\Models\DiscBloque;
use App\Models\DiscPalabra;
use App\Models\SituacionalOpcion;
use App\Models\SituacionalSituacion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Carga los bancos de preguntas oficiales por área (docs/) como cuestionarios.
 * Idempotente: si ya existe un cuestionario con el mismo nombre, se omite.
 *
 * Por área se crean 3 cuestionarios: "<Área> — Cognitiva", "<Área> — DISC",
 * "<Área> — Situacional".
 */
class BancoPreguntasSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->areas() as $area) {
            DB::transaction(function () use ($area) {
                $this->cognitiva($area['area'], $area['cognitiva'] ?? []);
                $this->disc($area['area'], $area['disc'] ?? []);
                $this->situacional($area['area'], $area['situacional'] ?? []);
            });
        }
    }

    private function cognitiva(string $area, array $preguntas): void
    {
        if (empty($preguntas)) return;
        $nombre = "{$area} — Cognitiva";
        if (Cuestionario::where('nombre', $nombre)->exists()) return;

        $c = Cuestionario::create(['nombre' => $nombre, 'tipo' => 'cognitivo', 'activo' => true]);
        foreach ($preguntas as $i => $p) {
            CognitivoPregunta::create([
                'cuestionario_id'    => $c->id,
                'orden'              => $i + 1,
                'enunciado'          => $p['enunciado'],
                'opcion_a'           => $p['a'],
                'opcion_b'           => $p['b'],
                'opcion_c'           => $p['c'],
                'opcion_d'           => $p['d'],
                'respuesta_correcta' => $p['correcta'],
                'categoria'          => $p['categoria'] ?? null,
            ]);
        }
    }

    private function disc(string $area, array $bloques): void
    {
        if (empty($bloques)) return;
        $nombre = "{$area} — DISC";
        if (Cuestionario::where('nombre', $nombre)->exists()) return;

        $c = Cuestionario::create(['nombre' => $nombre, 'tipo' => 'disc', 'activo' => true]);
        foreach ($bloques as $i => $palabras) {
            $bloque = DiscBloque::create(['cuestionario_id' => $c->id, 'orden' => $i + 1]);
            foreach (['D', 'I', 'S', 'C'] as $j => $eje) {
                DiscPalabra::create([
                    'disc_bloque_id' => $bloque->id,
                    'palabra'        => $palabras[$eje],
                    'eje'            => $eje,
                    'orden'          => $j + 1,
                ]);
            }
        }
    }

    private function situacional(string $area, array $situaciones): void
    {
        if (empty($situaciones)) return;
        $nombre = "{$area} — Situacional";
        if (Cuestionario::where('nombre', $nombre)->exists()) return;

        $c = Cuestionario::create(['nombre' => $nombre, 'tipo' => 'situacional', 'activo' => true]);
        foreach ($situaciones as $i => $s) {
            $situacion = SituacionalSituacion::create([
                'cuestionario_id' => $c->id,
                'orden'           => $i + 1,
                'enunciado'       => $s['enunciado'],
            ]);
            foreach ($s['opciones'] as $o) {
                SituacionalOpcion::create([
                    'situacional_situacion_id' => $situacion->id,
                    'letra'                    => $o['letra'],
                    'texto'                    => $o['texto'],
                    'rasgo_personalidad'       => $o['rasgo'],
                ]);
            }
        }
    }

    private function areas(): array
    {
        return [
            // ───────────────────────────── LOGÍSTICA ─────────────────────────────
            [
                'area' => 'Logística',
                'cognitiva' => [
                    [
                        'enunciado' => 'Un estante de almacenamiento en la bodega tiene capacidad para registrar un máximo de 80 cajas de sliders terminados. Si el inventario actual muestra que el estante está ocupado al 75% de su capacidad total, ¿cuántas cajas más de sliders se pueden almacenar en ese estante antes de llenarlo por completo?',
                        'a' => '15 cajas', 'b' => '20 cajas', 'c' => '25 cajas', 'd' => '30 cajas', 'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'Un camión de mensajería nacional debe entregar pedidos de defensas y cúpulas en 3 ciudades de la ruta principal. El tiempo estimado de descarga por ciudad es: Ciudad A (30 minutos), Ciudad B (45 minutos) y Ciudad C (25 minutos). Si el tiempo de conducción total entre las tres ciudades es de 2 horas y 20 minutos, ¿cuánto tiempo total tomará toda la operación logística desde que arranca el camión hasta que termina la última descarga?',
                        'a' => '3 horas y 40 minutos', 'b' => '3 horas y 20 minutos', 'c' => '4 horas exactas', 'd' => '4 horas y 10 minutos', 'correcta' => 'C',
                    ],
                    [
                        'enunciado' => 'Para empacar los herrajes de protección para motos sin que se rayen en el transporte nacional, se utilizan rollos de plástico burbuja. Si un rollo de 50 metros alcanza exactamente para proteger 25 kits de herrajes, ¿cuántos metros de plástico burbuja se necesitan para empacar un pedido grande de 120 kits?',
                        'a' => '180 metros', 'b' => '240 metros', 'c' => '300 metros', 'd' => '200 metros', 'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'El sistema de inventarios (WMS) indica que entraron a bodega 150 protectores de cárter. Sin embargo, en el conteo físico en el muelle de recepción solo se registraron 144 piezas debido a que una caja llegó incompleta desde el área de producción. ¿Cuál es el porcentaje de discrepancia (error de inventario) que se debe reportar inmediatamente?',
                        'a' => '2%', 'b' => '4%', 'c' => '6%', 'd' => '8%', 'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'Una directriz clave del manual de distribución dice: "Todo accesorio de lujo catalogado como \'frágil\' (como las cúpulas de acrílico) debe ser almacenado en los niveles inferiores de los estantes y paletizado de forma independiente". ¿Cuál es el objetivo principal de esta regla técnica?',
                        'a' => 'Hacer que las cúpulas se despachen más rápido porque están a la mano.',
                        'b' => 'Evitar accidentes, caídas de altura y daños por aplastamiento debido al peso de otros accesorios metálicos.',
                        'c' => 'Ahorrar espacio en la parte alta del estante para meter las defensas de acero.',
                        'd' => 'Ocultar el producto para que no se llene de polvo en la bodega.',
                        'correcta' => 'B',
                    ],
                ],
                'disc' => [
                    ['D' => 'Rápido, priorizo despachar los pedidos urgentes antes de que llegue la transportadora', 'I' => 'Amigable, mantengo una excelente relación con los conductores de las agencias de envío', 'S' => 'Paciente, sigo una rutina fija de ordenamiento y limpieza en las zonas de picking', 'C' => 'Sistemático, verifico los códigos de barras y guías tres veces antes de sellar'],
                    ['D' => 'Competitivo, busco ser el auxiliar logístico que prepara más pedidos por hora', 'I' => 'Dinámico, disfruto resolver dudas de última hora con los asesores comerciales', 'S' => 'Servicial, ayudo a mis compañeros a cargar mercancía pesada aunque no sea mi pasillo', 'C' => 'Preciso, reporto de inmediato cualquier descuadre de inventario por mínimo que sea'],
                    ['D' => 'Decidido, detengo la salida de un camión si detecto que la carga no está bien amarrada', 'I' => 'Entusiasta, propongo dinámicas para organizar la bodega de forma más visual', 'S' => 'Colaborador, mantengo un ritmo de trabajo constante y sin generar conflictos en el muelle', 'C' => 'Disciplinado, lleno las planillas de entradas y salidas exactamente como pide el manual'],
                    ['D' => 'Directo, exijo al área de producción que entregue a tiempo para no retrasar la ruta', 'I' => 'Sociable, me gusta coordinar los despachos conversando activamente con el equipo', 'S' => 'Tolerante, manejo la presión de los cuellos de botella de fin de mes manteniendo la calma', 'C' => 'Perfeccionista, me incomoda ver una caja mal rotulada o un producto fuera de su ubicación'],
                ],
                'situacional' => [
                    [
                        'enunciado' => 'Estás empacando un pedido de 5 kits de sliders de lujo para un distribuidor nacional importante y el camión de la transportadora ya está encendido afuera presionando para irse. Al tomar la última pieza, notas que el empaque original viene roto y el slider tiene un raspón notable en el aluminio. ¿Qué decisión tomas?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Retengo el despacho de ese slider defectuoso, le pido al conductor que me espere 5 minutos mientras corro a producción por un reemplazo perfecto y registro el cambio en el sistema.', 'rasgo' => 'Perfil de Alta Orientación a la Experiencia del Cliente y Gestión Correcta del Proceso'],
                            ['letra' => 'B', 'texto' => 'Envío el slider tal como está para que el camión no se vaya, pensando que al ser un accesorio de protección contra caídas, el distribuidor o el motero final no le darán importancia a un raspón pequeño.', 'rasgo' => 'Riesgo de Calidad Crítico - Prioriza velocidad de despacho sobre la promesa de lujo de la marca'],
                            ['letra' => 'C', 'texto' => 'Envío el producto dañado, pero le coloco una nota adhesiva adentro pidiéndole disculpas al distribuidor para que cuando le llegue nos avise y le hagamos un descuento en la próxima factura.', 'rasgo' => 'Solución Reactiva e Informal - Afecta la estandarización y la imagen corporativa de la empresa'],
                            ['letra' => 'D', 'texto' => 'Detengo todo el despacho logístico del cliente, cancelo la recogida del camión y dejo el pedido congelado hasta que el lunes el jefe de logística revise qué pasó con ese lote.', 'rasgo' => 'Baja Capacidad de Resolución y Bloqueo Operativo - Afecta el flujo comercial por falta de proactividad'],
                        ],
                    ],
                    [
                        'enunciado' => 'El jefe de producción te entrega un lote de 50 defensas metálicas pesadas recién terminadas, pero la zona asignada para ese producto en la bodega está completamente llena. El área comercial está presionando porque hay que facturarlas la próxima semana. ¿Cómo procedes a organizar el espacio?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Las coloco provisionalmente bloqueando parcialmente el pasillo peatonal de emergencia, argumentando que como se van a despachar rápido la próxima semana, no estorbarán por mucho tiempo.', 'rasgo' => 'Riesgo Operativo Alto - Viola normas de seguridad industrial básica bajo excusa de prisa comercial'],
                            ['letra' => 'B', 'texto' => 'Identifico un espacio libre temporal en el pasillo de productos livianos (como cúpulas), las ubico allí de forma ordenada y actualizo manualmente la ubicación temporal en la bitácora del sistema.', 'rasgo' => 'Solución Proactiva Adaptable - Capacidad de reorganización física con trazabilidad de datos'],
                            ['letra' => 'C', 'texto' => 'Me niego a recibir el lote de mercancía hasta que el pasillo correspondiente se desocupe, obligando a los operarios de producción a dejar las piezas pesadas tiradas en la planta.', 'rasgo' => 'Baja Flexibilidad Laboral - Trabajo en silos que rompe la sinergia entre producción y logística'],
                            ['letra' => 'D', 'texto' => 'Dejo las defensas acumuladas en el muelle de carga (zona de entrada y salida), entorpeciendo el paso de los transportadores durante todo el día mientras espero que mi jefe me dé una orden exacta de dónde ponerlas.', 'rasgo' => 'Comportamiento Pasivo / Dependiente - Incapacidad de autogestión de espacios ante contingencias de inventario'],
                        ],
                    ],
                    [
                        'enunciado' => 'La empresa decide cambiar las planillas de papel tradicionales e implementar lectores de códigos de barras portátiles (Handhelds) conectados en tiempo real para hacer el picking de los accesorios de moto. Dos compañeros de bodega se niegan a usarlos porque dicen que el sistema digital los vuelve más lentos. ¿Cuál es tu reacción?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Sigo usando la planilla de papel tradicional junto con mis compañeros para mantener la armonía del equipo y no generar fricciones en los tiempos del día.', 'rasgo' => 'Resistencia al Cambio por Presión Social - Prefiere la zona de confort sobre la modernización de procesos'],
                            ['letra' => 'B', 'texto' => 'Me capacito a fondo en el uso del lector digital, alcanzo el ritmo óptimo de escaneo y me ofrezco voluntariamente para enseñarle los trucos a mis compañeros reacios.', 'rasgo' => 'Líder de Adopción Tecnológica - Alta proactividad, adaptabilidad y capacidad de precapacitación entre pares'],
                            ['letra' => 'C', 'texto' => 'Uso el lector digital únicamente cuando el supervisor de operaciones está presente en el pasillo, pero vuelvo al papel apenas se retira para poder terminar más rápido mis tareas.', 'rasgo' => 'Adopción Superficial / Simulación de Procesos - Falta de compromiso real con la eficiencia tecnológica de la empresa'],
                            ['letra' => 'D', 'texto' => 'Utilizo la máquina digital y le hago un reporte detallado por correo al diseñador del software mostrando 3 botones que confunden el proceso de despacho de las defensas.', 'rasgo' => 'Pensamiento Crítico y Analítico Aplicado - Capacidad de dar retroalimentación para la mejora del sistema'],
                        ],
                    ],
                ],
            ],

            // ───────────────────────────── PRODUCCIÓN ─────────────────────────────
            [
                'area' => 'Producción',
                'cognitiva' => [
                    [
                        'enunciado' => 'Para fabricar un lote de 100 defensas de acero para una motocicleta, la ficha técnica estipula que se requieren exactamente 200 metros de tubería. Al terminar el turno, el reporte real muestra que se utilizaron 220 metros debido a errores en los cortes y dobleces. ¿Cuál fue el porcentaje exacto de desperdicio (scrap) de material en este lote?',
                        'a' => '5%', 'b' => '10%', 'c' => '20%', 'd' => '15%', 'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'El proceso para fabricar un protector de radiador de acero inoxidable consta de 3 estaciones secuenciales: 1. Corte Láser (2 minutos por pieza), 2. Dobladora Hidráulica (5 minutos por pieza), 3. Pulido y Acabado (3 minutos por pieza). Si necesitamos aumentar la velocidad de entrega de este accesorio, ¿en qué estación se encuentra el "cuello de botella" donde debemos capacitar o mejorar el método?',
                        'a' => 'Estación 1: Corte Láser', 'b' => 'Estación 2: Dobladora Hidráulica', 'c' => 'Estación 3: Pulido y Acabado', 'd' => 'En ninguna, el flujo está perfectamente balanceado', 'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'Una caja de tornillos hexagonales de acero inoxidable especializados para el ensamble de sliders (protectores de caídas) cuesta $60 dólares y contiene 12 paquetes medianos. Si cada paquete mediano contiene exactamente 10 tornillos, ¿cuánto le cuesta a la empresa cada paquete mediano individual?',
                        'a' => '$5.00 dólares', 'b' => '$6.00 dólares', 'c' => '$0.50 centavos', 'd' => '$1.20 dólares', 'correcta' => 'A',
                    ],
                    [
                        'enunciado' => 'Si una máquina soldadora de microalambre (MIG) consume 2 metros de gas protector por cada 30 minutos de operación continua, ¿cuántos metros de gas consumirá la máquina si el operario trabaja en las estructuras de los herrajes durante 3 horas seguidas?',
                        'a' => '6 metros', 'b' => '8 metros', 'c' => '12 metros', 'd' => '18 metros', 'correcta' => 'A',
                    ],
                    [
                        'enunciado' => 'Lee la siguiente afirmación del manual de operaciones de la marca: "Un accesorio de lujo mal pulido antes de pasar a la estación de pintura electrostática generará burbujas de aire y desprendimiento prematuro del recubrimiento cuando el motero use el producto en carretera". ¿Cuál es el significado principal de esta norma?',
                        'a' => 'La pintura electrostática es de mala calidad y necesita cambiarse.',
                        'b' => 'El motero es el responsable del desgaste del accesorio por el uso en carretera.',
                        'c' => 'El acabado final depende estrictamente de la correcta preparación previa de la superficie metálica.',
                        'd' => 'Hay que aplicar más capas de pintura para ocultar los defectos del metal.',
                        'correcta' => 'C',
                    ],
                ],
                'disc' => [
                    ['D' => 'Enfocado en cumplir la meta de piezas diarias', 'I' => 'Alegre, motivador y conversador con el equipo de ensamble', 'S' => 'Paciente con los compañeros y ordenado en mi puesto', 'C' => 'Minucioso con las medidas y apegado a la ficha técnica'],
                    ['D' => 'Competitivo, busco ser el operario con mayor rendimiento de la planta', 'I' => 'Optimista, siempre busco el lado positivo ante un retraso de material', 'S' => 'Colaborador, prefiero trabajar siempre en equipo que solo', 'C' => 'Detallista, reviso el calibrador 2 veces antes de cortar la pieza'],
                    ['D' => 'Decidido, tomo la iniciativa de apagar una máquina si veo un riesgo', 'I' => 'Persuasivo, convenzo al equipo de cambiar el ritmo cuando es necesario', 'S' => 'Leal, sigo las instrucciones de mi supervisor al pie de la letra', 'C' => 'Estructurado, anoto todos los datos del lote en mi bitácora diaria'],
                    ['D' => 'Directo, digo las fallas de frente para que el proceso no se detenga', 'I' => 'Entusiasta, me gusta proponer ideas innovadoras para nuevos accesorios', 'S' => 'Calmado, manejo la presión de los despachos nacionales sin estresarme', 'C' => 'Perfeccionista, me molesta cuando un accesorio no queda simétrico'],
                ],
                'situacional' => [
                    [
                        'enunciado' => 'Te encuentras armando un lote de cúpulas de lujo para el despacho nacional de mañana. De repente, notas que el acrílico de protección está saliendo del termoformado con una ligera opacidad (pantalla borrosa) que no cumple con el estándar estético de lujo de la marca. ¿Qué haces?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Paro el proceso de inmediato, notifico al supervisor de planta para revisar la temperatura del molde y sugiero un plan para recuperar el material opaco.', 'rasgo' => 'Perfil de Alta Orientación a la Calidad y Solución Sistémica'],
                            ['letra' => 'B', 'texto' => 'Separo las cúpulas que se ven más borrosas para rehacerlas luego, pero dejo pasar las que tienen una opacidad leve para no retrasar el camión de distribución.', 'rasgo' => 'Riesgo de Calidad Moderado - Prioriza tiempos sobre la promesa de valor de lujo'],
                            ['letra' => 'C', 'texto' => 'Le aplico un líquido pulidor manual rápido a las piezas opacas para darles brillo superficial temporal y poder cumplir con el despacho del día.', 'rasgo' => 'Acción Correctiva Superficial - Falta de visión técnica a largo plazo'],
                            ['letra' => 'D', 'texto' => 'Despacho el lote completo de cúpulas argumentando que es un accesorio estético y que con el sol y el uso diario en carretera la opacidad no se notará tanto.', 'rasgo' => 'Falta de Compromiso de Marca - Requiere capacitación obligatoria en estándares'],
                        ],
                    ],
                    [
                        'enunciado' => 'Estás soldando los tubos de un lote de herrajes de protección cuando el encargado de Ventas entra a la planta alterado, exigiendo que dejes eso a medias porque necesita que le ensambles urgentemente 10 kits de portaplacas que un cliente nacional va a pasar a recoger ya mismo. ¿Cómo procedes?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Apago mi equipo de soldadura con molestia, dejo las herramientas tiradas y me pongo a armar los portaplacas para que el vendedor deje de gritar.', 'rasgo' => 'Reactivo - Cede a la presión externa sin orden ni cuidado del proceso'],
                            ['letra' => 'B', 'texto' => 'Le explico al vendedor con calma que no puedo romper el flujo de producción sin la autorización de mi supervisor de planta, y le pido que lo escalemos juntos con él.', 'rasgo' => 'Asertivo y Estructurado - Respeto a las líneas de mando y procesos de fábrica'],
                            ['letra' => 'C', 'texto' => 'Dejo mi máquina encendida para ganar tiempo, armo los 10 portaplacas a toda velocidad descuidando algunos tornillos, y vuelvo rápido a mi puesto de soldadura.', 'rasgo' => 'Riesgo Operativo Alto - Pone en peligro la seguridad industrial y la calidad por la prisa'],
                            ['letra' => 'D', 'texto' => 'Le digo firmemente que esa no es mi función, que hable con el jefe de planta y sigo soldando mis estructuras sin prestarle más atención.', 'rasgo' => 'Baja Flexibilidad Laboral - Comunicación cortante que dificulta la sinergia comercial'],
                        ],
                    ],
                    [
                        'enunciado' => 'La gerencia general instala una nueva cortadora CNC automatizada de alta precisión para las platinas de los sliders. Varios operarios antiguos se quejan porque dicen que configurar la computadora es muy difícil y prefieren seguir usando la cortadora manual de siempre. ¿Cuál es tu postura?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Apoyo a mis compañeros veteranos y sigo usando la máquina manual para evitar retrasos en las entregas del día.', 'rasgo' => 'Resistencia al Cambio - Apego a métodos tradicionales por comodidad'],
                            ['letra' => 'B', 'texto' => 'Aprovecho los tiempos muertos de la planta para leer el manual de la CNC, ver tutoriales y practicar la programación hasta dominar la máquina por completo.', 'rasgo' => 'Proactivo y Adaptable - Alta capacidad de autoaprendizaje y actualización tecnológica'],
                            ['letra' => 'C', 'texto' => 'Uso la máquina nueva solo cuando mi jefe me esté mirando fijamente, pero apenas se descuida vuelvo a la máquina tradicional para trabajar más rápido.', 'rasgo' => 'Cumplimiento Superficial - Baja adopción de la cultura de innovación de la empresa'],
                            ['letra' => 'D', 'texto' => 'Pido una reunión con el ingeniero que instaló la máquina para mostrarle una lista de fallas de la pantalla táctil y sugerirle que la interfaz debería ser más sencilla.', 'rasgo' => 'Pensamiento Crítico y Analítico - Capacidad de retroalimentación orientada al software'],
                        ],
                    ],
                    [
                        'enunciado' => 'Es viernes por la tarde, estás cansado y notas que el operario del turno anterior dejó la dobladora de tubos sin limpiar, con residuos de grasa y descalibrada por 2 milímetros. Si te pones a limpiarla y calibrarla perderás una hora de tu turno y saldrás más tarde. ¿Qué haces?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Realizo la limpieza y la calibración exacta de los 2 milímetros antes de meter el primer tubo, asegurando que las defensas salgan perfectas sin importar la hora de salida.', 'rasgo' => 'Alta Responsabilidad y Conciencia del Rol Profesional'],
                            ['letra' => 'B', 'texto' => 'Saco la producción del día usando la máquina tal como está, asumiendo que esos 2 milímetros de descalibración apenas se van a notar cuando la defensa se monte en la moto.', 'rasgo' => 'Baja Orientación al Detalle - Tolerancia al error acumulativo en la línea'],
                            ['letra' => 'C', 'texto' => 'Dejo la máquina sin usar, me pongo a hacer otras tareas manuales sencillas y le reporto a mi jefe al final del turno que la máquina ya venía dañada desde temprano.', 'rasgo' => 'Evasión de Problemas - Comportamiento pasivo que detiene la productividad'],
                            ['letra' => 'D', 'texto' => 'Limpio la grasa rápidamente por encima para trabajar limpio, pero no calibro la máquina para no perder tiempo, dejando que el operario del lunes se encargue de eso.', 'rasgo' => 'Individualismo Operativo - Falta de trabajo en equipo y transferencia de problemas'],
                        ],
                    ],
                ],
            ],

            // ───────────────────────────── ADMINISTRATIVO ─────────────────────────────
            [
                'area' => 'Administrativo',
                'cognitiva' => [
                    [
                        'enunciado' => 'Un distribuidor nacional de lujos para motos solicita una cotización urgente de 40 protectores de radiador. Si el precio de lista de cada protector es de $30 dólares y la política de la empresa permite otorgar un descuento máximo del 15% para compras mayoristas, ¿cuál es el valor mínimo total por el que puedes emitir la cotización legalmente sin violar la política?',
                        'a' => '$1,020 dólares', 'b' => '$1,080 dólares', 'c' => '$1,200 dólares', 'd' => '$980 dólares', 'correcta' => 'A',
                    ],
                    [
                        'enunciado' => 'Tienes 4 tareas administrativas pendientes al iniciar el día. Según los criterios de impacto en la operación, ¿en qué orden estricto deberías ejecutarlas para evitar cuellos de botella? (1) Archivar los reportes de producción de la semana pasada. (2) Procesar una orden de compra urgente de tubería de acero (materia prima que se agota hoy en planta). (3) Responder un correo de un motero que pregunta por la garantía de un slider comprado hace un mes. (4) Enviar a facturación los despachos comerciales que salen en el camión del mediodía.',
                        'a' => '1, 2, 4, 3', 'b' => '2, 4, 3, 1', 'c' => '4, 2, 1, 3', 'd' => '2, 1, 4, 3', 'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'El departamento comercial reporta que ingresaron 120 órdenes de pedido de cúpulas de lujo en el mes. Si el área administrativa ha logrado procesar y facturar exitosamente 102 de estas órdenes, ¿cuál es el porcentaje de efectividad en la gestión de pedidos de este mes?',
                        'a' => '80%', 'b' => '85%', 'c' => '90%', 'd' => '75%', 'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'Un proveedor de pintura electrostática ofrece un descuento por volumen: si compras 10 bultos o más, el precio por bulto baja de $50 a $42 dólares. Si la fábrica consume un promedio de 12 bultos al mes, ¿cuánto dinero le ahorra a la empresa la gestión administrativa si compra el inventario mensual bajo esta modalidad de descuento?',
                        'a' => '$80 dólares', 'b' => '$96 dólares', 'c' => '$60 dólares', 'd' => '$504 dólares', 'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'Una regla fundamental del manual de procesos administrativos estipula: "Ninguna orden de fabricación de accesorios personalizados o de edición especial debe ser enviada a la planta de producción sin la confirmación previa del anticipo del 50% reflejada en la cuenta bancaria de la empresa". ¿Cuál es el propósito financiero principal de esta norma?',
                        'a' => 'Hacer que los operarios de planta trabajen más rápido sabiendo que ya se pagó la mitad.',
                        'b' => 'Evitar pérdidas financieras por inventario retenido o accesorios personalizados que el cliente final decida no retirar o cancelar a última hora.',
                        'c' => 'Controlar el horario en el que los asesores comerciales cierran los tratos con los moteros.',
                        'd' => 'Demostrarle a los bancos que la empresa tiene un alto flujo de transacciones diarias.',
                        'correcta' => 'B',
                    ],
                ],
                'disc' => [
                    ['D' => 'Eficiente, priorizo resolver los trámites que destraban las ventas o la producción', 'I' => 'Comunicativo, disfruto coordinar actividades entre el equipo de ventas y los jefes de planta', 'S' => 'Colaborador, atiendo los requerimientos de mis compañeros de oficina con amabilidad y paciencia', 'C' => 'Metódico, organizo y archivo los documentos digitales exactamente bajo la nomenclatura oficial'],
                    ['D' => 'Determinado, presiono firmemente a los proveedores para que envíen las facturas correctas a tiempo', 'I' => 'Entusiasta, propongo ideas para digitalizar formatos y hacer las solicitudes más dinámicas', 'S' => 'Estable, prefiero mantener un ritmo de trabajo predecible y un ambiente de oficina sin conflictos', 'C' => 'Detallista, reviso centavo por centavo los totales de las facturas antes de pasarlas a gerencia'],
                    ['D' => 'Resolutivo, tomo decisiones rápidas cuando un cliente corporativo exige una respuesta inmediata', 'I' => 'Persuasivo, logro que los asesores comerciales llenen los formatos completos de pedido sin omitir datos', 'S' => 'Conciliador, escucho calmadamente las quejas de los clientes internos para buscar soluciones', 'C' => 'Riguroso, sigo al pie de la letra las políticas de compras y cotizaciones de la empresa'],
                    ['D' => 'Directo, pongo límites claros cuando otras áreas intentan saltarse los procesos de la oficina', 'I' => 'Sociable, me gusta generar un clima de trabajo alegre y participativo en el área administrativa', 'S' => 'Adaptable, apoyo en tareas de recepción o atención al cliente con total disposición si se requiere', 'C' => 'Perfeccionista, me molesta profundamente encontrar errores de ortografía o datos incompletos en un reporte'],
                ],
                'situacional' => [
                    [
                        'enunciado' => 'Estás ingresando al sistema un pedido masivo de 80 kits de defensas para un distribuidor clave a nivel nacional. De repente, te das cuenta de que el asesor comercial cometió un error en el formato físico de solicitud y escribió el código de las defensas de una moto modelo 2022, pero el cliente maneja el modelo 2026. El asesor ya salió de la oficina a visitar clientes en carretera y el lote entra a producción en 15 minutos. ¿Qué haces?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Retengo la orden de inmediato, llamo directamente al cliente final para verificar el modelo exacto de sus motocicletas, corrijo el código en el sistema y notifico por correo al supervisor de planta y al asesor comercial.', 'rasgo' => 'Perfil de Alta Proactividad, Resolución Autónoma y Protección de la Cadena de Valor'],
                            ['letra' => 'B', 'texto' => 'Proceso la orden tal como está en el papel que firmó el asesor, argumentando que mi función es digitar la información que me entregan y que el error de compatibilidad del accesorio es responsabilidad exclusiva del área comercial.', 'rasgo' => 'Mentalidad de Silo / Cero Flexibilidad Laboral - Pone en riesgo financiero a la empresa por apego rígido a su tarea'],
                            ['letra' => 'C', 'texto' => 'Llamo al supervisor de planta para pedirle que retrase el inicio de todo el turno de producción de defensas hasta que el asesor comercial regrese de viaje por la tarde y aclare la ambigüedad del formato.', 'rasgo' => 'Falta de Criterio Operativo / Bloqueo de Procesos - Detiene la productividad general por incapacidad de resolver un dato'],
                            ['letra' => 'D', 'texto' => 'Modifico el código a mi propio criterio asumiendo que el cliente debe querer el modelo de moto más nuevo (2026), sin consultar con nadie para poder cerrar el trámite rápido y que no se me acumule el trabajo.', 'rasgo' => 'Toma de Riesgos Irresponsable - Alta probabilidad de generar reprocesos graves y pérdida de material de lujo'],
                        ],
                    ],
                    [
                        'enunciado' => 'La gerencia general decide implementar una nueva plataforma ERP en la nube para automatizar la facturación, el inventario y las compras de insumos metálicos de la fábrica. Esto implica dejar de usar las hojas de cálculo compartidas que dominas a la perfección. Dos compañeras administrativas están muy estresadas y dicen que el nuevo software es inentendible. ¿Cómo actúas?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Me solidarizo con la queja de mis compañeras y seguimos gestionando los pedidos en las hojas de cálculo tradicionales en paralelo, registrando los datos en el nuevo sistema solo cuando gerencia lo exija de forma obligatoria.', 'rasgo' => 'Resistencia al Cambio Operativo - Simulación de procesos que frena la transformación digital'],
                            ['letra' => 'B', 'texto' => 'Asisto con atención a las capacitaciones del ERP, practico ingresando datos de prueba fuera del horario laboral y creo una guía corta con capturas de pantalla para ayudar a mis compañeras a entender el sistema más rápido.', 'rasgo' => 'Líder de Adopción e Intraemprendimiento - Alta adaptabilidad, orientación tecnológica y habilidades para la precapacitación interna'],
                            ['letra' => 'C', 'texto' => 'Utilizo el nuevo software de manera básica para cumplir con mi trabajo individual, pero evito involucrarme en el estrés de mis compañeras para no perder el enfoque de mis tareas diarias.', 'rasgo' => 'Cumplimiento Individualista Estándar - Buena adaptabilidad personal pero bajo enfoque de trabajo en equipo'],
                            ['letra' => 'D', 'texto' => 'Envío un informe detallado a la gerencia explicando que el nuevo software es muy complejo para el nivel actual del equipo y sugiero suspender la migración de datos hasta el próximo año.', 'rasgo' => 'Enfoque Crítico de Bloqueo - Tendencia a frenar la innovación institucional ante la aparición de barreras de aprendizaje'],
                        ],
                    ],
                ],
            ],

            // ───────────────────────────── FINANCIERO ─────────────────────────────
            [
                'area' => 'Financiero',
                'cognitiva' => [
                    [
                        'enunciado' => 'La planta de producción calcula que el costo variable total para fabricar un kit de sliders de lujo es de $40 dólares (incluye materia prima, soldadura y pintura). Si la gerencia comercial exige establecer un margen de contribución del 60% sobre el costo variable para fijar el precio de venta al público (PVP), ¿cuál debería ser el precio de venta de ese kit antes de impuestos?',
                        'a' => '$64 dólares', 'b' => '$56 dólares', 'c' => '$72 dólares', 'd' => '$100 dólares', 'correcta' => 'A',
                    ],
                    [
                        'enunciado' => 'Un distribuidor mayorista nacional tiene una deuda vencida con la empresa por valor de $5,000 dólares desde hace 45 días. Para recuperar la liquidez rápido, el área financiera propone un acuerdo: si paga en las próximas 24 horas, se le aplicará un descuento por pronto pago del 4% sobre el saldo pendiente. Si el cliente acepta y paga, ¿cuánto dinero en efectivo ingresa realmente al flujo de caja de la empresa?',
                        'a' => '$4,500 dólares', 'b' => '$4,800 dólares', 'c' => '$4,960 dólares', 'd' => '$4,200 dólares', 'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'Al revisar el flujo de caja (Cash Flow) proyectado para el próximo mes, observas que los ingresos operativos estimados por la venta de accesorios son de $35,000 dólares. Los egresos fijos (nómina de planta, arriendo de bodega, servicios) suman $15,000 dólares y el pago obligatorio a proveedores de acero es de $22,000 dólares. ¿Cuál es el saldo neto proyectado y qué diagnóstico financiero genera para el mes?',
                        'a' => 'Saldo positivo de $2,000 dólares; flujo de caja saludable.',
                        'b' => 'Saldo negativo de -$2,000 dólares; déficit temporal de liquidez que requiere financiación o aplazamiento de pagos.',
                        'c' => 'Saldo negativo de -$5,000 dólares; quiebra inminente del área de producción.',
                        'd' => 'Saldo positivo de $20,000 dólares; alta rentabilidad operativa.',
                        'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'Si el costo total de operar el horno de pintura electrostática durante un mes es de $3,000 dólares (incluye energía y mantenimiento) y en ese periodo se pintaron exactamente 1,500 piezas de accesorios para motos, ¿cuál es el costo fijo unitario de pintura que se le debe indexar a cada accesorio en la matriz de costos?',
                        'a' => '$0.50 centavos por pieza', 'b' => '$2.00 dólares por pieza', 'c' => '$1.50 dólares por pieza', 'd' => '$1.20 dólares por pieza', 'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'El manual de control interno financiero estipula la siguiente directriz: "Las cuentas por cobrar (cartera) de distribuidores a nivel nacional no deben superar, bajo ninguna circunstancia, el 25% de los activos corrientes mensuales de la empresa". ¿Cuál es el objetivo principal de este indicador de gestión?',
                        'a' => 'Garantizar que los asesores comerciales ganen sus comisiones lo más rápido posible.',
                        'b' => 'Mitigar el riesgo de insolvencia y asegurar que la empresa tenga suficiente dinero disponible (liquidez) para pagar sus propias obligaciones diarias sin endeudarse.',
                        'c' => 'Obligar a los clientes corporativos a pagar únicamente en efectivo o transferencias de inmediato.',
                        'd' => 'Reducir el inventario de defensas y sliders acumulado en la bodega de logística.',
                        'correcta' => 'B',
                    ],
                ],
                'disc' => [
                    ['D' => 'Firme, hago cumplir los presupuestos de compras sin ceder a presiones externas', 'I' => 'Negociador, busco plazos flexibles y tasas cómodas hablando directamente con los bancos', 'S' => 'Analítico, evalúo los reportes con calma y mantengo un ritmo de trabajo organizado', 'C' => 'Exacto, verifico que los balances cuadren al centavo antes de enviarlos a auditoría'],
                    ['D' => 'Decidido, suspendo créditos a clientes con mora alta de manera inmediata', 'I' => 'Entusiasta, disfruto explicar los resultados financieros de la empresa a los líderes en reuniones', 'S' => 'Conciliador, busco soluciones pacíficas y refinanciaciones viables con clientes internos y externos', 'C' => 'Riguroso, sigo estrictamente las leyes tributarias y políticas contables del país'],
                    ['D' => 'Orientado a resultados, busco reducir costos operativos para elevar la rentabilidad mensual', 'I' => 'Persuasivo, motivo a los asesores comerciales a agilizar la cobranza mediante estrategias dinámicas', 'S' => 'Paciente, apoyo en el procesamiento manual de facturas y recibos de caja sin estresarme', 'C' => 'Minucioso, detecto errores o fugas de dinero invisibles en las planillas de costos de planta'],
                    ['D' => 'Directo, exijo informes de gastos claros y sin rodeos a los jefes de las demás áreas', 'I' => 'Sociable, me gusta trabajar de la mano con el área comercial para diseñar promociones viables', 'S' => 'Metódico, prefiero la estabilidad de procesos financieros bien definidos a los cambios imprevistos', 'C' => 'Perfeccionista, me genera incomodidad ver inconsistencias o descuadres en las conciliaciones bancarias'],
                ],
                'situacional' => [
                    [
                        'enunciado' => 'Estás realizando la auditoría de costos de fin de mes y descubres un descuadre de $1,200 dólares a favor del área de producción. Al investigar, notas que el jefe de planta registró la compra de unos insumos de soldadura duplicando la factura por un error digital involuntario, pero él te pide que "lo dejes pasar" este mes para no alterar sus métricas de rendimiento frente a la gerencia general. ¿Qué decisión tomas?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Corrijo el error inmediatamente en el sistema contable para reflejar la realidad financiera de la empresa, anulo la factura duplicada y presento el reporte corregido adjuntando una nota técnica explicativa para que el jefe de planta pueda justificar el error digital como un fallo humano de digitación.', 'rasgo' => 'Perfil de Alta Integridad, Transparencia Financiera y Enfoque en la Veracidad Documental'],
                            ['letra' => 'B', 'texto' => 'Acepto la petición del jefe de planta y dejo el descuadre intacto por este mes para evitar roces interdepartamentales, asumiendo que el próximo mes él mismo compensará la diferencia ajustando los gastos reales de las defensas.', 'rasgo' => 'Riesgo de Control Interno Alto - Permite alteraciones contables priorizando relaciones personales sobre la precisión financiera'],
                            ['letra' => 'C', 'texto' => 'Reporto al jefe de planta de manera anónima con la gerencia general por "intento de fraude y falsedad documental", exigiendo una auditoría externa para todo el inventario de accesorios de motos.', 'rasgo' => 'Solución Drástica / Enfoque Punitivo - Escalación radical ante un error procedimental que debió resolverse de manera interna'],
                            ['letra' => 'D', 'texto' => 'Borro el registro contable por completo de la base de datos para que el descuadre desaparezca y nadie se dé cuenta, cerrando el balance mensual rápido para cumplir con la fecha límite de entrega de los libros contables.', 'rasgo' => 'Falta Ética Grave - Eliminación de evidencia contable con alto riesgo de generar sanciones legales e inconsistencias futuras'],
                        ],
                    ],
                    [
                        'enunciado' => 'El director comercial solicita tu autorización urgente para otorgarle un descuento excepcional del 30% a un nuevo distribuidor nacional que promete comprar un volumen masivo de protectores de cárter y cúpulas de lujo. Al revisar la matriz de costos, descubres que ese porcentaje de descuento deja el margen de ganancia de la empresa en 0%, cubriendo únicamente los costos de fabricación. El área comercial te presiona diciendo que si no firmas ya, se perderá la alianza estratégica. ¿Cómo procedes?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Rechazo la solicitud de inmediato basándome estrictamente en las políticas, le digo al director comercial que está prohibido vender al costo y cierro el caso sin ofrecer más alternativas de negociación.', 'rasgo' => 'Rigidez Financiera - Aplica políticas al pie de la letra pero carece de visión de negocio y apoyo al crecimiento comercial'],
                            ['letra' => 'B', 'texto' => 'Firmo la autorización del 30% de descuento bajo presión para asegurar la alianza con el distribuidor nacional, esperando que el gran volumen de ventas compense la falta de ganancias en el mediano plazo.', 'rasgo' => 'Riesgo de Rentabilidad Crítico - Cede ante la presión comercial destruyendo el valor económico y el beneficio de la operación'],
                            ['letra' => 'C', 'texto' => 'Deniego el descuento del 30%, analizo la estructura de costos y construyo una contrapropuesta financiera escalonada: ofrecer un 15% de descuento inicial e ir aumentándolo de forma progresiva a medida que el cliente cumpla metas reales de volumen de compra, garantizando así que la empresa siempre mantenga un margen de utilidad mínimo.', 'rasgo' => 'Socio Estratégico de Negocios - Alta capacidad de análisis financiero adaptativo, protección del margen y visión comercial constructiva'],
                            ['letra' => 'D', 'texto' => 'Envío un correo al gerente general trasladándole la decisión por completo para que él asuma el riesgo de autorizar o negar el descuento, evitando tomar partido en el conflicto entre finanzas y ventas.', 'rasgo' => 'Evasión de Decisiones Críticas / Dilución de Responsabilidad - Dependencia jerárquica ante escenarios de negociación'],
                        ],
                    ],
                ],
            ],

            // ───────────────────────────── COMERCIAL ─────────────────────────────
            [
                'area' => 'Comercial',
                'cognitiva' => [
                    [
                        'enunciado' => 'Un asesor comercial cierra una venta masiva de 50 protectores de radiador con un almacén mayorista por un valor total de $1,500 dólares. Si la política establece que el asesor gana una comisión del 3% sobre las ventas netas si cumple la meta, pero si la supera por más del 20% la comisión sube al 4% sobre el total vendido, ¿cuánto dinero recibirá de comisión por este pedido si el sistema registra que ya superó su meta del mes en un 25%?',
                        'a' => '$45 dólares', 'b' => '$60 dólares', 'c' => '$75 dólares', 'd' => '$50 dólares', 'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'Un cliente quiere comprar unas defensas de motor de alta resistencia. El precio de lista al público es de $120 dólares. La empresa tiene una promoción de fin de semana con el 10% de descuento en accesorios de protección, y si el cliente paga con transferencia bancaria directa se le otorga un 5% de descuento adicional sobre el valor ya rebajado. ¿Cuál es el precio final que debes cobrarle si aplica a ambos beneficios?',
                        'a' => '$102.00 dólares', 'b' => '$102.60 dólares', 'c' => '$108.00 dólares', 'd' => '$105.00 dólares', 'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'Durante el último trimestre, un asesor comercial contactó a 200 almacenes de repuestos de motos a nivel nacional mediante llamadas en frío y visitas. Si logró que 30 de estos almacenes se convirtieran en distribuidores oficiales activos y realizaran su primera compra de portaplacas y sliders, ¿cuál fue exactamente su tasa de conversión comercial?',
                        'a' => '10%', 'b' => '12%', 'c' => '15%', 'd' => '20%', 'correcta' => 'C',
                    ],
                    [
                        'enunciado' => 'Un motero te escribe indignado al canal digital diciendo que el slider de protección de otra marca en internet cuesta la mitad de lo que cuesta el de nuestra empresa. Basándote en el manual de producto enfocado en valor y lujo, ¿cuál es el argumento técnico prioritario que debes usar para defender el precio?',
                        'a' => 'Decirle que los competidores usan materiales defectuosos y robados, y que por eso es tan barato.',
                        'b' => 'Explicarle que nuestro slider está fabricado con aluminio certificado de alta densidad mecanizado en CNC y punteras de polímero de alta absorción que realmente protegen el chasis de la moto en caídas fuertes, justificando la inversión por seguridad y durabilidad.',
                        'c' => 'Ofrecerle un descuento inmediato del 40% para igualar el precio de la competencia y no perder la venta digital.',
                        'd' => 'Responderle amablemente que si no tiene el dinero para comprar accesorios de lujo, busque opciones más económicas en el mercado masivo.',
                        'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'El manual estratégico de ventas estipula: "Todo asesor comercial que venda un kit de herrajes pesados para maletas debe realizar una oferta cruzada (Cross-selling) de los protectores de cárter o sliders compatibles antes de cerrar la facturación". ¿Cuál es el objetivo comercial principal de esta directriz?',
                        'a' => 'Salir rápido del inventario obsoleto que se acumula en la bodega de logística.',
                        'b' => 'Incrementar el ticket promedio de compra por cliente, maximizando la rentabilidad de la transacción y garantizando que la motocicleta del usuario salga completamente protegida.',
                        'c' => 'Evaluar si el cliente tiene un alto poder adquisitivo para ofrecerle crédito el próximo mes.',
                        'd' => 'Comprobar si el operario de producción está trabajando al ritmo adecuado en la fábrica.',
                        'correcta' => 'B',
                    ],
                ],
                'disc' => [
                    ['D' => 'Competitivo, me esfuerzo al máximo por ser el asesor con mayores ventas del mes', 'I' => 'Carismático, conecto emocionalmente rápido con los moteros y gano su confianza', 'S' => 'Paciente, escucho todas las dudas del cliente sin interrumpirlo ni presionarlo', 'C' => 'Técnico, explico al detalle los materiales, micras de pintura y compatibilidad de modelos'],
                    ['D' => 'Orientado al cierre, empujo la negociación con firmeza para que el cliente firme hoy', 'I' => 'Entusiasta, transmito mucha energía y pasión al hablar de la cultura motera y los lujos', 'S' => 'Servicial, brindo un acompañamiento postventa impecable para resolver cualquier problema', 'C' => 'Preciso, lleno las fichas de pedidos en el sistema sin un solo error en los códigos de moto'],
                    ['D' => 'Decidido, busco prospectos grandes y propongo alianzas comerciales de alto nivel', 'I' => 'Persuasivo, sé cómo manejar las objeciones de precio usando la argumentación de estatus', 'S' => 'Conciliador, resuelvo con calma los reclamos de clientes inconformes o molestos', 'C' => 'Riguroso, respeto estrictamente las listas de precios oficiales y márgenes de descuento'],
                    ['D' => 'Directo, voy al grano con los beneficios económicos que ganará el distribuidor aliado', 'I' => 'Sociable, disfruto asistir a eventos de moteros y ferias de exhibición para hacer redes', 'S' => 'Confiable, prefiero construir relaciones estables a largo plazo que una venta rápida', 'C' => 'Perfeccionista, investigo a fondo las novedades del mercado de motos para no improvisar'],
                ],
                'situacional' => [
                    [
                        'enunciado' => 'Un dueño de un taller y almacén de repuestos muy reconocido a nivel nacional te contacta molesto porque el lote de 20 defensas que le llegó ayer tiene un retraso de 4 días respecto a la fecha prometida, lo que le hizo perder ventas con moteros que tenían citas programadas. Te amenaza con cancelar la alianza comercial y devolver el producto si no le das una solución ya. ¿Qué decisión tomas?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Escucho su molestia con total empatía sin justificar el error, asumo la responsabilidad institucional del retraso y le propongo un acuerdo inmediato: le gestiono un 10% de descuento en su próxima orden como compensación y me comprometo a monitorear personalmente sus despachos con logística mediante alertas prioritarias en el sistema.', 'rasgo' => 'Perfil de Alta Inteligencia Emocional, Contención del Cliente y Fidelización Estratégica'],
                            ['letra' => 'B', 'texto' => 'Le explico detalladamente que la culpa no es del área comercial sino del departamento de logística y transportes que se retrasó en la ruta nacional, deslindándome del problema y sugiriéndole que se comunique directamente con la bodega para poner la queja.', 'rasgo' => 'Mentalidad de Silo / Evasión de Responsabilidad de Marca - Afecta gravemente la experiencia del cliente por falta de propiedad del rol'],
                            ['letra' => 'C', 'texto' => 'Le cancelo el pedido inmediatamente en el sistema, le digo que proceda con la devolución de las defensas y que busque otro proveedor si no comprende las complejidades del tránsito nacional, cerrando la cuenta para evitar clientes conflictivos.', 'rasgo' => 'Baja Tolerancia a la Frustración y Destrucción de Relaciones Comerciales - Alta impulsividad destructiva para el negocio'],
                            ['letra' => 'D', 'texto' => 'Le miento diciéndole que el retraso se debió a un terremoto o cierre de vías de fuerza mayor para salvar la reputación de la empresa, y le prometo que le llegará un regalo sorpresa en su próximo paquete sin registrar nada de esto de forma oficial.', 'rasgo' => 'Falta de Ética y Manejo Informal de Crisis - Uso de falsedades que ponen en riesgo la credibilidad institucional a largo plazo'],
                        ],
                    ],
                    [
                        'enunciado' => 'Estás en tu punto de venta físico y llega un cliente con una motocicleta recién lanzada al mercado nacional (año 2026). El motero quiere instalarle un protector de cárter urgente, pero al revisar el catálogo oficial notas que aún no se ha diseñado un protector específico para esa versión nueva. El cliente está dispuesto a pagar lo que sea si se lo solucionas hoy. ¿Cómo procedes?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Le digo de forma cortante que el producto no existe en el inventario, que vuelva el próximo año cuando ingeniería decida diseñar algo para esa moto y dejo que se vaya a la competencia.', 'rasgo' => 'Baja Iniciativa y Escaso Enfoque en la Oportunidad de Mercado - Cero orientación a la innovación basada en el cliente'],
                            ['letra' => 'B', 'texto' => 'Tomo un protector de cárter de un modelo anterior y trato de instalarlo a la fuerza modificando los herrajes con un martillo en el taller, cobrándole el valor completo sin avisarle al cliente que la pieza quedó alterada o forzada.', 'rasgo' => 'Riesgo Técnico Crítico - Pone en peligro la seguridad del usuario y destruye el estándar de lujo y reputación de la marca por avaricia comercial'],
                            ['letra' => 'C', 'texto' => 'Valido el gran interés del motero, le pido permiso para tomar fotos detalladas y medidas exactas de los puntos de anclaje de su motocicleta, y escalo la información esa misma tarde con el área de Diseño y Producción como una oportunidad de desarrollo prioritario de nuevo producto, agendando los datos del cliente para ser el primero en llamarlo apenas salga la pieza de fábrica.', 'rasgo' => 'Socio de Crecimiento e Innovación - Alta proactividad, mentalidad de desarrollo de producto y visión de captura de nuevas porciones de mercado'],
                            ['letra' => 'D', 'texto' => 'Le vendo el protector del modelo anterior asegurándole con total falsedad que sí le es completamente compatible, acelerando la facturación para ganar la comisión del día y dejando que el cliente descubra el problema de compatibilidad cuando intente montarlo en su casa.', 'rasgo' => 'Falta Ética Grave / Enfoque Transaccional Depredador - Prioriza el beneficio inmediato a costa de estafar al consumidor'],
                        ],
                    ],
                ],
            ],

            // ───────────────────────────── GESTIÓN HUMANA ─────────────────────────────
            [
                'area' => 'Gestión Humana',
                'cognitiva' => [
                    [
                        'enunciado' => 'La fábrica cuenta con 20 operarios en la planta de producción de herrajes. Durante el mes, el registro indica que se perdieron un total de 40 horas de trabajo programadas debido a llegadas tarde injustificadas o ausencias cortas. Si cada operario debe trabajar un total de 160 horas al mes, ¿cuál fue el porcentaje exacto de ausentismo registrado en la planta este mes?',
                        'a' => '1.25%', 'b' => '2.50%', 'c' => '5.00%', 'd' => '1.12%', 'correcta' => 'A',
                    ],
                    [
                        'enunciado' => 'Tienes tres vacantes abiertas al mismo tiempo. Basándote en el impacto directo en los ingresos y la continuidad de la operación nacional, ¿cuál debería ser el orden estricto de prioridad para enfocar tus esfuerzos de reclutamiento? (1) Auxiliar Administrativo para archivo digital. (2) Soldador calificado para la línea principal de defensas de acero (la planta está parada por falta de este perfil). (3) Asesor Comercial para la zona norte del país (los clientes actuales están sin atención en carretera).',
                        'a' => '1, 2, 3', 'b' => '3, 2, 1', 'c' => '2, 3, 1', 'd' => '2, 1, 3', 'correcta' => 'C',
                    ],
                    [
                        'enunciado' => 'Durante el último año, ingresaron 8 trabajadores al área de logística para cubrir la alta demanda de despachos de sliders y cúpulas. Si al finalizar el año el sistema registra que 2 de esos trabajadores renunciaron voluntariamente por insatisfacción con el ambiente laboral, ¿cuánto fue el índice de rotación específico de esa cohorte de ingresos?',
                        'a' => '10%', 'b' => '20%', 'c' => '25%', 'd' => '30%', 'correcta' => 'C',
                    ],
                    [
                        'enunciado' => 'Un operario de la dobladora hidráulica sufre un corte leve en la mano por no usar los guantes de seguridad reglamentarios de la empresa. De acuerdo con los protocolos estándar de Seguridad y Salud en el Trabajo (SST), ¿cuál es la primera acción administrativa y legal que debe ejecutar Gestión Humana?',
                        'a' => 'Despedir al trabajador inmediatamente por violar el reglamento de la fábrica de motos.',
                        'b' => 'Asegurar la atención médica inmediata del trabajador, reportar el accidente de trabajo ante la entidad de riesgos laborales (ARL) dentro de los plazos legales y abrir una investigación interna del incidente.',
                        'c' => 'Comprar guantes de mejor calidad y guardarlos en la oficina administrativa.',
                        'd' => 'Ocultar el reporte para evitar que la empresa reciba una auditoría externa de calidad o mantenimiento.',
                        'correcta' => 'B',
                    ],
                    [
                        'enunciado' => 'Una directriz clave del manual de Gestión Humana estipula: "Todo nuevo colaborador que ingrese a las áreas operativas o comerciales debe aprobar obligatoriamente los módulos de precapacitación técnica interactiva antes de su primer día en el puesto real". ¿Cuál es el beneficio estratégico de esta norma para el ecosistema corporativo?',
                        'a' => 'Evaluar si el trabajador tiene paciencia para pasar horas frente a una computadora.',
                        'b' => 'Reducir la curva de aprendizaje, mitigar el riesgo de accidentes en planta por falta de conocimiento y disminuir las pérdidas materiales en la fabricación de accesorios de lujo.',
                        'c' => 'Evitar pagarle el salario completo al trabajador durante sus primeros días de inducción.',
                        'd' => 'Automatizar el despido de los candidatos que no tengan buenas habilidades de lectura.',
                        'correcta' => 'B',
                    ],
                ],
                'disc' => [
                    ['D' => 'Firme, mantengo la disciplina y hago cumplir los reglamentos internos de la empresa', 'I' => 'Carismático, organizo actividades de bienestar que elevan la motivación de los operarios', 'S' => 'Empático, escucho los problemas personales de los trabajadores con paciencia', 'C' => 'Estructurado, mantengo las carpetas de nómina, contratos y prestaciones al día y sin errores'],
                    ['D' => 'Resolutivo, manejo y destrabo conflictos laborales difíciles de forma directa', 'I' => 'Comunicativo, disfruto realizar los procesos de inducción y hablar ante el público', 'S' => 'Conciliador, busco que las decisiones del área mantengan la paz y la estabilidad laboral', 'C' => 'Riguroso, aplico los procesos de selección basándome estrictamente en métricas y datos técnicos'],
                    ['D' => 'Orientado a metas, diseño planes de capacitación para aumentar la productividad general', 'I' => 'Persuasivo, convenzo a los líderes de área de adoptar nuevas metodologías de evaluación', 'S' => 'Servicial, brindo orientación constante a cualquier colaborador que tenga dudas con sus pagos', 'C' => 'Detallista, audito minuciosamente los perfiles de cargo para que encajen con las normas legales'],
                    ['D' => 'Directo, realizo las entrevistas de descargos o llamados de atención sin rodeos', 'I' => 'Entusiasta, propongo ideas innovadoras para mejorar los canales de comunicación interna', 'S' => 'Calmado, manejo situaciones de alta tensión en la oficina sin perder los estribos', 'C' => 'Perfeccionista, me molesta profundamente que se alteren los formatos de evaluación oficial'],
                ],
                'situacional' => [
                    [
                        'enunciado' => 'El jefe de la planta de producción (un líder antiguo y de carácter muy fuerte) llega a tu oficina exigiendo que despidas de inmediato a un operario de soldadura porque cometió un error técnico que arruinó 3 tubos de defensas de motos. Al revisar la hoja de vida del operario, notas que lleva 2 años en la empresa, tiene una conducta impecable y nunca ha tenido un llamado de atención. ¿Qué decisión tomas?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Procedo con el despido inmediato del operario para respaldar la autoridad del jefe de planta frente a los trabajadores y evitar discusiones con los líderes de la fábrica.', 'rasgo' => 'Baja Autonomía Operativa / Cede ante la Presión Jerárquica - Desprotege el talento humano por comodidad'],
                            ['letra' => 'B', 'texto' => 'Escucho los argumentos del jefe de planta para calmar la tensión, le explico con tacto y basándome en el reglamento que un error técnico aislado no es causal legal de despido inmediato, y propongo aplicar un llamado de atención por escrito acompañado de un plan de precapacitación obligatorio en la plataforma para corregir la falla técnica del operario.', 'rasgo' => 'Perfil de Alta Mediación Estratégica, Criterio Legal y Enfoque en el Desarrollo del Trabajador (Upskilling)'],
                            ['letra' => 'C', 'texto' => 'Le digo al jefe de planta de forma cortante que él no tiene la autoridad para exigir despidos, ignoro su queja y le pido al operario de soldadura que no le preste atención a los gritos de su supervisor.', 'rasgo' => 'Manejo Deficiente del Conflicto - Genera roces destructivos interdepartamentales y rompe las líneas de mando'],
                            ['letra' => 'D', 'texto' => 'Envío el caso directamente al gerente general para que él decida si se despide al operario o se sanciona al jefe de planta, evitando tomar una postura profesional en el asunto.', 'rasgo' => 'Evasión de Responsabilidad de Rol / Dependencia Jerárquica - Incapacidad de resolución autónoma de conflictos internos'],
                        ],
                    ],
                    [
                        'enunciado' => 'Implementas una encuesta digital a través de la plataforma para medir el clima laboral y detectas de forma anónima que el 60% de los auxiliares del área de Logística se sienten desmotivados, reportan altos niveles de estrés por los despachos nacionales de fin de mes y sienten que sus opiniones no son escuchadas por los mandos medios. ¿Cómo procedes con esta información?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Archivo el reporte de la encuesta en un documento confidencial y decido no publicarlo para evitar alarmar a la gerencia general o generar chismes y tensiones adicionales dentro de la bodega.', 'rasgo' => 'Ocultamiento de Información Crítica - Enfoque reactivo que frena el mejoramiento del ecosistema corporativo'],
                            ['letra' => 'B', 'texto' => 'Organizo una cacería de brujas en el pasillo de logística, presionando a los auxiliares para averiguar exactamente quiénes escribieron los comentarios negativos para sancionarlos por mala actitud.', 'rasgo' => 'Perfil Punitivo / Destructor de la Confianza Organizacional - Alto riesgo para el clima laboral de la empresa'],
                            ['letra' => 'C', 'texto' => 'Presento un informe analítico a la gerencia general mostrando las métricas de insatisfacción, y propongo diseñar de inmediato un taller de liderazgo asertivo y manejo del estrés para los supervisores de logística, combinado con mesas de escucha bimensuales para co-crear soluciones de organización física con los mismos auxiliares.', 'rasgo' => 'Socio Estratégico de Desarrollo Organizacional - Capacidad de lectura de datos, proactividad y enfoque humanista del talento'],
                            ['letra' => 'D', 'texto' => 'Escribo un comunicado masivo recordándole al personal de logística que la empresa fabrica accesorios de lujo, que la presión es parte normal del mercado de motos y que quien no resista el ritmo puede pasar su carta de renuncia.', 'rasgo' => 'Falta de Empatía Crítica / Comunicación Autocrática - Eleva exponencialmente el riesgo de rotación y baja productividad'],
                        ],
                    ],
                ],
            ],

            // ───────────────────── CALIDAD Y MANTENIMIENTO ─────────────────────
            [
                'area' => 'Calidad y Mantenimiento',
                'cognitiva' => [
                    [
                        'enunciado' => 'El manual de la dobladora hidráulica de tubos exige que se verifique y aplique grasa lubricante en los pistones cada 40 horas de trabajo continuo. Si la máquina opera en la planta durante 8 horas diarias de lunes a viernes, ¿cada cuántas semanas exactas se debe registrar este mantenimiento preventivo obligatorio?',
                        'a' => 'Cada semana', 'b' => 'Cada 2 semanas', 'c' => 'Cada 3 semanas', 'd' => 'Cada mes', 'correcta' => 'A', 'categoria' => 'Mantenimiento preventivo',
                    ],
                    [
                        'enunciado' => 'Estás revisando un lote de 50 sliders de lujo recién salidos del maquinado CNC. La ficha técnica especifica que el diámetro exterior de la puntera de polímero debe ser de exactamente 50 milímetros, con un margen de error tolerado de más o menos 0.5 milímetros (rango aceptable entre 49.5mm y 50.5mm). Al medir las piezas con el calibrador vernier, encuentras una pieza que mide 50.8 milímetros. ¿Cómo se clasifica esta pieza en el reporte?',
                        'a' => 'Pieza Conforme (Aprobada para ensamble)',
                        'b' => 'Pieza No Conforme / Defecto por exceso de dimensión (Rechazada)',
                        'c' => 'Pieza Conforme con observaciones de limpieza',
                        'd' => 'Pieza en Tolerancia Óptima',
                        'correcta' => 'B', 'categoria' => 'Control de calidad',
                    ],
                    [
                        'enunciado' => 'Si una pistola para aplicación de pintura electrostática empieza a arrojar el polvo de forma intermitente (con saltos o "escupitajos"), ¿cuál es la causa técnica más probable que el operario debe revisar antes de desarmar todo el equipo?',
                        'a' => 'Que el color de la pintura está muy oscuro.',
                        'b' => 'Una obstrucción por humedad en la boquilla o falta de presión de aire regulada en el sistema de alimentación.',
                        'c' => 'Que el horno de curado está apagado.',
                        'd' => 'Que la motocicleta del cliente no es compatible con el accesorio.',
                        'correcta' => 'B', 'categoria' => 'Mantenimiento operativo',
                    ],
                    [
                        'enunciado' => 'Al inspeccionar visualmente los herrajes metálicos después de salir del horno de curado de pintura, notas que la superficie tiene un efecto rugoso no deseado conocido como "piel de naranja". Según el manual de estándares de lujo, ¿por qué ocurre este defecto de calidad?',
                        'a' => 'Porque el tubo de acero inoxidable se dobló de forma incorrecta.',
                        'b' => 'Por una mala preparación de la superficie (grasa residual en el metal) o una aplicación de capa de pintura excesivamente gruesa antes de entrar al calor.',
                        'c' => 'Porque el soldador usó microalambre de un grosor equivocado.',
                        'd' => 'Porque el empaque de plástico burbuja de logística estaba húmedo.',
                        'correcta' => 'B', 'categoria' => 'Calidad estética',
                    ],
                    [
                        'enunciado' => 'Una regla crítica de la planta dice: "Está prohibido limpiar los componentes electrónicos y pantallas táctiles de las máquinas CNC con agua o solventes corrosivos (como thinner)". ¿Cuál es la forma correcta de realizar la limpieza de estos equipos para evitar daños costosos?',
                        'a' => 'Utilizar un trapo húmedo empapado en gasolina para remover la grasa rápido.',
                        'b' => 'Utilizar un paño de microfibra seco o levemente humedecido con alcohol isopropílico, garantizando que el equipo esté completamente apagado.',
                        'c' => 'No limpiarlos nunca para evitar alterar la configuración de los herrajes.',
                        'd' => 'Raspar las pantallas con una espátula metálica para quitar las salpicaduras de soldadura.',
                        'correcta' => 'B', 'categoria' => 'Seguridad y cuidado de activos',
                    ],
                ],
                'disc' => [
                    ['D' => 'Exigente, detengo el proceso si veo que algo daña las máquinas o el producto', 'I' => 'Abierto, me gusta dar ideas al equipo para que los acabados se vean más llamativos', 'S' => 'Cuidadoso, realizo las rutinas de limpieza de mi puesto al terminar cada turno', 'C' => 'Técnico, sigo los manuales de calibración y tolerancias al pie de la letra'],
                    ['D' => 'Resolutivo, arreglo de inmediato fallas menores mecánicas para no perder tiempo', 'I' => 'Dinámico, aviso alegremente a mis compañeros cuando detecto un error que a todos nos pasa', 'S' => 'Paciente, prefiero revisar la pieza dos veces despacio antes que dañarla por correr', 'C' => 'Perfeccionista, me molesta ver una herramienta fuera de su lugar o desordenada'],
                ],
                'situacional' => [
                    [
                        'enunciado' => 'Estás soldando los soportes de las defensas de una moto de alta demanda y la máquina soldadora MIG empieza a emitir un sonido extraño de sobrecalentamiento y a soltar un olor a quemado ligero. Te faltan solo 2 defensas para terminar el lote completo y cumplir con la entrega del día. ¿Qué haces?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Apago la soldadora de inmediato, reporto el sobrecalentamiento al encargado de mantenimiento para revisar los ventiladores internos y espero la autorización técnica antes de volver a encenderla, asumiendo el retraso de las 2 piezas.', 'rasgo' => 'Perfil de Alta Responsabilidad y Cuidado de Activos - Evita daños catastróficos en la maquinaria'],
                            ['letra' => 'B', 'texto' => 'Sigo soldando las 2 piezas que faltan a toda velocidad antes de que la máquina falle por completo, argumentando que lo más importante es cumplir con la meta de producción y que la máquina aguantará un par de minutos más.', 'rasgo' => 'Riesgo Operativo Crítico - Prioriza el volumen de corto plazo poniendo en peligro de daño total un activo costoso de la empresa'],
                            ['letra' => 'C', 'texto' => 'Bajo la potencia de la máquina al mínimo para que no huela tanto a quemado y termino las piezas aunque la soldadura quede débil y sin la penetración técnica requerida en el acero.', 'rasgo' => 'Riesgo de Calidad Crítico - Entrega un producto estructuralmente defectuoso que pone en peligro la seguridad del motero'],
                            ['letra' => 'D', 'texto' => 'Dejo la máquina encendida, me retiro de mi puesto por miedo a que explote y me voy a la cafetería a esperar que termine el turno sin avisarle a ningún compañero o supervisor.', 'rasgo' => 'Evasión de Crisis / Omisión de Alerta - Falta total de compromiso con el entorno y la seguridad industrial'],
                        ],
                    ],
                    [
                        'enunciado' => 'Al recibir las platinas de acero cortadas en láser por un proveedor externo para armar los protectores de cárter, notas que el lote completo de 100 platinas llegó con rebabas (filos cortantes de metal) en los bordes debido a un mal desgaste del láser del proveedor. El proveedor dice que "así funcionan esos cortes" y que no hay devolución. ¿Cómo procedes?',
                        'opciones' => [
                            ['letra' => 'A', 'texto' => 'Rechazo el lote completo, genero un reporte de no conformidad documentado con fotos de los filos y exijo al área administrativa que suspenda los pagos al proveedor hasta que entregue las piezas pulidas bajo el estándar de lujo acordado.', 'rasgo' => 'Aseguramiento de Calidad Estricto - Defensa de la promesa de marca y manejo de proveedores bajo estándares'],
                            ['letra' => 'B', 'texto' => 'Pongo al equipo de ensamble a limar y pulir manualmente las 100 piezas una por una para eliminar los filos peligrosos, registrando las horas extra utilizadas como un sobrecosto de producción para que gerencia tome medidas.', 'rasgo' => 'Solución Operativa Adaptable - Resuelve la contingencia para no parar la fábrica pero genera trazabilidad del costo'],
                            ['letra' => 'C', 'texto' => 'Ensamblo los protectores de cárter usando las platinas con filo tal como llegaron, asumiendo que como el accesorio va en la parte de abajo de la moto, el cliente final nunca va a tocar esa zona ni notará los bordes cortantes.', 'rasgo' => 'Baja Orientación al Detalle / Riesgo de Producto - Tolera fallas que destruyen el valor de protección y lujo de la marca'],
                            ['letra' => 'D', 'texto' => 'Escondo las cajas de platinas defectuosas al fondo de la bodega de logística para que nadie las use este mes y le digo a mi supervisor que el proveedor nunca entregó el material.', 'rasgo' => 'Falta Ética / Comportamiento Falso - Manipulación de stock para evadir la resolución de un problema de calidad'],
                        ],
                    ],
                ],
            ],
        ];
    }
}
