<?php

require_once __DIR__ . '/../../vendor/autoload.php';
include_once __DIR__ . '/../componentes/modal_base.php';

use App\Auth\Autenticador;

Autenticador::iniciar();

modal_base_inicio([
    'id'        => 'modalLupaProduto',
    'titulo'    => 'Pesquisar Produto',
    'titulo_id' => 'lupaProdutoTitulo',
    'icone'     => 'bi bi-box-seam text-warning',
    'tamanho'   => 'xl',
    'body_class'=> 'p-3',
]);
?>
<div class="d-flex justify-content-between align-items-center mb-2">
  <span class="small text-muted">Selecione um produto abaixo ou cadastre um novo.</span>
  <button type="button" id="btnToggleNovoProdutoLupa" class="btn btn-success btn-sm">
    <i class="bi bi-plus-circle me-1"></i>Novo Produto
  </button>
</div>

<div id="boxNovoProdutoLupa" class="card mb-3 border-success" style="display:none;">
  <div class="card-body py-3">
    <div class="row g-2 align-items-end">
      <div class="col-md-3">
        <label for="novoProdutoCodigoLupa" class="form-label small fw-semibold">Código <span class="text-danger">*</span></label>
        <input type="text" id="novoProdutoCodigoLupa" class="form-control" maxlength="50" placeholder="Código do produto">
      </div>
      <div class="col-md-6">
        <label for="novoProdutoDescricaoLupa" class="form-label small fw-semibold">Descrição <span class="text-danger">*</span></label>
        <input type="text" id="novoProdutoDescricaoLupa" class="form-control" maxlength="255" placeholder="Descrição do produto">
      </div>
      <div class="col-md-3 d-grid">
        <button type="button" id="btnSalvarNovoProdutoLupa" class="btn btn-success">
          <i class="bi bi-check-lg me-1"></i>Cadastrar Produto
        </button>
      </div>
    </div>
  </div>
</div>

<div class="row g-2 mb-3 align-items-center">
  <div class="col-md-3">
    <select id="lupaProdutoTipo" class="form-select" aria-label="Tipo de pesquisa de produto">
      <option value="descricao">Descrição</option>
      <option value="codigo">Código</option>
    </select>
  </div>
  <div class="col-md-7">
    <input type="search" id="lupaProdutoTermo" class="form-control" placeholder="Digite para pesquisar produto..." autocomplete="off">
  </div>
  <div class="col-md-2 d-grid">
    <button type="button" id="btnBuscarLupaProduto" class="btn btn-primary">
      <i class="bi bi-search me-1"></i>Pesquisar
    </button>
  </div>
</div>

<div class="table-responsive" style="max-height: 55vh; overflow-y: auto;">
  <table class="table table-hover table-striped table-bordered align-middle w-100" id="tabelaLupaProduto">
    <thead class="table-light sticky-top">
      <tr>
        <th style="width: 150px;" class="text-center">Código</th>
        <th>Descrição</th>
        <th style="width: 110px;" class="text-center">Status</th>
        <th style="width: 120px;" class="text-center">Ação</th>
      </tr>
    </thead>
    <tbody id="tbodyLupaProduto">
      <tr><td colspan="4" class="text-center text-muted py-4">Digite para pesquisar ou clique em Pesquisar.</td></tr>
    </tbody>
  </table>
</div>
<?php
modal_base_fim(
    '<button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1"></i>Fechar</button>'
);
?>
