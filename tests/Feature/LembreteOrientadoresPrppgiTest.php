<?php

namespace Tests\Feature;

use App\Mail\LembreteCertificadoOrientador;
use App\Models\Acao;
use App\Models\Atividade;
use App\Models\Certificado;
use App\Models\CertificadoModelo;
use App\Models\InfoExternaParticipante;
use App\Models\Instituicao;
use App\Models\Natureza;
use App\Models\Participante;
use App\Models\Perfil;
use App\Models\TipoNatureza;
use App\Models\UnidadeAdministrativa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class LembreteOrientadoresPrppgiTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $gestorPrppgi;

    private User $gestorOutraUnidade;

    private User $coordenador;

    private User $participanteComum;

    private TipoNatureza $tipoNaturezaPrppgi;

    private TipoNatureza $tipoNaturezaOutraUnidade;

    private CertificadoModelo $modeloPrppgi;

    private int $cpfSequence = 100000000;

    protected function setUp(): void
    {
        parent::setUp();

        Instituicao::unguarded(function () {
            Instituicao::updateOrCreate(['id' => 1], ['nome' => 'UFAPE', 'sigla' => 'UFAPE']);
            Instituicao::updateOrCreate(['id' => 2], ['nome' => 'Outras']);
        });

        UnidadeAdministrativa::unguarded(function () {
            UnidadeAdministrativa::updateOrCreate(['id' => 1], ['descricao' => 'PREG']);
            UnidadeAdministrativa::updateOrCreate(['id' => 2], ['descricao' => 'PREC']);
            UnidadeAdministrativa::updateOrCreate(['id' => 3], ['descricao' => 'PRPPGI']);
        });

        Perfil::unguarded(function () {
            Perfil::updateOrCreate(['id' => 1], ['nome' => 'Administrador']);
            Perfil::updateOrCreate(['id' => 2], ['nome' => 'Coordenador']);
            Perfil::updateOrCreate(['id' => 3], ['nome' => 'Gestor Institucional']);
            Perfil::updateOrCreate(['id' => 4], ['nome' => 'Participante']);
        });

        $naturezaPrppgi = Natureza::unguarded(fn () => Natureza::create([
            'descricao' => 'Pesquisa',
            'unidade_administrativa_id' => 3,
        ]));

        $naturezaOutra = Natureza::unguarded(fn () => Natureza::create([
            'descricao' => 'Ensino',
            'unidade_administrativa_id' => 1,
        ]));

        $this->tipoNaturezaPrppgi = TipoNatureza::unguarded(fn () => TipoNatureza::create([
            'descricao' => 'Projeto PIBIC',
            'natureza_id' => $naturezaPrppgi->id,
        ]));

        $this->tipoNaturezaOutraUnidade = TipoNatureza::unguarded(fn () => TipoNatureza::create([
            'descricao' => 'Projeto Ensino',
            'natureza_id' => $naturezaOutra->id,
        ]));

        $this->administrador = $this->criarUsuario([
            'name' => 'Administrador Sistema',
            'email' => 'admin@ufape.edu.br',
            'perfil_id' => 1,
            'unidade_administrativa_id' => null,
        ]);

        $this->gestorPrppgi = $this->criarUsuario([
            'name' => 'Gestor PRPPGI',
            'email' => 'gestor.prppgi@ufape.edu.br',
            'perfil_id' => 3,
            'unidade_administrativa_id' => 3,
        ]);

        $this->gestorOutraUnidade = $this->criarUsuario([
            'name' => 'Gestor PREG',
            'email' => 'gestor.preg@ufape.edu.br',
            'perfil_id' => 3,
            'unidade_administrativa_id' => 1,
        ]);

        $this->coordenador = $this->criarUsuario([
            'name' => 'Coordenador Ação',
            'email' => 'coordenador@ufape.edu.br',
            'perfil_id' => 2,
            'unidade_administrativa_id' => 3,
        ]);

        $this->participanteComum = $this->criarUsuario([
            'name' => 'Participante Comum',
            'email' => 'participante.comum@ufape.edu.br',
            'perfil_id' => 4,
            'unidade_administrativa_id' => null,
        ]);

        $this->modeloPrppgi = CertificadoModelo::unguarded(fn () => CertificadoModelo::create([
            'descricao' => 'Modelo PRPPGI',
            'texto' => 'Certificamos que %participante% participou da ação %acao%.',
            'fundo' => 'public/modelos/fundo.png',
            'verso' => 'public/modelos/verso.png',
            'unidade_administrativa_id' => 3,
        ]));
    }

    public function test_envia_lembrete_apenas_para_orientadores_de_certificados_emitidos_individualmente()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => null]);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista', 'emissao_parcial' => false]);

        $participanteEmitido = $this->criarParticipanteComInfoExterna($atividade, [
            'user_email' => 'discente1@ufape.edu.br',
            'orientador_email' => 'orientador1@ufape.edu.br',
        ]);
        $this->emitirCertificado($atividade, $participanteEmitido);

        $this->criarParticipanteComInfoExterna($atividade, [
            'user_email' => 'discente2@ufape.edu.br',
            'orientador_email' => 'orientador2@ufape.edu.br',
        ]);

        $response = $this->actingAs($this->gestorPrppgi)
            ->from(route('atividade.index', ['acao_id' => $acao->id]))
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect(route('atividade.index', ['acao_id' => $acao->id]));
        $response->assertSessionHas('mensagem', 'Lembrete enviado aos orientadores!');

        Mail::assertQueued(LembreteCertificadoOrientador::class, 1);
        Mail::assertQueued(LembreteCertificadoOrientador::class, function (LembreteCertificadoOrientador $mail) use ($acao, $atividade) {
            return $mail->hasBcc('orientador1@ufape.edu.br')
                && ! $mail->hasBcc('orientador2@ufape.edu.br')
                && ! $mail->hasBcc('discente1@ufape.edu.br')
                && ! $mail->hasBcc('discente2@ufape.edu.br')
                && $mail->data['acao'] === $acao->titulo
                && $mail->data['atividade'] === $atividade->descricao;
        });
    }

    public function test_envia_lembrete_em_atividade_com_emissao_parcial()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => null]);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Voluntário(a)', 'emissao_parcial' => true]);

        $p1 = $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => 'orientador.a@ufape.edu.br']);
        $p2 = $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => 'orientador.b@ufape.edu.br']);
        $this->emitirCertificado($atividade, $p1);
        $this->emitirCertificado($atividade, $p2);

        $response = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect();
        $response->assertSessionHas('mensagem');

        Mail::assertQueued(LembreteCertificadoOrientador::class, 1);
        Mail::assertQueued(LembreteCertificadoOrientador::class, function (LembreteCertificadoOrientador $mail) {
            return count($mail->bcc) === 2
                && $mail->hasBcc('orientador.a@ufape.edu.br')
                && $mail->hasBcc('orientador.b@ufape.edu.br');
        });
    }

    public function test_envia_lembrete_em_acao_com_emissao_geral_isolado_por_atividade()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => 'Aprovada']);
        $atividadeAlvo = $this->criarAtividade($acao, ['descricao' => 'Bolsista PIBIC']);
        $outraAtividade = $this->criarAtividade($acao, ['descricao' => 'Voluntário PIBIC']);

        $pAlvo = $this->criarParticipanteComInfoExterna($atividadeAlvo, ['orientador_email' => 'orientador.alvo@ufape.edu.br']);
        $pOutro = $this->criarParticipanteComInfoExterna($outraAtividade, ['orientador_email' => 'orientador.outra@ufape.edu.br']);

        $this->emitirCertificado($atividadeAlvo, $pAlvo);
        $this->emitirCertificado($outraAtividade, $pOutro);

        $response = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividadeAlvo->id]));

        $response->assertRedirect();
        $response->assertSessionHas('mensagem');

        Mail::assertQueued(LembreteCertificadoOrientador::class, 1);
        Mail::assertQueued(LembreteCertificadoOrientador::class, function (LembreteCertificadoOrientador $mail) {
            return count($mail->bcc) === 1
                && $mail->hasBcc('orientador.alvo@ufape.edu.br')
                && ! $mail->hasBcc('orientador.outra@ufape.edu.br');
        });
    }

    public function test_ignora_certificado_invalidado_soft_deleted()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => 'Aprovada']);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista']);

        $pInvalidado = $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => 'invalidado@ufape.edu.br']);
        $certificado = $this->emitirCertificado($atividade, $pInvalidado);
        $certificado->delete();

        $response = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect();
        $response->assertSessionHas('alert_mensage');
        Mail::assertNothingQueued();

        // Quando há outro participante ativo na mesma atividade, apenas o orientador ativo recebe
        $pAtivo = $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => 'ativo@ufape.edu.br']);
        $this->emitirCertificado($atividade, $pAtivo);

        $responseAtivo = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $responseAtivo->assertRedirect();
        $responseAtivo->assertSessionHas('mensagem');
        Mail::assertQueued(LembreteCertificadoOrientador::class, 1);
        Mail::assertQueued(LembreteCertificadoOrientador::class, function (LembreteCertificadoOrientador $mail) {
            return count($mail->bcc) === 1
                && $mail->hasBcc('ativo@ufape.edu.br')
                && ! $mail->hasBcc('invalidado@ufape.edu.br');
        });
    }

    public function test_atividade_sem_certificados_retorna_alerta_e_nao_enfileira_email()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => null]);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista']);
        $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => 'orientador@ufape.edu.br']);

        $response = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect();
        $response->assertSessionHas('alert_mensage');
        Mail::assertNothingQueued();
    }

    public function test_deduplica_emails_case_insensitive_e_descarta_invalidos()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => 'Aprovada']);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista']);

        $p1 = $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => '  Orientador.Unico@UFAPE.edu.br  ']);
        $p2 = $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => 'orientador.unico@ufape.edu.br']);
        $p3 = $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => 'email-invalido']);
        $p4 = $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => '   ']);

        $this->emitirCertificado($atividade, $p1);
        $this->emitirCertificado($atividade, $p2);
        $this->emitirCertificado($atividade, $p3);
        $this->emitirCertificado($atividade, $p4);

        $response = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect();
        $response->assertSessionHas('mensagem');

        Mail::assertQueued(LembreteCertificadoOrientador::class, 1);
        Mail::assertQueued(LembreteCertificadoOrientador::class, function (LembreteCertificadoOrientador $mail) {
            return count($mail->bcc) === 1
                && mb_strtolower($mail->bcc[0]['address']) === 'orientador.unico@ufape.edu.br';
        });
    }

    public function test_suporta_participante_com_passaporte_sem_cpf()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => 'Aprovada']);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista Estrangeiro']);

        $participante = $this->criarParticipanteComInfoExterna($atividade, [
            'cpf' => null,
            'passaporte' => 'AB1234567',
            'orientador_email' => 'orientador.estrangeiro@ufape.edu.br',
        ]);
        $this->emitirCertificado($atividade, $participante);

        $this->assertTrue($atividade->fresh()->possuiOrientadoresComCertificadoEmitido());

        $response = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect();
        $response->assertSessionHas('mensagem');

        Mail::assertQueued(LembreteCertificadoOrientador::class, 1);
        Mail::assertQueued(LembreteCertificadoOrientador::class, fn (LembreteCertificadoOrientador $mail) => $mail->hasBcc('orientador.estrangeiro@ufape.edu.br'));
    }

    public function test_envia_lembrete_para_orientador_sem_conta_em_users()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => 'Aprovada']);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista']);

        $emailSemConta = 'orientador.externo.sem.conta@instituicao.org';
        $this->assertDatabaseMissing('users', ['email' => $emailSemConta]);

        $participante = $this->criarParticipanteComInfoExterna($atividade, [
            'orientador_cpf' => '999.888.777-66',
            'orientador_email' => $emailSemConta,
        ]);
        $this->emitirCertificado($atividade, $participante);

        $response = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect();
        $response->assertSessionHas('mensagem');

        Mail::assertQueued(LembreteCertificadoOrientador::class, 1);
        Mail::assertQueued(LembreteCertificadoOrientador::class, fn (LembreteCertificadoOrientador $mail) => $mail->hasBcc($emailSemConta));
    }

    public function test_trata_seguramente_participante_sem_info_externa()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => 'Aprovada']);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista']);

        $user = $this->criarUsuario(['perfil_id' => 4]);
        $participante = Participante::create([
            'carga_horaria' => 40,
            'atividade_id' => $atividade->id,
            'user_id' => $user->id,
            'info_externa_participante_id' => null,
        ]);
        $this->emitirCertificado($atividade, $participante);

        $this->assertFalse($atividade->fresh()->possuiOrientadoresComCertificadoEmitido());

        $response = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect();
        $response->assertSessionHas('alert_mensage');
        Mail::assertNothingQueued();
    }

    public function test_bloqueia_envio_quando_fluxo_prppgi_esta_desativado()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['fluxo_prppgi_ativo' => false, 'status' => 'Aprovada']);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista']);
        $participante = $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => 'orientador@ufape.edu.br']);
        $this->emitirCertificado($atividade, $participante);

        $response = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect();
        $response->assertSessionHas('error_mensage');
        Mail::assertNothingQueued();
    }

    public function test_bloqueia_gestor_de_outra_unidade_administrativa()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => 'Aprovada']);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista']);
        $participante = $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => 'orientador@ufape.edu.br']);
        $this->emitirCertificado($atividade, $participante);

        $response = $this->actingAs($this->gestorOutraUnidade)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect();
        $response->assertSessionHas('error_mensage');
        Mail::assertNothingQueued();

        // Ação de outra unidade administrativa (mesmo com flag true) também é bloqueada
        $acaoOutraUnidade = $this->criarAcaoPrppgi([
            'unidade_administrativa_id' => 1,
            'tipo_natureza_id' => $this->tipoNaturezaOutraUnidade->id,
            'fluxo_prppgi_ativo' => true,
            'status' => 'Aprovada',
        ]);
        $atividadeOutraUnidade = $this->criarAtividade($acaoOutraUnidade, ['descricao' => 'Bolsista PREG']);
        $participanteOutra = $this->criarParticipanteComInfoExterna($atividadeOutraUnidade, ['orientador_email' => 'orientador.preg@ufape.edu.br']);
        $this->emitirCertificado($atividadeOutraUnidade, $participanteOutra);

        $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividadeOutraUnidade->id]))
            ->assertRedirect()
            ->assertSessionHas('error_mensage');

        Mail::assertNothingQueued();
    }

    public function test_bloqueia_coordenador_participante_e_visitante()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => 'Aprovada']);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista']);
        $participante = $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => 'orientador@ufape.edu.br']);
        $this->emitirCertificado($atividade, $participante);

        $url = route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->administrador)->get($url)->assertRedirect(route('home'));
        $this->actingAs($this->coordenador)->get($url)->assertRedirect(route('home'));
        $this->actingAs($this->participanteComum)->get($url)->assertRedirect(route('home'));

        Mail::assertNothingQueued();
    }

    public function test_envia_lembrete_apos_reemissao_de_certificado_invalidado()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => 'Aprovada']);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista Reemitido']);

        $participante = $this->criarParticipanteComInfoExterna($atividade, [
            'orientador_email' => 'orientador.reemitido@ufape.edu.br',
        ]);

        $certificadoAntigo = $this->emitirCertificado($atividade, $participante);
        $certificadoAntigo->delete();
        $this->emitirCertificado($atividade, $participante);

        $response = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect();
        $response->assertSessionHas('mensagem');

        Mail::assertQueued(LembreteCertificadoOrientador::class, 1);
        Mail::assertQueued(LembreteCertificadoOrientador::class, function (LembreteCertificadoOrientador $mail) {
            return count($mail->bcc) === 1
                && $mail->hasBcc('orientador.reemitido@ufape.edu.br');
        });
    }

    public function test_suporta_documento_com_espacos_e_usuario_com_cpf_e_passaporte()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => 'Aprovada']);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista Documento Misto']);

        $participante = $this->criarParticipanteComInfoExterna($atividade, [
            'cpf' => '222.333.444-55',
            'passaporte' => 'ZZ987654',
            'orientador_email' => 'orientador.misto@ufape.edu.br',
        ]);

        $certificado = new Certificado();
        $certificado->cpf_participante = '  ZZ987654  ';
        $certificado->codigo_validacao = Str::random(15);
        $certificado->certificado_modelo_id = $this->modeloPrppgi->id;
        $certificado->atividade_id = $atividade->id;
        $certificado->save();

        $this->assertTrue($atividade->fresh()->possuiOrientadoresComCertificadoEmitido());

        $response = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect();
        $response->assertSessionHas('mensagem');

        Mail::assertQueued(LembreteCertificadoOrientador::class, 1);
        Mail::assertQueued(LembreteCertificadoOrientador::class, fn (LembreteCertificadoOrientador $mail) => $mail->hasBcc('orientador.misto@ufape.edu.br'));
    }

    public function test_retorna_404_para_atividade_inexistente_ou_excluida()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => 'Aprovada']);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista Excluida']);
        $participante = $this->criarParticipanteComInfoExterna($atividade, ['orientador_email' => 'orientador@ufape.edu.br']);
        $this->emitirCertificado($atividade, $participante);
        $atividade->delete();

        $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]))
            ->assertNotFound();

        $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => 999999]))
            ->assertNotFound();

        Mail::assertNothingQueued();
    }

    public function test_visibilidade_do_botao_em_atividade_index_e_analisar_acao_com_escape_js_seguro()
    {
        $acaoPrppgi = $this->criarAcaoPrppgi(['status' => 'Em análise']);
        $atividadeComCertificado = $this->criarAtividade($acaoPrppgi, [
            'descricao' => "Bolsista d'Ávila \"PIBIC\"",
        ]);
        $atividadeSemCertificado = $this->criarAtividade($acaoPrppgi, [
            'descricao' => 'Voluntário Sem Emissão',
        ]);

        $p1 = $this->criarParticipanteComInfoExterna($atividadeComCertificado, ['orientador_email' => 'orientador@ufape.edu.br']);
        $this->emitirCertificado($atividadeComCertificado, $p1);
        $this->criarParticipanteComInfoExterna($atividadeSemCertificado, ['orientador_email' => 'orientador2@ufape.edu.br']);

        $urlComCert = route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividadeComCertificado->id]);
        $urlSemCert = route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividadeSemCertificado->id]);

        // Gestor PRPPGI em atividade.index
        $respIndex = $this->actingAs($this->gestorPrppgi)
            ->get(route('atividade.index', ['acao_id' => $acaoPrppgi->id]));
        $respIndex->assertOk();
        $respIndex->assertSee($urlComCert, false);
        $respIndex->assertSee('Enviar lembrete aos orientadores');
        $respIndex->assertSee('\u0027', false);
        $respIndex->assertSee('\u0022', false);
        $respIndex->assertDontSee($urlSemCert, false);

        // Gestor PRPPGI em gestor.analisar_acao
        $respAnalisar = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.analisar_acao', ['acao_id' => $acaoPrppgi->id]));
        $respAnalisar->assertOk();
        $respAnalisar->assertSee($urlComCert, false);
        $respAnalisar->assertSee('Enviar lembrete aos orientadores');
        $respAnalisar->assertSee('\u0027', false);
        $respAnalisar->assertSee('\u0022', false);
        $respAnalisar->assertDontSee($urlSemCert, false);

        // Gestor de outra unidade NÃO vê o botão em nenhuma das telas
        $this->actingAs($this->gestorOutraUnidade)
            ->get(route('atividade.index', ['acao_id' => $acaoPrppgi->id]))
            ->assertOk()
            ->assertDontSee($urlComCert, false);

        $this->actingAs($this->gestorOutraUnidade)
            ->get(route('gestor.analisar_acao', ['acao_id' => $acaoPrppgi->id]))
            ->assertOk()
            ->assertDontSee($urlComCert, false);

        // Coordenador NÃO vê o botão em atividade.index
        $this->actingAs($this->coordenador)
            ->get(route('atividade.index', ['acao_id' => $acaoPrppgi->id]))
            ->assertOk()
            ->assertDontSee($urlComCert, false);

        // Ação com fluxo PRPPGI desativado NÃO exibe botão mesmo para gestor PRPPGI
        $acaoSemFluxo = $this->criarAcaoPrppgi(['fluxo_prppgi_ativo' => false, 'status' => 'Aprovada']);
        $atividadeSemFluxo = $this->criarAtividade($acaoSemFluxo, ['descricao' => 'Bolsista Fluxo Off']);
        $pOff = $this->criarParticipanteComInfoExterna($atividadeSemFluxo, ['orientador_email' => 'orientador.off@ufape.edu.br']);
        $this->emitirCertificado($atividadeSemFluxo, $pOff);

        $urlOff = route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividadeSemFluxo->id]);
        $this->actingAs($this->gestorPrppgi)
            ->get(route('atividade.index', ['acao_id' => $acaoSemFluxo->id]))
            ->assertOk()
            ->assertDontSee($urlOff, false);

        $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.analisar_acao', ['acao_id' => $acaoSemFluxo->id]))
            ->assertOk()
            ->assertDontSee($urlOff, false);
    }

    public function test_divide_envio_em_lotes_de_99_destinatarios()
    {
        Mail::fake();

        $acao = $this->criarAcaoPrppgi(['status' => 'Aprovada']);
        $atividade = $this->criarAtividade($acao, ['descricao' => 'Bolsista Lote Grande']);

        for ($i = 1; $i <= 105; $i++) {
            $participante = $this->criarParticipanteComInfoExterna($atividade, [
                'orientador_email' => "orientador{$i}@ufape.edu.br",
            ]);
            $this->emitirCertificado($atividade, $participante);
        }

        $response = $this->actingAs($this->gestorPrppgi)
            ->get(route('gestor.lembrete_orientadores_atividade', ['atividade_id' => $atividade->id]));

        $response->assertRedirect();
        $response->assertSessionHas('mensagem');

        Mail::assertQueued(LembreteCertificadoOrientador::class, 2);

        $lotes = Mail::queued(LembreteCertificadoOrientador::class);
        $this->assertCount(2, $lotes);
        $this->assertCount(99, $lotes[0]->bcc);
        $this->assertCount(6, $lotes[1]->bcc);

        $todosDestinatarios = collect($lotes)
            ->flatMap(fn (LembreteCertificadoOrientador $mail) => collect($mail->bcc)->pluck('address'))
            ->unique()
            ->values();

        $this->assertCount(105, $todosDestinatarios);
    }

    public function test_mailable_lembrete_orientador_renderiza_conteudo_esperado()
    {
        $mailable = new LembreteCertificadoOrientador([
            'acao' => 'Programa Institucional de Iniciação Científica 2026',
            'atividade' => 'Bolsista PIBIC',
        ]);

        $mailable->assertHasSubject('UFAPE / Sistema Certifica - Lembrete: Certificado de Orientando(a) Disponível');
        $mailable->assertSeeInHtml('Programa Institucional de Iniciação Científica 2026');
        $mailable->assertSeeInHtml('Bolsista PIBIC');
        $mailable->assertSeeInHtml('/meus-certificados');
        $mailable->assertSeeInHtml('orientando(a)');
        $mailable->assertSeeInHtml('CPF');
        $mailable->assertDontSeeInHtml('dados de acesso provisório');

        // Valida serialização da fila (instância limpa) e envio real pelo driver array com logo embutida (cid:)
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $transport->flush();

        $mailableParaFila = new LembreteCertificadoOrientador([
            'acao' => 'Programa Institucional de Iniciação Científica 2026',
            'atividade' => 'Bolsista PIBIC',
        ]);
        $restoredMailable = unserialize(serialize($mailableParaFila));
        $restoredMailable->bcc('orientador.teste@ufape.edu.br')->send(Mail::mailer('array'));

        $messages = $transport->messages();
        $this->assertCount(1, $messages);

        $originalMessage = $messages[0]->getOriginalMessage();
        $this->assertStringContainsString('cid:', (string) $originalMessage->getHtmlBody());
        $this->assertStringContainsString('image/png', $messages[0]->toString());
    }

    private function criarUsuario(array $overrides = []): User
    {
        $seq = $this->cpfSequence++;
        $digits = str_pad((string) $seq, 11, '0', STR_PAD_LEFT);
        $cpfPadrao = substr($digits, 0, 3).'.'.substr($digits, 3, 3).'.'.substr($digits, 6, 3).'-'.substr($digits, 9, 2);

        return User::unguarded(function () use ($overrides, $seq, $cpfPadrao) {
            return User::create(array_merge([
                'name' => "Usuario Teste {$seq}",
                'email' => "usuario{$seq}@ufape.edu.br",
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'perfil_id' => 4,
                'unidade_administrativa_id' => null,
                'cpf' => $cpfPadrao,
                'passaporte' => null,
                'celular' => '87999990000',
                'instituicao' => 'UFAPE',
                'instituicao_id' => 1,
                'cadastro_finalizado' => true,
            ], $overrides));
        });
    }

    private function criarAcaoPrppgi(array $overrides = []): Acao
    {
        return Acao::unguarded(function () use ($overrides) {
            return Acao::create(array_merge([
                'titulo' => 'Ação PRPPGI de Iniciação Científica',
                'data_inicio' => '2026-01-01',
                'data_fim' => '2026-12-31',
                'tipo_natureza_id' => $this->tipoNaturezaPrppgi->id,
                'usuario_id' => $this->gestorPrppgi->id,
                'unidade_administrativa_id' => 3,
                'fluxo_prppgi_ativo' => true,
                'status' => null,
            ], $overrides));
        });
    }

    private function criarAtividade(Acao $acao, array $overrides = []): Atividade
    {
        return Atividade::unguarded(function () use ($acao, $overrides) {
            return Atividade::create(array_merge([
                'descricao' => 'Bolsista',
                'titulo' => 'Plano de Trabalho',
                'data_inicio' => $acao->data_inicio,
                'data_fim' => $acao->data_fim,
                'acao_id' => $acao->id,
                'emissao_parcial' => false,
            ], $overrides));
        });
    }

    private function criarParticipanteComInfoExterna(Atividade $atividade, array $options = []): Participante
    {
        $userOverrides = ['perfil_id' => 4];
        if (array_key_exists('user_email', $options)) {
            $userOverrides['email'] = $options['user_email'];
        }
        if (array_key_exists('cpf', $options)) {
            $userOverrides['cpf'] = $options['cpf'];
        }
        if (array_key_exists('passaporte', $options)) {
            $userOverrides['passaporte'] = $options['passaporte'];
        }

        $user = $this->criarUsuario($userOverrides);

        $infoExterna = InfoExternaParticipante::create([
            'titulo_plano' => $options['titulo_plano'] ?? 'Plano de Pesquisa Teste',
            'orientador' => $options['orientador'] ?? 'Prof. Orientador Teste',
            'orientador_cpf' => $options['orientador_cpf'] ?? '111.222.333-44',
            'orientador_email' => $options['orientador_email'] ?? 'orientador@ufape.edu.br',
            'tipo_natureza_participante' => 'PIBIC',
            'data_inicio' => '2026-01-01',
            'data_fim' => '2026-12-31',
        ]);

        return Participante::create([
            'carga_horaria' => 40,
            'atividade_id' => $atividade->id,
            'user_id' => $user->id,
            'info_externa_participante_id' => $infoExterna->id,
        ]);
    }

    private function emitirCertificado(Atividade $atividade, Participante $participante): Certificado
    {
        $certificado = new Certificado();
        $certificado->cpf_participante = $participante->user->cpf ?: $participante->user->passaporte;
        $certificado->codigo_validacao = Str::random(15);
        $certificado->certificado_modelo_id = $this->modeloPrppgi->id;
        $certificado->atividade_id = $atividade->id;
        $certificado->save();

        return $certificado;
    }
}
