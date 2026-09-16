<?php

namespace Database\Seeders;

use App\Models\Cuestionario;
use App\Models\SituacionalOpcion;
use App\Models\SituacionalSituacion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Prueba General de Descubrimiento de Talento (docs/PRUEBAS GENERALES).
 * Un cuestionario situacional de 7 situaciones; cada opción mapea a un COLOR
 * (competencia) y un ROL sugerido. Cuando un proceso usa este cuestionario, el
 * informe entra en "modo descubrimiento": la IA determina hacia qué áreas/roles
 * proyectar al candidato y de cuáles alejarlo.
 *
 * Idempotente: si ya existe el cuestionario por nombre, no hace nada.
 */
class PruebaGeneralSeeder extends Seeder
{
    public const NOMBRE = 'Prueba General — Descubrimiento de talento';

    public function run(): void
    {
        if (Cuestionario::where('nombre', self::NOMBRE)->exists()) {
            return;
        }

        DB::transaction(function () {
            $c = Cuestionario::create(['nombre' => self::NOMBRE, 'tipo' => 'situacional', 'activo' => true]);

            foreach ($this->situaciones() as $i => $s) {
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
                        'color'                    => $o['color'],
                        'rol_sugerido'             => $o['rol'],
                    ]);
                }
            }
        });
    }

    private function situaciones(): array
    {
        return [
            [
                'enunciado' => 'A mitad de la jornada en la planta, el proveedor de tornillería de alta resistencia o pintura electrostática reporta un retraso y no entregará el material a tiempo. Esto pone en riesgo el cumplimiento de la cuota diaria de producto terminado (sliders, parrillas) para los distribuidores. ¿Qué decisión tomas?',
                'opciones' => [
                    ['letra' => 'A', 'color' => 'Turquesa', 'rol' => 'Supervisor de Planta / Jefe de Turno Operativo', 'texto' => 'Reorganizo la línea de producción de inmediato para concentrar al personal en el ensamble de otros accesorios que sí tienen stock completo, asegurando que el ritmo de la planta y las horas-hombre no caigan a cero.', 'rasgo' => 'Alta orientación a resultados operativos, optimización del tiempo en planta y cumplimiento de metas de manufactura.'],
                    ['letra' => 'B', 'color' => 'Azul', 'rol' => 'Programador de Producción / Analista de Tiempos y Métodos', 'texto' => 'Detengo el lote afectado y analizo el histórico de fallas de la maquinaria de esa línea para aprovechar el tiempo muerto haciendo mantenimiento predictivo o calibración, evitando paradas técnicas futuras.', 'rasgo' => 'Perfil analítico con enfoque en ingeniería de procesos, mantenimiento preventivo y detección lógica de fallas.'],
                    ['letra' => 'C', 'color' => 'Verde', 'rol' => 'Inspector de Calidad en Planta / Auditor de Seguridad Industrial', 'texto' => 'Detengo la operación de la línea afectada, aplico estrictamente el checklist del protocolo de seguridad y calidad, y reporto el incidente a compras en un formato formal, esperando el material correcto.', 'rasgo' => 'Apego estricto a las normas de calidad, procedimientos estándar (SOP) y control riguroso de variables.'],
                    ['letra' => 'D', 'color' => 'Riesgo Crítico', 'rol' => 'Operario básico bajo supervisión estricta', 'texto' => 'Le pido al equipo que pausen y espero mientras busco en talleres cercanos un insumo similar que sirva temporalmente, aunque no cumpla la especificación técnica exacta de la marca.', 'rasgo' => 'Tendencia a saltarse procesos de control de calidad bajo presión, poniendo en riesgo la seguridad del producto final.'],
                ],
            ],
            [
                'enunciado' => 'Un camión que transporta un pedido grande y crítico de accesorios para nuestro principal distribuidor en Bogotá queda varado por un bloqueo imprevisto en la vía. El distribuidor llama molesto exigiendo su mercancía hoy mismo. ¿Cómo manejas la situación?',
                'opciones' => [
                    ['letra' => 'A', 'color' => 'Rojo', 'rol' => 'Coordinador de Despachos Críticos / Gestor de Flota', 'texto' => 'Mantengo la calma, me comunico con empresas de transporte alternas en la zona del bloqueo, negocio un transbordo seguro de la mercancía y coordino la ruta alterna en tiempo real para salvar la entrega.', 'rasgo' => 'Alta resiliencia, toma de decisiones rápidas bajo estrés y resolución inmediata de problemas en terreno.'],
                    ['letra' => 'B', 'color' => 'Turquesa', 'rol' => 'Project Manager de Cadena de Suministro / Supervisor de Operaciones', 'texto' => 'Analizo el impacto en toda la cadena: aviso a Producción para ajustar el empaque de los siguientes lotes, notifico a Contabilidad para retener la factura y coordino con Ventas una disculpa formal y descuento.', 'rasgo' => 'Pensamiento sistémico interdepartamental: conecta logística con finanzas, ventas y producción de forma organizada.'],
                    ['letra' => 'C', 'color' => 'Verde', 'rol' => 'Analista de Inventarios / Controller Logístico', 'texto' => 'Abro el sistema de inventarios, verifico minuciosamente las existencias en el centro de distribución de Medellín para armar un segundo pedido idéntico, aplicando la política de priorización de despachos.', 'rasgo' => 'Orientación al control estricto de inventarios, precisión en stock y apego total a los procesos internos.'],
                    ['letra' => 'D', 'color' => 'Riesgo Crítico', 'rol' => 'Auxiliar de bodega operativo (supervisión directa)', 'texto' => 'Le digo al distribuidor que el bloqueo es fuerza mayor ajena a la empresa, le pido que espere a que habiliten el paso y dejo el caso en espera hasta el día siguiente.', 'rasgo' => 'Postura pasiva ante incidentes, baja orientación al servicio al cliente y falta de proactividad.'],
                ],
            ],
            [
                'enunciado' => 'Un distribuidor mayorista clave planea reducir a la mitad sus pedidos porque una marca competidora (réplicas más baratas y de menor calidad) le ofrece mayor margen por unidad. ¿Cómo manejas la cuenta?',
                'opciones' => [
                    ['letra' => 'A', 'color' => 'Fucsia', 'rol' => 'Ejecutivo de Cuentas Clave (KAM) / Desarrollador de Canales', 'texto' => 'Diseño un plan de incentivos por volumen o una estrategia de co-marketing (activaciones, material POP exclusivo) que le demuestre que la rotación de nuestra marca le genera más ganancias reales a fin de mes.', 'rasgo' => 'Perfil comercial de alto rendimiento, enfocado en rentabilidad, volumen de ventas y retención.'],
                    ['letra' => 'B', 'color' => 'Naranja', 'rol' => 'Director de Servicio al Cliente / Customer Success', 'texto' => 'Visito al distribuidor, escucho sus preocupaciones por los márgenes, evalúo las ventas de sus clientes y busco un acuerdo flexible donde capacitemos a su fuerza de ventas para defender el valor frente a las réplicas.', 'rasgo' => 'Fuerte escucha activa, fidelización de clientes, consultoría comercial y relaciones a largo plazo.'],
                    ['letra' => 'C', 'color' => 'Morado', 'rol' => 'Gestor de Desarrollo de Producto Comercial / Analista de Mercado', 'texto' => 'Convoco un comité con Diseño y Producción para evaluar si es posible lanzar una línea económica complementaria que compita en precio en esa región sin sacrificar el estándar de la marca principal.', 'rasgo' => 'Visión comercial combinada con diseño de producto: traduce crisis de mercado en oportunidades de desarrollo.'],
                    ['letra' => 'D', 'color' => 'Riesgo Crítico', 'rol' => 'Vendedor receptivo en punto de venta físico', 'texto' => 'Le explico que nuestra calidad es muy superior y que si compra a la competencia los moteros se quejarán por fallas, así que simplemente espero a que regrese cuando note la diferencia.', 'rasgo' => 'Postura comercial rígida, falta de iniciativa para negociar o defender la cuenta, reactividad ante la pérdida de mercado.'],
                ],
            ],
            [
                'enunciado' => 'La gerencia pide proyectar el presupuesto de costos y compras del próximo año, pero el mercado tiene alta volatilidad en precios de acero, aluminio, pintura importada y fletes. ¿Cuál es tu punto de partida para estructurar el plan?',
                'opciones' => [
                    ['letra' => 'A', 'color' => 'Azul', 'rol' => 'Analista de Inversiones / Planeador Financiero Estratégico', 'texto' => 'Analizo las tendencias macroeconómicas, evalúo el comportamiento histórico de los precios de los insumos y configuro un modelo financiero con múltiples escenarios de riesgo (optimista, moderado, crítico) para proteger el flujo de caja.', 'rasgo' => 'Alta capacidad analítica, modelación financiera avanzada, previsión de riesgos y planeación estratégica.'],
                    ['letra' => 'B', 'color' => 'Verde', 'rol' => 'Auditor Interno / Controller Financiero / Contador de Costos', 'texto' => 'Solicito los reportes de ejecución al centavo de todas las áreas, audito los gastos hormiga de planta y oficinas, y establezco alertas estrictas para que ninguna área se desvíe del presupuesto asignado.', 'rasgo' => 'Enfoque en control interno, auditoría rigurosa, revisión minuciosa de datos y cumplimiento normativo.'],
                    ['letra' => 'C', 'color' => 'Naranja', 'rol' => 'Business Partner Financiero / Gestor de Presupuestos Colaborativos', 'texto' => 'Organizo mesas de trabajo con los líderes de Producción, Compras y Logística para entender sus necesidades, negociar metas de ahorro conjuntas y alinear el presupuesto con los objetivos de expansión.', 'rasgo' => 'Conecta las finanzas con el factor humano, mediación de intereses de área y liderazgo constructivo.'],
                    ['letra' => 'D', 'color' => 'Riesgo Crítico', 'rol' => 'Auxiliar contable de digitación básica', 'texto' => 'Tomo como base el presupuesto del año anterior, le sumo un porcentaje general por inflación y despacho el informe rápido para cumplir con el tiempo de entrega de la gerencia.', 'rasgo' => 'Ejecuta tareas complejas de forma superficial, bajo análisis de variables externas y resistencia a profundizar datos.'],
                ],
            ],
            [
                'enunciado' => 'La empresa implementará un nuevo sistema automatizado de control de asistencia y tiempos en planta. Esto generó rumores de despidos, resistencia masiva de los operarios y una baja en el ritmo de manufactura. ¿Cómo manejas la crisis?',
                'opciones' => [
                    ['letra' => 'A', 'color' => 'Amarillo', 'rol' => 'Director de Cultura y Clima / Change Manager', 'texto' => 'Identifico a los líderes naturales y supervisores, les explico el beneficio del sistema para optimizar turnos (no para despedir), los empodero para transmitir calma y organizo talleres dinámicos hacia el cambio.', 'rasgo' => 'Capacidad de movilización de equipos, comunicación estratégica, liderazgo transformacional y manejo de cultura.'],
                    ['letra' => 'B', 'color' => 'Naranja', 'rol' => 'Especialista en Relaciones Laborales / HRBP', 'texto' => 'Organizo mesas de diálogo abiertas para escuchar las quejas y temores de los operarios, actúo como puente entre sus necesidades y la gerencia, y negocio acuerdos de implementación gradual.', 'rasgo' => 'Alta inteligencia emocional, resolución pacífica de conflictos, mediación laboral y concertación.'],
                    ['letra' => 'C', 'color' => 'Verde', 'rol' => 'Analista de Nómina y Contratación / Administrador de Personal', 'texto' => 'Diseño un protocolo estricto con el paso a paso del sistema, redacto comunicados oficiales sin ambigüedad y audito que cada jefe aplique las sanciones correspondientes si hay desacato.', 'rasgo' => 'Perfil estructurado, cumplimiento normativo, diseño de políticas internas, legalidad laboral y control de procesos.'],
                    ['letra' => 'D', 'color' => 'Riesgo Crítico', 'rol' => 'Auxiliar de archivo o soporte de datos de personal', 'texto' => 'Publico un comunicado general en la cartelera informando la fecha de inicio del sistema y delego el control de la resistencia y las quejas directamente a los supervisores de turno.', 'rasgo' => 'Postura distante o reactiva ante crisis de clima, delegación inadecuada y baja proactividad en relaciones humanas.'],
                ],
            ],
            [
                'enunciado' => 'En una inspección rutinaria notas que una máquina de soldadura o doblado emite una vibración inusual, pero los sensores del tablero marcan que todo opera "bajo parámetros normales". ¿Qué decides hacer?',
                'opciones' => [
                    ['letra' => 'A', 'color' => 'Verde', 'rol' => 'Inspector de Calidad de Producto Terminado / Auditor ISO', 'texto' => 'Detengo la verificación superficial, aplico el checklist de la norma de calidad y exijo una auditoría técnica profunda al sistema de calibración del sensor para asegurar que ningún accesorio salga con defectos.', 'rasgo' => 'Apego absoluto a las normas técnicas, minuciosidad en el control de calidad y tolerancia cero al error.'],
                    ['letra' => 'B', 'color' => 'Azul', 'rol' => 'Analista de Mantenimiento Predictivo / Programador de Paradas', 'texto' => 'Uso la lógica y el historial de fallas para correlacionar la vibración con el desgaste interno de las piezas y calculo la vida útil restante del componente para programar el cambio exacto antes de que falle.', 'rasgo' => 'Capacidad analítica predictiva, visión de ingeniería de procesos y resolución lógica de fallas estructurales.'],
                    ['letra' => 'C', 'color' => 'Morado', 'rol' => 'Líder de Mejora Continua (Lean) / Optimizador de Procesos', 'texto' => 'Aprovecho la situación para diseñar un nuevo protocolo de alerta temprana que combine la percepción física de los operarios con los datos de los sensores, creando un sistema interactivo preventivo.', 'rasgo' => 'Enfoque en mejora continua, rediseño de flujos técnicos y capacidad de innovar en sistemas de control.'],
                    ['letra' => 'D', 'color' => 'Riesgo Crítico', 'rol' => 'Técnico auxiliar operativo (supervisión de ingeniero)', 'texto' => 'Confío en el indicador digital del tablero porque está certificado, registro la novedad como "vibración leve sin novedad" y permito que la producción continúe su curso normal.', 'rasgo' => 'Riesgo de omisión técnica, dependencia ciega de sistemas automatizados y baja proactividad ante señales de falla.'],
                ],
            ],
            [
                'enunciado' => 'En el cierre de mes detectas un desfase constante de fechas entre las facturas físicas de proveedores (acero, pintura, empaques) y las órdenes de ingreso de almacén. Esto retrasa pagos, genera quejas y satura tu correo. ¿Cómo lo solucionas?',
                'opciones' => [
                    ['letra' => 'A', 'color' => 'Morado', 'rol' => 'Líder de Proyectos de Optimización / Diseñador de Procesos', 'texto' => 'Diseño una plantilla digital de validación cruzada automatizada que cruce las órdenes de ingreso con las facturas en tiempo real, eliminando el papeleo y reduciendo el error de digitación manual.', 'rasgo' => 'Capacidad para digitalizar flujos de trabajo, mentalidad de automatización y eliminación de burocracia interna.'],
                    ['letra' => 'B', 'color' => 'Verde', 'rol' => 'Controller Administrativo / Auditor de Procesos', 'texto' => 'Hago una revisión minuciosa de los últimos dos meses para hallar el origen del desfase, ajusto los controles de archivo y redacto un manual estricto con un checklist de tiempos para la entrega de documentos.', 'rasgo' => 'Perfil analítico estricto, auditoría interna, control exhaustivo de datos y estandarización normativa.'],
                    ['letra' => 'C', 'color' => 'Amarillo', 'rol' => 'Coordinador de Operaciones Administrativas / Jefe de Facturación', 'texto' => 'Convoco una reunión rápida con Compras y Almacén para redefinir el flujo de entrega de soportes, delegar responsabilidades claras de validación y destrabar el cierre de mes en menos de 24 horas.', 'rasgo' => 'Concertación interdepartamental, toma de decisiones ejecutivas rápidas y liderazgo resolutivo bajo presión.'],
                    ['letra' => 'D', 'color' => 'Riesgo Crítico', 'rol' => 'Auxiliar de archivo o digitación básica', 'texto' => 'Tramito los pagos dando prioridad solo a los proveedores que más presionan por teléfono o correo, asumiendo que los desfases son un problema operativo que Almacén debe corregir por su cuenta.', 'rasgo' => 'Soluciona problemas superficialmente, falta de visión sistémica y resistencia a coordinar con otras áreas.'],
                ],
            ],
        ];
    }
}
