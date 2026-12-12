<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\OsController;
use App\Sanitizer\Sanitizer;
use App\Service\FuncoesService;

Autenticador::iniciar();

$permissoes       = Autenticador::getPermissoes();
$ehTecnico        = !empty($permissoes['tecnico']);
$podeVerOrcamento = !empty($permissoes['master']) || !empty($permissoes['financeiro']) || !empty($permissoes['gerente']);

$title     = 'Detalhes da Ordem de Serviço';
$pageTitle = 'DETALHES DA ORDEM DE SERVIÇO';

$os           = Sanitizer::int($_GET['os'] ?? 0);
$erroMsg      = null;
$osInfo       = null;
$pecas        = [];
$diagnosticos = [];
$historico    = [];

if ($os <= 0) {
    $erroMsg = 'OS não informada ou inválida.';
} else {
    $resp = OsController::osPress($os);
    if (empty($resp['success']) || empty($resp['data'])) {
        $erroMsg = $resp['message'] ?? 'Ordem de Serviço não encontrada.';
    } else {
        $osInfo       = $resp['data'];
        $pecas        = $osInfo['pecas'] ?? [];
        $diagnosticos = $osInfo['diagnosticos'] ?? [];
        $historico    = $osInfo['historico_status'] ?? [];
    }
}

$statusCores = [
    'aguardando_analise'      => 'bg-secondary',
    'aguardando_orcamento'    => 'bg-info text-dark',
    'aguardando_aprovacao'    => 'bg-warning text-dark',
    'aguardando_conserto'     => 'bg-primary',
    'aguardando_retirada'     => 'bg-info text-dark',
    'finalizada_com_conserto' => 'bg-success',
    'finalizada_sem_conserto' => 'bg-dark',
    'cancelada'               => 'bg-danger',
];

ob_start();
?>

<?php if ($erroMsg !== null): ?>
  <div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($erroMsg, ENT_QUOTES, 'UTF-8') ?>
  </div>
  <div class="text-end">
    <a href="consulta_os" class="btn btn-secondary btn-sm">
      <i class="bi bi-arrow-left me-1"></i>Voltar
    </a>
  </div>
