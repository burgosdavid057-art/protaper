<?php

namespace Tests\Unit;

use App\Services\ClaudeClient;
use App\Services\ClienteIA;
use App\Services\GroqClient;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Support\Sleep;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Tests\TestCase;

/**
 * El cliente de Claude habla con la API por el SDK oficial; aquí el transporte
 * HTTP es falso: se ve lo que se envía y se decide lo que vuelve.
 */
class ClaudeClientTest extends TestCase
{
    /** @var list<array> cuerpos JSON enviados */
    private array $enviados = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.key' => 'clave-de-prueba', 'services.anthropic.model' => 'claude-haiku-5-5']);
        Sleep::fake();
    }

    /** @param list<ResponseInterface> $respuestas */
    private function cliente(array $respuestas): ClaudeClient
    {
        $transporte = new class($respuestas, $this->enviados) implements ClientInterface {
            public function __construct(private array $respuestas, private array &$enviados) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->enviados[] = json_decode((string) $request->getBody(), true)
                    + ['_workspace' => $request->getHeaderLine('anthropic-workspace-id')];

                return array_shift($this->respuestas);
            }
        };

        return new ClaudeClient($transporte);
    }

    private static function mensaje(string $texto, string $stop = 'end_turn'): Psr7Response
    {
        return new Psr7Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-haiku-5-5',
            'content' => [
                ['type' => 'thinking', 'thinking' => '', 'signature' => 'x'],
                ['type' => 'text', 'text' => $texto],
            ],
            'stop_reason' => $stop, 'stop_sequence' => null,
            'usage' => ['input_tokens' => 120, 'output_tokens' => 80],
        ]));
    }

    public function test_responde_con_la_forma_de_groq_y_saca_el_json_del_bloque_de_codigo(): void
    {
        $r = $this->cliente([self::mensaje("```json\n{\"nivel\": \"alto\"}\n```")])
            ->chat('Eres evaluador.', 'Analiza.', 0.4, 1800, true, 'low');

        $this->assertTrue($r->successful());
        $this->assertSame('{"nivel": "alto"}', $r->json('choices.0.message.content'));

        $cuerpo = $this->enviados[0];
        $this->assertSame('claude-haiku-5-5', $cuerpo['model']);
        $this->assertSame('low', $cuerpo['output_config']['effort']);
        // Haiku 5.5 rechaza temperature distinta de la de fábrica.
        $this->assertArrayNotHasKey('temperature', $cuerpo);
        // Margen para el pensamiento: la respuesta no se queda sin tokens.
        $this->assertGreaterThan(1800, $cuerpo['max_tokens']);
        $this->assertStringContainsString('objeto JSON', $cuerpo['system']);
    }

    public function test_sin_json_devuelve_el_texto_tal_cual(): void
    {
        $r = $this->cliente([self::mensaje('Encaja bien con el grupo { sub-12 }.')])
            ->chat('s', 'u', 0.4, 600);

        $this->assertSame('Encaja bien con el grupo { sub-12 }.', $r->json('choices.0.message.content'));
        $this->assertStringNotContainsString('JSON', $this->enviados[0]['system']);
    }

    public function test_ante_429_espera_lo_que_pide_la_api_y_reintenta(): void
    {
        $limite = new Psr7Response(429, ['retry-after' => '7', 'Content-Type' => 'application/json'],
            json_encode(['type' => 'error', 'error' => ['type' => 'rate_limit_error', 'message' => 'Rate limited']]));

        $r = $this->cliente([$limite, self::mensaje('{"ok": true}')])->chat('s', 'u', 0.2, 500, true);

        $this->assertTrue($r->successful());
        $this->assertCount(2, $this->enviados);
        Sleep::assertSequence([Sleep::for(7500)->milliseconds()]);
    }

    public function test_desde_el_navegador_no_espera_y_devuelve_el_429_con_su_retry_after(): void
    {
        $limite = new Psr7Response(429, ['retry-after' => '12', 'Content-Type' => 'application/json'],
            json_encode(['type' => 'error', 'error' => ['type' => 'rate_limit_error', 'message' => 'Rate limited']]));

        $r = $this->cliente([$limite])->chat('s', 'u', 0.2, 500, true, 'low', 0);

        $this->assertSame(429, $r->status());
        $this->assertSame(12.5, GroqClient::segundosDeEspera($r));
        Sleep::assertNeverSlept();
    }

    public function test_una_negativa_del_modelo_es_un_fallo_no_una_respuesta_vacia(): void
    {
        $r = $this->cliente([self::mensaje('', 'refusal')])->chat('s', 'u', 0.2, 500, true);

        $this->assertTrue($r->failed());
    }

    public function test_la_foto_viaja_como_imagen_en_base64(): void
    {
        $r = $this->cliente([self::mensaje('{"estado": "cumple", "evidencia": "fondo blanco"}')])
            ->vision('qwen/qwen3.8-27b', 'Evalúa la foto.', 'data:image/jpeg;base64,QUJD');

        $this->assertSame('cumple', json_decode($r->json('choices.0.message.content'), true)['estado']);
        $bloques = $this->enviados[0]['messages'][0]['content'];
        $this->assertSame(['type' => 'base64', 'data' => 'QUJD', 'media_type' => 'image/jpeg'], array_intersect_key($bloques[0]['source'], array_flip(['type', 'data', 'media_type'])));
        $this->assertSame('claude-haiku-5-5', $this->enviados[0]['model']);
    }

    public function test_una_clave_de_organizacion_manda_su_workspace(): void
    {
        $this->cliente([self::mensaje('ok')])->chat('s', 'u', 0.2, 200);
        $this->assertSame('', $this->enviados[0]['_workspace']);

        config(['services.anthropic.workspace' => 'wrkspc_prueba']);
        $this->enviados = [];
        $this->cliente([self::mensaje('ok')])->chat('s', 'u', 0.2, 200);
        $this->assertSame('wrkspc_prueba', $this->enviados[0]['_workspace']);
    }

    public function test_el_env_decide_el_proveedor(): void
    {
        config(['services.ia.proveedor' => 'claude']);
        $this->assertInstanceOf(ClaudeClient::class, app(ClienteIA::class));

        config(['services.ia.proveedor' => 'groq']);
        $this->assertInstanceOf(GroqClient::class, app(ClienteIA::class));
    }
}
