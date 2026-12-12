<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Validator\UsuarioValidator;

Autenticador::iniciar();
$usuario = (int) Autenticador::getUsuario();

$title     = 'Cadastro de Usuário';
$pageTitle = 'CADASTRO DE USUÁRIO';
ob_start();
?>

<input type="hidden" id="usuario_logado_id" value="<?= $usuario ?>">

<div class="card shadow-sm mb-4">
    <div class="card-header">
        <i class="bi bi-person-fill"></i> Cadastro de Usuário
        <?= UsuarioValidator::cardHeaderObrigatorio() ?>
    </div>
    <div class="card-body">
        <form id="usuarioForm" novalidate>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="login" class="form-label"><?= UsuarioValidator::labelObrigatorio('login') ?></label>
                    <input type="text" class="form-control" id="login" name="login" maxlength="50" <?= UsuarioValidator::attrObrigatorio('login') ?>>
                </div>
                <div class="col-md-4">
                    <label for="senha" class="form-label"><?= UsuarioValidator::labelObrigatorio('senha') ?></label>
                    <input type="password" class="form-control" id="senha" name="senha" maxlength="50" <?= UsuarioValidator::attrObrigatorio('senha') ?>>
                </div>
                <div class="col-md-4">
                    <label for="nome" class="form-label"><?= UsuarioValidator::labelObrigatorio('nome') ?></label>
                    <input type="text" class="form-control" id="nome" name="nome" maxlength="50" <?= UsuarioValidator::attrObrigatorio('nome') ?>>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label class="form-label d-block"><?= UsuarioValidator::labelObrigatorio('perfil') ?></label>
                    <div class="d-flex flex-wrap gap-3 mt-1" id="grupoPerfilUsuario">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="perfil" id="perfilMaster" value="master" <?= UsuarioValidator::attrObrigatorio('perfil') ?>>
                            <label class="form-check-label fw-semibold" for="perfilMaster">Master</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="perfil" id="perfilGerente" value="gerente">
                            <label class="form-check-label fw-semibold" for="perfilGerente">Gerente</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="perfil" id="perfilFinanceiro" value="financeiro">
                            <label class="form-check-label fw-semibold" for="perfilFinanceiro">Financeiro</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="perfil" id="perfilTecnico" value="tecnico">
                            <label class="form-check-label fw-semibold" for="perfilTecnico">Técnico</label>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="ativo" class="form-label d-block"><?= UsuarioValidator::labelObrigatorio('ativo') ?></label>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" id="ativo" name="ativo" checked>
                        <label class="form-check-label" for="ativo">Usuário Ativo</label>
                    </div>
                </div>
            </div>

            <div class="card border mb-3">
                <div class="card-header bg-body-tertiary py-2 d-flex align-items-center justify-content-between">
                    <span><i class="bi bi-grid-3x3-gap me-1"></i>Módulos e Telas Liberadas (Posto)</span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnMarcarTodosModulos">Marcar Todos</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnDesmarcarTodosModulos">Desmarcar Todos</button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="containerModulosUsuario" class="row g-3">
                        <div class="col-12 text-muted small">Carregando módulos do posto...</div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-floppy me-1"></i>Gravar
                </button>
                <button type="button" class="btn btn-secondary btn-sm" id="btnCancelarEdicaoUsuario" style="display:none;">
                    <i class="bi bi-eraser me-1"></i>Limpar
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header">
        <i class="bi bi-table"></i> Usuários Cadastrados
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped table-hover nowrap" id="usuariosTable">
            <thead>
                <tr>
                    <th class="text-center">ID</th>
                    <th class="text-center">Login</th>
                    <th class="text-center">Nome</th>
                    <th class="text-center">Perfil</th>
                    <th class="text-center">Ativo</th>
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
