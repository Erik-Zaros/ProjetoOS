<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Db;
use App\Repository\OrcamentoOsRepository;
use App\Repository\OsRepository;
use App\Repository\TabelaPrecoItemRepository;
use App\Response\Response;
use App\Sanitizer\Sanitizer;

class OrcamentoExternoService
{
    public static function gerarDesafioSessao(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['externo_csrf'])) {
            $_SESSION['externo_csrf'] = bin2hex(random_bytes(32));
        }

        $a = random_int(1, 9);
        $b = random_int(1, 9);
        $_SESSION['externo_captcha_a'] = $a;
        $_SESSION['externo_captcha_b'] = $b;

        return [
            'csrf_token' => $_SESSION['externo_csrf'],
            'pergunta'   => "Quanto é {$a} + {$b}?",
        ];
    }

    public function verificarDisponibilidade(int $os): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($os <= 0) {
            return Response::error('Número da OS inválido.', 400);
        }

        $osRow = $this->buscarOsBasica($os);
        if (!$osRow) {
            return Response::notFound('Ordem de Serviço não encontrada.');
        }

        $statusCodigo = $osRow['status_codigo'] ?? '';
        if ($statusCodigo !== 'aguardando_aprovacao') {
            return Response::alert(
                'Esta Ordem de Serviço não está disponível para aprovação de orçamento no momento. Status atual: '
                . ($osRow['status_descricao'] ?? 'Indisponível') . '.',
                [],
                200,
                [
                    'disponivel'       => false,
                    'autenticado'      => false,
                    'os'               => (int) $osRow['os'],
                    'status_codigo'    => $statusCodigo,
                    'status_descricao' => $osRow['status_descricao'] ?? '',
                    'posto_nome'       => $osRow['posto_nome'] ?? '',
                ]
            );
        }

        $orcamento = $this->buscarOrcamentoPendente($os, (int) $osRow['posto']);
        if (!$orcamento) {
            return Response::alert('Nenhum orçamento pendente de aprovação encontrado para esta OS.', [], 200, [
                'disponivel'       => false,
                'autenticado'      => false,
                'os'               => (int) $osRow['os'],
                'status_codigo'    => $statusCodigo,
                'status_descricao' => $osRow['status_descricao'] ?? '',
                'posto_nome'       => $osRow['posto_nome'] ?? '',
            ]);
        }

        $cpfOs       = Sanitizer::onlyDigits((string) ($osRow['cpf_consumidor'] ?? ''));
        $cpfSessao   = (string) ($_SESSION['externo_cpf_validado_' . $os] ?? '');
        $autenticado = $cpfOs !== '' && $cpfSessao !== '' && hash_equals($cpfOs, $cpfSessao);

        if ($autenticado) {
            return Response::ok($this->montarDadosCompletos($osRow, $orcamento));
        }

        return Response::ok([
            'disponivel'       => true,
            'autenticado'      => false,
            'os'               => (int) $osRow['os'],
            'posto_nome'       => $osRow['posto_nome'] ?? '',
            'status_codigo'    => $statusCodigo,
            'status_descricao' => $osRow['status_descricao'] ?? '',
        ]);
    }

    public function autenticarCpf(array $dados): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $honeypot = trim((string) ($dados['website_url'] ?? ''));
        if ($honeypot !== '') {
            return Response::error('Solicitação bloqueada por validação de segurança.', 403);
        }

        $csrfSessao = (string) ($_SESSION['externo_csrf'] ?? '');
        $csrfEnvio  = (string) ($dados['csrf_token'] ?? '');
        if ($csrfSessao === '' || $csrfEnvio === '' || !hash_equals($csrfSessao, $csrfEnvio)) {
            return Response::error('Sessão de segurança expirada. Recarregue a página.', 403);
        }

        $osId = (int) ($dados['os'] ?? 0);
        $cpf  = Sanitizer::onlyDigits($dados['cpf'] ?? '');

        if ($osId <= 0) {
            return Response::error('OS inválida.', 400);
        }

        if (strlen($cpf) !== 11 || !$this->cpfValido($cpf)) {
            return Response::validationError(['cpf' => 'Informe um CPF válido com 11 dígitos.'], 'Informe um CPF válido com 11 dígitos.');
        }

        $chaveTentativa = 'externo_tentativas_' . $osId;
        $tentativas     = (int) ($_SESSION[$chaveTentativa] ?? 0);
        if ($tentativas >= 5) {
            return Response::error('Limite de tentativas excedido para esta sessão. Tente novamente mais tarde.', 429);
        }

        $osRow = $this->buscarOsBasica($osId);
        if (!$osRow) {
            return Response::notFound('Ordem de Serviço não encontrada.');
        }

        if (($osRow['status_codigo'] ?? '') !== 'aguardando_aprovacao') {
            return Response::error('Esta OS não está aguardando aprovação de orçamento.', 422);
        }

        $orcamento = $this->buscarOrcamentoPendente($osId, (int) $osRow['posto']);
        if (!$orcamento) {
            return Response::error('Nenhum orçamento pendente encontrado para esta OS.', 404);
        }

        $cpfOs = Sanitizer::onlyDigits((string) ($osRow['cpf_consumidor'] ?? ''));
        if ($cpfOs === '' || !hash_equals($cpfOs, $cpf)) {
            $_SESSION[$chaveTentativa] = $tentativas + 1;
            return Response::error('CPF informado não confere com o CPF cadastrado nesta OS.', 422, [
                'cpf' => 'CPF não confere com o cadastro da OS.',
            ]);
        }

        unset($_SESSION[$chaveTentativa]);
        $_SESSION['externo_cpf_validado_' . $osId] = $cpfOs;

        return Response::ok($this->montarDadosCompletos($osRow, $orcamento), 'CPF confirmado com sucesso!');
    }

    public function buscarDadosSessaoAutenticada(int $os): ?array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($os <= 0) {
            return null;
        }

        $osRow = $this->buscarOsBasica($os);
        if (!$osRow || ($osRow['status_codigo'] ?? '') !== 'aguardando_aprovacao') {
            return null;
        }

        $cpfOs     = Sanitizer::onlyDigits((string) ($osRow['cpf_consumidor'] ?? ''));
        $cpfSessao = (string) ($_SESSION['externo_cpf_validado_' . $os] ?? '');
        if ($cpfOs === '' || $cpfSessao === '' || !hash_equals($cpfOs, $cpfSessao)) {
            return null;
        }

        $orcamento = $this->buscarOrcamentoPendente($os, (int) $osRow['posto']);
        if (!$orcamento) {
            return null;
        }

        return $this->montarDadosCompletos($osRow, $orcamento);
    }

    public function decidir(array $dados): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $honeypot = trim((string) ($dados['website_url'] ?? ''));
        if ($honeypot !== '') {
            return Response::error('Solicitação bloqueada por validação de segurança.', 403);
        }

        $csrfSessao = (string) ($_SESSION['externo_csrf'] ?? '');
        $csrfEnvio  = (string) ($dados['csrf_token'] ?? '');
        if ($csrfSessao === '' || $csrfEnvio === '' || !hash_equals($csrfSessao, $csrfEnvio)) {
            return Response::error('Sessão de segurança expirada. Recarregue a página.', 403);
        }

        $naoSouRobo = !empty($dados['nao_sou_robo']) && in_array($dados['nao_sou_robo'], [true, 't', '1', 1, 'true', 'on'], true);
        if (!$naoSouRobo) {
            return Response::validationError(['nao_sou_robo' => 'Marque a opção "Não sou um robô".'], 'Marque a opção "Não sou um robô".');
        }

        $somaEsperada = (int) ($_SESSION['externo_captcha_a'] ?? -1) + (int) ($_SESSION['externo_captcha_b'] ?? -1);
        $somaEnviada  = (int) ($dados['captcha_resposta'] ?? -99);
        if ($somaEsperada <= 0 || $somaEnviada !== $somaEsperada) {
            $novo = self::gerarDesafioSessao();
            return Response::error('Resposta da verificação anti-robô incorreta.', 422, [
                'captcha_resposta' => 'Resposta incorreta.',
                'novo_desafio'     => $novo['pergunta'],
            ]);
        }

        $osId        = (int) ($dados['os'] ?? 0);
        $orcamentoId = (int) ($dados['orcamento_os'] ?? 0);
        $decisao     = strtolower(trim((string) ($dados['decisao'] ?? '')));
        $nome        = trim((string) ($dados['nome_aprovador'] ?? ''));
        $cpf         = Sanitizer::onlyDigits($dados['cpf_aprovador'] ?? '');
        $obs         = trim((string) ($dados['obs_aprovador'] ?? ''));

        if ($osId <= 0 || $orcamentoId <= 0) {
            return Response::error('OS ou orçamento inválido.', 400);
        }

        if (!in_array($decisao, ['aprovar', 'reprovar', 'cancelar'], true)) {
            return Response::error('Ação inválida.', 400);
        }

        if ($nome === '') {
            return Response::validationError(['nome_aprovador' => 'Informe seu nome completo.'], 'Informe seu nome completo.');
        }

        if (strlen($cpf) !== 11 || !$this->cpfValido($cpf)) {
            return Response::validationError(['cpf_aprovador' => 'Informe um CPF válido com 11 dígitos.'], 'Informe um CPF válido.');
        }

        $chaveTentativa = 'externo_tentativas_' . $osId;
        $tentativas     = (int) ($_SESSION[$chaveTentativa] ?? 0);
        if ($tentativas >= 5) {
            return Response::error('Limite de tentativas excedido para esta sessão. Recarregue mais tarde.', 429);
        }

        $osRow = $this->buscarOsBasica($osId);
        if (!$osRow) {
            return Response::notFound('Ordem de Serviço não encontrada.');
        }

        if (($osRow['status_codigo'] ?? '') !== 'aguardando_aprovacao') {
            return Response::error('Esta OS não está mais aguardando aprovação de orçamento.', 422);
        }

        $cpfOs = Sanitizer::onlyDigits((string) ($osRow['cpf_consumidor'] ?? ''));
        if ($cpfOs === '' || !hash_equals($cpfOs, $cpf)) {
            $_SESSION[$chaveTentativa] = $tentativas + 1;
            $novo = self::gerarDesafioSessao();
            return Response::error('CPF informado não confere com o CPF da Ordem de Serviço.', 422, [
                'cpf_aprovador' => 'CPF não confere com o cadastro da OS.',
                'novo_desafio'  => $novo['pergunta'],
            ]);
        }

        $postoId   = (int) $osRow['posto'];
        $orcamento = $this->buscarOrcamentoPendente($osId, $postoId);
        if (!$orcamento || (int) $orcamento['orcamento_os'] !== $orcamentoId) {
            return Response::error('Orçamento não está mais pendente de decisão.', 422);
        }

        $orcRepo = new OrcamentoOsRepository($postoId, null);
        $osRepo  = new OsRepository($postoId, null);

        $ok = $orcRepo->registrarDecisao(
            $orcamentoId,
            $decisao,
            $nome,
            $cpf,
            $obs !== '' ? $obs : null,
            null
        );

        if (!$ok) {
            return Response::error('Não foi possível registrar sua resposta.', 500);
        }

        $osRepo->atualizarStatusBanco($osId);
        unset($_SESSION[$chaveTentativa]);
        unset($_SESSION['externo_cpf_validado_' . $osId]);
        self::gerarDesafioSessao();

        $msg = match ($decisao) {
            'aprovar'  => 'Orçamento aprovado com sucesso! Sua OS seguirá para conserto.',
            'reprovar' => 'Orçamento reprovado e registrado com sucesso.',
            'cancelar' => 'Solicitação de orçamento cancelada e registrada com sucesso.',
        };

        return Response::ok(['os' => $osId, 'decisao' => $decisao], $msg);
    }

    private function montarDadosCompletos(array $osRow, array $orcamento): array
    {
        $osId          = (int) $osRow['os'];
        $postoId       = (int) $osRow['posto'];
        $pecasIds      = $this->parsePgIntArray($orcamento['pecas_raw'] ?? null);
        $tabelaPrecoId = !empty($orcamento['tabela_preco']) ? (int) $orcamento['tabela_preco'] : 0;
        $precosMapa    = ($tabelaPrecoId > 0 && !empty($pecasIds))
            ? (new TabelaPrecoItemRepository($postoId, null))->buscarPrecosPecasNaTabela($tabelaPrecoId, $pecasIds)
            : [];

        $itensOs       = $this->buscarPecasOs($osId, $postoId);
        $pecasLista    = [];
        $subtotalPecas = 0.0;

        foreach ($itensOs as $item) {
            $pid      = (int) $item['peca'];
            $cobrada  = in_array($pid, $pecasIds, true);
            $unitario = $cobrada ? (float) ($precosMapa[$pid] ?? 0) : 0.0;
            $qtde     = (int) $item['quantidade'];
            $subtotal = $cobrada ? round($unitario * $qtde, 2) : 0.0;
            $subtotalPecas += $subtotal;

            $pecasLista[] = [
                'codigo'         => $item['codigo'],
                'descricao'      => $item['descricao'],
                'quantidade'     => $qtde,
                'cobrada'        => $cobrada,
                'valor_unitario' => $unitario,
                'subtotal'       => $subtotal,
            ];
        }

        $diagnosticos = $this->buscarDiagnosticosOs($osId, $postoId);
        $maoObra      = round(((int) $orcamento['horas']) * ((float) $orcamento['valor_hora']), 2);
        $cpfLimpo     = Sanitizer::onlyDigits((string) ($osRow['cpf_consumidor'] ?? ''));

        return [
            'disponivel'        => true,
            'autenticado'       => true,
            'os'                => $osId,
            'data_abertura'     => $osRow['data_abertura'],
            'posto_nome'        => $osRow['posto_nome'],
            'produto'           => $osRow['produto_descricao'],
            'defeito_reclamado' => $osRow['defeito_reclamado'],
            'status_codigo'     => $osRow['status_codigo'],
            'status_descricao'  => $osRow['status_descricao'],
            'nome_consumidor'   => $osRow['nome_consumidor'],
            'cpf_consumidor'    => $cpfLimpo,
            'cpf_formatado'     => FuncoesService::mascaraCpfCnpj($cpfLimpo),
            'diagnosticos'      => $diagnosticos,
            'orcamento'         => [
                'orcamento_os'   => (int) $orcamento['orcamento_os'],
                'horas'          => (int) $orcamento['horas'],
                'valor_hora'     => (float) $orcamento['valor_hora'],
                'valor_mao_obra' => $maoObra,
                'valor_pecas'    => round($subtotalPecas, 2),
                'valor'          => (float) $orcamento['valor'],
                'tipo_desconto'  => $orcamento['tipo_desconto'],
                'desconto'       => (float) $orcamento['desconto'],
                'valor_total'    => (float) $orcamento['valor_total'],
                'data_input'     => $orcamento['data_input'],
            ],
            'pecas'             => $pecasLista,
        ];
    }

    private function buscarOsBasica(int $os): ?array
    {
        $sql = "
            SELECT
                o.os,
                o.posto,
                ps.nome AS posto_nome,
                to_char(o.data_abertura, 'DD/MM/YYYY') AS data_abertura,
                o.nome_consumidor,
                o.cpf_consumidor,
                o.defeito_reclamado,
                CONCAT(p.codigo, ' - ', p.descricao) AS produto_descricao,
                COALESCE(st.codigo, 'aguardando_analise') AS status_codigo,
                COALESCE(st.descricao, 'Aguardando Análise') AS status_descricao
            FROM tbl_os o
            INNER JOIN tbl_posto ps ON ps.posto = o.posto
            INNER JOIN tbl_produto p ON p.produto = o.produto
            LEFT JOIN tbl_status_os st ON st.status_os = o.status_os
            WHERE o.os = $1
            LIMIT 1
        ";

        $res = Db::execute($sql, [$os]);
        if (!$res || pg_num_rows($res) === 0) {
            return null;
        }

        return pg_fetch_assoc($res) ?: null;
    }

    private function buscarOrcamentoPendente(int $os, int $posto): ?array
    {
        $sql = "
            SELECT
                orcamento_os,
                os,
                posto,
                tabela_preco,
                pecas::text AS pecas_raw,
                horas,
                valor_hora,
                valor,
                tipo_desconto,
                desconto,
                valor_total,
                to_char(data_input, 'DD/MM/YYYY HH24:MI') AS data_input
            FROM tbl_orcamento_os
            WHERE os = $1
              AND posto = $2
              AND aprovado IS NULL
              AND reprovado IS NULL
              AND cancelado IS NULL
            ORDER BY orcamento_os DESC
            LIMIT 1
        ";

        $res = Db::execute($sql, [$os, $posto]);
        if (!$res || pg_num_rows($res) === 0) {
            return null;
        }

        return pg_fetch_assoc($res) ?: null;
    }

    private function buscarPecasOs(int $os, int $posto): array
    {
        $sql = "
            SELECT i.peca, i.quantidade, p.codigo, p.descricao
            FROM tbl_os_item i
            INNER JOIN tbl_peca p ON p.peca = i.peca
            WHERE i.os = $1 AND i.posto = $2
            ORDER BY p.descricao ASC
        ";

        $res = Db::execute($sql, [$os, $posto]);
        if (!$res) {
            return [];
        }

        $lista = [];
        while ($row = pg_fetch_assoc($res)) {
            $lista[] = $row;
        }

        return $lista;
    }

    private function buscarDiagnosticosOs(int $os, int $posto): array
    {
        $sql = "
            SELECT dc.descricao,
                   to_char(d.data_input, 'DD/MM/YYYY HH24:MI') AS data_input
            FROM tbl_diagnostico d
            INNER JOIN tbl_defeito_constatado dc ON dc.defeito_constatado = d.defeito_constatado
            WHERE d.os = $1 AND d.posto = $2
            ORDER BY dc.descricao ASC
        ";

        $res = Db::execute($sql, [$os, $posto]);
        if (!$res) {
            return [];
        }

        $lista = [];
        while ($row = pg_fetch_assoc($res)) {
            $lista[] = $row;
        }

        return $lista;
    }

    private function parsePgIntArray(?string $raw): array
    {
        if ($raw === null) {
            return [];
        }

        $limpo = trim($raw, '{} ');
        if ($limpo === '') {
            return [];
        }

        return array_values(array_filter(array_map('intval', explode(',', $limpo)), fn($v) => $v > 0));
    }

    private function cpfValido(string $cpf): bool
    {
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $d = 0;
            for ($c = 0; $c < $t; $c++) {
                $d += (int) $cpf[$c] * (($t + 1) - $c);
            }
            $d = ((10 * $d) % 11) % 10;
            if ((int) $cpf[$t] !== $d) {
                return false;
            }
        }

        return true;
    }
}
