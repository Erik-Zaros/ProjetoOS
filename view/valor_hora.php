<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Validator\AbstractValidator;

Autenticador::iniciar();

$postoId   = (int) Autenticador::getPosto();
$title     = 'Configuração de Valor Hora';
$pageTitle = 'VALOR DA HORA TÉCNICA';

ob_start();
?>

<div class="card shadow-sm mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-clock-history"></i> Valor da Hora Trabalhada (Mão de Obra)</span>
    <div class="d-flex align-items-center gap-2">
      <?= AbstractValidator::cardHeaderObrigatorio() ?>
      <button type="button" class="btn btn-outline-info btn-sm btn-log-auditor" data-id="<?= $postoId ?>" data-tabela="tbl_posto">
        <i class="bi bi-clock-history me-1"></i>Ver Log
      </button>
    </div>
  </div>
  <div class="card-body">
    <form id="valorHoraForm" novalidate>
      <div class="row g-3 align-items-end">
        <div class="col-md-4">
          <label for="valor_hora" class="form-label">Valor da Hora Técnica (R$) <span class="text-danger fw-bold">*</span></label>
          <input type="number" step="0.01" min="0" id="valor_hora" name="valor_hora" class="form-control" data-required="true" data-label="Valor da Hora Técnica" placeholder="0.00">
        </div>
        <div class="col-md-3 d-grid">
          <button type="submit" class="btn btn-success">
            <i class="bi bi-floppy me-1"></i>Gravar
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
