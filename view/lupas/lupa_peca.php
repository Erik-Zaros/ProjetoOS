<?php

require_once __DIR__ . '/../../vendor/autoload.php';
include_once __DIR__ . '/../componentes/modal_base.php';

use App\Auth\Autenticador;

Autenticador::iniciar();

modal_base_inicio([
    'id'        => 'modalLupaPeca',
    'titulo'    => 'Pesquisar Peça',
    'titulo_id' => 'lupaPecaTitulo',
    'icone'     => 'bi bi-nut text-warning',
    'tamanho'   => 'xl',
    'body_class'=> 'p-3',
]);
?>
<div class="d-flex justify-content-between align-items-center mb-2">
  <span class="small text-muted">Selecione uma peça abaixo ou cadastre uma nova.</span>
  <button type="button" id="btnToggleNovaPecaLupa" class="btn btn-success btn-sm">
    <i class="bi bi-plus-circle me-1"></i>Nova Peça
  </button>
</div>

<div id="boxNovaPecaLupa" class="card mb-3 border-success" style="display:none;">
  <div class="card-body py-3">
    <div class="row g-2 align-items-end">
      <div class="col-md-3">
        <label for="novaPecaCodigoLupa" class="form-label small fw-semibold">Código <span class="text-danger">*</span></label>
        <input type="text" id="novaPecaCodigoLupa" class="form-control" maxlength="50" placeholder="Código da peça">
      </div>
      <div class="col-md-6">
        <label for="novaPecaDescricaoLupa" class="form-label small fw-semibold">Descrição <span class="text-danger">*</span></label>
        <input type="text" id="novaPecaDescricaoLupa" class="form-control" maxlength="255" placeholder="Descrição da peça">
      </div>
      <div class="col-md-3 d-grid">
        <button type="button" id="btnSalvarNovaPecaLupa" class="btn btn-success">
          <i class="bi bi-check-lg me-1"></i>Cadastrar Peça
        </button>
      </div>
    </div>
  </div>
</div>

<div class="row g-2 mb-3 align-items-center">
  <div class="col-md-3">
    <select id="lupaPecaTipo" class="form-select" aria-label="Tipo de pesquisa de peça">
      <option value="descricao">Descrição</option>
      <option value="codigo">Código</option>
    </select>
  </div>
  <div class="col-md-7">
    <input type="search" id="lupaPecaTermo" class="form-control" placeholder="Digite para pesquisar peça..." autocomplete="off">
  </div>
  <div class="col-md-2 d-grid">
    <button type="button" id="btnBuscarLupaPeca" class="btn btn-primary">
      <i class="bi bi-search me-1"></i>Pesquisar
    </button>
  </div>
</div>

<div class="table-responsive" style="max-height: 55vh; overflow-y: auto;">
  <table class="table table-hover table-striped table-bordered align-middle w-100" id="tabelaLupaPeca">
    <thead class="table-light sticky-top">
      <tr>
        <th style="width: 150px;" class="text-center">Código</th>
        <th>Descrição</th>
        <th style="width: 110px;" class="text-center">Status</th>
        <th style="width: 120px;" class="text-center">Ação</th>
      </tr>
    </thead>
    <tbody id="tbodyLupaPeca">
      <tr><td colspan="4" class="text-center text-muted py-4">Digite para pesquisar ou clique em Pesquisar.</td></tr>
    </tbody>
  </table>
</div>
<?php
modal_base_fim(
    '<button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1"></i>Fechar</button>'
);
?>
