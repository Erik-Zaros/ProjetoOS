<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;

Autenticador::iniciar();

$title = 'Dashboard';
$pageTitle = 'DASHBOARD';
$anoAtual = (int) date('Y');
ob_start(); ?>

<div class="d-flex justify-content-start align-items-center mb-3">
    <div class="d-flex align-items-center gap-2">
        <label for="filtro-ano" class="form-label mb-0 fw-semibold text-body-secondary small text-uppercase">
            <i class="bi bi-calendar3 me-1"></i>Ano:
        </label>
        <select id="filtro-ano" class="form-select form-select-sm" style="width: 110px;">
            <?php for ($a = $anoAtual; $a >= $anoAtual - 5; $a--): ?>
                <option value="<?= $a ?>" <?= $a === $anoAtual ? 'selected' : '' ?>><?= $a ?></option>
            <?php endfor; ?>
        </select>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-sm-4 col-lg-2">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#eef2ff; color:#4a6fa5;"><i class="fas fa-file-alt"></i></div>
            <div class="kpi-body">
                <div class="kpi-value" id="kpi-os">–</div>
                <div class="kpi-label">Ordens de Serviço</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-4 col-lg-2">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#fff8e1; color:#f6c90e;"><i class="fas fa-folder-open"></i></div>
            <div class="kpi-body">
                <div class="kpi-value" id="kpi-os-abertas">–</div>
                <div class="kpi-label">OS Abertas</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-4 col-lg-2">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#e6f9f0; color:#27ae60;"><i class="fas fa-users"></i></div>
            <div class="kpi-body">
                <div class="kpi-value" id="kpi-clientes">–</div>
                <div class="kpi-label">Clientes</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-4 col-lg-2">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#fef3f2; color:#e74c3c;"><i class="fas fa-box"></i></div>
            <div class="kpi-body">
                <div class="kpi-value" id="kpi-produtos">–</div>
                <div class="kpi-label">Produtos</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-4 col-lg-2">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#f0f4ff; color:#3a5a8a;"><i class="fas fa-cogs"></i></div>
            <div class="kpi-body">
                <div class="kpi-value" id="kpi-pecas">–</div>
                <div class="kpi-label">Peças</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-4 col-lg-2">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#f5f0ff; color:#7c3aed;"><i class="fas fa-user-tie"></i></div>
            <div class="kpi-body">
                <div class="kpi-value" id="kpi-usuarios">–</div>
                <div class="kpi-label">Usuários</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-8">
        <div class="chart-card p-3">
            <h6 class="fw-bold mb-1 text-body" id="titulo-os-timeline">Evolução Mensal de OS no ano de <?= $anoAtual ?></h6>
            <small class="text-body-secondary d-block mb-3">Clique nos pontos para visualizar ordens de serviço</small>
            <div style="position: relative; height: 260px;">
                <canvas id="grafico-os-timeline"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="chart-card p-3">
            <h6 class="fw-bold mb-1 text-body">STATUS DAS OS</h6>
            <small class="text-body-secondary d-block mb-3">Clique em uma fatia para ver detalhes</small>
            <div style="position: relative; height: 260px;">
                <canvas id="grafico-pizza-os-status"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="chart-card p-3">
            <h6 class="fw-bold mb-1 text-body">OS POR TÉCNICO</h6>
            <small class="text-body-secondary d-block mb-3">Clique na barra para ver as OS do técnico</small>
            <div style="position: relative; height: 260px;">
                <canvas id="grafico-os-tecnico"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="chart-card p-3">
            <h6 class="fw-bold mb-1 text-body">MOVIMENTAÇÃO DE ESTOQUE</h6>
            <small class="text-body-secondary d-block mb-3">Entradas e saídas no ano</small>
            <div style="position: relative; height: 260px;">
                <canvas id="grafico-estoque-mensal"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="chart-card p-3">
            <h6 class="fw-bold mb-1 text-body">PEÇAS MAIS UTILIZADAS</h6>
            <small class="text-body-secondary d-block mb-3">Clique na barra para ver as OS correspondentes</small>
            <div style="position: relative; height: 260px;">
                <canvas id="grafico-pecas-usadas"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="chart-card p-3">
            <h6 class="fw-bold mb-1 text-body">PRODUTOS</h6>
            <small class="text-body-secondary d-block mb-3">Ativos · Inativos</small>
            <div style="position: relative; height: 260px;">
                <canvas id="grafico-pizza-status-produto"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="chart-card p-3">
            <h6 class="fw-bold mb-1 text-body">PEÇAS</h6>
            <small class="text-body-secondary d-block mb-3">Ativas · Inativas</small>
            <div style="position: relative; height: 260px;">
                <canvas id="grafico-pizza-status-peca"></canvas>
            </div>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/componentes/modal_base.php';

modal_base_inicio([
    'id'        => 'modalDashboard',
    'titulo'    => 'Registros',
    'icone'     => 'bi bi-table text-primary',
    'tamanho'   => 'xl',
    'scrollable'=> true,
    'body_id'   => 'modalCorpo',
    'body_class'=> 'p-3',
]);
modal_base_fim(
    '<button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1"></i>Fechar</button>'
);
?>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
