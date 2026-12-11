<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCabRavenRequest;
use App\Services\Cab\CabRaven\CabRavenService;
use App\Support\DocumentoBrasileiro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Landing da parceria CAB + Raven (clone de gestaoemrota.com.br/cabraven/cab.php).
 * Página fora do menu.
 *
 * Fluxo do pré-cadastro (um POST só ao CRM, que decide):
 *  - assinante CAB ativo     → abre o WhatsApp da equipe com os dados;
 *  - não é assinante ativo   → o CRM já cria o lead e a página mostra o sucesso;
 *  - CRM fora do ar, com erro
 *    ou não configurado      → WhatsApp, para nenhum cadastro se perder.
 */
class CabRavenController extends Controller
{
    public function __construct(
        private CabRavenService $service,
    ) {}

    /** Sessão do fluxo novo: serial que chegou pelo POST da Raven e foi trocado pelo código. */
    public const SESSAO_RAVEN = 'cabraven_raven';

    /**
     * Link antigo /cabraven/{maquina}/{identificador}: os dois vão em campos ocultos.
     * /cabraven sem nada: se a sessão tiver o serial do fluxo novo, ele segue pelo
     * servidor (nada no HTML); assinante ativo vê o atendimento no WhatsApp.
     */
    public function index(Request $request, ?string $maquina = null, ?string $identificador = null): View|RedirectResponse
    {
        // Link assinado da Raven: /cabraven?sn={serial}&sig={assinatura}.
        if ($maquina === null && ($request->query->has('sn') || $request->query->has('sig'))) {
            return $this->linkAssinado((string) $request->query('sn', ''), (string) $request->query('sig', ''));
        }

        $sessao = $maquina === null ? session(self::SESSAO_RAVEN) : null;

        return view('cabraven', [
            'ravenMaquina' => $maquina,
            'ravenIdentificador' => $identificador,
            'ravenAssinante' => is_array($sessao) && ($sessao['situacao'] ?? null) === 'assinante_ativo',
            'whatsappAssinante' => $this->service->whatsappAssinanteUrl(),
        ]);
    }

    /**
     * O CRM confere a assinatura (a chave fica só lá) e registra o serial.
     * Válida: serial vai para a sessão; sempre volta para /cabraven sem nada no endereço.
     */
    private function linkAssinado(string $serial, string $assinatura): RedirectResponse
    {
        $formatoOk = preg_match('/^'.CabRavenService::FORMATO_MAQUINA.'$/', $serial) === 1
            && preg_match('/^'.CabRavenService::FORMATO_ASSINATURA.'$/', $assinatura) === 1;

        if (! $formatoOk) {
            session()->forget(self::SESSAO_RAVEN);
            Log::channel('cab')->info('cabraven_link_assinado', ['resultado' => 'mal_formado']);

            return redirect()->route('cabraven');
        }

        $atual = session(self::SESSAO_RAVEN);

        // F5 / voltar no mesmo link: já conferido nesta sessão, não conta de novo.
        if (is_array($atual)
            && hash_equals((string) ($atual['maquina'] ?? ''), $serial)
            && hash_equals((string) ($atual['assinatura'] ?? ''), $assinatura)) {
            return redirect()->route('cabraven');
        }

        $raven = $this->service->validarAssinatura($serial, $assinatura);

        if ($raven === null) {
            session()->forget(self::SESSAO_RAVEN);
        } else {
            session()->put(self::SESSAO_RAVEN, [
                'maquina' => $raven['maquina'],
                'identificador' => null,
                'assinatura' => $assinatura,
                'situacao' => $raven['situacao'],
            ]);
        }

        Log::channel('cab')->info('cabraven_link_assinado', ['resultado' => $raven === null ? 'recusado' : 'ok']);

        return redirect()->route('cabraven');
    }

