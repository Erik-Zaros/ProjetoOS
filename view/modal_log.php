<?php
include_once __DIR__ . '/componentes/modal_base.php';

modal_base_inicio([
    'id'           => 'modalLogAuditor',
    'titulo'       => 'Auditoria de Alterações',
    'icone'        => 'bi bi-clock-history text-primary',
    'tamanho'      => 'xxl',
    'scrollable'   => true,
    'body_class'   => 'p-0',
    'header_extra' => '<span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="logAuditorMeta">—</span>'
                    . '<span class="badge bg-secondary" id="logAuditorTotal">0 registros</span>',
]);
?>
<div class="px-4 py-2 border-bottom bg-body-tertiary d-flex flex-wrap justify-content-between align-items-center gap-2 sticky-top">
  <div class="input-group input-group-sm" style="max-width: 360px;">
    <span class="input-group-text"><i class="bi bi-search"></i></span>
    <input type="text" id="logAuditorFiltro" class="form-control" placeholder="Filtrar por usuário, ação ou campo...">
  </div>
  <div class="small text-muted">
    Histórico cronológico (mais recentes primeiro)
  </div>
</div>

<div class="p-3" style="max-height: 66vh; overflow-y: auto;">
  <div id="logAuditorSpinner" class="text-center py-5">
    <div class="spinner-border text-primary" role="status">
      <span class="visually-hidden">Carregando...</span>
    </div>
    <p class="text-muted mt-2 mb-0 small">Buscando registros de auditoria...</p>
  </div>

  <div id="logAuditorTableWrap" style="display:none;">
    <div id="logAuditorBody" class="d-flex flex-column gap-3"></div>
  </div>
</div>
<?php
modal_base_fim(
    '<button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1"></i>Fechar</button>'
);
?>

<style>
  #modalLogAuditor .log-card-item {
    border-left: 4px solid #0d6efd;
  }
  #modalLogAuditor .log-card-item.acao-insert {
    border-left-color: #198754;
  }
  #modalLogAuditor .log-card-item.acao-update {
    border-left-color: #ffc107;
  }
  #modalLogAuditor .log-card-item.acao-delete {
    border-left-color: #dc3545;
  }
  #modalLogAuditor .table-sm td, #modalLogAuditor .table-sm th {
    padding: 0.35rem 0.55rem !important;
    vertical-align: middle;
    font-size: 0.82rem;
  }
</style>
