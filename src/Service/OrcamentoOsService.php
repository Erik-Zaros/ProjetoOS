<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Model\OrcamentoOs;
use App\Repository\OrcamentoOsRepository;
use App\Repository\OsItemRepository;
use App\Repository\OsRepository;
use App\Repository\PostoRepository;
use App\Repository\TabelaPrecoItemRepository;
use App\Repository\TabelaPrecoRepository;
use App\Response\Response;
use App\Sanitizer\Sanitizer;
use App\Validator\OrcamentoOsValidator;

class OrcamentoOsService
{
    private OrcamentoOsRepository $repo;
    private OsRepository $osRepo;
    private OsItemRepository $osItemRepo;
    private PostoRepository $postoRepo;
    private TabelaPrecoRepository $tabelaRepo;
    private TabelaPrecoItemRepository $tabelaItemRepo;
    private int $posto;
    private int $usuario;

    public function __construct(?int $posto = null, ?int $usuario = null)
    {
        $this->posto          = $posto ?? (int) Autenticador::getPosto();
        $this->usuario        = $usuario ?? (int) Autenticador::getUsuario();
        $this->repo           = new OrcamentoOsRepository($this->posto, $this->usuario);
        $this->osRepo         = new OsRepository($this->posto, $this->usuario);
        $this->osItemRepo     = new OsItemRepository($this->posto, $this->usuario);
        $this->postoRepo      = new PostoRepository();
        $this->tabelaRepo     = new TabelaPrecoRepository($this->posto, $this->usuario);
        $this->tabelaItemRepo = new TabelaPrecoItemRepository($this->posto, $this->usuario);
    }

    public function painel(array $filtros = []): array
    {
        if (!$this->podeGerenciar()) {
            return Response::forbidden('Acesso permitido apenas para perfil Master ou Financeiro.');
        }

        $filtrosLimpos = [
            'os'         => Sanitizer::nullableInt($filtros['os'] ?? null),
            'dataInicio' => Sanitizer::date($filtros['dataInicio'] ?? ''),
            'dataFim'    => Sanitizer::date($filtros['dataFim'] ?? ''),
        ];

        return Response::ok($this->repo->listarPainel($filtrosLimpos));
    }

    public function listarPorOs(int $os): array
    {
        if (!$this->podeVisualizar()) {
            return Response::forbidden('Sem permissão para visualizar orçamentos.');
        }

        if ($os <= 0) {
            return Response::ok([]);
        }

        return Response::ok($this->repo->listarPorOs($os));
    }

    public function prepararCalculo(int $os, ?int $tabelaPrecoId = null, ?int $orcamentoId = null): array
    {
        if (!$this->podeVisualizar()) {
            return Response::forbidden('Sem permissão para acessar orçamento.');
        }

        if ($os <= 0) {
            return Response::error('OS inválida.', 400);
        }

        $osRow = $this->osRepo->buscarPorId($os);
        if (!$osRow) {
            return Response::notFound('OS não encontrada.');
        }

        $orcamentoExistente = null;
        if ($orcamentoId !== null && $orcamentoId > 0) {
            $orcamentoExistente = $this->repo->buscarPorId($orcamentoId);
            if (!$orcamentoExistente || (int) $orcamentoExistente['os'] !== $os) {
                return Response::notFound('Orçamento não encontrado para esta OS.');
            }
        }

        $tabelas = $this->tabelaRepo->listarAtivos();
        if (($tabelaPrecoId === null || $tabelaPrecoId <= 0) && $orcamentoExistente && !empty($orcamentoExistente['tabela_preco'])) {
            $tabelaPrecoId = (int) $orcamentoExistente['tabela_preco'];
        }
        if (($tabelaPrecoId === null || $tabelaPrecoId <= 0) && !empty($tabelas)) {
            $tabelaPrecoId = (int) $tabelas[0]['tabela_preco'];
        }

        $pecasOs = $this->osItemRepo->listarPorOs($os);
        $pecaIds = array_map(fn($p) => (int) $p['peca'], $pecasOs);
        $precos  = ($tabelaPrecoId && $tabelaPrecoId > 0)
            ? $this->tabelaItemRepo->buscarPrecosPecasNaTabela($tabelaPrecoId, $pecaIds)
            : [];

        $pecasSelecionadas = $orcamentoExistente ? ($orcamentoExistente['pecas_ids'] ?? []) : null;

        foreach ($pecasOs as &$item) {
            $pid           = (int) $item['peca'];
            $usaEstoque    = ($item['usa_estoque'] === 't' || $item['usa_estoque'] === true);
            $valorUnitario = (float) ($precos[$pid] ?? 0);
            $item['valor_unitario'] = $valorUnitario;
            $item['valor_subtotal'] = round($valorUnitario * (int) $item['quantidade'], 2);
            $item['selecionada']    = $pecasSelecionadas !== null
                ? in_array($pid, $pecasSelecionadas, true)
                : $usaEstoque;
        }

        $valorHora = $orcamentoExistente
            ? (float) $orcamentoExistente['valor_hora']
            : $this->postoRepo->buscarValorHora($this->posto);

        $horas = $orcamentoExistente
            ? (int) $orcamentoExistente['horas']
            : (int) ($osRow['horas_tecnico'] ?? 0);

        return Response::ok([
            'os'           => (int) $osRow['os'],
            'horas'        => $horas,
            'valor_hora'   => $valorHora,
            'tabela_preco' => $tabelaPrecoId,
            'tabelas'      => $tabelas,
            'pecas'        => $pecasOs,
            'orcamento'    => $orcamentoExistente,
        ]);
    }

