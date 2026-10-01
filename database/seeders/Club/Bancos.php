<?php

namespace Database\Seeders\Club;

/**
 * Bancos de preguntas de las ÁREAS DE APOYO del Club Promesas:
 * Administrativa, Marketing, Experiencias (ventas) e Ingeniería.
 *
 * Solo contenido; ClubAreasSeeder los convierte en cuestionarios. Mismos
 * formatos que Entrenadores\Bancos:
 *  - Cognitiva: [enunciado, respuesta correcta, [3 distractores], categoría].
 *  - Situacional: enunciado + opciones [texto, registro, mejor?].
 *  - DISC: bloques [D, I, S, C].
 *
 * REGISTROS (lo que ve la IA y lo que suma el mapa de talento del Club)
 *  - Las opciones buenas usan a propósito las palabras clave de
 *    MapaTalentoService::REGLAS_CLUB: servicio/familia/cliente/empat,
 *    comunica/claridad/transparen/escucha, organiza/planific/metodo/
 *    procedimiento/trazab, analiza/metrica/evidencia/criterio,
 *    creativ/innova/propuesta/mejora, resultado/cierre/iniciativa/proactiv,
 *    colabora/coordina/trabajo en equipo, confidencial/habeas data/
 *    autorizaci/proteccion de datos/integridad.
 *  - Las malas EVITAN esas palabras (si no, suman en la competencia que niegan):
 *    se dice "acudiente" y no "familia", "permiso" y no "autorización".
 *  - Las de riesgo empiezan por "Riesgo crítico" o "Falta ética".
 *
 * Normas citadas: Ley 1581 de 2012 (datos personales), Ley 1098 de 2006
 * (infancia), Ley 1480 de 2011 (consumidor), Ley 962 de 2005 (conservación de
 * documentos). Montos en pesos colombianos.
 */
final class Bancos
{
    public const ADMIN_COG = 'Club · Administrativa — Gestión, cartera y servicio';
    public const MKT_COG   = 'Club · Marketing — Marca, contenido y pauta';
    public const EXP_COG   = 'Club · Experiencias — Ventas y servicio';
    public const DEV_COG   = 'Club · Ingeniería — Desarrollo de software';
    public const INFRA_COG = 'Club · Ingeniería — Infraestructura, datos y soporte';

    public const DISC_ADMIN = 'Club · Administrativa — DISC';
    public const DISC_MKT   = 'Club · Marketing — DISC';
    public const DISC_EXP   = 'Club · Experiencias — DISC';
    public const DISC_ING   = 'Club · Ingeniería — DISC';

    public const ADMIN_SIT = 'Club · Administrativa — Situaciones de oficina';
    public const MKT_SIT   = 'Club · Marketing — Situaciones de marca y redes';
    public const EXP_SIT   = 'Club · Experiencias — Situaciones de venta y servicio';
    public const ING_SIT   = 'Club · Ingeniería — Situaciones técnicas';