    /**
     * URL que o CRM devolveu à Raven. Troca o código pelo serial (uso único),
     * guarda na sessão e abre /cabraven sem nada no endereço.
     */
    public function acesso(string $codigo): RedirectResponse
    {
        $atual = session(self::SESSAO_RAVEN);

        // Voltar/F5 no mesmo link: o código já foi trocado nesta sessão, o serial continua valendo.
        if (is_array($atual) && hash_equals((string) ($atual['codigo'] ?? ''), $codigo)) {
            return redirect()->route('cabraven');
        }

        $raven = $this->service->trocarCodigo($codigo);

        if ($raven === null) {
            session()->forget(self::SESSAO_RAVEN);
        } else {
            session()->put(self::SESSAO_RAVEN, $raven + ['codigo' => $codigo]);
        }

        Log::channel('cab')->info('cabraven_acesso', ['resultado' => $raven === null ? 'recusado' : 'ok']);

        return redirect()->route('cabraven');
    }

    /**
     * Preenchimento automático da razão social a partir do CNPJ (dados da Receita Federal).
     */
    public function cnpj(string $cnpj): JsonResponse
    {
        if (! DocumentoBrasileiro::cnpjValido($cnpj)) {
            return response()->json(['message' => 'CNPJ inválido.'], 422);
        }

        $resultado = $this->service->lookupCnpj($cnpj);

        if ($resultado === null) {
            return response()->json(['message' => 'Consulta à Receita Federal indisponível no momento.'], 503);
        }

        if ($resultado['status'] === 'not_found') {
            return response()->json(['message' => 'CNPJ não encontrado na Receita Federal.'], 404);
        }

        return response()->json([
            'razao_social' => $resultado['razao_social'],
            'nome_fantasia' => $resultado['nome_fantasia'],
            'situacao' => $resultado['situacao'],
        ]);
    }

    public function store(StoreCabRavenRequest $request): RedirectResponse
    {
        /** @var array{tipo_documento: string, nome: string, documento: string, whatsapp: string, email: string, raven_maquina?: ?string, raven_identificador?: ?string} $dados */
        $dados = $request->safe()->only(['tipo_documento', 'nome', 'documento', 'whatsapp', 'email', 'raven_maquina', 'raven_identificador']);
        $maquina = $dados['raven_maquina'] ?? null;
        $identificador = $dados['raven_identificador'] ?? null;

        // Fluxo novo: o serial veio do POST da Raven e está na sessão (nunca no HTML).
        // O código vai junto como prova; o redirect volta para /cabraven limpo.
        $sessao = session(self::SESSAO_RAVEN);
        // Link assinado: a assinatura vai como prova no lugar do código.
        if ($maquina === null && is_array($sessao) && isset($sessao['maquina'])
            && (isset($sessao['codigo']) || isset($sessao['assinatura']))) {
            $dados['raven_maquina'] = $sessao['maquina'];
            $dados['raven_identificador'] = $sessao['identificador'] ?? null;
            if (isset($sessao['codigo'])) {
                $dados['raven_codigo'] = $sessao['codigo'];
            }
            if (isset($sessao['assinatura'])) {
                $dados['raven_assinatura'] = $sessao['assinatura'];
            }
        }

        $resultado = $this->service->submit($dados);

        // Sem dados pessoais no log: só o tipo de documento e o resultado.
        Log::channel('cab')->info('cabraven_pre_cadastro', [
            'tipo_documento' => $dados['tipo_documento'],
            'resultado' => $resultado ?? 'indefinido',
            'raven_maquina' => ($dados['raven_maquina'] ?? null) !== null,
        ]);

        // Volta para o mesmo link: máquina e identificador continuam na página se a pessoa enviar de novo.
        // A validação exige os dois juntos.
        $link = $maquina !== null && $identificador !== null
            ? route('cabraven.raven', ['maquina' => $maquina, 'identificador' => $identificador])
            : route('cabraven');
        $redirect = redirect()->to($link.'#cadastro');

        if ($resultado === 'lead') {
            return $redirect->with('cabraven_sucesso', true);
        }

        return $redirect->with('cabraven_whatsapp', $this->service->whatsappUrl($dados, $resultado === 'cliente'));
    }
}
