<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;

Autenticador::iniciar();

$title     = 'Consulta de Estoque';
$pageTitle = 'CONSULTA DE ESTOQUE';

ob_start();
?>

<div class="row">
  <div class="col-lg-4 col-12">
    <div class="small-box text-bg-primary">
      <div class="inner">
        <h3 id="kpiTotal">—</h3>
        <p>Total de Itens</p>
      </div>
      <i class="small-box-icon bi bi-box-seam"></i>
      <span class="small-box-footer">&nbsp;</span>
    </div>
  </div>
  <div class="col-lg-4 col-12">
    <div class="small-box text-bg-success">
      <div class="inner">
        <h3 id="kpiComSaldo">—</h3>
        <p>Com Saldo</p>
      </div>
      <i class="small-box-icon bi bi-graph-up"></i>
      <span class="small-box-footer">&nbsp;</span>
    </div>
  </div>
  <div class="col-lg-4 col-12">
    <div class="small-box text-bg-warning">
      <div class="inner">
        <h3 id="kpiZerados">—</h3>
        <p>Zerados</p>
      </div>
      <i class="small-box-icon bi bi-slash-circle"></i>
      <span class="small-box-footer">&nbsp;</span>
    </div>
  </div>
</div>

<div class="card shadow-sm mb-4">
  <div class="card-header">
    <i class="bi bi-funnel-fill me-1"></i> Filtros
  </div>
  <div class="card-body">
    <form id="filtroEstoque" class="row g-3" novalidate>

      <div class="col-md-4">
        <label class="form-label">Tipo de Item</label>
        <div class="d-flex gap-3">
          <div class="form-check">
            <input class="form-check-input" type="radio" name="tipo_item" id="tpAmbos" value="ambos" checked>
            <label class="form-check-label" for="tpAmbos">Ambos</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="radio" name="tipo_item" id="tpProduto" value="produto">
            <label class="form-check-label" for="tpProduto">Produto</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="radio" name="tipo_item" id="tpPeca" value="peca">
            <label class="form-check-label" for="tpPeca">Peça</label>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <label for="termo" class="form-label">Pesquisar (código/descrição)</label>
        <input type="text" class="form-control" id="termo" name="termo" placeholder="Ex.: BICO 123 | ÓLEO 10W40">
      </div>

      <div class="col-md-2 d-flex align-items-end">
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" id="somenteSaldo" name="somente_saldo">
          <label class="form-check-label" for="somenteSaldo">Somente com saldo</label>
        </div>
      </div>

      <div class="col-md-2 d-flex align-items-end gap-2">
        <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-search me-1"></i>Pesquisar</button>
        <button type="button" id="btnLimpar" class="btn btn-secondary btn-sm"><i class="bi bi-eraser me-1"></i>Limpar</button>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-header">
    <i class="bi bi-table me-1"></i> Resultado
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-bordered table-striped table-hover nowrap" id="estoqueTable">
        <thead>
          <tr>
            <th class="text-center">Tipo</th>
            <th class="text-center">Código</th>
            <th class="text-center">Descrição</th>
            <th class="text-center">Saldo</th>
            <th class="text-center">Última Entrada</th>
            <th class="text-center">Última Saída</th>
            <th class="text-center">Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr><td colspan="7" class="text-center text-muted">Use os filtros acima e pesquise.</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
include_once __DIR__ . '/componentes/modal_base.php';

modal_base_inicio([
    'id'        => 'movModal',
    'titulo'    => 'Movimentações do Item',
    'icone'     => 'bi bi-clock-history text-primary',
    'tamanho'   => 'xl',
    'scrollable'=> true,
    'body_class'=> 'p-3',
]);
?>
<div class="table-responsive">
  <table class="table table-bordered table-striped table-hover nowrap" id="movModalTable">
    <thead>
      <tr>
        <th class="text-center">#</th>
        <th class="text-center">Data</th>
        <th class="text-center">Tipo</th>
        <th class="text-center">Qtde</th>
        <th class="text-center">OS</th>
        <th class="text-center">Motivo</th>
      </tr>
    </thead>
    <tbody>
      <tr><td colspan="6" class="text-center text-muted">Sem dados</td></tr>
    </tbody>
  </table>
</div>
<?php
modal_base_fim(
    '<button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1"></i>Fechar</button>'
);
?>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
