<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;

Autenticador::iniciar();

$title     = 'Consulta de Ordem de Serviço';
$pageTitle = 'CONSULTA DE ORDEM DE SERVIÇO';
ob_start();
?>

<div class="card shadow-sm mb-4">
    <div class="card-header">
        <i class="bi bi-search"></i> Parâmetros de Pesquisa
    </div>
    <div class="card-body">
        <form id="filtroForm" novalidate>
            <div class="row g-3">
                <div class="col-md-2">
                    <label for="os" class="form-label">Número OS</label>
                    <input type="text" class="form-control" id="os" name="os">
                </div>
                <div class="col-md-4">
                    <label for="nomeCliente" class="form-label">Nome do Cliente</label>
                    <input type="text" class="form-control" id="nomeCliente" name="nomeCliente">
                </div>
                <div class="col-md-2">
                    <label for="dataInicio" class="form-label">Data Abertura (Início)</label>
                    <input type="date" class="form-control" id="dataInicio" name="dataInicio">
                </div>
                <div class="col-md-2">
                    <label for="dataFim" class="form-label">Data Abertura (Fim)</label>
                    <input type="date" class="form-control" id="dataFim" name="dataFim">
                </div>
                <div class="col-md-2">
                    <label for="status_os" class="form-label">Status</label>
                    <select class="form-select" id="status_os" name="status_os">
                        <option value="">Todos</option>
                    </select>
                </div>
            </div>

            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-search me-1"></i>Pesquisar
                </button>
                <button type="button" class="btn btn-secondary btn-sm" id="limparFiltros">
                    <i class="bi bi-eraser me-1"></i>Limpar
                </button>
            </div>
        </form>
    </div>
</div>

<div id="resumoStatusOsContainer" class="card shadow-sm mb-4" style="display:none;">
    <div class="card-body py-2">
        <div id="resumoStatusOs" class="d-flex flex-wrap gap-2 align-items-center"></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header">
        <i class="bi bi-card-list"></i> Ordens de Serviço
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped" id="osTable">
            <thead>
                <tr>
                    <th class="text-center">Número OS</th>
                    <th class="text-center">Nome do Cliente</th>
                    <th class="text-center">CPF</th>
                    <th class="text-center">Produto</th>
                    <th class="text-center">Data de Abertura</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Ações</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="text-center mt-4 mb-3">
    <a href="../public/os/ajax.php?action=relatorio" class="btn btn-success btn-sm">
        <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i>Download CSV
    </a>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
