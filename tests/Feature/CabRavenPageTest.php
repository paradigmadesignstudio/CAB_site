<?php

namespace Tests\Feature;

use App\Support\DocumentoBrasileiro;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CabRavenPageTest extends TestCase
{
    private const URL = 'https://crm.test/api/v1/site/cabraven';

    /**
     * @return array<string, string>
     */
    private function payload(array $override = []): array
    {
        return array_merge([
            'tipo_documento' => 'cpf',
            'nome' => 'João da Silva',
            'documento' => '529.982.247-25',
            'whatsapp' => '(19) 99999-9999',
            'email' => 'joao@oficina.com.br',
            'consentimento' => '1',
            'site_empresa' => '',
        ], $override);
    }

    private function configureApi(): void
    {
        config([
            'cab.enabled' => true,
            'cab.endpoints.cabraven' => self::URL,
            'cab.site_token' => 't',
        ]);
    }

    #[Test]
    public function page_renders_cpf_cnpj_radio_instead_of_profile_select(): void
    {
        $this->get('/cabraven')
            ->assertOk()
            ->assertSee('<title>CAB + Raven | Seu próximo passo começa aqui</title>', false)
            ->assertSee('name="tipo_documento" value="cpf"', false)
            ->assertSee('name="tipo_documento" value="cnpj"', false)
            ->assertDontSee('name="cliente_cab"', false)
            ->assertDontSee('Selecione seu perfil');
    }

    #[Test]
    public function cab_client_is_sent_to_whatsapp_with_data(): void
    {
        $this->configureApi();
        Http::fake([self::URL => Http::response(['cliente' => true])]);

        $this->post('/cabraven', $this->payload())
            ->assertRedirect(route('cabraven').'#cadastro')
            ->assertSessionHas('cabraven_whatsapp', fn (string $url) => str_starts_with($url, 'https://wa.me/5519971659055?text=')
                && str_contains(rawurldecode($url), 'Sou assinante CAB')
                && str_contains(rawurldecode($url), 'CPF: 529.982.247-25')
                && str_contains(rawurldecode($url), 'Nome: João da Silva'))
            ->assertSessionMissing('cabraven_sucesso');
    }

    #[Test]
    public function non_client_becomes_a_crm_lead_in_a_single_authenticated_post(): void
    {
        $this->configureApi();
        Http::fake([self::URL => Http::response(['cliente' => false, 'lead' => 'criado'])]);

        $this->post('/cabraven', $this->payload(['tipo_documento' => 'cnpj', 'documento' => '11.222.333/0001-81', 'nome' => 'Oficina Teste Ltda']))
            ->assertRedirect(route('cabraven').'#cadastro')
            ->assertSessionHas('cabraven_sucesso', true)
            ->assertSessionMissing('cabraven_whatsapp');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === self::URL
            && $request->hasHeader('Authorization', 'Bearer t')
            && ! str_contains($request->url(), '11222333000181')
            && $request['documento'] === '11222333000181'
            && $request['tipo_documento'] === 'cnpj'
            && $request['nome'] === 'Oficina Teste Ltda'
            && $request['email'] === 'joao@oficina.com.br'
            && $request['whatsapp'] === '(19) 99999-9999');
    }

    #[Test]
    public function raven_link_keeps_machine_and_identifier_in_the_form(): void
    {
        $this->get('/cabraven/350003/PIi4ZV4yipF_6nEe')
            ->assertOk()
            ->assertSee('name="raven_maquina" value="350003"', false)
            ->assertSee('name="raven_identificador" value="PIi4ZV4yipF_6nEe"', false);

        $this->get('/cabraven')
            ->assertOk()
            ->assertDontSee('name="raven_maquina"', false)
            ->assertDontSee('name="raven_identificador"', false);
    }

    #[Test]
    public function malformed_raven_link_is_404(): void
    {
        // Só o número da máquina, sem identificador: formato antigo, não existe mais.
        $this->get('/cabraven/350003')->assertNotFound();
        $this->get('/cabraven/abc/PIi4ZV4yipF_6nEe')->assertNotFound();
        $this->get('/cabraven/'.str_repeat('9', 21).'/PIi4ZV4yipF_6nEe')->assertNotFound();
        $this->get('/cabraven/350003/'.str_repeat('a', 65))->assertNotFound();
        $this->get('/cabraven/350003/abc.def')->assertNotFound();
        $this->get('/cabraven/350003/PIi4ZV4yipF_6nEe/extra')->assertNotFound();
    }

    #[Test]
    public function machine_and_identifier_go_to_the_crm_and_back_to_the_same_link(): void
    {
        $this->configureApi();
        Http::fake([self::URL => Http::response(['cliente' => false, 'lead' => 'criado'])]);

        $this->post('/cabraven', $this->payload(['raven_maquina' => '350003', 'raven_identificador' => 'PIi4ZV4yipF_6nEe']))
            ->assertRedirect('/cabraven/350003/PIi4ZV4yipF_6nEe#cadastro')
            ->assertSessionHas('cabraven_sucesso', true);

        Http::assertSent(fn (Request $request) => $request['raven_maquina'] === '350003'
            && $request['raven_identificador'] === 'PIi4ZV4yipF_6nEe');
    }

    #[Test]
    public function form_without_machine_does_not_send_the_fields(): void
    {
        $this->configureApi();
        Http::fake([self::URL => Http::response(['cliente' => true])]);

        $this->post('/cabraven', $this->payload())->assertRedirect(route('cabraven').'#cadastro');

        Http::assertSent(fn (Request $request) => ! array_key_exists('raven_maquina', $request->data())
            && ! array_key_exists('raven_identificador', $request->data()));
    }

    #[Test]
    public function tampered_machine_is_rejected_without_calling_the_crm(): void
    {
        $this->configureApi();
        Http::fake();

        $this->post('/cabraven', $this->payload(['raven_maquina' => '../etc', 'raven_identificador' => 'PIi4ZV4yipF_6nEe']))
            ->assertSessionHasErrors('raven_maquina');

        $this->post('/cabraven', $this->payload(['raven_maquina' => '350003', 'raven_identificador' => '../etc']))
            ->assertSessionHasErrors('raven_identificador');

        // Um sem o outro também é link adulterado.
        $this->post('/cabraven', $this->payload(['raven_maquina' => '350003']))
            ->assertSessionHasErrors('raven_identificador');

        $this->post('/cabraven', $this->payload(['raven_identificador' => 'PIi4ZV4yipF_6nEe']))
            ->assertSessionHasErrors('raven_maquina');

        Http::assertNothingSent();
    }

    #[Test]
    public function existing_lead_is_also_success(): void
    {
        $this->configureApi();
        Http::fake([self::URL => Http::response(['cliente' => false, 'lead' => 'existente'])]);

        $this->post('/cabraven', $this->payload())
            ->assertSessionHas('cabraven_sucesso', true)
            ->assertSessionMissing('cabraven_whatsapp');
    }

    #[Test]
    public function crm_error_falls_back_to_whatsapp(): void
    {
        $this->configureApi();
        Http::fake([self::URL => Http::response('erro', 500)]);

        // Sem resposta do CRM não dá para afirmar que é assinante: texto neutro.
        $this->post('/cabraven', $this->payload())
            ->assertSessionHas('cabraven_whatsapp', fn (string $url) => ! str_contains(rawurldecode($url), 'Sou assinante CAB')
                && str_contains(rawurldecode($url), 'parceria CAB + Raven')
                && str_contains(rawurldecode($url), 'CPF: 529.982.247-25'))
            ->assertSessionMissing('cabraven_sucesso');
    }

    #[Test]
    public function crm_offline_falls_back_to_whatsapp(): void
    {
        $this->configureApi();
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->post('/cabraven', $this->payload())->assertSessionHas('cabraven_whatsapp');
    }

    #[Test]
    public function unknown_response_falls_back_to_whatsapp(): void
    {
        $this->configureApi();
        Http::fake([self::URL => Http::response(['ok' => true])]);

        $this->post('/cabraven', $this->payload())->assertSessionHas('cabraven_whatsapp');
    }

    #[Test]
    public function falls_back_to_whatsapp_without_calling_crm_when_not_configured(): void
    {
        Http::fake();

        $this->configureApi();
        config(['cab.site_token' => '']);
        $this->post('/cabraven', $this->payload())->assertSessionHas('cabraven_whatsapp');

        $this->configureApi();
        config(['cab.endpoints.cabraven' => '']);
        $this->post('/cabraven', $this->payload())->assertSessionHas('cabraven_whatsapp');

        Http::assertNothingSent();
    }

    #[Test]
    public function invalid_document_is_rejected(): void
    {
        $this->from('/cabraven')
            ->post('/cabraven', $this->payload(['documento' => '123.456.789-00']))
            ->assertRedirect('/cabraven')
            ->assertSessionHasErrors(['documento' => 'Informe um CPF válido.']);

        $this->from('/cabraven')
            ->post('/cabraven', $this->payload(['tipo_documento' => 'cnpj', 'documento' => '529.982.247-25']))
            ->assertSessionHasErrors(['documento' => 'Informe um CNPJ válido.']);

        $this->from('/cabraven')
            ->post('/cabraven', $this->payload(['tipo_documento' => '']))
            ->assertSessionHasErrors(['tipo_documento']);
    }

    #[Test]
    public function page_keeps_selected_type_after_failed_submission(): void
    {
        $this->withSession(['_old_input' => ['tipo_documento' => 'cnpj', 'nome' => 'Oficina X']])
            ->get('/cabraven')
            ->assertSee('value="cnpj" required checked', false)
            ->assertSee('>Razão social</label>', false)
            ->assertSee('placeholder="00.000.000/0000-00"', false)
            ->assertSee('value="Oficina X"', false);

        $this->withViewErrors(['documento' => 'Informe um CNPJ válido.'])
            ->view('cabraven')
            ->assertSee('<div class="alert" role="alert">', false)
            ->assertSee('Informe um CNPJ válido.');
    }

    #[Test]
    public function document_field_comes_before_name_field(): void
    {
        $html = $this->get('/cabraven')->getContent();

        $this->assertLessThan(strpos($html, 'id="nome"'), strpos($html, 'id="documento"'));
    }

    #[Test]
    public function cnpj_lookup_returns_company_name_from_brasilapi(): void
    {
        Http::fake(['brasilapi.com.br/*' => Http::response([
            'razao_social' => 'OFICINA TESTE LTDA',
            'nome_fantasia' => 'OFICINA TESTE',
            'descricao_situacao_cadastral' => 'ATIVA',
        ])]);

        $this->getJson('/cabraven/cnpj/11222333000181')
            ->assertOk()
            ->assertExactJson(['razao_social' => 'OFICINA TESTE LTDA', 'nome_fantasia' => 'OFICINA TESTE', 'situacao' => 'ATIVA']);

        // Segunda consulta vem do cache.
        $this->getJson('/cabraven/cnpj/11222333000181')->assertOk();
        Http::assertSentCount(1);
    }

    #[Test]
    public function cnpj_lookup_falls_back_to_receitaws(): void
    {
        Http::fake([
            'brasilapi.com.br/*' => Http::response('erro', 500),
            'receitaws.com.br/*' => Http::response(['status' => 'OK', 'nome' => 'OFICINA RESERVA LTDA', 'fantasia' => '', 'situacao' => 'ATIVA']),
        ]);

        $this->getJson('/cabraven/cnpj/11222333000181')
            ->assertOk()
            ->assertJsonPath('razao_social', 'OFICINA RESERVA LTDA');
    }

    #[Test]
    public function cnpj_lookup_handles_invalid_not_found_and_unavailable(): void
    {
        $this->getJson('/cabraven/cnpj/11222333000180')->assertStatus(422);

        Http::fake([
            'brasilapi.com.br/*' => Http::response(['message' => 'CNPJ não encontrado'], 404),
            'receitaws.com.br/*' => Http::response(['status' => 'ERROR', 'message' => 'CNPJ inválido']),
        ]);
        $this->getJson('/cabraven/cnpj/11222333000181')->assertNotFound()
            ->assertJsonPath('message', 'CNPJ não encontrado na Receita Federal.');
    }

    #[Test]
    public function cnpj_lookup_returns_503_when_services_are_down(): void
    {
        Http::fake(['*' => Http::response('erro', 500)]);

        $this->getJson('/cabraven/cnpj/11444777000161')->assertStatus(503);
    }

    #[Test]
    public function document_helper_validates_and_formats(): void
    {
        $this->assertTrue(DocumentoBrasileiro::cpfValido('52998224725'));
        $this->assertFalse(DocumentoBrasileiro::cpfValido('111.111.111-11'));
        $this->assertTrue(DocumentoBrasileiro::cnpjValido('11.222.333/0001-81'));
        $this->assertFalse(DocumentoBrasileiro::cnpjValido('11.222.333/0001-80'));
        $this->assertSame('529.982.247-25', DocumentoBrasileiro::formatar('cpf', '52998224725'));
        $this->assertSame('11.222.333/0001-81', DocumentoBrasileiro::formatar('cnpj', '11222333000181'));
    }

    #[Test]
    public function cabraven_is_not_linked_in_site_menu(): void
    {
        $this->get('/')->assertDontSee('/cabraven', false);
    }

    // ------------------------------------------------ entrada por POST da Raven (/cabraven/a/{codigo})

    private const CODIGO = 'Xk9Qe2r7Tb0Lm4NpZc8Wv1Ya6Hs3Jd5Fg0Ku2Rt9';

    private const CODIGO_URL = 'https://crm.test/api/v1/site/cabraven/codigo';

    #[Test]
    public function codigo_valido_guarda_serial_na_sessao_e_redireciona_para_cabraven_limpo(): void
    {
        $this->configureApi();
        Http::fake([self::CODIGO_URL => Http::response([
            'serial' => '350003', 'identificador' => 'PIi4ZV4yipF_6nEe', 'situacao' => 'ja_registrado', 'aceita_link_antigo' => true,
        ])]);

        $this->get('/cabraven/a/'.self::CODIGO)
            ->assertRedirect(route('cabraven'))
            ->assertSessionHas('cabraven_raven.maquina', '350003')
            ->assertSessionHas('cabraven_raven.codigo', self::CODIGO);

        Http::assertSent(fn (Request $request) => $request->url() === self::CODIGO_URL
            && $request->hasHeader('Authorization', 'Bearer t')
            && $request['codigo'] === self::CODIGO);

        $this->get('/cabraven')
            ->assertOk()
            ->assertSee('name="tipo_documento"', false)
            ->assertDontSee('350003')
            ->assertDontSee('name="raven_maquina"', false)
            ->assertDontSee(self::CODIGO);
    }

    #[Test]
    public function codigo_expirado_abre_formulario_sem_serial(): void
    {
        $this->configureApi();
        Http::fake([self::CODIGO_URL => Http::response(['message' => 'Código já usado ou expirado.', 'aceita_link_antigo' => true], 410)]);

        $this->withSession(['cabraven_raven' => ['maquina' => '999', 'identificador' => null, 'codigo' => 'x', 'situacao' => 'ja_registrado']])
            ->get('/cabraven/a/'.self::CODIGO)
            ->assertRedirect(route('cabraven'))
            ->assertSessionMissing('cabraven_raven');
    }

    #[Test]
    public function codigo_fora_do_formato_e_404(): void
    {
        $this->get('/cabraven/a/curto')->assertNotFound();
        $this->get('/cabraven/a/'.str_repeat('a', 41))->assertNotFound();
    }

    #[Test]
    public function envio_do_formulario_leva_serial_e_codigo_da_sessao(): void
    {
        $this->configureApi();
        Http::fake([self::URL => Http::response(['cliente' => false, 'lead' => 'criado'])]);

        $this->withSession(['cabraven_raven' => [
            'maquina' => '350003', 'identificador' => 'PIi4ZV4yipF_6nEe', 'codigo' => self::CODIGO, 'situacao' => 'ja_registrado',
        ]])
            ->post('/cabraven', $this->payload())
            ->assertRedirect(route('cabraven').'#cadastro')
            ->assertSessionHas('cabraven_sucesso', true);

        Http::assertSent(fn (Request $request) => $request->url() === self::URL
            && $request['raven_maquina'] === '350003'
            && $request['raven_identificador'] === 'PIi4ZV4yipF_6nEe'
            && $request['raven_codigo'] === self::CODIGO);
    }

    #[Test]
    public function assinante_ativo_ve_mensagem_e_whatsapp_sem_formulario(): void
    {
        $this->withSession(['cabraven_raven' => [
            'maquina' => '350003', 'identificador' => null, 'codigo' => self::CODIGO, 'situacao' => 'assinante_ativo',
        ]])
            ->get('/cabraven')
            ->assertOk()
            ->assertSee('Você já é assinante CAB')
            ->assertSee('https://wa.me/', false)
            ->assertDontSee('name="tipo_documento" value="cpf"', false);
    }

    #[Test]
    public function reabrir_o_mesmo_codigo_mantem_o_serial_da_sessao(): void
    {
        $this->configureApi();
        Http::fake([self::CODIGO_URL => Http::response(['message' => 'Código já usado ou expirado.', 'aceita_link_antigo' => true], 410)]);

        $this->withSession(['cabraven_raven' => ['maquina' => '350003', 'identificador' => null, 'codigo' => self::CODIGO, 'situacao' => 'ja_registrado']])
            ->get('/cabraven/a/'.self::CODIGO)
            ->assertRedirect(route('cabraven'))
            ->assertSessionHas('cabraven_raven.maquina', '350003');
    }

    // ------------------------------------------------ link assinado da Raven (/cabraven?sn=&sig=)

    private const ASSINATURA_URL = 'https://crm.test/api/v1/site/cabraven/assinatura';

    private const SIG = 'YtpZsO9qCgtHR1XO';

    #[Test]
    public function link_assinado_valido_guarda_serial_na_sessao_e_limpa_o_endereco(): void
    {
        $this->configureApi();
        Http::fake([self::ASSINATURA_URL => Http::response(['serial' => '350003', 'situacao' => 'ja_registrado'])]);

        $this->get('/cabraven?sn=350003&sig='.self::SIG)
            ->assertRedirect(route('cabraven'))
            ->assertSessionHas('cabraven_raven.maquina', '350003')
            ->assertSessionHas('cabraven_raven.assinatura', self::SIG);

        Http::assertSent(fn (Request $request) => $request->url() === self::ASSINATURA_URL
            && $request->hasHeader('Authorization', 'Bearer t')
            && $request['sn'] === '350003'
            && $request['sig'] === self::SIG);

        $this->get('/cabraven')->assertOk()->assertDontSee('350003')->assertDontSee(self::SIG)
            ->assertSee('name="tipo_documento" value="cpf"', false);
    }

    #[Test]
    public function link_assinado_invalido_abre_formulario_sem_serial(): void
    {
        $this->configureApi();
        Http::fake([self::ASSINATURA_URL => Http::response(['message' => 'Assinatura inválida.'], 403)]);

        $this->get('/cabraven?sn=350003&sig=AAAAAAAAAAAAAAAA')
            ->assertRedirect(route('cabraven'))
            ->assertSessionMissing('cabraven_raven');
    }

    #[Test]
    public function link_assinado_mal_formado_nem_consulta_o_crm(): void
    {
        $this->configureApi();
        Http::fake();

        $this->get('/cabraven?sn=35A&sig='.self::SIG)->assertRedirect(route('cabraven'))->assertSessionMissing('cabraven_raven');
        $this->get('/cabraven?sn=350003&sig=curta')->assertRedirect(route('cabraven'));

        Http::assertNothingSent();
    }

    #[Test]
    public function recarregar_o_mesmo_link_assinado_nao_conta_de_novo(): void
    {
        $this->configureApi();
        Http::fake();

        $this->withSession(['cabraven_raven' => ['maquina' => '350003', 'identificador' => null, 'assinatura' => self::SIG, 'situacao' => 'ja_registrado']])
            ->get('/cabraven?sn=350003&sig='.self::SIG)
            ->assertRedirect(route('cabraven'))
            ->assertSessionHas('cabraven_raven.maquina', '350003');

        Http::assertNothingSent();
    }

    #[Test]
    public function envio_do_formulario_leva_serial_e_assinatura_da_sessao(): void
    {
        $this->configureApi();
        Http::fake([self::URL => Http::response(['cliente' => false, 'lead' => 'criado'])]);

        $this->withSession(['cabraven_raven' => ['maquina' => '350003', 'identificador' => null, 'assinatura' => self::SIG, 'situacao' => 'ja_registrado']])
            ->post('/cabraven', $this->payload())
            ->assertRedirect(route('cabraven').'#cadastro');

        Http::assertSent(fn (Request $request) => $request->url() === self::URL
            && $request['raven_maquina'] === '350003'
            && $request['raven_assinatura'] === self::SIG
            && ! array_key_exists('raven_codigo', $request->data()));
    }

    #[Test]
    public function assinante_ativo_pelo_link_assinado_ve_whatsapp(): void
    {
        $this->configureApi();
        Http::fake([self::ASSINATURA_URL => Http::response(['serial' => '350003', 'situacao' => 'assinante_ativo'])]);

        $this->get('/cabraven?sn=350003&sig='.self::SIG);
        $this->get('/cabraven')->assertOk()->assertSee('Você já é assinante CAB');
    }

    /**
     * CAB_API_CABRAVEN com http:// fez o CRM redirecionar para https e o POST virar GET (405).
     * As três chamadas ao CRM seguem redirecionamento mantendo o POST, só para https.
     */
    #[Test]
    public function chamadas_ao_crm_mantem_o_post_no_redirecionamento(): void
    {
        $this->configureApi();
        $opcoes = [];
        Http::fake(function (Request $request, array $options) use (&$opcoes) {
            $opcoes[] = $options['allow_redirects'] ?? null;

            return Http::response(['serial' => '350003', 'situacao' => 'novo', 'cliente_cab' => false], 200);
        });

        $servico = app(\App\Services\Cab\CabRaven\CabRavenService::class);
        $servico->validarAssinatura('350003', self::SIG);
        $servico->trocarCodigo(self::CODIGO);
        $servico->submit([
            'tipo_documento' => 'cpf', 'documento' => '529.982.247-25', 'nome' => 'Teste',
            'email' => 'a@b.com', 'whatsapp' => '11988887766',
        ]);

        $this->assertCount(3, $opcoes);
        foreach ($opcoes as $redirecionamento) {
            $this->assertIsArray($redirecionamento);
            $this->assertTrue($redirecionamento['strict']);
            $this->assertSame(['https'], $redirecionamento['protocols']);
        }
    }
}
