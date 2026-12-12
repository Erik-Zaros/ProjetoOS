<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Validator\TabelaPrecoItemValidator;

Autenticador::iniciar();
$title     = 'Itens da Tabela de Preço';
$pageTitle = 'ITENS DA TABELA DE PREÇO';

ob_start();
?>

<div class="card shadow-sm mb-4">
  <div class="card-header">
    <i class="bi bi-search"></i> Selecionar Produto ou Peça
  </div>
  <div class="card-body">
    <input type="hidden" id="itemSelecionadoId">
    <input type="hidden" id="itemSelecionadoTipo" value="peca">
    <div class="row g-3 align-items-end">
      <div class="col-md-2">
        <label for="tipo_item" class="form-label">Tipo</label>
        <select id="tipo_item" class="form-select">
          <option value="peca">Peça</option>
          <option value="produto">Produto</option>
        </select>
      </div>
      <div class="col-md-3">
        <label for="item_codigo" class="form-label">Código</label>
        <div class="input-group">
          <input type="text" id="item_codigo" class="form-control" placeholder="Digite o código..." autocomplete="off">
          <button class="btn btn-outline-secondary btn-lupa-item" type="button" data-tipo="codigo" title="Pesquisar por código">
            <i class="bi bi-search"></i>
          </button>
        </div>
      </div>
      <div class="col-md-7">
        <label for="item_descricao" class="form-label">Descrição</label>
        <div class="input-group">
          <input type="text" id="item_descricao" class="form-control" placeholder="Digite a descrição..." autocomplete="off">
          <button class="btn btn-outline-secondary btn-lupa-item" type="button" data-tipo="descricao" title="Pesquisar por descrição">
            <i class="bi bi-search"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<div id="areaValoresTabela" style="display:none;">
  <div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span><i class="bi bi-cash-coin"></i> Cadastrar Valor na Tabela de Preço</span>
      <?= TabelaPrecoItemValidator::cardHeaderObrigatorio() ?>
    </div>
    <div class="card-body">
      <div id="itemSelecionadoTitulo" class="alert alert-primary mb-3">
        <strong>Item Selecionado:</strong> <span id="nomeItemSelecionado"></span>
      </div>

      <form id="tabelaPrecoItemForm" novalidate>
        <div class="row g-3 align-items-end">
          <div class="col-md-6">
            <label for="tabela_preco" class="form-label"><?= TabelaPrecoItemValidator::labelObrigatorio('tabela_preco', 'Tabela de Preço') ?></label>
            <select id="tabela_preco" name="tabela_preco" class="form-select" <?= TabelaPrecoItemValidator::attrObrigatorio('tabela_preco') ?>>
              <option value="">Selecione...</option>
            </select>
            <div class="invalid-feedback">Selecione a Tabela de Preço.</div>
          </div>
          <div class="col-md-3">
            <label for="valor" class="form-label"><?= TabelaPrecoItemValidator::labelObrigatorio('valor', 'Valor (R$)') ?></label>
            <input type="number" step="0.01" min="0" id="valor" name="valor" class="form-control" placeholder="0.00" <?= TabelaPrecoItemValidator::attrObrigatorio('valor') ?>>
            <div class="invalid-feedback">Informe o valor.</div>
          </div>
          <div class="col-md-3 d-grid">
            <button type="submit" class="btn btn-success">
              <i class="bi bi-check-lg me-1"></i>Gravar
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-header">
      <i class="bi bi-table"></i> Tabelas de Preço do Item
    </div>
    <div class="card-body">
      <table class="table table-bordered table-striped table-hover nowrap" id="tabelaItemValoresTable">
        <thead>
          <tr>
            <th class="text-center">Tabela de Preço</th>
            <th class="text-center">Valor</th>
            <th class="text-center">Data</th>
            <th class="text-center">Ações</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
</div>

<div class="card shadow-sm mb-4">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span><i class="bi bi-file-earmark-arrow-up"></i> Upload em Massa (CSV / TXT)</span>
    <a href="../public/tabela_preco_item/ajax.php?action=baixarModelo" class="btn btn-outline-primary btn-sm" target="_blank">
      <i class="bi bi-download me-1"></i>Baixar Modelo CSV
    </a>
  </div>
  <div class="card-body">
    <div class="alert alert-info mb-3">
      <div><strong>Formato esperado (separado por ponto e vírgula):</strong> <code>produto_ou_peca;codigo;descricao;tabela;valor</code></div>
      <div class="mt-1"><strong>Exemplo:</strong> <code>peca;1020;Motor Elétrico;VENDA;20.00</code></div>
    </div>

    <form id="formUploadTabelaPreco" enctype="multipart/form-data">
      <div class="row g-3 align-items-end">
        <div class="col-md-8">
          <label for="arquivo_upload" class="form-label">Arquivo CSV ou TXT</label>
          <input type="file" id="arquivo_upload" name="arquivo" class="form-control" accept=".csv,.txt">
        </div>
        <div class="col-md-4 d-grid">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-cloud-upload me-1"></i>Importar Arquivo
          </button>
        </div>
      </div>
    </form>

    <div id="resultadoUpload" class="mt-4" style="display:none;"></div>
  </div>
</div>

<?php
include __DIR__ . '/lupas/lupa_produto.php';
include __DIR__ . '/lupas/lupa_peca.php';

$content = ob_get_clean();
include 'layout.php';
?>
