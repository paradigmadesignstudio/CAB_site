<?php

namespace App\Services\Cab\CabRaven;

use App\Services\Cab\CabApiClient;
use App\Support\DocumentoBrasileiro;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Parceria CAB + Raven: pergunta ao CRM se o documento é de assinante ativo
 * (ou já cria o lead) e monta o link do WhatsApp.
 */
class CabRavenService
{
    /** Número da máquina no link /cabraven/{maquina}/{identificador}; o mesmo formato que o CRM aceita. */
    public const FORMATO_MAQUINA = '[0-9]{1,20}';

    /** Identificador no link /cabraven/{maquina}/{identificador} (ex.: PIi4ZV4yipF_6nEe); o mesmo formato que o CRM aceita. */
    public const FORMATO_IDENTIFICADOR = '[A-Za-z0-9_-]{1,64}';

    public function __construct(
        private CabApiClient $api,
    ) {}

    /** Código de uso único da URL que o CRM devolve à Raven (/cabraven/a/{codigo}); o mesmo formato do CRM. */
    public const FORMATO_CODIGO = '[A-Za-z0-9]{40}';

    /**
     * Troca o código de uso único pelo serial no CRM (uma vez só).
     *
     * @return array{maquina: string, identificador: ?string, situacao: string}|null
     *         null = código usado, expirado, desconhecido, CRM fora do ar ou não configurado
     */
    public function trocarCodigo(string $codigo): ?array
    {
        if (! $this->configured()) {
            return null;
        }

        try {
            $response = $this->crm()->post(rtrim($this->api->buildUrl((string) config('cab.endpoints.cabraven')), '/').'/codigo', ['codigo' => $codigo]);
        } catch (\Throwable $exception) {
            Log::channel('cab')->error('cabraven_codigo_error', ['message' => $exception->getMessage()]);

            return null;
        }

        $serial = $response->json('serial');

        if (! $response->successful() || ! is_string($serial) || preg_match('/^'.self::FORMATO_MAQUINA.'$/', $serial) !== 1) {
            // Sem código nem serial no log.
            Log::channel('cab')->info('cabraven_codigo_recusado', ['http_status' => $response->status()]);

            return null;
        }

        $identificador = $response->json('identificador');

        return [
            'maquina' => $serial,
            'identificador' => is_string($identificador) && preg_match('/^'.self::FORMATO_IDENTIFICADOR.'$/', $identificador) === 1 ? $identificador : null,
            'situacao' => (string) $response->json('situacao'),
        ];
    }

    /** Assinatura do link /cabraven?sn=&sig= (12 bytes em base64url sem "="). */
    public const FORMATO_ASSINATURA = '[A-Za-z0-9_-]{16}';

    /**
     * Link assinado da Raven: o CRM (que tem a chave) confere a assinatura e registra o serial.
     *
     * @return array{maquina: string, identificador: null, situacao: string}|null
     *         null = assinatura inválida, CRM fora do ar ou não configurado
     */
    public function validarAssinatura(string $serial, string $assinatura): ?array
    {
        if (! $this->configured()) {
            return null;
        }

        try {
            $response = $this->crm()->post(rtrim($this->api->buildUrl((string) config('cab.endpoints.cabraven')), '/').'/assinatura', ['sn' => $serial, 'sig' => $assinatura]);
        } catch (\Throwable $exception) {
            Log::channel('cab')->error('cabraven_assinatura_error', ['message' => $exception->getMessage()]);

            return null;
        }

        if (! $response->successful() || $response->json('serial') !== $serial) {
            // Sem serial nem assinatura no log.
            Log::channel('cab')->info('cabraven_assinatura_recusada', ['http_status' => $response->status()]);

            return null;
        }

        return ['maquina' => $serial, 'identificador' => null, 'situacao' => (string) $response->json('situacao')];
    }

    /**
     * Cliente HTTP das chamadas ao CRM. Se o endereço do .env vier com http://, o CRM
     * redireciona para https: "strict" mantém o POST (sem ele vira GET e o CRM devolve 405);
     * só redireciona para https, nunca de volta para http.
     */
    private function crm(): PendingRequest
    {
        return Http::timeout(min(10, (int) config('cab.timeout', 30)))
            ->withOptions(['allow_redirects' => ['max' => 3, 'strict' => true, 'referer' => false, 'protocols' => ['https']]])
            ->withToken((string) config('cab.site_token'))
            ->acceptJson()
            ->asJson();
    }

    public function configured(): bool
    {
        return (bool) config('cab.enabled')
            && trim((string) config('cab.endpoints.cabraven')) !== ''
            && trim((string) config('cab.site_token')) !== '';
    }

