<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Sanitizer\Sanitizer;
use App\Service\OrcamentoExternoService;

$osNumero = Sanitizer::int($_GET['os'] ?? 0);
$dados    = (new OrcamentoExternoService())->buscarDadosSessaoAutenticada($osNumero);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Impressão de Orçamento - OS #<?= $osNumero ?></title>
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
  <?php if ($dados === null): ?>
    <div class="alert alert-warning">
      Acesso não autorizado ou orçamento indisponível. Valide seu CPF na página anterior primeiro.
    </div>
    <a href="orcamento.php?os=<?= $osNumero ?>" class="btn btn-primary no-print">Voltar</a>
  <?php else: ?>
    <?php
    $orc     = $dados['orcamento'];
    $descTxt = ($orc['tipo_desconto'] ?? 'valor') === 'percentual'
        ? number_format((float) $orc['desconto'], 2, ',', '.') . '%'
        : 'R$ ' . number_format((float) $orc['desconto'], 2, ',', '.');
    ?>
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
      <div>
        <h4 class="fw-bold mb-1"><?= htmlspecialchars((string) ($dados['posto_nome'] ?? 'Assistência Técnica'), ENT_QUOTES, 'UTF-8') ?></h4>
        <div class="text-muted">Orçamento Nº #<?= (int) $orc['orcamento_os'] ?> — OS Nº #<?= (int) $dados['os'] ?></div>
      </div>
      <div class="text-end">
        <div class="small text-muted">Emitido em <?= htmlspecialchars((string) ($orc['data_input'] ?? date('d/m/Y H:i')), ENT_QUOTES, 'UTF-8') ?></div>
        <button type="button" class="btn btn-primary btn-sm mt-2 no-print" onclick="window.print()">
          <i class="bi bi-printer me-1"></i>Imprimir / Salvar PDF
        </button>
      </div>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <div class="p-3 border">
          <div class="fw-bold border-bottom pb-1 mb-2">Dados do Consumidor</div>
          <div><strong>Nome:</strong> <?= htmlspecialchars((string) ($dados['nome_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
          <div><strong>CPF:</strong> <?= htmlspecialchars((string) ($dados['cpf_formatado'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border">
          <div class="fw-bold border-bottom pb-1 mb-2">Dados do Produto</div>
          <div><strong>Data Abertura:</strong> <?= htmlspecialchars((string) ($dados['data_abertura'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
          <div><strong>Produto:</strong> <?= htmlspecialchars((string) ($dados['produto'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
          <div><strong>Defeito Reclamado:</strong> <?= htmlspecialchars((string) ($dados['defeito_reclamado'] ?: 'Não informado'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </div>
    </div>

    <div class="mb-4">
      <div class="fw-bold mb-2">Defeitos Constatados</div>
      <?php if (empty($dados['diagnosticos'])): ?>
        <p class="text-muted">Nenhum defeito constatado informado.</p>
      <?php else: ?>
        <ul class="list-group">
          <?php foreach ($dados['diagnosticos'] as $diag): ?>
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
          <?php if (empty($dados['pecas'])): ?>
            <tr><td colspan="5" class="text-center text-muted">Nenhuma peça lançada nesta OS.</td></tr>
          <?php else: ?>
            <?php foreach ($dados['pecas'] as $p): ?>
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
        <div class="small text-muted">Mão de Obra (<?= (int) $orc['horas'] ?>h)</div>
        <div class="fw-bold fs-5">R$ <?= number_format((float) $orc['valor_mao_obra'], 2, ',', '.') ?></div>
      </div>
      <div class="col-md-3">
        <div class="small text-muted">Total Peças</div>
        <div class="fw-bold fs-5">R$ <?= number_format((float) $orc['valor_pecas'], 2, ',', '.') ?></div>
      </div>
      <div class="col-md-3">
        <div class="small text-muted">Desconto</div>
        <div class="fw-bold fs-5"><?= $descTxt ?></div>
      </div>
      <div class="col-md-3">
        <div class="small text-success fw-semibold">Valor Total</div>
        <div class="fw-bold fs-4 text-success">R$ <?= number_format((float) $orc['valor_total'], 2, ',', '.') ?></div>
      </div>
    </div>
  <?php endif; ?>
</div>
</body>
</html>
