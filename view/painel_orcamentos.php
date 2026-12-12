<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;

Autenticador::iniciar();

$title     = 'Painel de Orçamentos';
$pageTitle = 'PAINEL DE ORÇAMENTOS';
ob_start();
?>

<div class="card shadow-sm mb-4">
  <div class="card-header">
    <i class="bi bi-funnel"></i> Filtros de Orçamento
  </div>
  <div class="card-body">
    <form id="filtroPainelOrcamentos" novalidate>
      <div class="row g-3 align-items-end">
        <div class="col-md-2">
          <label for="orcFiltroOs" class="form-label">Número OS</label>
          <input type="text" class="form-control" id="orcFiltroOs" name="os">
        </div>
        <div class="col-md-3">
          <label for="orcFiltroDataInicio" class="form-label">Data Abertura (Início)</label>
          <input type="date" class="form-control" id="orcFiltroDataInicio" name="dataInicio">
        </div>
        <div class="col-md-3">
          <label for="orcFiltroDataFim" class="form-label">Data Abertura (Fim)</label>
          <input type="date" class="form-control" id="orcFiltroDataFim" name="dataFim">
        </div>
        <div class="col-md-4 d-flex gap-2">
          <button type="submit" class="btn btn-success btn-sm">
            <i class="bi bi-search me-1"></i>Pesquisar
          </button>
          <button type="button" id="btnLimparPainelOrcamentos" class="btn btn-secondary btn-sm">
            <i class="bi bi-eraser me-1"></i>Limpar
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-header">
    <i class="bi bi-calculator"></i> OSs Aguardando Orçamento
  </div>
  <div class="card-body">
    <table class="table table-bordered table-striped table-hover nowrap" id="painelOrcamentosTable">
      <thead>
        <tr>
          <th class="text-center">OS</th>
          <th class="text-center">Data Abertura</th>
          <th class="text-center">Última Peça Lançada</th>
          <th class="text-center">Horas Técnico</th>
          <th class="text-center">Valor Total c/ Peças (Est.)</th>
          <th class="text-center">Ações</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<?php
$orcamentosApenasModal = true;
include __DIR__ . '/componentes/bloco_orcamento_os.php';

$content = ob_get_clean();
include 'layout.php';
?>
