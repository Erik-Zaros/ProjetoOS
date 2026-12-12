<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;

Autenticador::iniciar();
$title     = 'Lista Básica';
$pageTitle = 'LISTA BÁSICA';

ob_start();
?>

<div class="card shadow-sm mb-4">
  <div class="card-header">
    <i class="bi bi-link-45deg"></i> Selecionar Produto
  </div>
  <div class="card-body">
    <input type="hidden" id="produtoSelecionado">
    <div class="row g-3">
      <div class="col-md-4">
        <label for="produto_codigo" class="form-label">Código do Produto</label>
        <div class="input-group">
          <input type="text" id="produto_codigo" class="form-control" placeholder="Digite o código..." autocomplete="off">
          <button class="btn btn-outline-secondary btn-lupa-produto" type="button" data-tipo="codigo" title="Pesquisar produto por código">
            <i class="bi bi-search"></i>
          </button>
        </div>
      </div>
      <div class="col-md-8">
        <label for="produto_descricao" class="form-label">Descrição do Produto</label>
        <div class="input-group">
          <input type="text" id="produto_descricao" class="form-control" placeholder="Digite a descrição..." autocomplete="off">
          <button class="btn btn-outline-secondary btn-lupa-produto" type="button" data-tipo="descricao" title="Pesquisar produto por descrição">
            <i class="bi bi-search"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<div id="areaPecas" style="display:none;">
  <div class="card shadow-sm mb-4">
    <div class="card-header">
      <i class="bi bi-boxes"></i> Peças Amarradas
    </div>
    <div class="card-body">
      <div id="produtoTitulo" class="alert alert-primary mb-3" style="display:none;">
        <strong>Produto Selecionado:</strong> <span id="nomeProduto"></span>
      </div>

      <input type="hidden" id="pecaSelecionada">
      <div class="row g-3 align-items-end mb-3">
        <div class="col-md-3">
          <label for="peca_codigo" class="form-label">Código da Peça</label>
          <div class="input-group">
            <input type="text" id="peca_codigo" class="form-control" placeholder="Digite o código..." autocomplete="off">
            <button class="btn btn-outline-secondary btn-lupa-peca" type="button" data-tipo="codigo" title="Pesquisar peça por código">
              <i class="bi bi-search"></i>
            </button>
          </div>
        </div>
        <div class="col-md-6">
          <label for="peca_descricao" class="form-label">Descrição da Peça</label>
          <div class="input-group">
            <input type="text" id="peca_descricao" class="form-control" placeholder="Digite a descrição..." autocomplete="off">
            <button class="btn btn-outline-secondary btn-lupa-peca" type="button" data-tipo="descricao" title="Pesquisar peça por descrição">
              <i class="bi bi-search"></i>
            </button>
          </div>
        </div>
        <div class="col-md-3 d-grid">
          <button type="button" id="btnVincularPeca" class="btn btn-success">
            <i class="bi bi-plus-circle me-1"></i>Adicionar Peça
          </button>
        </div>
      </div>

      <table class="table table-bordered table-striped table-hover nowrap" id="tabelaPecas">
        <thead>
          <tr>
            <th class="text-center">Código Peça</th>
            <th class="text-center">Descrição Peça</th>
            <th class="text-center">Status Peça (Ativa)</th>
            <th class="text-center">Ações</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
</div>

<div class="text-center mt-3" id="btnExcelContainer" style="display:none;">
  <a id="btnExcel" class="btn btn-success btn-sm" target="_blank">
    <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i>Download CSV
  </a>
</div>
<br>

<?php
include __DIR__ . '/lupas/lupa_produto.php';
include __DIR__ . '/lupas/lupa_peca.php';

$content = ob_get_clean();
include 'layout.php';
?>
