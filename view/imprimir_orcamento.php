<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\OsController;
use App\Controller\PostoController;
use App\Repository\OrcamentoOsRepository;
use App\Repository\TabelaPrecoItemRepository;
use App\Sanitizer\Sanitizer;
use App\Service\FuncoesService;

Autenticador::iniciar();

$posto      = (int) Autenticador::getPosto();
$usuario    = (int) Autenticador::getUsuario();
$permissoes = Autenticador::getPermissoes();
$autorizado = !empty($permissoes['master']) || !empty($permissoes['gerente']) || !empty($permissoes['financeiro']);

$osId        = Sanitizer::int($_GET['os'] ?? 0);
$orcamentoId = Sanitizer::int($_GET['orcamento'] ?? 0);

$erro      = null;
$osInfo    = null;
$orcamento = null;
$pecas     = [];
$postoNome = (string) PostoController::buscarNome();

if (!$autorizado) {
    $erro = 'Você não possui permissão para imprimir orçamentos.';
} elseif ($osId <= 0) {
    $erro = 'Ordem de Serviço inválida.';
} else {
    $resp = OsController::osPress($osId);
    if (empty($resp['success']) || empty($resp['data'])) {
        $erro = 'Ordem de Serviço não encontrada.';
    } else {
        $osInfo    = $resp['data'];
        $orcRepo   = new OrcamentoOsRepository($posto, $usuario);
        $orcLista  = $orcRepo->listarPorOs($osId);

        if ($orcamentoId > 0) {
            foreach ($orcLista as $itemOrc) {
                if ((int) $itemOrc['orcamento_os'] === $orcamentoId) {
                    $orcamento = $itemOrc;
                    break;
                }
            }
        } elseif (!empty($orcLista)) {
            $orcamento = $orcLista[0];
        }

        if (!$orcamento) {
            $erro = 'Nenhum orçamento encontrado para esta Ordem de Serviço.';
        } else {
            $pecasIds      = $orcamento['pecas_ids'] ?? [];
            $tabelaPrecoId = (int) ($orcamento['tabela_preco'] ?? 0);
            $itensOs       = $osInfo['pecas'] ?? [];
            $precosMapa    = ($tabelaPrecoId > 0 && !empty($pecasIds))
                ? (new TabelaPrecoItemRepository($posto, $usuario))->buscarPrecosPecasNaTabela($tabelaPrecoId, $pecasIds)
                : [];

            foreach ($itensOs as $p) {
                $pid      = (int) $p['peca'];
                $cobrada  = in_array($pid, $pecasIds, true);
                $unitario = $cobrada ? (float) ($precosMapa[$pid] ?? 0) : 0.0;
                $qtde     = (int) $p['quantidade'];

                $pecas[] = [
                    'codigo'         => $p['codigo'],
                    'descricao'      => $p['descricao'],
                    'quantidade'     => $qtde,
                    'cobrada'        => $cobrada,
                    'valor_unitario' => $unitario,
                    'subtotal'       => $cobrada ? round($unitario * $qtde, 2) : 0.0,
                ];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Impressão de Orçamento - OS #<?= $osId ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body { background: #f8f9fa; color: #111827; }
    .print-sheet { max-width: 920px; margin: 1.5rem auto; background: #fff; padding: 2rem; border: 1px solid #dee2e6; }
    @media print {
      body { background: #fff; }
      .print-sheet { border: 0; margin: 0; padding: 0; max-width: 100%; }
      .no-print { display: none !important; }
    }
  </style>
</head>
<body>
<div class="print-sheet">
  <?php if ($erro !== null): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div>
    <button type="button" class="btn btn-secondary no-print" onclick="window.close()">Fechar</button>
  <?php else: ?>
    <?php
    $maoObra = round(((int) $orcamento['horas']) * ((float) $orcamento['valor_hora']), 2);
    $descTxt = ($orcamento['tipo_desconto'] ?? 'valor') === 'percentual'
        ? number_format((float) $orcamento['desconto'], 2, ',', '.') . '%'
        : 'R$ ' . number_format((float) $orcamento['desconto'], 2, ',', '.');
    ?>
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
      <div>
        <h4 class="fw-bold mb-1"><?= htmlspecialchars($postoNome ?: 'Assistência Técnica', ENT_QUOTES, 'UTF-8') ?></h4>
        <div class="text-muted">Orçamento Nº #<?= (int) $orcamento['orcamento_os'] ?> — OS Nº #<?= (int) $osInfo['os'] ?></div>
      </div>
      <div class="text-end">
        <div class="small text-muted">Emitido em <?= htmlspecialchars((string) ($orcamento['data_input'] ?? date('d/m/Y H:i')), ENT_QUOTES, 'UTF-8') ?></div>
        <button type="button" class="btn btn-primary btn-sm mt-2 no-print" onclick="window.print()">
          <i class="bi bi-printer me-1"></i>Imprimir / Salvar PDF
        </button>
      </div>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <div class="p-3 border">
          <div class="fw-bold border-bottom pb-1 mb-2">Dados do Consumidor</div>
          <div><strong>Nome:</strong> <?= htmlspecialchars((string) ($osInfo['nome_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
          <div><strong>CPF:</strong> <?= htmlspecialchars(FuncoesService::mascaraCpfCnpj((string) ($osInfo['cpf_consumidor'] ?? '')), ENT_QUOTES, 'UTF-8') ?></div>
          <div><strong>Endereço:</strong> <?= htmlspecialchars((string) ($osInfo['endereco_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars((string) ($osInfo['numero_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars((string) ($osInfo['bairro_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
          <div><strong>Cidade/UF:</strong> <?= htmlspecialchars((string) ($osInfo['cidade_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>/<?= htmlspecialchars((string) ($osInfo['estado_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border">
          <div class="fw-bold border-bottom pb-1 mb-2">Dados do Equipamento e OS</div>
          <div><strong>Data Abertura:</strong> <?= htmlspecialchars((string) ($osInfo['data_abertura'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
          <div><strong>Produto:</strong> <?= htmlspecialchars((string) ($osInfo['produto_codigo_descricao'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
          <div><strong>Defeito Reclamado:</strong> <?= htmlspecialchars((string) ($osInfo['defeito_reclamado'] ?: 'Não informado'), ENT_QUOTES, 'UTF-8') ?></div>
          <div><strong>Tabela de Preço:</strong> <?= htmlspecialchars((string) ($orcamento['tabela_descricao'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </div>
    </div>

    <div class="mb-4">
      <div class="fw-bold mb-2">Defeitos Constatados pelo Técnico</div>
      <?php if (empty($osInfo['diagnosticos'])): ?>
        <p class="text-muted">Nenhum defeito constatado registrado.</p>
      <?php else: ?>
        <ul class="list-group">
          <?php foreach ($osInfo['diagnosticos'] as $diag): ?>
            <li class="list-group-item"><?= htmlspecialchars((string) $diag['descricao'], ENT_QUOTES, 'UTF-8') ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

    <div class="mb-4">
      <div class="fw-bold mb-2">Peças do Atendimento</div>
      <table class="table table-bordered table-sm">
        <thead class="table-light">
          <tr>
            <th>Código</th>
            <th>Descrição</th>
            <th class="text-center">Qtde</th>
            <th class="text-end">Valor Unitário</th>
            <th class="text-end">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($pecas)): ?>
            <tr><td colspan="5" class="text-center text-muted">Nenhuma peça lançada nesta OS.</td></tr>
          <?php else: ?>
            <?php foreach ($pecas as $p): ?>
              <tr>
                <td><?= htmlspecialchars((string) $p['codigo'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) $p['descricao'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-center"><?= (int) $p['quantidade'] ?></td>
                <td class="text-end">
                  <?= $p['cobrada'] ? 'R$ ' . number_format((float) $p['valor_unitario'], 2, ',', '.') : '<span class="text-muted">Sem cobrança</span>' ?>
                </td>
                <td class="text-end fw-semibold">
                  <?= $p['cobrada'] ? 'R$ ' . number_format((float) $p['subtotal'], 2, ',', '.') : '<span class="text-muted">R$ 0,00</span>' ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="row g-3 border-top pt-3">
      <div class="col-md-3">
        <div class="small text-muted">Mão de Obra (<?= (int) $orcamento['horas'] ?>h)</div>
        <div class="fw-bold fs-5">R$ <?= number_format($maoObra, 2, ',', '.') ?></div>
      </div>
      <div class="col-md-3">
        <div class="small text-muted">Valor Bruto</div>
        <div class="fw-bold fs-5">R$ <?= number_format((float) $orcamento['valor'], 2, ',', '.') ?></div>
      </div>
      <div class="col-md-3">
        <div class="small text-muted">Desconto</div>
        <div class="fw-bold fs-5"><?= $descTxt ?></div>
      </div>
      <div class="col-md-3">
        <div class="small text-success fw-semibold">Valor Total Final</div>
        <div class="fw-bold fs-4 text-success">R$ <?= number_format((float) $orcamento['valor_total'], 2, ',', '.') ?></div>
      </div>
    </div>

    <?php if (!empty($orcamento['aprovado']) || !empty($orcamento['reprovado']) || !empty($orcamento['cancelado'])): ?>
      <div class="mt-4 p-3 border bg-light">
        <div class="fw-bold mb-1">Registro de Decisão</div>
        <?php if (!empty($orcamento['aprovado'])): ?>
          <div><strong>Situação:</strong> Aprovado em <?= htmlspecialchars((string) $orcamento['aprovado'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php elseif (!empty($orcamento['reprovado'])): ?>
          <div><strong>Situação:</strong> Reprovado em <?= htmlspecialchars((string) $orcamento['reprovado'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php else: ?>
          <div><strong>Situação:</strong> Cancelado em <?= htmlspecialchars((string) $orcamento['cancelado'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if (!empty($orcamento['nome_aprovador'])): ?>
          <div><strong>Responsável:</strong> <?= htmlspecialchars((string) $orcamento['nome_aprovador'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) ($orcamento['cpf_aprovador'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</div>
        <?php endif; ?>
        <?php if (!empty($orcamento['obs_aprovador'])): ?>
          <div><strong>Observação:</strong> <?= htmlspecialchars((string) $orcamento['obs_aprovador'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
</body>
</html>
