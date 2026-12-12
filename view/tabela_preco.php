<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Validator\TabelaPrecoValidator;

Autenticador::iniciar();

$title     = 'Cadastro de Tabela de Preço';
$pageTitle = 'CADASTRO DE TABELA DE PREÇO';
ob_start();
?>

<div class="card shadow-sm mb-4">
    <div class="card-header">
        <i class="bi bi-tags-fill"></i> Cadastro de Tabela de Preço
        <?= TabelaPrecoValidator::cardHeaderObrigatorio() ?>
    </div>
    <div class="card-body">
        <form id="tabelaPrecoForm" novalidate>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="codigo" class="form-label"><?= TabelaPrecoValidator::labelObrigatorio('codigo') ?></label>
                    <input type="text" class="form-control" id="codigo" name="codigo" maxlength="50" <?= TabelaPrecoValidator::attrObrigatorio('codigo') ?>>
                </div>
                <div class="col-md-6">
                    <label for="descricao" class="form-label"><?= TabelaPrecoValidator::labelObrigatorio('descricao') ?></label>
                    <input type="text" class="form-control" id="descricao" name="descricao" maxlength="255" <?= TabelaPrecoValidator::attrObrigatorio('descricao') ?>>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label" for="ativo"><?= TabelaPrecoValidator::labelObrigatorio('ativo') ?></label>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="ativo" name="ativo" checked>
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
        <i class="bi bi-card-list"></i> Tabelas de Preço Cadastradas
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped table-hover nowrap" id="tabelaPrecoTable">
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
    <a href="../public/tabela_preco/ajax.php?action=relatorio" class="btn btn-success btn-sm">
        <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i>Download CSV
    </a>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
