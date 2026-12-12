<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Service\PermissaoCacheService;
use App\Validator\ServicoRealizadoValidator;

Autenticador::iniciar();
$posto              = (int) Autenticador::getPosto();
$modulosPosto       = PermissaoCacheService::lerModulosPosto($posto);
$usa_modulo_estoque = !empty($modulosPosto['estoque']['ativo']);

$title     = 'Cadastro de Serviço Realizado';
$pageTitle = 'CADASTRO DE SERVIÇO';

ob_start();
?>

<input type="hidden" id="usa_modulo_estoque" value="<?= $usa_modulo_estoque ? 'true' : 'false' ?>">

<div class="card shadow-sm mb-4">
    <div class="card-header">
        <i class="bi bi-box-fill"></i> Cadastro de Serviço Realizado
        <?= ServicoRealizadoValidator::cardHeaderObrigatorio() ?>
    </div>
    <div class="card-body">
        <form id="servicoRealizadoForm" novalidate>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="descricao" class="form-label"><?= ServicoRealizadoValidator::labelObrigatorio('descricao') ?></label>
                    <input type="text" class="form-control" id="descricao" name="descricao" maxlength="50" <?= ServicoRealizadoValidator::attrObrigatorio('descricao') ?>>
                </div>
                <div class="col-md-2">
                    <label for="ativo" class="form-label d-block"><?= ServicoRealizadoValidator::labelObrigatorio('ativo') ?></label>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" id="ativo" name="ativo">
                        <label class="form-check-label" for="ativo">Ativo</label>
                    </div>
                </div>
                <?php if ($usa_modulo_estoque): ?>
                    <div class="col-md-2">
                        <label for="usa_estoque" class="form-label d-block"><?= ServicoRealizadoValidator::labelObrigatorio('usa_estoque') ?></label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="usa_estoque" name="usa_estoque">
                            <label class="form-check-label" for="usa_estoque">Ativo</label>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-success btn-sm mt-2">
                <i class="bi bi-floppy me-1"></i>Gravar
            </button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header">
        <i class="bi bi-card-list"></i> Serviços Realizados Cadastrados
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped table-hover nowrap" id="servicoRealizadoTable">
            <thead>
                <tr>
                    <th class="text-center">Descrição</th>
                    <th class="text-center">Ativo</th>
                    <?php if ($usa_modulo_estoque): ?>
                        <th class="text-center">Usa Estoque</th>
                    <?php endif; ?>
                    <th class="text-center">Ações</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="text-center mt-4 mb-3">
    <a href="../public/servico_realizado/ajax.php?action=relatorio" class="btn btn-success btn-sm">
        <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i>Download CSV
    </a>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
