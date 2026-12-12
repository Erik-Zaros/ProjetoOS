<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Validator\ClienteValidator;

Autenticador::iniciar();

$title     = 'Cadastro de Cliente';
$pageTitle = 'CADASTRO DE CLIENTE';
ob_start();
?>

<div class="card shadow-sm mb-4">
    <div class="card-header">
        <i class="bi bi-person-fill"></i> Cadastro de Cliente
        <?= ClienteValidator::cardHeaderObrigatorio() ?>
    </div>
    <div class="card-body">
        <form id="clienteForm" novalidate>
            <input type="hidden" id="cliente_id" name="cliente" value="">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="cpf" class="form-label"><?= ClienteValidator::labelObrigatorio('cpf') ?></label>
                    <input type="text" class="form-control" id="cpf" name="cpf" maxlength="14" <?= ClienteValidator::attrObrigatorio('cpf') ?>>
                </div>
                <div class="col-md-6">
                    <label for="nome" class="form-label"><?= ClienteValidator::labelObrigatorio('nome') ?></label>
                    <input type="text" class="form-control" id="nome" name="nome" maxlength="80" <?= ClienteValidator::attrObrigatorio('nome') ?>>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="cep" class="form-label"><?= ClienteValidator::labelObrigatorio('cep') ?></label>
                    <input type="text" class="form-control" id="cep" name="cep" maxlength="9" <?= ClienteValidator::attrObrigatorio('cep') ?>>
                </div>
                <div class="col-md-8">
                    <label for="logradouro" class="form-label"><?= ClienteValidator::labelObrigatorio('endereco') ?></label>
                    <input type="text" class="form-control" id="logradouro" name="endereco" <?= ClienteValidator::attrObrigatorio('endereco') ?>>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="bairro" class="form-label"><?= ClienteValidator::labelObrigatorio('bairro') ?></label>
                    <input type="text" class="form-control" id="bairro" name="bairro" <?= ClienteValidator::attrObrigatorio('bairro') ?>>
                </div>
                <div class="col-md-4">
                    <label for="numero" class="form-label"><?= ClienteValidator::labelObrigatorio('numero') ?></label>
                    <input type="text" class="form-control" id="numero" name="numero" maxlength="10" <?= ClienteValidator::attrObrigatorio('numero') ?>>
                </div>
                <div class="col-md-4">
                    <label for="cidade" class="form-label"><?= ClienteValidator::labelObrigatorio('cidade') ?></label>
                    <input type="text" class="form-control" id="cidade" name="cidade" <?= ClienteValidator::attrObrigatorio('cidade') ?>>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="estado" class="form-label"><?= ClienteValidator::labelObrigatorio('estado') ?></label>
                    <input type="text" class="form-control" id="estado" name="estado" maxlength="10" <?= ClienteValidator::attrObrigatorio('estado') ?>>
                </div>
            </div>
            <button type="submit" class="btn btn-success btn-sm">
                <i class="bi bi-floppy me-1"></i>Gravar
            </button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header">
        <i class="bi bi-table"></i> Clientes Cadastrados
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped table-hover nowrap" id="clientesTable">
            <thead>
                <tr>
                    <th class="text-center">CPF</th>
                    <th class="text-center">Nome</th>
                    <th class="text-center">CEP</th>
                    <th class="text-center">Endereço</th>
                    <th class="text-center">Bairro</th>
                    <th class="text-center">Número</th>
                    <th class="text-center">Cidade</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center">Ações</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="text-center mt-4 mb-3">
    <a href="../public/cliente/ajax.php?action=relatorio" class="btn btn-success btn-sm">
        <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i>Download CSV
    </a>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