    /** @return array<string, array> nombre => preguntas */
    public static function cognitivas(): array
    {
        return [
            self::ADMIN_COG => [
                ['Una familia paga por Bold una mensualidad de $180.000. La pasarela cobra 3 % + $900 por transacción. ¿Cuánto le llega al Club?',
                    '$173.700', ['$174.600', '$175.500', '$171.000'], 'contabilidad'],
                ['En la conciliación de fin de mes el extracto dice $4.250.000 y el libro auxiliar $4.180.000. Hay una consignación de $70.000 de una familia que está en el banco pero no se registró. ¿Qué corresponde hacer?',
                    'Registrarla en el libro identificando la familia y el concepto; con eso la diferencia queda en cero',
                    ['Ajustar el extracto bancario a lo que dice el libro', 'Dejar la diferencia como gasto bancario', 'Esperar al mes siguiente a que se corrija sola'], 'contabilidad'],
                ['La caja menor tiene un fondo fijo de $500.000. Hay soportes de gastos por $320.000 y quedan $165.000 en efectivo. ¿Qué pasa?',
                    'Faltan $15.000: hay que aclarar la diferencia antes de pedir el reembolso',
                    ['Cuadra exacto', 'Sobran $15.000', 'Faltan $35.000'], 'contabilidad'],
                ['120 deportistas pagan $180.000 de mensualidad. Este mes pagó el 85 %. ¿Cuánto falta por recaudar?',
                    '$3.240.000', ['$3.060.000', '$2.700.000', '$3.600.000'], 'razonamiento'],
                ['Un campamento tiene 3 turnos de 40 cupos. Se inscribieron 28, 35 y 19 niños. ¿Qué ocupación total lleva?',
                    'Cerca del 68 %', ['Cerca del 72 %', 'Cerca del 64 %', 'Cerca del 82 %'], 'razonamiento'],
                ['En una hoja de cálculo las mensualidades están en las celdas B2 a B121. ¿Qué fórmula da el total recaudado?',
                    '=SUMA(B2:B121)', ['=CONTAR(B2:B121)', '=PROMEDIO(B2:B121)', '=B2+B121'], 'ofimatica'],
                ['Quieres traer a una hoja la categoría de cada deportista, que está en otra hoja, usando su número de documento. ¿Qué función sirve?',
                    'BUSCARV (o BUSCARX)', ['CONCATENAR', 'CONTAR.SI', 'REDONDEAR'], 'ofimatica'],
                ['¿Qué es una factura electrónica de venta en Colombia?',
                    'Un documento en formato electrónico que se valida ante la DIAN al expedirse y se entrega al comprador',
                    ['Una factura en PDF enviada por correo, sin pasar por la DIAN', 'Una cuenta de cobro firmada con firma escaneada', 'Un recibo de caja que luego se escanea'], 'normativa'],
                ['Según la Ley 1581 de 2012, ¿qué se necesita para usar el celular de una familia y enviarle publicidad de un campamento?',
                    'Su autorización previa, expresa e informada para esa finalidad',
                    ['Nada, porque ya es cliente del Club', 'Que el número esté en un grupo de WhatsApp del Club', 'Avisarle después del primer mensaje'], 'normativa'],
                ['Como regla general en Colombia (Ley 962 de 2005), ¿cuánto tiempo deben conservarse los libros y soportes contables?',
                    '10 años', ['2 años', '5 años', '20 años'], 'normativa'],
                ['Una madre llama molesta porque le cobraron dos veces la mensualidad. ¿Cuál es el primer paso correcto?',
                    'Escucharla, verificar los dos pagos en el sistema y darle un plazo concreto para la devolución',
                    ['Pedirle que escriba un correo a contabilidad', 'Explicarle que los cobros los hace la pasarela, no el Club', 'Dejar el pago de más como abono sin verificar nada'], 'servicio'],
                ['¿Cuál de estos avisos a las familias está bien escrito?',
                    'Les recordamos que el pago de la mensualidad vence el día 5 de cada mes.',
                    ['Les recordamos que el pago de la mensualidad, vence el dia 5 de cada mes.', 'Les recordamos, que el pago de la mesualidad vence el día 5 de cada mes.', 'Le recordamos a ustedes que el pago de la mensualidad se vence en el día 5 de cada mes'], 'redaccion'],
            ],

            self::MKT_COG => [
                ['Una campaña en Meta Ads gastó $600.000 y generó 40 inscripciones al campamento. ¿Cuál fue el costo por inscripción (CPA)?',
                    '$15.000', ['$24.000', '$6.000', '$1.500'], 'metricas'],
                ['Un anuncio tuvo 20.000 impresiones y 300 clics. ¿Cuál es su CTR?',
                    '1,5 %', ['0,15 %', '15 %', '3 %'], 'metricas'],
                ['La pauta de la Copa costó $2.000.000 y las inscripciones que generó suman $9.000.000. ¿Cuál es el ROAS?',
                    '4,5: por cada peso invertido volvieron 4,5', ['2,2', '7', '0,22'], 'metricas'],
                ['De 5.000 personas que vieron la página de inscripción, 400 empezaron el formulario y 120 pagaron. ¿Cuál es la conversión de visita a pago?',
                    '2,4 %', ['8 %', '30 %', '24 %'], 'metricas'],
                ['La cuenta del Club pasó de 8.000 a 9.200 seguidores en un mes. ¿Cuánto creció?',
                    '15 %', ['12 %', '13 %', '1.200 %'], 'razonamiento'],
                ['Quieres publicar en Instagram un video de una práctica con niños del Club. ¿Qué necesitas?',
                    'La autorización escrita de los padres o acudientes de cada menor que aparece',
                    ['Nada, si el video se grabó en un espacio público', 'El permiso verbal del entrenador', 'Basta con no etiquetar a los niños'], 'normativa'],
                ['¿Para qué sirve el píxel de Meta instalado en la página de inscripción?',
                    'Para medir qué anuncios generan inscripciones y optimizar la entrega hacia esa conversión',
                    ['Para que la página cargue más rápido', 'Para proteger los pagos contra fraude', 'Para posicionar la página en Google'], 'marketing_digital'],
                ['En pauta digital, ¿qué es un público personalizado (Custom Audience)?',
                    'Personas que ya interactuaron con la marca, por ejemplo quienes visitaron la página de inscripción',
                    ['Personas elegidas al azar por la plataforma', 'Solo los seguidores que comentan', 'Un público de otro país'], 'marketing_digital'],
                ['¿Qué ayuda MÁS a que la página de la Copa aparezca en Google cuando alguien busca "torneo de baloncesto en Medellín"?',
                    'Contenido útil con esas palabras en títulos y textos, y que la página cargue rápido en el celular',
                    ['Pagar anuncios en Meta Ads', 'Subir muchas fotos sin texto', 'Publicar más historias en Instagram'], 'marketing_digital'],
                ['Antes de publicar una pieza del Club, ¿qué revisas primero frente al manual de marca?',
                    'Logo oficial sin deformar, colores y tipografías del manual',
                    ['Que tenga la mayor cantidad de texto posible', 'Que use la tipografía de moda', 'Que el logo ocupe toda la pieza'], 'contenido'],
                ['¿Cuál es el mejor llamado a la acción para un anuncio de vacaciones recreativas?',
                    '"Inscribe a tu hijo hoy: quedan pocos cupos (link en la bio)"',
                    ['"Somos el mejor club de la ciudad"', '"Conoce nuestra historia desde 2010"', '"Visítanos cuando quieras"'], 'contenido'],
                ['Encontraste en internet una foto perfecta para una pieza del Club. ¿Cuándo puedes usarla?',
                    'Cuando su licencia lo permite (propia, comprada o de uso libre con sus condiciones)',
                    ['Siempre que le pongas el logo del Club', 'Si la editas lo suficiente', 'Si no es para pauta pagada'], 'normativa'],
            ],

            self::EXP_COG => [
                ['¿Cuál es el orden correcto del embudo de venta de un campamento?',
                    'Prospecto → contacto y calificación → propuesta → cierre → seguimiento posventa',
                    ['Cierre → propuesta → prospecto → posventa', 'Propuesta → prospecto → cierre → calificación', 'Posventa → contacto → cierre → propuesta'], 'ventas'],
                ['Un padre dice "está muy caro". ¿Qué es lo más adecuado primero?',
                    'Indagar con qué lo compara y mostrar el valor de lo que incluye antes de hablar de descuentos',
                    ['Ofrecer un descuento de inmediato', 'Decirle que los otros clubes son peores', 'Repetir que es el precio final y terminar la llamada'], 'ventas'],
                ['Tu meta del mes es $24.000.000 en inscripciones. Llevas $15.600.000 y quedan 10 días hábiles. ¿Cuánto necesitas vender en promedio por día?',
                    '$840.000', ['$1.560.000', '$2.400.000', '$780.000'], 'razonamiento'],
                ['Tu comisión es el 4 % de lo COBRADO. Vendiste $18.000.000, pero las familias solo han pagado $15.000.000. ¿Cuánto es tu comisión hoy?',
                    '$600.000', ['$720.000', '$120.000', '$6.000.000'], 'razonamiento'],
                ['Un campamento cuesta $850.000. Hay 10 % de descuento por pago anticipado y otro 5 % por hermano, aplicado sobre el valor ya descontado. ¿Cuánto paga el segundo hermano si paga anticipado?',
                    '$726.750', ['$722.500', '$765.000', '$807.500'], 'razonamiento'],
                ['De 80 llamadas, 24 terminaron en inscripción. ¿Cuál es la tasa de cierre?',
                    '30 %', ['24 %', '33 %', '3,3 %'], 'razonamiento'],
                ['¿Para qué sirve registrar cada contacto en el CRM?',
                    'Para hacer seguimiento a tiempo, no perder prospectos y medir la conversión de cada canal',
                    ['Para tener una lista de teléfonos', 'Solo para que el jefe vea que se trabajó', 'Para no tener que volver a llamar'], 'ventas'],
                ['¿Qué es el upselling?',
                    'Ofrecer una versión superior o un complemento de lo que el cliente ya va a comprar (p. ej. campamento + uniforme)',
                    ['Subir el precio a quien se ve con más plata', 'Vender a un cliente nuevo', 'Dar un descuento para cerrar'], 'negociacion'],
                ['Según el Estatuto del Consumidor (Ley 1480 de 2011), lo que promete la publicidad de un campamento…',
                    'Obliga al Club: la publicidad debe ser veraz y cumplirse',
                    ['Es solo una referencia y no obliga', 'Obliga únicamente si está firmado', 'Se puede cambiar sin avisar después del pago'], 'normativa'],
                ['En una compra por internet, ¿de cuánto es el derecho de retracto general que da la Ley 1480?',
                    '5 días hábiles', ['3 días calendario', '15 días hábiles', '30 días calendario'], 'normativa'],
                ['En la Copa, una delegación llega y el hotel no tiene su reserva. ¿Qué haces primero?',
                    'Atiendo a la delegación, confirmo con el hotel y resuelvo un alojamiento alterno mientras se aclara, avisando al coordinador',
                    ['Les pido que esperen en el lobby hasta el otro día', 'Les digo que hablen directamente con el hotel', 'Los envío a otro hotel sin avisar a nadie'], 'servicio'],
                ['Terminó el campamento. ¿Qué aumenta más la probabilidad de que la familia vuelva?',
                    'Una encuesta de satisfacción y un contacto personal con la oferta del siguiente programa',
                    ['No volver a contactarla hasta el próximo año', 'Enviarle publicidad todos los días', 'Subir los precios para que valore más'], 'servicio'],
            ],

            self::DEV_COG => [
                ['¿Cómo se evita una inyección SQL en PHP?',
                    'Con consultas preparadas y parámetros (PDO o Eloquent), sin concatenar lo que escribe el usuario',
                    ['Ocultando los errores de la base de datos', 'Aplicando MD5 a los datos del formulario', 'Validando solo con JavaScript en el navegador'], 'seguridad'],
                ['¿Cómo deben guardarse las contraseñas de los usuarios?',
                    'Con un hash lento y con sal (bcrypt o argon2)',
                    ['Codificadas en base64', 'Con MD5', 'En texto plano, pero en una tabla aparte'], 'seguridad'],
                ['¿Cómo se evita un XSS al mostrar el comentario de un usuario en una página?',
                    'Escapando la salida HTML (en Blade, con {{ }})',
                    ['Guardando el comentario en mayúsculas', 'Usando {!! !!} para mostrarlo tal cual', 'Limitando el comentario a 100 caracteres'], 'seguridad'],
                ['Encuentras la llave de la pasarela de pagos escrita en un archivo del repositorio. ¿Qué es lo primero?',
                    'Revocarla y generar una nueva, y guardarla en variables de entorno',
                    ['Borrar el archivo en un commit nuevo', 'Volver el repositorio privado', 'Cambiar el nombre de la variable'], 'seguridad'],
                ['¿Qué código HTTP significa "no autenticado"?',
                    '401', ['403', '404', '500'], 'programacion'],
                ['Un endpoint debe crear una inscripción nueva. ¿Qué método HTTP corresponde?',
                    'POST', ['GET', 'DELETE', 'HEAD'], 'programacion'],
                ['Tablas deportistas(id, nombre, grupo_id) y grupos(id, nombre). ¿Qué consulta lista TODOS los deportistas con el nombre de su grupo, incluso los que no tienen grupo?',
                    'SELECT d.nombre, g.nombre FROM deportistas d LEFT JOIN grupos g ON g.id = d.grupo_id',
                    ['SELECT d.nombre, g.nombre FROM deportistas d INNER JOIN grupos g ON g.id = d.grupo_id', 'SELECT d.nombre, g.nombre FROM grupos g LEFT JOIN deportistas d ON d.grupo_id = g.id', 'SELECT d.nombre, g.nombre FROM deportistas d, grupos g'], 'bases_datos'],
                ['¿Para qué sirve un índice en una columna de una tabla?',
                    'Acelera las búsquedas y ordenamientos por esa columna, a cambio de más espacio y escrituras algo más lentas',
                    ['Cifra los datos de la columna', 'Evita que se repitan valores en cualquier caso', 'Hace copias de seguridad automáticas'], 'bases_datos'],
                ['Vas a hacer una funcionalidad nueva sin afectar lo que está en producción. ¿Qué haces en Git?',
                    'Creo una rama desde la principal, hago commits y abro un pull request para revisión',
                    ['Hago commit directo en main', 'Copio la carpeta del proyecto', 'Hago git push --force a main'], 'programacion'],
                ['En PHP, ¿qué devuelve count([1, [2, 3], 4])?',
                    '3', ['4', '2', '1'], 'programacion'],
                ['¿Cuánto vale $total al terminar?  $total = 0; for ($i = 1; $i <= 5; $i++) { if ($i % 2 === 0) continue; $total += $i; }',
                    '9', ['15', '6', '5'], 'razonamiento'],
                ['En JavaScript, ¿qué imprime console.log(typeof null)?',
                    '"object"', ['"null"', '"undefined"', '"number"'], 'programacion'],
            ],

            self::INFRA_COG => [
                ['¿Qué dice la regla 3-2-1 de las copias de seguridad?',
                    '3 copias, en 2 medios distintos y 1 fuera del sitio',
                    ['3 respaldos al día, 2 por semana y 1 al mes', '3 servidores, 2 discos y 1 nube', '3 personas con acceso, 2 contraseñas y 1 administrador'], 'infraestructura'],
                ['¿Qué hace el DNS?',
                    'Traduce un dominio (clubpromesas.com) a la dirección IP del servidor',
                    ['Cifra el tráfico de la página', 'Guarda las copias de seguridad', 'Acelera las consultas a la base de datos'], 'infraestructura'],
                ['Un sitio del Club muestra "certificado no válido". ¿Qué es lo más probable?',
                    'El certificado SSL/TLS venció o no corresponde a ese dominio',
                    ['La base de datos está llena', 'El servidor se quedó sin RAM', 'Hay demasiadas visitas'], 'infraestructura'],
                ['En Linux, ¿qué comando muestra el espacio libre en disco?',
                    'df -h', ['ls -la', 'top', 'chmod 755'], 'infraestructura'],
                ['¿Cuál es la mejor práctica para entrar por SSH a un servidor?',
                    'Con llaves SSH, sin acceso por contraseña y sin entrar directamente como root',
                    ['Con la contraseña de root, que es la más segura', 'Con un usuario compartido por todo el equipo', 'Dejando el puerto abierto a todo internet sin restricciones'], 'seguridad'],
                ['¿Qué es la autenticación en dos pasos (2FA)?',
                    'Pedir algo que sabes (la contraseña) y algo que tienes (un código del celular)',
                    ['Tener dos contraseñas distintas', 'Iniciar sesión desde dos equipos', 'Cambiar la contraseña dos veces al año'], 'seguridad'],
                ['¿Qué consulta cuenta cuántos deportistas hay en cada grupo?',
                    'SELECT grupo_id, COUNT(*) FROM deportistas GROUP BY grupo_id',
                    ['SELECT COUNT(grupo_id) FROM deportistas', 'SELECT grupo_id, SUM(*) FROM deportistas', 'SELECT * FROM deportistas ORDER BY grupo_id'], 'datos'],
                ['Asistencia de 5 días: 18, 20, 22, 20 y 70 (un día hubo festival). ¿Qué representa mejor un día normal?',
                    'La mediana (20)', ['El promedio (30)', 'El máximo (70)', 'El mínimo (18)'], 'datos'],
                ['Una correlación de 0,9 entre horas de entrenamiento y puntos anotados significa que…',
                    'Tienden a subir juntas, pero no prueba que una cause la otra',
                    ['Entrenar más causa anotar más', 'El 90 % de los puntos se debe al entrenamiento', 'No tienen ninguna relación'], 'datos'],
                ['Para entregarle a un patrocinador estadísticas de los deportistas, ¿qué es lo correcto?',
                    'Datos agregados o anonimizados, sin nombres ni documentos de los menores',
                    ['La base completa, porque es un aliado del Club', 'Solo los teléfonos de los padres', 'Acceso de lectura a la base de datos'], 'normativa'],
                ['Un usuario de una sede no puede entrar al CRM. ¿Cuál es el primer paso?',
                    'Reproducir el problema: confirmar el usuario, el mensaje de error y si a otros les pasa',
                    ['Reiniciar el servidor', 'Crearle un usuario nuevo', 'Pedirle que espere hasta mañana'], 'soporte'],
                ['El servidor tiene 40 GB. El sistema usa 12 GB y cada respaldo diario ocupa 1,5 GB; se guardan 14 días. ¿Cuánto espacio queda libre?',
                    '7 GB', ['28 GB', '19 GB', '5 GB'], 'razonamiento'],
            ],
        ];
    }