    public function salvar(array $dados): array
    {
        if (!$this->podeGerenciar()) {
            return Response::forbidden('Somente perfil Master ou Financeiro pode criar ou editar orçamentos.');
        }

        $erros = OrcamentoOsValidator::validarSalvar($dados);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $osId  = (int) $dados['os'];
        $osRow = $this->osRepo->buscarPorId($osId);
        if (!$osRow) {
            return Response::notFound('OS não encontrada.');
        }

        $statusCodigo = $osRow['status_codigo'] ?? '';
        if (in_array($statusCodigo, ['finalizada_com_conserto', 'finalizada_sem_conserto', 'cancelada'], true)) {
            return Response::error('Não é possível gerar/editar orçamento em OS finalizada ou cancelada.', 422);
        }

        $pecasRaw = $dados['pecas'] ?? [];
        if (is_string($pecasRaw) && $pecasRaw !== '') {
            $decoded  = json_decode($pecasRaw, true);
            $pecasRaw = is_array($decoded) ? $decoded : [];
        }
        $pecasIds = array_values(array_unique(array_filter(array_map('intval', is_array($pecasRaw) ? $pecasRaw : []), fn($v) => $v > 0)));

        $tabelaPrecoId = !empty($dados['tabela_preco']) ? (int) $dados['tabela_preco'] : null;
        if ($tabelaPrecoId !== null && !$this->tabelaRepo->buscarPorId($tabelaPrecoId)) {
            return Response::notFound('Tabela de preço selecionada não encontrada.');
        }

        $horas     = max(0, (int) ($dados['horas'] ?? 0));
        $valorHora = $this->postoRepo->buscarValorHora($this->posto);

        $pecasOs = $this->osItemRepo->listarPorOs($osId);
        $precos  = ($tabelaPrecoId && !empty($pecasIds))
            ? $this->tabelaItemRepo->buscarPrecosPecasNaTabela($tabelaPrecoId, $pecasIds)
            : [];

        $valorPecas = 0.0;
        foreach ($pecasOs as $item) {
            $pid = (int) $item['peca'];
            if (in_array($pid, $pecasIds, true)) {
                $valorPecas += (float) ($precos[$pid] ?? 0) * (int) $item['quantidade'];
            }
        }

        $valorMaoObra  = round($horas * $valorHora, 2);
        $valorBruto    = round($valorMaoObra + $valorPecas, 2);
        $tipoDesconto  = strtolower(trim((string) ($dados['tipo_desconto'] ?? 'valor'))) === 'percentual' ? 'percentual' : 'valor';
        $descontoInput = max(0.0, (float) str_replace(',', '.', (string) ($dados['desconto'] ?? 0)));

        $valorDesconto = $tipoDesconto === 'percentual'
            ? round($valorBruto * ($descontoInput / 100), 2)
            : round($descontoInput, 2);

        $valorTotal = max(0.0, round($valorBruto - $valorDesconto, 2));

        $orcamentoId = !empty($dados['orcamento_os']) ? (int) $dados['orcamento_os'] : null;
        if ($orcamentoId !== null) {
            $existente = $this->repo->buscarPorId($orcamentoId);
            if (!$existente || (int) $existente['os'] !== $osId) {
                return Response::notFound('Orçamento não encontrado para edição.');
            }
            if (!empty($existente['aprovado'])) {
                return Response::error('Não é possível editar um orçamento já aprovado.', 422);
            }
        }

        $orcamento = new OrcamentoOs([
            'orcamento_os'  => $orcamentoId,
            'os'            => $osId,
            'obs_interno'   => $dados['obs_interno'] ?? '',
            'tabela_preco'  => $tabelaPrecoId,
            'pecas'         => $pecasIds,
            'horas'         => $horas,
            'valor_hora'    => $valorHora,
            'valor'         => $valorBruto,
            'tipo_desconto' => $tipoDesconto,
            'desconto'      => $descontoInput,
            'valor_total'   => $valorTotal,
        ], $this->posto, $this->usuario);

        if ($orcamentoId !== null) {
            $ok = $this->repo->atualizar($orcamento);
            if (!$ok) {
                return Response::error('Erro ao atualizar orçamento.', 500);
            }
            $this->osRepo->atualizarStatusBanco($osId);
            return Response::ok(['orcamento_os' => $orcamentoId, 'valor_total' => $valorTotal], 'Orçamento atualizado com sucesso!');
        }

        $novoId = $this->repo->inserir($orcamento);
        if (!$novoId) {
            return Response::error('Erro ao gravar orçamento.', 500);
        }

        $this->osRepo->atualizarStatusBanco($osId);

        return Response::created([
            'orcamento_os' => $novoId,
            'valor_total'  => $valorTotal,
        ], 'Orçamento criado com sucesso!');
    }