    /**
     * Um POST só ao CRM: ele responde se o documento é de assinante ativo ou cria o lead.
     *
     * @param  array{tipo_documento: string, nome: string, documento: string, whatsapp: string, email: string, raven_maquina?: ?string, raven_identificador?: ?string}  $dados
     * @return 'cliente'|'lead'|null null = não foi possível saber (não configurado, fora do ar,
     *                               erro ou resposta em formato desconhecido)
     */
    public function submit(array $dados): ?string
    {
        // raven_codigo (opcional) acompanha o serial que veio da sessão do fluxo novo.
        if (! $this->configured()) {
            return null;
        }

        try {
            $response = $this->crm()->post($this->api->buildUrl((string) config('cab.endpoints.cabraven')), array_filter([
                    'tipo_documento' => $dados['tipo_documento'],
                    'documento' => DocumentoBrasileiro::digitos($dados['documento']),
                    'nome' => $dados['nome'],
                    'email' => $dados['email'],
                    'whatsapp' => $dados['whatsapp'],
                    // Só vão quando a pessoa chegou pelo link da Raven.
                    'raven_maquina' => $dados['raven_maquina'] ?? null,
                    'raven_identificador' => $dados['raven_identificador'] ?? null,
                    // Prova de que o serial veio do POST da Raven (/cabraven/a/{codigo}).
                    'raven_codigo' => $dados['raven_codigo'] ?? null,
                    // Prova pelo link assinado (/cabraven?sn=&sig=).
                    'raven_assinatura' => $dados['raven_assinatura'] ?? null,
                ], fn ($valor) => $valor !== null));
        } catch (\Throwable $exception) {
            Log::channel('cab')->error('cabraven_crm_error', ['message' => $exception->getMessage()]);

            return null;
        }

        // Sem corpo nem URL no log: a resposta de validação pode ecoar dados pessoais.
        if (! $response->successful()) {
            Log::channel('cab')->warning('cabraven_crm_failed', ['http_status' => $response->status()]);

            return null;
        }

        if ($response->json('cliente') === true) {
            return 'cliente';
        }

        if ($response->json('cliente') === false && in_array($response->json('lead'), ['criado', 'existente'], true)) {
            return 'lead';
        }

        Log::channel('cab')->warning('cabraven_crm_unknown_format', ['http_status' => $response->status()]);

        return null;
    }

    /**
     * Consulta dados públicos do CNPJ (Receita Federal) via BrasilAPI / ReceitaWS.
     *
     * @return array{status: 'ok', razao_social: string, nome_fantasia: string, situacao: string}|array{status: 'not_found'}|null
     *         null = nenhum serviço respondeu (tentar de novo depois)
     */
    public function lookupCnpj(string $cnpj): ?array
    {
        $digitos = DocumentoBrasileiro::digitos($cnpj);
        $cacheKey = 'cabraven.cnpj:'.$digitos;

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $resultado = $this->fetchCnpj($digitos);

        if ($resultado !== null) {
            Cache::put($cacheKey, $resultado, $resultado['status'] === 'ok' ? now()->addDay() : now()->addHour());
        }

        return $resultado;
    }

    /**
     * @return array{status: 'ok', razao_social: string, nome_fantasia: string, situacao: string}|array{status: 'not_found'}|null
     */
    private function fetchCnpj(string $digitos): ?array
    {
        $naoEncontrado = false;

        foreach ((array) config('cab.cabraven.cnpj_lookup_urls') as $template) {
            $url = str_replace('{cnpj}', $digitos, trim((string) $template));

            if ($url === '') {
                continue;
            }

            try {
                $response = Http::timeout(8)->acceptJson()->get($url);
            } catch (\Throwable $exception) {
                Log::channel('cab')->warning('cabraven_cnpj_lookup_error', [
                    'host' => parse_url($url, PHP_URL_HOST),
                    'message' => $exception->getMessage(),
                ]);

                continue;
            }

            $json = $response->json();

            if ($response->status() === 404) {
                $naoEncontrado = true;

                continue;
            }

            if (! $response->successful() || ! is_array($json)) {
                Log::channel('cab')->warning('cabraven_cnpj_lookup_failed', [
                    'host' => parse_url($url, PHP_URL_HOST),
                    'http_status' => $response->status(),
                ]);

                continue;
            }

            // ReceitaWS responde 200 com status ERROR quando o CNPJ não existe.
            if (($json['status'] ?? null) === 'ERROR') {
                $naoEncontrado = true;

                continue;
            }

            $razaoSocial = trim((string) ($json['razao_social'] ?? $json['nome'] ?? ''));

            if ($razaoSocial === '') {
                continue;
            }

            return [
                'status' => 'ok',
                'razao_social' => $razaoSocial,
                'nome_fantasia' => trim((string) ($json['nome_fantasia'] ?? $json['fantasia'] ?? '')),
                'situacao' => strtoupper(trim((string) ($json['descricao_situacao_cadastral'] ?? $json['situacao'] ?? ''))),
            ];
        }

        return $naoEncontrado ? ['status' => 'not_found'] : null;
    }

    /**
     * @param  array{tipo_documento: string, nome: string, documento: string, whatsapp: string, email: string}  $dados
     * @param  bool  $assinanteConfirmado  true só quando o CRM confirmou assinatura ativa;
     *                                     sem confirmação (CRM fora do ar, erro) o texto fica neutro.
     */
    /** Assinante ativo que chegou pela máquina Raven: WhatsApp da equipe, sem formulário. */
    public function whatsappAssinanteUrl(): string
    {
        $numero = DocumentoBrasileiro::digitos((string) config('cab.cabraven.whatsapp'));

        return 'https://wa.me/'.$numero.'?text='.rawurlencode('Olá! Sou assinante CAB e cheguei pela máquina Raven. Quero ver minha condição na parceria CAB + Raven.');
    }

    public function whatsappUrl(array $dados, bool $assinanteConfirmado = false): string
    {
        $tipo = $dados['tipo_documento'];

        $mensagem = implode("\n", [
            $assinanteConfirmado
                ? 'Olá! Sou assinante CAB e quero ver minha condição na parceria CAB + Raven.'
                : 'Olá! Quero saber mais sobre a parceria CAB + Raven.',
            '',
            ($tipo === 'cnpj' ? 'Razão social: ' : 'Nome: ').$dados['nome'],
            strtoupper($tipo).': '.DocumentoBrasileiro::formatar($tipo, $dados['documento']),
            'WhatsApp: '.$dados['whatsapp'],
            'E-mail: '.$dados['email'],
        ]);

        $numero = DocumentoBrasileiro::digitos((string) config('cab.cabraven.whatsapp'));

        return 'https://wa.me/'.$numero.'?text='.rawurlencode($mensagem);
    }
}
