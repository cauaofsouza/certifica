<?php

namespace Database\Seeders;

use App\Models\Acao;
use App\Models\Atividade;
use App\Models\Certificado;
use App\Models\CertificadoModelo;
use App\Models\InfoExternaParticipante;
use App\Models\Participante;
use App\Models\TipoNatureza;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PrppgiFluxoSeeder extends Seeder
{
    private const FUNDO_RELATIVE_PATH = 'modelos/fundo_prppgi.png';
    private const VERSO_RELATIVE_PATH = 'modelos/verso_prppgi.png';
    private const FUNDO_DB_PATH = 'public/modelos/fundo_prppgi.png';
    private const VERSO_DB_PATH = 'public/modelos/verso_prppgi.png';

    /**
     * Popula dados de desenvolvimento idempotentes para replicar e testar todos os
     * cenários do fluxo específico da PRPPGI (Unidade Administrativa 3).
     *
     * @return void
     */
    public function run()
    {
        $this->garantirImagensModelo();

        $gestorPrppgi = $this->upsertUser([
            'name' => 'Gestor Institucional PRPPGI',
            'email' => 'gestor.prppgi@admin.teste',
            'perfil_id' => 3,
            'unidade_administrativa_id' => 3,
            'cpf' => '814.327.659-73',
            'instituicao' => 'UFAPE',
            'instituicao_id' => 1,
            'cadastro_finalizado' => true,
        ]);

        $coordenadorPrppgi = $this->upsertUser([
            'name' => 'Coordenador PRPPGI',
            'email' => 'coordenador.prppgi@admin.teste',
            'perfil_id' => 2,
            'unidade_administrativa_id' => 3,
            'cpf' => '619.248.375-28',
            'celular' => '87999776655',
            'siape' => '1234PRPP',
            'instituicao' => 'UFAPE',
            'instituicao_id' => 1,
            'cadastro_finalizado' => true,
        ]);

        $orientadorUm = $this->upsertUser([
            'name' => 'Prof. Carlos Orientador',
            'email' => 'orientador1@ufape.edu.br',
            'perfil_id' => 4,
            'cpf' => '111.444.777-35',
            'instituicao' => 'UFAPE',
            'instituicao_id' => 1,
            'cadastro_finalizado' => true,
        ]);

        $orientadorDois = $this->upsertUser([
            'name' => 'Profa. Maria Orientadora',
            'email' => 'orientador2@ufape.edu.br',
            'perfil_id' => 4,
            'cpf' => '222.555.888-46',
            'instituicao' => 'UFAPE',
            'instituicao_id' => 1,
            'cadastro_finalizado' => true,
        ]);

        // Orientador sem registro na tabela users (dados presentes apenas em info_externa_participantes)
        $orientadorExterno = [
            'name' => 'Dr. Roberto Orientador Externo',
            'cpf' => '703.418.926-96',
            'email' => 'orientador.externo@externo.teste',
        ];

        $orientandoUm = $this->upsertUser([
            'name' => 'Ana Bolsista PRPPGI',
            'email' => 'orientando1@ufape.edu.br',
            'perfil_id' => 4,
            'cpf' => '333.666.999-57',
            'instituicao' => 'UFAPE',
            'instituicao_id' => 1,
            'cadastro_finalizado' => true,
        ]);

        $orientandoDois = $this->upsertUser([
            'name' => 'Bruno Bolsista PRPPGI',
            'email' => 'orientando2@ufape.edu.br',
            'perfil_id' => 4,
            'cpf' => '444.777.000-83',
            'instituicao' => 'UFAPE',
            'instituicao_id' => 1,
            'cadastro_finalizado' => true,
        ]);

        $orientandoTres = $this->upsertUser([
            'name' => 'Clara Voluntária PRPPGI',
            'email' => 'orientando3@ufape.edu.br',
            'perfil_id' => 4,
            'cpf' => '555.888.111-94',
            'instituicao' => 'UFAPE',
            'instituicao_id' => 1,
            'cadastro_finalizado' => true,
        ]);

        $orientandoQuatro = $this->upsertUser([
            'name' => 'Diego Bolsista PRPPGI',
            'email' => 'orientando4@ufape.edu.br',
            'perfil_id' => 4,
            'cpf' => '123.456.789-09',
            'instituicao' => 'UFAPE',
            'instituicao_id' => 1,
            'cadastro_finalizado' => true,
        ]);

        // Modelos de certificado da Unidade 3 (base + tipos usados nas ações/atividades)
        $this->upsertModeloPrppgi(
            null,
            'Modelo Base PRPPGI',
            'Certificamos que *%participante%* participou da ação *%acao%* na modalidade %tipo_natureza_participante%, de %inicio% a %termino%, com carga horária de %carga_horaria% horas.'
        );
        $modeloBolsista = $this->upsertModeloPrppgi(
            'Bolsista',
            'Modelo Bolsista PRPPGI',
            'Certificamos que *%participante%* executou o plano de trabalho *%titulo_plano%* na modalidade %tipo_natureza_participante%, sob orientação de *%nome_orientador%* (CPF %cpf_orientador%), no período de %inicio% a %termino%, com carga horária total de %carga_horaria% horas.'
        );
        $modeloVoluntario = $this->upsertModeloPrppgi(
            'Voluntário(a)',
            'Modelo Voluntário(a) PRPPGI',
            'Certificamos que *%participante%* atuou como voluntário(a) no plano *%titulo_plano%* (%tipo_natureza_participante%), sob orientação de *%nome_orientador%*, no período de %inicio% a %termino%, com carga horária total de %carga_horaria% horas.'
        );
        $this->upsertModeloPrppgi(
            'Participante',
            'Modelo Participante PRPPGI',
            'Certificamos que *%participante%* participou da atividade *%atividade%* referente ao plano *%titulo_plano%*, sob orientação de *%nome_orientador%*, no período de %inicio% a %termino%.'
        );
        $modeloOuvinte = $this->upsertModeloPrppgi(
            'Ouvinte',
            'Modelo Ouvinte PRPPGI',
            'Certificamos que *%participante%* participou como ouvinte da ação *%acao%* no período de %data_inicio% a %data_fim%, com carga horária de %carga_horaria% horas.'
        );

        $tipoNaturezaPibic = TipoNatureza::where('natureza_id', 3)
            ->where('descricao', 'projeto no edital PIBIC')
            ->first()
            ?? TipoNatureza::where('natureza_id', 3)->firstOrFail();

        $tipoNaturezaPibicEm = TipoNatureza::where('natureza_id', 3)
            ->where('descricao', 'projeto no edital PIBIC-EM')
            ->first()
            ?? $tipoNaturezaPibic;

        $tipoNaturezaPibit = TipoNatureza::where('natureza_id', 3)
            ->where('descricao', 'projeto no edital PIBIT')
            ->first()
            ?? $tipoNaturezaPibic;

        // =========================================================================
        // Ação 1: PRPPGI em andamento (status = null, fluxo_prppgi_ativo = true)
        // Cobre: Emissão Individual (com orientador externo), Emissão por Atividade/Parcial
        // (com deduplicação de orientador), Sem Certificados e Apenas Invalidados (soft-deleted).
        // =========================================================================
        $acaoAndamento = $this->upsertAcao([
            'titulo' => 'Programa Institucional PIBIC 2026 - PRPPGI',
            'data_inicio' => '2026-01-01',
            'data_fim' => '2026-12-31',
            'tipo_natureza_id' => $tipoNaturezaPibic->id,
            'usuario_id' => $gestorPrppgi->id,
            'unidade_administrativa_id' => 3,
            'fluxo_prppgi_ativo' => true,
            'status' => null,
            'data_submissao' => null,
        ]);

        // Atividade 1.1: Emissão individual (2 de 4 orientandos emitidos, incluindo orientador sem User)
        $atividadeIndividual = $this->upsertAtividade($acaoAndamento, [
            'descricao' => 'Bolsista',
            'titulo' => 'Iniciação Científica - Emissão Individual',
            'data_inicio' => $acaoAndamento->data_inicio,
            'data_fim' => $acaoAndamento->data_fim,
            'emissao_parcial' => null,
        ]);

        $this->upsertParticipantePrppgi(
            $atividadeIndividual,
            $orientandoUm,
            $this->orientadorFromUser($orientadorUm),
            'Plano de Trabalho IA Aplicada',
            'PIBIC'
        );
        $this->upsertParticipantePrppgi(
            $atividadeIndividual,
            $orientandoQuatro,
            $orientadorExterno,
            'Plano de Trabalho Redes Complexas',
            'PIBIC'
        );
        $this->upsertParticipantePrppgi(
            $atividadeIndividual,
            $orientandoDois,
            $this->orientadorFromUser($orientadorUm),
            'Plano de Trabalho Visão Computacional',
            'PIBIC'
        );
        $this->upsertParticipantePrppgi(
            $atividadeIndividual,
            $orientandoTres,
            $this->orientadorFromUser($orientadorDois),
            'Plano de Trabalho Ciência de Dados',
            'PIBIC'
        );

        $this->syncCertificado($atividadeIndividual, $orientandoUm, $modeloBolsista, false);
        $this->syncCertificado($atividadeIndividual, $orientandoQuatro, $modeloBolsista, false);

        // Atividade 1.2: Emissão parcial/por atividade completa (testa deduplicação de orientador1)
        $atividadeParcial = $this->upsertAtividade($acaoAndamento, [
            'descricao' => 'Voluntário(a)',
            'titulo' => 'Iniciação Científica - Emissão por Atividade',
            'data_inicio' => $acaoAndamento->data_inicio,
            'data_fim' => $acaoAndamento->data_fim,
            'emissao_parcial' => true,
        ]);

        $this->upsertParticipantePrppgi(
            $atividadeParcial,
            $orientandoUm,
            $this->orientadorFromUser($orientadorUm),
            'Plano Voluntário Engenharia de Software',
            'PIBIC Voluntário'
        );
        $this->upsertParticipantePrppgi(
            $atividadeParcial,
            $orientandoDois,
            $this->orientadorFromUser($orientadorUm),
            'Plano Voluntário Arquitetura de Sistemas',
            'PIBIC Voluntário'
        );
        $this->upsertParticipantePrppgi(
            $atividadeParcial,
            $orientandoTres,
            $this->orientadorFromUser($orientadorDois),
            'Plano Voluntário Banco de Dados',
            'PIBIC Voluntário'
        );

        $this->syncCertificado($atividadeParcial, $orientandoUm, $modeloVoluntario, false);
        $this->syncCertificado($atividadeParcial, $orientandoDois, $modeloVoluntario, false);
        $this->syncCertificado($atividadeParcial, $orientandoTres, $modeloVoluntario, false);

        // Atividade 1.3: Nenhum certificado emitido ainda
        $atividadeSemCertificado = $this->upsertAtividade($acaoAndamento, [
            'descricao' => 'Participante',
            'titulo' => 'Seminário de Acompanhamento - Sem Emissão',
            'data_inicio' => $acaoAndamento->data_inicio,
            'data_fim' => $acaoAndamento->data_fim,
            'emissao_parcial' => null,
        ]);

        $this->upsertParticipantePrppgi(
            $atividadeSemCertificado,
            $orientandoDois,
            $this->orientadorFromUser($orientadorUm),
            'Plano Pendente de Certificação',
            'PIBIC'
        );

        // Atividade 1.4: Apenas certificado invalidado (soft-deleted) -> 0 certificados ativos
        $atividadeApenasInvalidado = $this->upsertAtividade($acaoAndamento, [
            'descricao' => 'Bolsista',
            'titulo' => 'Iniciação Científica - Certificado Invalidado',
            'data_inicio' => $acaoAndamento->data_inicio,
            'data_fim' => $acaoAndamento->data_fim,
            'emissao_parcial' => null,
        ]);

        $this->upsertParticipantePrppgi(
            $atividadeApenasInvalidado,
            $orientandoTres,
            $this->orientadorFromUser($orientadorDois),
            'Plano com Certificado Revogado',
            'PIBIC'
        );

        $this->syncCertificado($atividadeApenasInvalidado, $orientandoTres, $modeloBolsista, true);

        // =========================================================================
        // Ação 2: PRPPGI Aprovada / Emissão Geral (status = 'Aprovada', emissao_parcial = null)
        // Cobre: Emissão Geral Completa e Emissão Geral Mista (1 ativo + 1 soft-deleted).
        // =========================================================================
        $acaoAprovadaGeral = $this->upsertAcao([
            'titulo' => 'Programa Institucional PIBIT 2026 - Emissão Geral PRPPGI',
            'data_inicio' => '2026-02-01',
            'data_fim' => '2026-11-30',
            'tipo_natureza_id' => $tipoNaturezaPibit->id,
            'usuario_id' => $gestorPrppgi->id,
            'unidade_administrativa_id' => 3,
            'fluxo_prppgi_ativo' => true,
            'status' => 'Aprovada',
            'data_submissao' => null,
        ]);

        // Atividade 2.1: Emissão geral completa (todos ativos)
        $atividadeGeralCompleta = $this->upsertAtividade($acaoAprovadaGeral, [
            'descricao' => 'Bolsista',
            'titulo' => 'Inovação Tecnológica - Emissão Geral',
            'data_inicio' => $acaoAprovadaGeral->data_inicio,
            'data_fim' => $acaoAprovadaGeral->data_fim,
            'emissao_parcial' => null,
        ]);

        $this->upsertParticipantePrppgi(
            $atividadeGeralCompleta,
            $orientandoUm,
            $this->orientadorFromUser($orientadorUm),
            'Plano PIBIT IoT Agrícola',
            'PIBIT'
        );
        $this->upsertParticipantePrppgi(
            $atividadeGeralCompleta,
            $orientandoTres,
            $this->orientadorFromUser($orientadorDois),
            'Plano PIBIT Automação Industrial',
            'PIBIT'
        );

        $this->syncCertificado($atividadeGeralCompleta, $orientandoUm, $modeloBolsista, false);
        $this->syncCertificado($atividadeGeralCompleta, $orientandoTres, $modeloBolsista, false);

        // Atividade 2.2: Emissão geral mista (1 ativo para orientador1 + 1 soft-deleted para orientador2)
        $atividadeGeralMista = $this->upsertAtividade($acaoAprovadaGeral, [
            'descricao' => 'Voluntário(a)',
            'titulo' => 'Inovação Tecnológica - Ativo e Invalidado',
            'data_inicio' => $acaoAprovadaGeral->data_inicio,
            'data_fim' => $acaoAprovadaGeral->data_fim,
            'emissao_parcial' => null,
        ]);

        $this->upsertParticipantePrppgi(
            $atividadeGeralMista,
            $orientandoUm,
            $this->orientadorFromUser($orientadorUm),
            'Plano PIBIT Voluntário Ativo',
            'PIBIT Voluntário'
        );
        $this->upsertParticipantePrppgi(
            $atividadeGeralMista,
            $orientandoDois,
            $this->orientadorFromUser($orientadorDois),
            'Plano PIBIT Voluntário Invalidado',
            'PIBIT Voluntário'
        );

        $this->syncCertificado($atividadeGeralMista, $orientandoUm, $modeloVoluntario, false);
        $this->syncCertificado($atividadeGeralMista, $orientandoDois, $modeloVoluntario, true);

        // =========================================================================
        // Ação 3: Submetida pelo Coordenador para análise do Gestor (/gestor/analisar_acao/{id})
        // =========================================================================
        $acaoSubmetida = $this->upsertAcao([
            'titulo' => 'Submissão PIBIC-EM 2026 - Análise PRPPGI',
            'data_inicio' => '2026-03-01',
            'data_fim' => '2026-12-15',
            'tipo_natureza_id' => $tipoNaturezaPibicEm->id,
            'usuario_id' => $coordenadorPrppgi->id,
            'unidade_administrativa_id' => 3,
            'fluxo_prppgi_ativo' => true,
            'status' => 'Em análise',
            'data_submissao' => now(),
        ]);

        $atividadeAnaliseIndividual = $this->upsertAtividade($acaoSubmetida, [
            'descricao' => 'Bolsista',
            'titulo' => 'PIBIC-EM - Em Análise com Emissão Individual',
            'data_inicio' => $acaoSubmetida->data_inicio,
            'data_fim' => $acaoSubmetida->data_fim,
            'emissao_parcial' => null,
        ]);

        $this->upsertParticipantePrppgi(
            $atividadeAnaliseIndividual,
            $orientandoUm,
            $this->orientadorFromUser($orientadorUm),
            'Plano PIBIC-EM Robótica Educacional',
            'PIBIC-EM'
        );
        $this->upsertParticipantePrppgi(
            $atividadeAnaliseIndividual,
            $orientandoDois,
            $this->orientadorFromUser($orientadorDois),
            'Plano PIBIC-EM Matemática Aplicada',
            'PIBIC-EM'
        );

        $this->syncCertificado($atividadeAnaliseIndividual, $orientandoUm, $modeloBolsista, false);

        $atividadeAnaliseSemEmissao = $this->upsertAtividade($acaoSubmetida, [
            'descricao' => 'Voluntário(a)',
            'titulo' => 'PIBIC-EM - Em Análise Sem Emissão',
            'data_inicio' => $acaoSubmetida->data_inicio,
            'data_fim' => $acaoSubmetida->data_fim,
            'emissao_parcial' => null,
        ]);

        $this->upsertParticipantePrppgi(
            $atividadeAnaliseSemEmissao,
            $orientandoTres,
            $this->orientadorFromUser($orientadorDois),
            'Plano PIBIC-EM Voluntário Pendente',
            'PIBIC-EM Voluntário'
        );

        // =========================================================================
        // Ação 4: PRPPGI com fluxo específico DESATIVADO (controle negativo)
        // =========================================================================
        $acaoPrppgiPadrao = $this->upsertAcao([
            'titulo' => 'Evento Geral PRPPGI sem Fluxo Específico',
            'data_inicio' => '2026-03-01',
            'data_fim' => '2026-03-05',
            'tipo_natureza_id' => $tipoNaturezaPibic->id,
            'usuario_id' => $gestorPrppgi->id,
            'unidade_administrativa_id' => 3,
            'fluxo_prppgi_ativo' => false,
            'status' => 'Aprovada',
            'data_submissao' => null,
        ]);

        $atividadePadrao = $this->upsertAtividade($acaoPrppgiPadrao, [
            'descricao' => 'Ouvinte',
            'titulo' => 'Palestra de Abertura',
            'data_inicio' => $acaoPrppgiPadrao->data_inicio,
            'data_fim' => $acaoPrppgiPadrao->data_fim,
            'emissao_parcial' => null,
        ]);

        $participantePadrao = Participante::firstOrNew([
            'atividade_id' => $atividadePadrao->id,
            'user_id' => $orientandoUm->id,
        ]);
        $participantePadrao->carga_horaria = 10;
        $participantePadrao->save();

        $this->syncCertificado($atividadePadrao, $orientandoUm, $modeloOuvinte, false);
    }

    private function garantirImagensModelo(): void
    {
        $disk = Storage::disk('public');

        if (!$disk->exists(self::FUNDO_RELATIVE_PATH)) {
            $disk->put(self::FUNDO_RELATIVE_PATH, $this->gerarPngModelo('CERTIFICADO PRPPGI - UFAPE', true));
        }

        if (!$disk->exists(self::VERSO_RELATIVE_PATH)) {
            $disk->put(self::VERSO_RELATIVE_PATH, $this->gerarPngModelo('VALIDACAO DE AUTENTICIDADE - PRPPGI', false));
        }
    }

    private function gerarPngModelo(string $cabecalho, bool $frente): string
    {
        if (function_exists('imagecreatetruecolor') && function_exists('imagepng')) {
            $width = 1754;
            $height = 1240;
            $img = imagecreatetruecolor($width, $height);

            $bg = imagecolorallocate($img, 250, 248, 245);
            $primary = imagecolorallocate($img, 151, 46, 63); // #972E3F (cor institucional do Certifica)
            $accent = imagecolorallocate($img, 214, 185, 140);
            $text = imagecolorallocate($img, 255, 255, 255);

            imagefill($img, 0, 0, $bg);

            // Moldura externa e interna
            imagerectangle($img, 30, 30, $width - 31, $height - 31, $primary);
            imagerectangle($img, 42, 42, $width - 43, $height - 43, $accent);

            if ($frente) {
                // Faixa lateral esquerda (compatível com margin-left: 450px do template)
                imagefilledrectangle($img, 42, 42, 360, $height - 43, $primary);
                // Faixa superior
                imagefilledrectangle($img, 360, 42, $width - 43, 180, $primary);
                imagestring($img, 5, 420, 100, $cabecalho, $text);
            } else {
                // Faixa superior no verso
                imagefilledrectangle($img, 42, 42, $width - 43, 150, $primary);
                imagestring($img, 5, 90, 88, $cabecalho, $text);
            }

            ob_start();
            imagepng($img);
            $bytes = ob_get_clean();
            imagedestroy($img);

            if (is_string($bytes) && $bytes !== '') {
                return $bytes;
            }
        }

        $fallbackPath = public_path('images/layouts/header/logo-certifica.png');

        return file_exists($fallbackPath) ? (string) file_get_contents($fallbackPath) : '';
    }

    private function upsertUser(array $data): User
    {
        $user = User::firstOrNew(['email' => strtolower($data['email'])]);
        $user->name = $data['name'];
        $user->email = strtolower($data['email']);
        $user->email_verified_at = $user->email_verified_at ?? now();
        $user->password = $user->password ?? Hash::make('password');
        $user->perfil_id = $data['perfil_id'];
        $user->unidade_administrativa_id = $data['unidade_administrativa_id'] ?? null;
        $user->cpf = $data['cpf'];
        $user->celular = $data['celular'] ?? '';
        $user->siape = $data['siape'] ?? '';
        $user->instituicao = $data['instituicao'] ?? 'UFAPE';
        $user->instituicao_id = $data['instituicao_id'] ?? 1;
        $user->cadastro_finalizado = $data['cadastro_finalizado'] ?? true;
        $user->save();

        return $user;
    }

    private function upsertModeloPrppgi(?string $tipoCertificado, string $descricao, string $texto): CertificadoModelo
    {
        $query = CertificadoModelo::where('unidade_administrativa_id', 3);

        if ($tipoCertificado === null) {
            $query->whereNull('tipo_certificado');
        } else {
            $query->where('tipo_certificado', $tipoCertificado);
        }

        $modelo = $query->first() ?? new CertificadoModelo();
        $modelo->unidade_administrativa_id = 3;
        $modelo->tipo_certificado = $tipoCertificado;
        $modelo->descricao = $descricao;
        $modelo->fundo = self::FUNDO_DB_PATH;
        $modelo->verso = self::VERSO_DB_PATH;
        $modelo->texto = $texto;
        $modelo->save();

        return $modelo;
    }

    private function upsertAcao(array $data): Acao
    {
        $acao = Acao::firstOrNew([
            'titulo' => $data['titulo'],
            'unidade_administrativa_id' => $data['unidade_administrativa_id'],
        ]);

        $acao->data_inicio = $data['data_inicio'];
        $acao->data_fim = $data['data_fim'];
        $acao->tipo_natureza_id = $data['tipo_natureza_id'];
        $acao->usuario_id = $data['usuario_id'];
        $acao->fluxo_prppgi_ativo = $data['fluxo_prppgi_ativo'];
        $acao->status = $data['status'];
        $acao->data_submissao = $data['data_submissao'];
        $acao->save();

        return $acao;
    }

    private function upsertAtividade(Acao $acao, array $data): Atividade
    {
        $atividade = Atividade::firstOrNew([
            'acao_id' => $acao->id,
            'descricao' => $data['descricao'],
            'titulo' => $data['titulo'],
        ]);

        $atividade->data_inicio = $data['data_inicio'];
        $atividade->data_fim = $data['data_fim'];
        $atividade->emissao_parcial = $data['emissao_parcial'];
        $atividade->save();

        return $atividade;
    }

    private function orientadorFromUser(User $orientador): array
    {
        return [
            'name' => $orientador->name,
            'cpf' => $orientador->cpf,
            'email' => $orientador->email,
        ];
    }

    private function upsertParticipantePrppgi(
        Atividade $atividade,
        User $orientando,
        array $orientador,
        string $tituloPlano,
        string $tipoNaturezaParticipante
    ): Participante {
        $participante = Participante::firstOrNew([
            'atividade_id' => $atividade->id,
            'user_id' => $orientando->id,
        ]);

        $infoExterna = $participante->info_externa_participante_id
            ? InfoExternaParticipante::find($participante->info_externa_participante_id)
            : null;

        if (!$infoExterna) {
            $infoExterna = new InfoExternaParticipante();
        }

        $infoExterna->titulo_plano = $tituloPlano;
        $infoExterna->orientador = $orientador['name'];
        $infoExterna->orientador_cpf = $orientador['cpf'];
        $infoExterna->orientador_email = $orientador['email'];
        $infoExterna->tipo_natureza_participante = $tipoNaturezaParticipante;
        $infoExterna->data_inicio = $atividade->data_inicio;
        $infoExterna->data_fim = $atividade->data_fim;
        $infoExterna->save();

        $participante->carga_horaria = 200;
        $participante->info_externa_participante_id = $infoExterna->id;
        $participante->save();

        return $participante;
    }

    private function syncCertificado(
        Atividade $atividade,
        User $usuario,
        CertificadoModelo $modelo,
        bool $invalidado = false
    ): Certificado {
        $documento = $usuario->cpf ?: $usuario->passaporte;

        $certificado = Certificado::withTrashed()
            ->where('atividade_id', $atividade->id)
            ->where('cpf_participante', $documento)
            ->first();

        if (!$certificado) {
            $certificado = new Certificado();
            $certificado->cpf_participante = $documento;
            $certificado->codigo_validacao = Str::random(15);
            $certificado->atividade_id = $atividade->id;
        }

        $certificado->certificado_modelo_id = $modelo->id;
        $certificado->save();

        if ($invalidado) {
            if (!$certificado->trashed()) {
                $certificado->delete();
            }
        } elseif ($certificado->trashed()) {
            $certificado->restore();
        }

        return $certificado;
    }
}
