<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Validator\TipoAtendimentoValidator;

Autenticador::iniciar();

$title     = 'Cadastro de Tipo de Atendimento';
$pageTitle = 'CADASTRO DE TIPO DE ATENDIMENTO';
ob_start();
?>

<div class="card shadow-sm mb-4">
    <div class="card-header">
        <i class="bi bi-box-fill"></i> Cadastro Tipo de Atendimento
        <?= TipoAtendimentoValidator::cardHeaderObrigatorio() ?>
    </div>
    <div class="card-body">
        <form id="tipoAtendimentoForm" novalidate>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="codigo" class="form-label"><?= TipoAtendimentoValidator::labelObrigatorio('codigo') ?></label>
                    <input type="text" class="form-control" id="codigo" name="codigo" maxlength="50" <?= TipoAtendimentoValidator::attrObrigatorio('codigo') ?>>
                </div>
                <div class="col-md-6">
                    <label for="descricao" class="form-label"><?= TipoAtendimentoValidator::labelObrigatorio('descricao') ?></label>
                    <input type="text" class="form-control" id="descricao" name="descricao" maxlength="50" <?= TipoAtendimentoValidator::attrObrigatorio('descricao') ?>>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label" for="ativo"><?= TipoAtendimentoValidator::labelObrigatorio('ativo') ?></label>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="ativo" name="ativo">
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-success btn-sm mt-2">
                <i class="bi bi-floppy me-1"></i>Gravar
            </button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header">
        <i class="bi bi-card-list"></i> Tipos de Atendimento Cadastrados
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped" id="tipoAtendimentoTable">
            <thead>
                <tr>
                    <th class="text-center">Código</th>
                    <th class="text-center">Descrição</th>
                    <th class="text-center">Ativo</th>
                    <th class="text-center">Ações</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="text-center mt-4 mb-3">
    <a href="../public/tipo_atendimento/ajax.php?action=relatorio" class="btn btn-success btn-sm">
        <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i>Download CSV
    </a>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
