<?php

include_once __DIR__ . '/modal_base.php';

use App\Auth\Autenticador;

$permOrcamento           = Autenticador::getPermissoes();
$podeGerenciarOrcamento  = !empty($permOrcamento['master']) || !empty($permOrcamento['financeiro']);
$podeAprovarOrcamento    = $podeGerenciarOrcamento || !empty($permOrcamento['gerente']);
$osOrcamentoContexto     = (int) ($osOrcamentoContexto ?? 0);
$osOrcamentoEncerrada    = !empty($osOrcamentoEncerrada);
$orcamentosApenasModal   = !empty($orcamentosApenasModal);
?>

<?php if (!$orcamentosApenasModal): ?>
<div id="blocoOrcamentoOs" class="card shadow-sm mb-4" data-os="<?= $osOrcamentoContexto ?>" data-encerrada="<?= $osOrcamentoEncerrada ? '1' : '0' ?>">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span><i class="bi bi-calculator"></i> Orçamentos da OS</span>
    <div class="d-flex flex-wrap gap-2">
      <?php if ($podeAprovarOrcamento): ?>
        <a href="imprimir_orcamento?os=<?= $osOrcamentoContexto ?>" target="_blank" class="btn btn-outline-primary btn-sm" id="btnImprimirOrcamentoTopo" style="display:none;">
          <i class="bi bi-printer me-1"></i>Imprimir Orçamento
        </a>
      <?php endif; ?>
      <button type="button" class="btn btn-outline-secondary btn-sm" id="btnCopiarLinkExternoOrcamento" data-os="<?= $osOrcamentoContexto ?>">
        <i class="bi bi-link-45deg me-1"></i>Copiar Link Cliente
      </button>
      <?php if ($podeGerenciarOrcamento && !$osOrcamentoEncerrada): ?>
        <button type="button" class="btn btn-success btn-sm" id="btnAbrirNovoOrcamento" data-os="<?= $osOrcamentoContexto ?>">
          <i class="bi bi-plus-circle me-1"></i>Novo Orçamento
        </button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body">
    <div id="listaOrcamentosOsWrap" class="table-responsive">
      <table class="table table-bordered table-striped table-hover table-sm mb-0" id="tabelaOrcamentosOs">
        <thead>
          <tr>
            <th class="text-center">#</th>
            <th class="text-center">Data</th>
            <th class="text-center">Tabela</th>
            <th class="text-center">Horas</th>
            <th class="text-center">Valor Bruto</th>
            <th class="text-center">Desconto</th>
            <th class="text-center">Valor Total</th>
            <th class="text-center">Status</th>
            <th>Aprovador / Obs</th>
            <th class="text-center">Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td colspan="10" class="text-center text-muted">Nenhum orçamento cadastrado para esta OS.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<?php