<?php else: ?>
  <?php
  $statusCodigo          = $osInfo['status_codigo'] ?? 'aguardando_analise';
  $statusDescricao       = $osInfo['status_descricao'] ?? 'Aguardando Análise';
  $badgeClass            = $statusCores[$statusCodigo] ?? 'bg-secondary';
  $isFinalizada          = in_array($statusCodigo, ['finalizada_com_conserto', 'finalizada_sem_conserto'], true);
  $isCancelada           = ($statusCodigo === 'cancelada');
  $osFinalizadaCancelada = $isFinalizada || $isCancelada;
  $isConsertada          = !empty($osInfo['data_conserto']);
  ?>

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <?php if (!$osFinalizadaCancelada): ?>
        <?php if (!$isConsertada): ?>
          <button type="button" class="btn btn-primary btn-sm consertar-os" data-os="<?= (int) $osInfo['os'] ?>">
            <i class="bi bi-tools me-1"></i>Consertar OS
          </button>
        <?php endif; ?>
        <?php if (!$ehTecnico): ?>
          <button type="button" class="btn btn-success btn-sm finalizar-os" data-os="<?= (int) $osInfo['os'] ?>">
            <i class="bi bi-check-all me-1"></i>Finalizar OS
          </button>
          <button type="button" class="btn btn-danger btn-sm cancelar-os" data-os="<?= (int) $osInfo['os'] ?>">
            <i class="bi bi-x-circle me-1"></i>Cancelar OS
          </button>
        <?php endif; ?>
      <?php endif; ?>
      <button type="button" class="btn btn-outline-info btn-sm btn-log-auditor" data-id="<?= (int) $osInfo['os'] ?>" data-tabela="tbl_os">
        <i class="bi bi-clock-history me-1"></i>Log OS
      </button>
      <button type="button" class="btn btn-outline-info btn-sm btn-log-auditor" data-id="<?= (int) $osInfo['os'] ?>" data-tabela="tbl_os_item">
        <i class="bi bi-clock-history me-1"></i>Log Peças
      </button>
      <button type="button" class="btn btn-outline-info btn-sm btn-log-auditor" data-id="<?= (int) $osInfo['os'] ?>" data-tabela="tbl_diagnostico">
        <i class="bi bi-clock-history me-1"></i>Log Diagnóstico
      </button>
    </div>
    <div>
      <span class="badge <?= $badgeClass ?> fs-6 px-3 py-2"><?= htmlspecialchars($statusDescricao, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
  </div>

  <?php
  if ($podeVerOrcamento) {
      $osOrcamentoContexto  = (int) $osInfo['os'];
      $osOrcamentoEncerrada = $osFinalizadaCancelada;
      include __DIR__ . '/componentes/bloco_orcamento_os.php';
  }
  ?>

  <div class="card shadow-sm mb-4">
    <div class="card-header">
      <i class="bi bi-clipboard-data"></i> Dados da OS
    </div>
    <div class="card-body">
      <div class="row info-row">
        <div class="col-md-3 info-col">
          <div class="info-label">Nº da OS</div>
          <div class="info-value fs-3 fw-bold"><?= htmlspecialchars((string) $osInfo['os'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-3 info-col">
          <div class="info-label">Data Abertura</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['data_abertura'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-3 info-col">
          <div class="info-label">Data Conserto</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['data_conserto'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-3 info-col">
          <div class="info-label">Horas Trabalhadas</div>
          <div class="info-value"><?= (int) ($osInfo['horas_tecnico'] ?? 0) ?> h</div>
        </div>
      </div>
      <div class="row info-row">
        <div class="col-md-3 info-col">
          <div class="info-label">Tipo de Atendimento</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['tipo_atendimento'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-3 info-col">
          <div class="info-label">Técnico</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['tecnico'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-3 info-col">
          <div class="info-label">Data Criação</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['data_input'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-3 info-col">
          <div class="info-label">Finalizada / Cancelada em</div>
          <div class="info-value">
            <?php if (!empty($osInfo['finalizada'])): ?>
              <?= htmlspecialchars((string) $osInfo['finalizada'], ENT_QUOTES, 'UTF-8') ?>
            <?php elseif (!empty($osInfo['cancelada'])): ?>
              <?= htmlspecialchars((string) $osInfo['cancelada'], ENT_QUOTES, 'UTF-8') ?>
            <?php else: ?>
              —
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php if (!$ehTecnico): ?>
  <div class="card shadow-sm mb-4">
    <div class="card-header">
      <i class="bi bi-person"></i> Informações do Consumidor
    </div>
    <div class="card-body">
      <div class="row info-row">
        <div class="col-md-4 info-col">
          <div class="info-label">Nome</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['nome_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-4 info-col">
          <div class="info-label">CPF</div>
          <div class="info-value"><?= htmlspecialchars(FuncoesService::mascaraCpfCnpj((string) ($osInfo['cpf_consumidor'] ?? '')), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-4 info-col">
          <div class="info-label">Nota Fiscal</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['nota_fiscal'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </div>
      <div class="row info-row">
        <div class="col-md-2 info-col">
          <div class="info-label">CEP</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['cep_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-6 info-col">
          <div class="info-label">Endereço</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['endereco_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-4 info-col">
          <div class="info-label">Bairro</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['bairro_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </div>
      <div class="row info-row">
        <div class="col-md-2 info-col">
          <div class="info-label">Número</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['numero_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-4 info-col">
          <div class="info-label">Cidade</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['cidade_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="col-md-2 info-col">
          <div class="info-label">UF</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['estado_consumidor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-header">
      <i class="bi bi-box-seam"></i> Informações do Produto
    </div>
    <div class="card-body">
      <div class="row info-row">
        <div class="col-md-12 info-col">
          <div class="info-label">Produto</div>
          <div class="info-value"><?= htmlspecialchars((string) ($osInfo['produto_codigo_descricao'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </div>
      <div class="row info-row">
        <div class="col-12 info-col">
          <div class="info-label">Defeito Reclamado</div>
          <div class="info-value">
            <?= !empty($osInfo['defeito_reclamado'])
                ? nl2br(htmlspecialchars((string) $osInfo['defeito_reclamado'], ENT_QUOTES, 'UTF-8'))
                : '<span class="text-muted">Não informado</span>' ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-header">
      <i class="bi bi-wrench-adjustable"></i> Diagnóstico (Defeitos Constatados)
    </div>
    <div class="card-body">
      <?php if (empty($diagnosticos)): ?>
        <p class="text-muted text-center py-3 mb-0">Nenhum defeito constatado registrado nesta OS.</p>
      <?php else: ?>
        <table class="table table-bordered table-striped table-hover mb-0">
          <thead>
            <tr>
              <th>Defeito Constatado</th>
              <th>Registrado em</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($diagnosticos as $diag): ?>
            <tr>
              <td><?= htmlspecialchars((string) $diag['descricao'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) ($diag['data_input'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-header">
      <i class="bi bi-tools"></i> Peças Utilizadas
    </div>
    <div class="card-body">
      <?php if (empty($pecas)): ?>
        <p class="text-muted text-center py-3 mb-0">Nenhuma peça vinculada a esta OS.</p>
      <?php else: ?>
        <table class="table table-bordered table-striped table-hover mb-0">
          <thead>
            <tr>
              <th>Código</th>
              <th>Descrição</th>
              <th>Quantidade</th>
              <th>Serviço Realizado</th>
              <th>Estoque</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($pecas as $peca): ?>
            <?php
            $usouEst = ($peca['usou_estoque'] === 't' || $peca['usou_estoque'] === true);
            $usaEst  = ($peca['usa_estoque'] === 't' || $peca['usa_estoque'] === true);
            ?>
            <tr>
              <td><?= htmlspecialchars((string) $peca['codigo'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) $peca['descricao'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) $peca['quantidade'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) ($peca['descricao_servico_realizado'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
              <td>
                <?php if ($usouEst): ?>
                  <span class="badge bg-success">Estoque Baixado</span>
                <?php elseif ($usaEst): ?>
                  <span class="badge bg-warning text-dark">Pendente Baixa</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Não usa estoque</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <?php
  $tcUploader = [
      'bloco_id'                     => 'tcUploaderOsPress',
      'contexto'                     => 'os',
      'referencia_id'                => (string) $osInfo['os'],
      'hash_temp'                    => null,
      'qtde_limite_exibicao'         => 100,
      'botao_excluir'                => false,
      'somente_leitura'              => true,
      'modo_visualizacao'            => 'card',
      'agrupa_anexos_extensao'       => true,
      'permitir_trocar_visualizacao' => true,
      'exibir_botao_baixar'          => true,
      'titulo'                       => 'Anexos da Ordem de Serviço',
  ];
  include 'tc_uploader.php';
  ?>

  <div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span><i class="bi bi-clock-history"></i> Histórico de Status</span>
      <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#collapseHistoricoStatus" aria-expanded="false" aria-controls="collapseHistoricoStatus">
        <i class="bi bi-eye-slash me-1"></i>Exibir / Ocultar
      </button>
    </div>
    <div id="collapseHistoricoStatus" class="collapse">
      <div class="card-body p-3">
        <?php if (empty($historico)): ?>
          <p class="text-muted text-center py-2 mb-0">Nenhum histórico registrado.</p>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($historico as $item): ?>
              <?php
              $histBadge   = $statusCores[$item['codigo'] ?? 'aguardando_analise'] ?? 'bg-secondary';
              $origemTexto = ($item['origem'] ?? '') === 'insert' ? 'Abertura da OS' : 'Atualização de Status';
              ?>
              <div class="list-group-item d-flex align-items-center justify-content-between px-3 py-2">
                <div class="d-flex align-items-center gap-2">
                  <span class="badge <?= $histBadge ?>"><?= htmlspecialchars((string) $item['descricao'], ENT_QUOTES, 'UTF-8') ?></span>
                  <span class="text-muted small"><?= htmlspecialchars($origemTexto, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <small class="text-body-secondary fw-semibold">
                  <i class="bi bi-calendar-event me-1"></i><?= htmlspecialchars((string) $item['data'], ENT_QUOTES, 'UTF-8') ?>
                </small>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="text-end mb-3">
    <?php if (!$osFinalizadaCancelada): ?>
      <a href="cadastra_os?os=<?= (int) $osInfo['os'] ?>" class="btn btn-warning btn-sm">
        <i class="bi bi-pencil-square me-1"></i>Editar OS
      </a>
    <?php endif; ?>
    <a href="consulta_os" class="btn btn-secondary btn-sm">
      <i class="bi bi-arrow-left me-1"></i>Voltar
    </a>
  </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