    /** @return array<string, array> nombre => bloques [D, I, S, C] */
    public static function discs(): array
    {
        return [
            self::DISC_ADMIN => [
                ['Decidido',      'Amable',       'Paciente',    'Ordenado'],
                ['Directo',       'Conversador',  'Constante',   'Preciso'],
                ['Exigente',      'Cordial',      'Leal',        'Meticuloso'],
                ['Resolutivo',    'Entusiasta',   'Servicial',   'Riguroso'],
                ['Firme',         'Sociable',     'Tranquilo',   'Metódico'],
                ['Independiente', 'Optimista',    'Confiable',   'Prudente'],
                ['Enérgico',      'Persuasivo',   'Cooperador',  'Analítico'],
                ['Competitivo',   'Expresivo',    'Tolerante',   'Sistemático'],
            ],
            self::DISC_MKT => [
                ['Atrevido',      'Inspirador',   'Sereno',      'Detallista'],
                ['Ambicioso',     'Comunicativo', 'Paciente',    'Exacto'],
                ['Retador',       'Carismático',  'Estable',     'Perfeccionista'],
                ['Determinado',   'Espontáneo',   'Amable',      'Lógico'],
                ['Directo',       'Entusiasta',   'Colaborador', 'Organizado'],
                ['Arriesgado',    'Sociable',     'Receptivo',   'Cuidadoso'],
                ['Dominante',     'Popular',      'Considerado', 'Disciplinado'],
                ['Tenaz',         'Encantador',   'Conciliador', 'Minucioso'],
            ],
            self::DISC_EXP => [
                ['Persistente',   'Persuasivo',   'Atento',      'Planificador'],
                ['Competitivo',   'Simpático',    'Paciente',    'Puntual'],
                ['Decidido',      'Convincente',  'Leal',        'Cuidadoso'],
                ['Ambicioso',     'Extrovertido', 'Tranquilo',   'Exacto'],
                ['Firme',         'Animado',      'Comprensivo', 'Ordenado'],
                ['Audaz',         'Optimista',    'Constante',   'Analítico'],
                ['Directo',       'Inspirador',   'Servicial',   'Prudente'],
                ['Resolutivo',    'Alegre',       'Cooperador',  'Riguroso'],
            ],
            self::DISC_ING => [
                ['Decidido',      'Comunicativo', 'Paciente',    'Lógico'],
                ['Independiente', 'Entusiasta',   'Constante',   'Preciso'],
                ['Directo',       'Sociable',     'Colaborador', 'Analítico'],
                ['Exigente',      'Expresivo',    'Estable',     'Metódico'],
                ['Resolutivo',    'Optimista',    'Confiable',   'Riguroso'],
                ['Retador',       'Persuasivo',   'Tolerante',   'Sistemático'],
                ['Enérgico',      'Carismático',  'Receptivo',   'Cauteloso'],
                ['Tenaz',         'Inspirador',   'Sereno',      'Minucioso'],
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
            self::ADMIN_SIT => [
                self::s('Una madre llega a la sede muy molesta: le cobraron dos veces la mensualidad de marzo y amenaza con retirar a su hijo. Hay fila de otros padres esperando. ¿Qué haces?', [
                    ['La escucho con calma, reviso con ella los dos pagos en el sistema y le doy un plazo concreto para la devolución; le pido a un compañero que atienda la fila mientras tanto.',
                        'Servicio a la familia con empatía: escucha, verifica con evidencia y coordina con un compañero para no desatender la fila.', true],
                    ['Le digo que los cobros dobles los hace la pasarela y que debe reclamarle al banco.',
                        'Traslada la responsabilidad al banco y deja a la acudiente sin respuesta.'],
                    ['Le pido que escriba un correo, porque ahora estoy ocupada con la fila.',
                        'Aplaza el caso sin darle salida; la molestia de la acudiente crece.'],
                    ['Para calmarla, le devuelvo el dinero en efectivo de la caja menor sin verificar si el doble cobro es real.',
                        'Falta ética: dispone del efectivo del Club sin soporte ni verificación.'],
                ]),
                self::s('Es fin de mes. La conciliación bancaria no cuadra por $70.000 y tu jefe necesita el informe hoy a las 5 p. m. ¿Qué haces?', [
                    ['Reviso movimiento por movimiento hasta encontrar la diferencia; si a las 4 p. m. no la encuentro, entrego el informe señalando la partida pendiente y cómo la voy a aclarar.',
                        'Método y transparencia orientados al resultado: analiza la diferencia con orden y comunica a tiempo lo que falta.', true],
                    ['Registro un ajuste por $70.000 como "gastos varios" para que cuadre y lo entrego a tiempo.',
                        'Falta ética: maquilla las cifras para cuadrar el informe.'],
                    ['Pido más plazo sin explicar qué está pasando.',
                        'Pide tiempo sin explicar la diferencia; poca rendición de cuentas.'],
                    ['Entrego el informe así y espero que nadie note la diferencia.',
                        'Oculta un descuadre contable; puede crecer sin que nadie lo vea.'],
                ]),
                self::s('Un entrenador te pide por WhatsApp la dirección y el teléfono de la familia de una niña de 12 años "para recogerla él mismo después del entreno". ¿Qué haces?', [
                    ['No le entrego los datos; le explico que la información de los deportistas solo se maneja por los canales del Club y lo informo a la coordinación deportiva para que la familia decida cómo se transporta la niña.',
                        'Protección de datos y de menores: cuida la información confidencial, aplica el procedimiento, coordina con la coordinación deportiva y comunica a la familia.', true],
                    ['Se los envío: es un entrenador del Club y seguro tiene una buena razón.',
                        'Riesgo crítico: entrega datos de una menor y facilita que un adulto esté a solas con ella sin permiso de sus padres.'],
                    ['Le digo que no puedo y no hago nada más.',
                        'Se niega pero no avisa a nadie: una posible señal de riesgo queda sin atención.'],
                    ['Llamo a la mamá y le pregunto si le parece bien que el entrenador recoja a la niña.',
                        'Pone a la madre ante una decisión delicada sin pasar por el Club.'],
                ]),
                self::s('Te piden organizar las inscripciones de un campamento: 120 cupos, 3 turnos, pagos por Bold y formulario en línea. Tienes dos semanas. ¿Cómo lo haces?', [
                    ['Armo un cronograma con responsables y una hoja de control que cruce formularios y pagos por cupo, y reviso el avance cada dos días con el equipo.',
                        'Planificación con iniciativa y organización con trazabilidad: control de cupos y pagos, seguimiento en trabajo en equipo.', true],
                    ['Voy recibiendo las inscripciones a medida que llegan y al final reviso qué falta.',
                        'Improvisa: sin control de cupos ni de pagos hasta el final.'],
                    ['Le pido a cada padre que me mande el comprobante por WhatsApp y los guardo en mi celular.',
                        'Pagos regados en un celular personal; difícil de auditar.'],
                    ['Espero a que mi jefe me diga cada paso.',
                        'Pasividad: depende de instrucciones para cada tarea.'],
                ]),
                self::s('Descubres que una compañera lleva tres meses registrando como pagadas mensualidades que nunca llegaron al banco. ¿Qué haces?', [
                    ['Reúno los soportes, verifico que no sea un error de registro y lo informo de forma confidencial a la dirección administrativa.',
                        'Integridad: verifica con evidencia y reporta de forma confidencial por el canal correcto.', true],
                    ['No digo nada: no es mi problema y no quiero líos con ella.',
                        'Falta ética: encubre un posible desvío de dinero del Club.'],
                    ['Se lo comento a otros compañeros para ver qué opinan.',
                        'Rumor sin verificar: expone a la compañera y entorpece una posible investigación.'],
                    ['La confronto delante de todos en la oficina.',
                        'Confronta en público sin verificar; reacción impulsiva.'],
                ]),
                self::s('Llegan al tiempo: un proveedor que necesita su pago hoy, una familia en la ventanilla y un informe que la dirección pidió para mañana. ¿Cómo lo manejas?', [
                    ['Atiendo primero a la familia que está presente, programo el pago del proveedor según el procedimiento de pagos y separo dos horas de la tarde para el informe.',
                        'Organización y criterio para priorizar: servicio a la familia presente, procedimiento de pagos y tiempo planificado para el informe.', true],
                    ['Hago todo a la vez para que nadie espere.',
                        'Dispersa la atención y aumenta el margen de error.'],
                    ['Le pago al proveedor de inmediato por transferencia, sin la aprobación del jefe, para salir de eso.',
                        'Se salta los controles de pago por presión de tiempo.'],
                    ['Le digo a la dirección que el informe no va a estar.',
                        'Renuncia a un compromiso sin buscar alternativas.'],
                ]),
                self::s('La dirección quiere reducir las filas de padres que pagan en efectivo en la sede. ¿Qué haces?', [
                    ['Propongo enviar el link de pago de Bold en el mensaje de cobro, con un recordatorio automático tres días antes, y mido cuántas familias lo usan el primer mes.',
                        'Iniciativa y propuesta de mejora medida con métricas, pensando en el servicio a las familias.', true],
                    ['Pongo un letrero pidiendo paciencia.',
                        'Acción superficial; no cambia nada de fondo.'],
                    ['Sugiero cobrar un recargo a quien pague en efectivo, sin consultarlo con nadie.',
                        'Medida unilateral que molesta a los acudientes.'],
                    ['Espero a que la dirección decida qué hacer.',
                        'Pasividad ante un problema de su propia área.'],
                ]),
                self::s('Un padre te pide el "favor" de expedir un certificado que diga que su hijo entrena hace dos años (lleva tres meses) para una beca del colegio. ¿Qué haces?', [
                    ['Le explico con amabilidad que solo podemos certificar lo que consta en los registros y le ofrezco un certificado con las fechas reales.',
                        'Integridad y claridad: se apega a los registros, comunica con respeto y ofrece una alternativa de servicio.', true],
                    ['Lo expido: es un favor pequeño y ayuda al niño.',
                        'Falta ética: certifica información falsa a nombre del Club.'],
                    ['Le digo que lo expido si paga un valor adicional.',
                        'Falta ética: cobra por un certificado falso.'],
                    ['Le digo que no y le cuelgo.',
                        'Rechazo correcto pero brusco; deteriora la relación con el acudiente.'],
                ]),
            ],

            self::MKT_SIT => [
                self::s('El fotógrafo te manda 200 fotos de un festival de Minibaloncesto para publicar hoy. No sabes qué niños tienen autorización de imagen. ¿Qué haces?', [
                    ['Cruzo las fotos con el listado de autorizaciones de imagen, publico solo las de niños autorizados y dejo las demás pendientes hasta confirmar con las familias.',
                        'Protección de datos e imagen de menores: verifica la autorización de cada niño y procede con método antes de publicar, respetando a las familias.', true],
                    ['Publico las mejores sin revisar: es un evento público y a los padres les gusta ver a sus hijos.',
                        'Riesgo crítico: publica la imagen de menores sin permiso de sus padres.'],
                    ['Publico todo, pixelando rápido algunos rostros.',
                        'Solución a medias: quedan rostros visibles y la pieza pierde calidad.'],
                    ['No publico nada para no meterme en problemas.',
                        'Evita el riesgo pero pierde el momento; pasividad.'],
                ]),
                self::s('La campaña de vacaciones lleva una semana: muchas visitas al perfil, pero casi nadie se inscribe. ¿Qué haces?', [
                    ['Reviso el embudo con métricas (CTR, visitas a la página, formularios iniciados y pagos), encuentro dónde se cae la gente y pruebo un cambio contra la versión actual.',
                        'Analiza el embudo con métricas y hace una propuesta de mejora medible; orientación a resultados.', true],
                    ['Subo el presupuesto para que lleguen más personas.',
                        'Gasta más sin saber dónde está el problema.'],
                    ['Cambio todos los anuncios por otros nuevos sin saber cuál funcionaba.',
                        'Cambia todo a ciegas y pierde lo que sí servía.'],
                    ['Le digo a la dirección que la gente no tiene plata en esta época.',
                        'Atribuye el problema a factores externos sin revisarlo.'],
                ]),
                self::s('Un usuario comenta en Instagram, con groserías, que el Club "les roba a los padres" porque no le devolvieron un dinero. ¿Qué haces?', [
                    ['Respondo en público con respeto y sin discutir, lo invito a un canal privado, reviso el caso con administración y le doy una solución concreta.',
                        'Comunicación serena y servicio: escucha el reclamo, coordina con administración y lo resuelve en privado.', true],
                    ['Borro el comentario y bloqueo al usuario.',
                        'Censura el reclamo; la crisis puede crecer en otras redes.'],
                    ['Le respondo en público que fue culpa suya por no leer las condiciones.',
                        'Discute en público y culpa al usuario; daña la imagen del Club.'],
                    ['Lo ignoro: siempre hay gente inconforme.',
                        'Ignora una queja visible y deja expuesta la reputación.'],
                ]),
                self::s('La dirección te pide que la Copa Internacional Promesas tenga más alcance este año con el mismo presupuesto. ¿Qué propones?', [
                    ['Una serie de videos cortos con historias de las delegaciones y alianzas con creadores locales, definiendo antes las métricas que dirán si funcionó.',
                        'Creatividad e innovación: propuesta concreta con métricas definidas de antemano.', true],
                    ['Repetir la campaña del año pasado: funcionó bien.',
                        'Repite lo conocido sin revisar si sigue vigente.'],
                    ['Pedir más presupuesto: sin plata no se puede.',
                        'Condiciona todo al presupuesto; poca recursividad.'],
                    ['Copiar tal cual la campaña de otro torneo internacional, con su música y sus fotos.',
                        'Falta ética: usa contenido ajeno sin derechos.'],
                ]),
                self::s('Un patrocinador pide un post que diga que su bebida energética "mejora el rendimiento de los niños". ¿Qué haces?', [
                    ['Le explico que no podemos promover bebidas energéticas en niños ni afirmaciones de salud sin respaldo, y le propongo otro contenido con su marca.',
                        'Integridad y protección de menores: comunica con claridad el límite y hace una propuesta alternativa al patrocinador.', true],
                    ['Lo publico: el patrocinador paga y es importante para el Club.',
                        'Riesgo crítico: promueve un producto inadecuado para menores con afirmaciones engañosas.'],
                    ['Lo publico sin mencionar a los niños, pero con fotos de los deportistas Sub-12.',
                        'Riesgo crítico: asocia a menores con una bebida energética de forma encubierta.'],
                    ['Le digo que no y no le ofrezco nada más.',
                        'Rechazo correcto pero sin alternativa; puede perder al patrocinador.'],
                ]),
                self::s('Tienes que entregar 15 piezas para la semana del campamento y el diseñador está incapacitado. ¿Qué haces?', [
                    ['Ordeno las piezas por impacto, planifico cuáles hago yo con plantillas del manual de marca y coordino con dirección cuáles se aplazan.',
                        'Planificación con criterio y orientación a resultados; coordina con dirección lo que se aplaza.', true],
                    ['Hago las 15 piezas rápido, sin revisar la marca.',
                        'Sacrifica la calidad y la coherencia de la marca por rapidez.'],
                    ['Le digo a dirección que sin diseñador no hay piezas.',
                        'Se bloquea ante el imprevisto; poca recursividad.'],
                    ['Descargo imágenes de internet y les pongo el logo.',
                        'Falta ética: usa imágenes ajenas sin licencia.'],
                ]),
                self::s('Un compañero de experiencias (ventas) te pide cambiar el precio del campamento en el anuncio "porque así vende más", aunque no está aprobado. ¿Qué haces?', [
                    ['Le explico que solo publico precios aprobados, reviso con él y con dirección si el cambio es viable y lo actualizo cuando quede confirmado.',
                        'Trabajo en equipo con transparencia: colabora con ventas y cuida la coherencia de lo que se publica.', true],
                    ['Lo cambio para no quedar mal con mi compañero.',
                        'Publica un precio no aprobado; genera reclamos de los acudientes.'],
                    ['Le digo que eso no es asunto mío.',
                        'Cierra la conversación; fricción entre áreas.'],
                    ['Lo cambio y, si alguien reclama, digo que fue error del diseñador.',
                        'Falta ética: culpa a otro por una decisión propia.'],
                ]),
                self::s('Revisando el formulario de inscripción que diseñaste, ves que pide EPS, diagnóstico médico y foto del documento del niño, y que todo se guarda en una hoja con enlace público. ¿Qué haces?', [
                    ['Detengo la difusión del formulario, restrinjo el acceso a la hoja, dejo solo los datos necesarios y aviso a la dirección para revisar el tratamiento de habeas data.',
                        'Protección de datos y habeas data: actúa con iniciativa, aplica el procedimiento y comunica de inmediato.', true],
                    ['Lo dejo así: siempre ha funcionado y nadie ha reclamado.',
                        'Riesgo crítico: deja expuestos datos sensibles de menores.'],
                    ['Cambio el enlace, pero no le digo a nadie.',
                        'Corrige a medias y en silencio; no se sabe quién accedió.'],
                    ['Borro la hoja con todas las inscripciones para eliminar el riesgo.',
                        'Elimina las inscripciones sin respaldo; daño operativo.'],
                ]),
            ],

            self::EXP_SIT => [
                self::s('Un padre interesado en el campamento vacacional dice que en otro club le cuesta $150.000 menos. ¿Qué haces?', [
                    ['Le pregunto qué incluye la otra opción, le explico con claridad lo que incluye la nuestra (horario, alimentación, seguro, entrenadores) y le ofrezco el descuento por pronto pago si aplica.',
                        'Escucha, analiza la necesidad y comunica el valor con claridad buscando el cierre sin rebajar el servicio.', true],
                    ['Le doy de una vez $150.000 de descuento para no perder la venta.',
                        'Regala margen sin indagar; acostumbra a pedir rebaja.'],
                    ['Le digo que el otro club es malo y que allá los niños se lesionan.',
                        'Falta ética: desprestigia a la competencia con información falsa.'],
                    ['Le digo que el precio es el que es y que lo piense.',
                        'Rigidez: no indaga ni defiende el valor; venta perdida.'],
                ]),
                self::s('Llevas el 60 % de tu meta mensual, faltan 8 días y tienes 40 contactos sin seguimiento en el CRM. ¿Qué haces?', [
                    ['Clasifico los 40 contactos por probabilidad de compra, planifico llamadas por bloques y registro cada gestión en el CRM para medir mi avance diario.',
                        'Orientación a resultados con planificación y métricas: prioriza con criterio y deja trazabilidad.', true],
                    ['Llamo a todos en orden alfabético cuando tenga tiempo.',
                        'Gestión al azar; pierde a los contactos más interesados.'],
                    ['Le pido a mi jefe que baje la meta.',
                        'Pide rebajar la exigencia en vez de actuar.'],
                    ['Inscribo familias "por si acaso" y después veo si pagan.',
                        'Infla la cifra con inscripciones que no son reales.'],
                ]),
                self::s('Una familia ya pagó el campamento y pide que su hijo de 9 años se vaya solo caminando a la casa al terminar cada día. ¿Qué haces?', [
                    ['Le explico el protocolo de salida del Club para menores, le pido la autorización escrita con los datos de quién lo recoge y lo informo al coordinador del campamento.',
                        'Protección de menores: aplica el procedimiento de salida, pide la autorización escrita y coordina con el campamento.', true],
                    ['Le digo que sí, no hay problema: es decisión de los padres y ya pagaron.',
                        'Riesgo crítico: acepta que un menor salga sin control ni registro del Club.'],
                    ['Le digo que no se puede y no le explico por qué.',
                        'Niega sin explicar; el acudiente no entiende la norma y se molesta.'],
                    ['Le digo que un entrenador lo puede llevar en su carro.',
                        'Riesgo crítico: deja a un menor a solas con un adulto en un vehículo particular sin protocolo.'],
                ]),
                self::s('En la Copa, una delegación de otro país llega a la una de la mañana al hotel y su reserva no aparece. ¿Qué haces?', [
                    ['Los atiendo en persona, confirmo con el hotel, consigo habitaciones mientras se aclara y le informo al coordinador del torneo con los datos del caso.',
                        'Servicio y resolución con iniciativa: atiende al cliente en el momento y coordina con el torneo.', true],
                    ['Les digo que esperen en el lobby hasta que abra la oficina.',
                        'Deja a la delegación sin respuesta durante la noche.'],
                    ['Les digo que el error es del hotel y que hablen con ellos.',
                        'Traslada el problema; la delegación queda sola.'],
                    ['Los mando a otro hotel y no le informo a nadie.',
                        'Lo soluciona a medias y sin dejar registro; caos al otro día.'],
                ]),
                self::s('Un compañero cierra muchas ventas prometiendo cosas que el campamento no incluye (transporte, kit completo). ¿Qué haces?', [
                    ['Hablo con él en privado; si sigue, lo informo al coordinador, porque esas promesas terminan en reclamos de las familias.',
                        'Integridad y trabajo en equipo: cuida la promesa al cliente y lo lleva por el canal correcto.', true],
                    ['Hago lo mismo: así cumplo mi meta.',
                        'Falta ética: vende con promesas falsas.'],
                    ['No digo nada: cada quien vende como quiere.',
                        'Tolera una práctica engañosa en el área.'],
                    ['Lo acuso en el grupo de WhatsApp de toda el área.',
                        'Expone al compañero en público sin hablar antes con él.'],
                ]),
                self::s('Una mamá pide la devolución completa del campamento porque la niña se enfermó y no pudo asistir los primeros 3 días. ¿Qué haces?', [
                    ['La escucho con empatía, reviso la política de devoluciones y le ofrezco la opción que corresponde (abono, reprogramación o devolución parcial), dejándolo por escrito.',
                        'Servicio con empatía y claridad: escucha y aplica la política con criterio y transparencia.', true],
                    ['Le digo que no hay devoluciones y ya.',
                        'Respuesta rígida sin revisar el caso.'],
                    ['Le devuelvo todo para que no se moleste, aunque la política diga otra cosa.',
                        'Se salta la política para evitar el conflicto; trato desigual con otros acudientes.'],
                    ['Le digo que lo revise con contabilidad y no le hago seguimiento.',
                        'Traslada el caso y lo abandona.'],
                ]),
                self::s('La dirección te pide ideas para vender más el programa de vacaciones a las familias que ya están en el Club. ¿Qué propones?', [
                    ['Un beneficio para hermanos y para quien inscriba temprano, una campaña por WhatsApp a las familias que dieron autorización de contacto y una meta medible por semana.',
                        'Propuesta creativa orientada a resultados, respetando la autorización de contacto de cada familia.', true],
                    ['Mandar mensajes a todos los números del Club, incluso a los que pidieron no recibir publicidad.',
                        'Falta ética: contacta a acudientes que pidieron no recibir mensajes.'],
                    ['Poner un aviso en la cartelera de la sede.',
                        'Acción mínima y de poco alcance.'],
                    ['Esperar a que marketing haga la campaña.',
                        'Pasividad: depende de otra área para vender.'],
                ]),
                self::s('Una empresa quiere patrocinar un campamento y te pide la lista de los niños inscritos con los teléfonos de sus padres "para enviarles un regalo". ¿Qué haces?', [
                    ['Le explico que no compartimos datos personales, le propongo que el Club entregue los regalos o que su marca aparezca en las comunicaciones oficiales, y lo informo a dirección.',
                        'Protección de datos y habeas data con una propuesta alternativa; comunica a dirección.', true],
                    ['Se la envío: el patrocinio es importante y es para regalos.',
                        'Riesgo crítico: entrega datos personales de menores y de sus padres a un tercero.'],
                    ['Le envío solo los teléfonos de los padres, sin los nombres de los niños.',
                        'Riesgo crítico: comparte datos personales sin permiso de sus titulares.'],
                    ['Le digo que no y se pierde el patrocinio.',
                        'Rechazo correcto pero sin alternativa comercial.'],
                ]),
            ],

            self::ING_SIT => [
                self::s('Viernes, 6 p. m. La dirección te pide subir "ya mismo" a producción un cambio en el módulo de pagos que no has probado. ¿Qué haces?', [
                    ['Explico el riesgo, propongo subirlo el lunes temprano después de probarlo, o hoy solo si hay pruebas y un plan para revertirlo, y dejo la decisión por escrito.',
                        'Criterio técnico y comunicación clara: planifica la entrega con pruebas y un plan para revertir.', true],
                    ['Lo subo de una vez: la dirección manda.',
                        'Cede a la presión y expone los pagos a un fallo en fin de semana.'],
                    ['Me niego y no doy ninguna alternativa.',
                        'Bloquea sin alternativas; choque con la dirección.'],
                    ['Lo subo y apago las alertas para que no me molesten el fin de semana.',
                        'Falta ética: oculta los fallos de producción.'],
                ]),
                self::s('En un repositorio público del Club encuentras un archivo .env con la clave de la base de datos y la llave de la pasarela de pagos. ¿Qué haces?', [
                    ['Revoco y cambio las claves de inmediato, las saco del repositorio y de su historial, reviso los accesos recientes y aviso al líder y a la dirección.',
                        'Iniciativa y protección de datos: contiene el incidente con un procedimiento claro y lo comunica.', true],
                    ['Borro el archivo con un commit y sigo trabajando.',
                        'Riesgo crítico: las claves siguen activas y en el historial; el incidente queda abierto.'],
                    ['Le aviso al compañero que lo subió para que él vea qué hace.',
                        'Delega un incidente grave sin asegurarse de que se resuelva.'],
                    ['Vuelvo privado el repositorio y no digo nada.',
                        'Oculta un incidente; las claves siguen activas.'],
                ]),
                self::s('Te piden un reporte de asistencia de los deportistas para un patrocinador. ¿Qué entregas?', [
                    ['Datos agregados por categoría y sede, sin nombres ni documentos de menores, y valido el alcance con dirección antes de enviarlo.',
                        'Protección de datos y criterio: anonimiza, valida el alcance y coordina con dirección.', true],
                    ['La tabla completa con nombres, documentos y teléfonos: es más fácil.',
                        'Riesgo crítico: entrega datos personales de menores a un tercero.'],
                    ['Le doy acceso directo a la base de datos para que saque lo que quiera.',
                        'Riesgo crítico: abre la base de datos a un tercero sin control.'],
                    ['Le digo que no y no ofrezco nada.',
                        'Rechazo correcto pero sin alternativa; el patrocinador queda sin respuesta.'],
                ]),
                self::s('El CRM se cae los lunes a las 7 a. m., cuando todas las sedes registran asistencia. ¿Qué haces?', [
                    ['Reviso los logs y las métricas del servidor de esos lunes, reproduzco la carga, encuentro el cuello de botella y propongo el cambio con datos de antes y después.',
                        'Analiza con evidencia y métricas; propuesta de mejora medible.', true],
                    ['Reinicio el servidor cada lunes a las 6:50 a. m.',
                        'Parche que oculta el problema sin entenderlo.'],
                    ['Pido un servidor más grande.',
                        'Gasta sin diagnóstico.'],
                    ['Le pido a las sedes que registren a otra hora.',
                        'Traslada el problema a los usuarios.'],
                ]),
                self::s('Un compañero subió código con un error que dañó las inscripciones de la mañana. En el chat todos preguntan quién fue. ¿Qué haces?', [
                    ['Primero restauro el servicio con la versión anterior, después reviso el error con él en privado y propongo una prueba automática para que no se repita.',
                        'Trabajo en equipo orientado a resultados: restaura, colabora con el compañero y propone una mejora.', true],
                    ['Escribo en el chat que fue él.',
                        'Expone al compañero en público antes de resolver.'],
                    ['Arreglo el error en silencio, sin decirle nada.',
                        'Lo resuelve solo; el compañero no aprende y puede repetirse.'],
                    ['Espero a que él lo arregle.',
                        'Pasividad mientras el sistema sigue dañado.'],
                ]),
                self::s('La dirección pide "un sistema para que los padres vean el progreso de sus hijos", sin más detalles. ¿Cómo arrancas?', [
                    ['Me reúno con la dirección y con algunos padres, defino lo mínimo que resuelve la necesidad, hago un prototipo y lo pruebo con un grupo antes de construir todo.',
                        'Escucha a las familias, planifica por etapas e innova con un prototipo.', true],
                    ['Empiezo a programar todo lo que se me ocurra.',
                        'Construye sin entender la necesidad; alto riesgo de rehacer.'],
                    ['Compro una plataforma costosa sin consultarlo.',
                        'Decide un gasto grande sin consulta.'],
                    ['Espero a que me den un documento con todo especificado.',
                        'Pasividad ante una necesidad poco definida.'],
                ]),
                self::s('Un padre te escribe por WhatsApp para que le cambies la contraseña de la cuenta de su hijo en el portal del deportista. ¿Qué haces?', [
                    ['Verifico su identidad por el canal oficial, confirmo que es el acudiente registrado y le envío un enlace de restablecimiento al correo registrado.',
                        'Procedimiento de seguridad y servicio: verifica la identidad antes de actuar y protege la información confidencial del menor.', true],
                    ['Le cambio la contraseña y se la mando por WhatsApp: seguro es el papá.',
                        'Riesgo crítico: entrega el acceso a la cuenta de un menor sin verificar la identidad.'],
                    ['Le digo que no se puede y que escriba a soporte.',
                        'Atención fría; no le indica cómo resolverlo.'],
                    ['Le paso mi usuario de administrador para que entre él mismo.',
                        'Riesgo crítico: comparte credenciales de administrador.'],
                ]),
                self::s('Te llega un correo que parece del banco del Club pidiendo "confirmar la cuenta" en un enlace. ¿Qué haces?', [
                    ['No abro el enlace, verifico el remitente y el dominio, reporto el intento de phishing y aviso a administración para que nadie caiga.',
                        'Criterio de seguridad: verifica, colabora avisando al resto y protege la información confidencial.', true],
                    ['Abro el enlace para ver qué es, sin poner datos.',
                        'Riesgo innecesario: puede descargar software malicioso.'],
                    ['Lo borro y no digo nada.',
                        'Se protege solo; los demás pueden caer.'],
                    ['Lo reenvío a todos preguntando si es real.',
                        'Multiplica la exposición al engaño.'],
                ]),
            ],
        ];
    }

    private static function s(string $enunciado, array $opciones): array
    {
        return ['enunciado' => $enunciado, 'opciones' => $opciones];
    }
}
