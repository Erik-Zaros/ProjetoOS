<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;

Autenticador::iniciar();

$title     = 'Painel Técnico';
$pageTitle = 'PAINEL TÉCNICO';
ob_start();
?>

<div class="row mb-2">
  <div class="col-lg-4 col-12">
    <div class="small-box text-bg-warning">
      <div class="inner">
        <h3 id="cntAnalise">0</h3>
        <p>Prioridade 1 - Aguardando Análise</p>
      </div>
      <i class="small-box-icon bi bi-clipboard2-pulse"></i>
      <span class="small-box-footer">&nbsp;</span>
    </div>
  </div>
  <div class="col-lg-4 col-12">
    <div class="small-box text-bg-primary">
      <div class="inner">
        <h3 id="cntConserto">0</h3>
        <p>Prioridade 2 - Aguardando Conserto</p>
      </div>
      <i class="small-box-icon bi bi-tools"></i>
      <span class="small-box-footer">&nbsp;</span>
    </div>
  </div>
  <div class="col-lg-4 col-12">
    <div class="small-box text-bg-info">
      <div class="inner">
        <h3 id="cntTotalFila">0</h3>
        <p>Total na Fila Técnica</p>
      </div>
      <i class="small-box-icon bi bi-list-task"></i>
      <span class="small-box-footer">&nbsp;</span>
    </div>
  </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div class="form-check form-switch">
    <input class="form-check-input" type="checkbox" id="chkApenasMinhasOs">
    <label class="form-check-label fw-semibold" for="chkApenasMinhasOs">Mostrar apenas minhas OSs</label>
  </div>
  <button type="button" class="btn btn-outline-primary btn-sm" id="btnAtualizarPainelTecnico">
    <i class="bi bi-arrow-clockwise me-1"></i>Atualizar Painel
  </button>
</div>

<div class="card shadow-sm mb-4">
  <div class="card-header">
    <i class="bi bi-clipboard2-pulse text-warning"></i> Prioridade 1 - Aguardando Análise
  </div>
  <div class="card-body">
    <table class="table table-bordered table-striped table-hover nowrap" id="tabelaPainelAnalise">
      <thead>
        <tr>
          <th class="text-center">OS</th>
          <th class="text-center">Data Abertura</th>
          <th class="text-center">Dias</th>
          <th>Produto</th>
          <th>Defeito Reclamado</th>
          <th class="text-center">Peças</th>
          <th class="text-center">Diagnósticos</th>
          <th class="text-center">Técnico</th>
          <th class="text-center">Ações</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<div class="card shadow-sm mb-4">
  <div class="card-header">
    <i class="bi bi-tools text-primary"></i> Prioridade 2 - Aguardando Conserto
  </div>
  <div class="card-body">
    <table class="table table-bordered table-striped table-hover nowrap" id="tabelaPainelConserto">
      <thead>
        <tr>
          <th class="text-center">OS</th>
          <th class="text-center">Data Abertura</th>
          <th class="text-center">Dias</th>
          <th>Produto</th>
          <th>Defeito Reclamado</th>
          <th class="text-center">Peças</th>
          <th class="text-center">Diagnósticos</th>
          <th class="text-center">Técnico</th>
          <th class="text-center">Ações</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