    public function decidir(array $dados): array
    {
        if (!$this->podeVisualizar()) {
            return Response::forbidden('Sem permissão para aprovar, reprovar ou cancelar orçamentos.');
        }

        $erros = OrcamentoOsValidator::validarDecisao($dados);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $orcamentoId = (int) $dados['orcamento_os'];
        $decisao     = strtolower(trim((string) $dados['decisao']));
        $orcamento   = $this->repo->buscarPorId($orcamentoId);

        if (!$orcamento) {
            return Response::notFound('Orçamento não encontrado.');
        }

        $osId  = (int) $orcamento['os'];
        $osRow = $this->osRepo->buscarPorId($osId);
        if (!$osRow) {
            return Response::notFound('OS não encontrada.');
        }

        $statusCodigo = $osRow['status_codigo'] ?? '';
        if (in_array($statusCodigo, ['finalizada_com_conserto', 'finalizada_sem_conserto', 'cancelada'], true)) {
            return Response::error('OS já finalizada ou cancelada.', 422);
        }

        $nomeAprovador = trim((string) ($dados['nome_aprovador'] ?? ''));
        $cpfAprovador  = Sanitizer::onlyDigits($dados['cpf_aprovador'] ?? '');
        $obsAprovador  = trim((string) ($dados['obs_aprovador'] ?? ''));

        $ok = $this->repo->registrarDecisao(
            $orcamentoId,
            $decisao,
            $nomeAprovador !== '' ? $nomeAprovador : null,
            $cpfAprovador !== '' ? $cpfAprovador : null,
            $obsAprovador !== '' ? $obsAprovador : null,
            $this->usuario
        );

        if (!$ok) {
            return Response::error('Erro ao registrar decisão do orçamento.', 500);
        }

        $this->osRepo->atualizarStatusBanco($osId);

        $msg = match ($decisao) {
            'aprovar'  => 'Orçamento aprovado com sucesso!',
            'reprovar' => 'Orçamento reprovado com sucesso!',
            'cancelar' => 'Orçamento cancelado com sucesso!',
        };

        return Response::ok(['orcamento_os' => $orcamentoId, 'os' => $osId], $msg);
    }

    private function podeGerenciar(): bool
    {
        $permissoes = Autenticador::getPermissoes();
        return !empty($permissoes['master']) || !empty($permissoes['financeiro']);
    }

    private function podeVisualizar(): bool
    {
        $permissoes = Autenticador::getPermissoes();
        return !empty($permissoes['master']) || !empty($permissoes['financeiro']) || !empty($permissoes['gerente']);
    }
}