modal_base_inicio([
    'id'        => 'modalOrcamentoOs',
    'titulo'    => 'Gerar Orçamento',
    'titulo_id' => 'tituloModalOrcamento',
    'icone'     => 'bi bi-calculator text-primary',
    'tamanho'   => 'xl',
    'scrollable'=> true,
    'body_class'=> 'p-3',
]);
?>
<form id="formOrcamentoOs" novalidate>
  <input type="hidden" id="orc_orcamento_os" name="orcamento_os">
  <input type="hidden" id="orc_os" name="os">

  <div class="row g-3 mb-3">
    <div class="col-md-5">
      <label for="orc_tabela_preco" class="form-label">Tabela de Preço</label>
      <select id="orc_tabela_preco" name="tabela_preco" class="form-select">
        <option value="">Selecione...</option>
      </select>
    </div>
    <div class="col-md-2">
      <label for="orc_horas" class="form-label">Horas Técnico</label>
      <input type="number" min="0" id="orc_horas" name="horas" class="form-control" value="0">
    </div>
    <div class="col-md-2">
      <label for="orc_valor_hora" class="form-label">Valor Hora (R$)</label>
      <input type="text" id="orc_valor_hora" class="form-control" readonly>
    </div>
    <div class="col-md-3">
      <label for="orc_subtotal_mao_obra" class="form-label">Mão de Obra (R$)</label>
      <input type="text" id="orc_subtotal_mao_obra" class="form-control fw-semibold" readonly>
    </div>
  </div>

  <div class="mb-3">
    <label class="form-label fw-semibold">Peças da OS para compor o Orçamento</label>
    <div class="table-responsive">
      <table class="table table-bordered table-sm mb-0" id="tabelaPecasOrcamentoModal">
        <thead>
          <tr>
            <th class="text-center" style="width:60px;">Usar</th>
            <th>Código</th>
            <th>Descrição</th>
            <th>Serviço</th>
            <th class="text-center">Usa Estoque</th>
            <th class="text-center">Qtde</th>
            <th class="text-end">Valor Unit.</th>
            <th class="text-end">Subtotal</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-md-3">
      <label for="orc_tipo_desconto" class="form-label">Tipo de Desconto</label>
      <select id="orc_tipo_desconto" name="tipo_desconto" class="form-select">
        <option value="valor">Valor (R$)</option>
        <option value="percentual">Percentual (%)</option>
      </select>
    </div>
    <div class="col-md-3">
      <label for="orc_desconto" class="form-label">Desconto</label>
      <input type="number" step="0.01" min="0" id="orc_desconto" name="desconto" class="form-control" value="0">
    </div>
    <div class="col-md-6">
      <label for="orc_obs_interno" class="form-label">Observação Interna</label>
      <input type="text" id="orc_obs_interno" name="obs_interno" class="form-control" placeholder="Observações internas do orçamento...">
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-4">
      <div class="p-3 border bg-body-tertiary">
        <div class="small text-muted">Subtotal Peças</div>
        <div class="fs-5 fw-bold" id="orcResumoPecas">R$ 0,00</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-3 border bg-body-tertiary">
        <div class="small text-muted">Valor Bruto (Mão de Obra + Peças)</div>
        <div class="fs-5 fw-bold" id="orcResumoBruto">R$ 0,00</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-3 border bg-success bg-opacity-10 border-success">
        <div class="small text-success fw-semibold">Valor Total Final</div>
        <div class="fs-4 fw-bold text-success" id="orcResumoTotal">R$ 0,00</div>
      </div>
    </div>
  </div>
</form>
<?php
$footerOrcamento = '<button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1"></i>Fechar</button>';
if ($podeGerenciarOrcamento) {
    $footerOrcamento .= '<button type="button" class="btn btn-success btn-sm" id="btnSalvarOrcamentoModal"><i class="bi bi-check-lg me-1"></i>Gravar Orçamento</button>';
}
modal_base_fim($footerOrcamento);
?>

<?php if ($podeAprovarOrcamento): ?>
<?php
modal_base_inicio([
    'id'        => 'modalDecisaoOrcamento',
    'titulo'    => 'Decisão do Orçamento',
    'icone'     => 'bi bi-check2-square text-success',
    'tamanho'   => 'md',
    'body_class'=> 'p-3',
]);
?>
<form id="formDecisaoOrcamento" novalidate>
  <input type="hidden" id="dec_orcamento_os">
  <input type="hidden" id="dec_os">

  <div class="mb-3">
    <label for="dec_decisao" class="form-label">Ação</label>
    <select id="dec_decisao" class="form-select">
      <option value="aprovar">Aprovar Orçamento</option>
      <option value="reprovar">Reprovar Orçamento</option>
      <option value="cancelar">Cancelar Orçamento</option>
    </select>
  </div>
  <div class="mb-3">
    <label for="dec_nome_aprovador" class="form-label">Nome do Aprovador <span class="text-danger">*</span></label>
    <input type="text" id="dec_nome_aprovador" class="form-control" maxlength="255">
  </div>
  <div class="mb-3">
    <label for="dec_cpf_aprovador" class="form-label">CPF do Aprovador <span class="text-danger">*</span></label>
    <input type="text" id="dec_cpf_aprovador" class="form-control" maxlength="14" placeholder="Somente dígitos ou 000.000.000-00">
  </div>
  <div class="mb-0">
    <label for="dec_obs_aprovador" class="form-label">Observação</label>
    <textarea id="dec_obs_aprovador" class="form-control" rows="3"></textarea>
  </div>
</form>
<?php
modal_base_fim(
    '<button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1"></i>Fechar</button>'
    . '<button type="button" class="btn btn-primary btn-sm" id="btnConfirmarDecisaoOrcamento"><i class="bi bi-check-lg me-1"></i>Confirmar Decisão</button>'
);
?>
<?php endif; ?>
